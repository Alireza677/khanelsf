// Shared runtime for Codex Desktop and the existing MCP Inspector adapter.
// Credentials, response bodies and transport exceptions must never be logged.
import readline from 'node:readline';
import {pathToFileURL} from 'node:url';

const ENDPOINT = 'http://127.0.0.1:8765/mcp/page-builder';
const MAX_INPUT = 32768;
const MAX_OUTPUT = 1048576;
const hasId = value => Object.hasOwn(value, 'id');

class TransportError extends Error {
  constructor(code, message) { super(message); this.code = code; }
}

export class KingHttpBridge {
  constructor({token, endpoint = ENDPOINT, emit, timeout = 60000}) {
    // Trim accidental surrounding environment whitespace, never a Bearer prefix.
    this.token = (token ?? '').trim();
    if (!/^[a-f0-9]{64}$/.test(this.token)) {
      throw new TransportError(-32001, 'KING_MCP_TOKEN is missing or invalid.');
    }
    const url = new URL(endpoint);
    if (url.protocol !== 'http:' || url.hostname !== '127.0.0.1' || url.username || url.password || url.search || url.hash) {
      throw new TransportError(-32000, 'King bridge requires a loopback HTTP endpoint.');
    }
    this.endpoint = url.href;
    this.emit = emit;
    this.timeout = timeout;
    this.session = undefined;
    this.protocol = undefined;
  }

  async send(message) {
    const request = hasId(message) && typeof message.method === 'string';
    if (message.method === 'initialize') {
      this.session = undefined;
      this.protocol = undefined;
    }
    let answered = false;
    try {
      const response = await fetch(this.endpoint, {
        method: 'POST', redirect: 'error', signal: AbortSignal.timeout(this.timeout),
        headers: {
          'Content-Type': 'application/json', Accept: 'application/json, text/event-stream',
          Authorization: `Bearer ${this.token}`,
          ...(this.session ? {'MCP-Session-Id': this.session} : {}),
          ...(this.protocol ? {'MCP-Protocol-Version': this.protocol} : {}),
        },
        body: JSON.stringify(message),
      });
      if (!response.ok) {
        await response.body?.cancel();
        if (response.status === 404 && this.session) {
          this.session = undefined;
          this.protocol = undefined;
          // Never replay a tools/call implicitly. Client must initialize again.
          throw new TransportError(-32002, 'King session expired; initialize a new session.');
        }
        throw new TransportError(response.status === 401 ? -32001 : -32000,
          `King HTTP transport rejected the message (status ${response.status}).`);
      }
      if (response.status === 202 || response.status === 204) {
        await response.body?.cancel();
        if (request) throw new TransportError(-32000, 'King returned no JSON-RPC response.');
        return;
      }
      const session = response.headers.get('mcp-session-id');
      if (message.method === 'initialize' && session) {
        if (!/^[\x21-\x7e]+$/.test(session)) throw new TransportError(-32000, 'Invalid King session metadata.');
        this.session = session;
      }
      const receive = text => {
        const rpc = JSON.parse(text);
        if (!rpc || Array.isArray(rpc) || rpc.jsonrpc !== '2.0') {
          throw new TransportError(-32000, 'Invalid King JSON-RPC response.');
        }
        if (typeof rpc.method === 'string') {
          this.emit(rpc); // Server notifications/requests, never SSE framing.
          return false;
        }
        if (!request || answered || rpc.id !== message.id || (hasId(rpc) && ('result' in rpc) === ('error' in rpc))) {
          throw new TransportError(-32000, 'Invalid King JSON-RPC response correlation.');
        }
        if (message.method === 'initialize' && rpc.result) {
          const result = rpc.result;
          if (!/^\d{4}-\d{2}-\d{2}$/.test(result.protocolVersion ?? '') ||
              !result.serverInfo || !result.capabilities) {
            throw new TransportError(-32000, 'Invalid King initialize result.');
          }
          this.protocol = result.protocolVersion;
        }
        this.emit(rpc);
        answered = true;
        return true;
      };
      const contentType = response.headers.get('content-type')?.split(';')[0].trim();
      if (contentType === 'application/json') {
        const text = await readBounded(response.body, MAX_OUTPUT);
        if (text.trim()) receive(text);
      } else if (contentType === 'text/event-stream') {
        await receiveSse(response.body, receive);
      } else {
        await response.body?.cancel();
        throw new TransportError(-32000, 'Unsupported King response content type.');
      }
      if (request && !answered) throw new TransportError(-32000, 'King stream ended without a JSON-RPC response.');
    } catch (error) {
      // Never echo fetch exception messages, headers, bodies, or client arguments.
      if (request && !answered) this.emit({jsonrpc: '2.0', id: message.id,
        error: {code: error instanceof TransportError ? error.code : -32000,
          message: error instanceof TransportError ? error.message : 'King transport failed; details withheld.'}});
      else if (!answered) process.stderr.write('King notification delivery failed; details withheld.\n');
    }
  }
}

async function readBounded(body, limit) {
  const reader = body.getReader();
  const decoder = new TextDecoder('utf-8', {fatal: true});
  let size = 0, text = '';
  try {
    for (;;) {
      const {value, done} = await reader.read();
      if (done) return text + decoder.decode();
      size += value.byteLength;
      if (size > limit) throw new TransportError(-32000, 'King response exceeded the size limit.');
      text += decoder.decode(value, {stream: true});
    }
  } finally { await reader.cancel().catch(() => {}); reader.releaseLock(); }
}

async function receiveSse(body, receive) {
  const reader = body.getReader();
  const decoder = new TextDecoder('utf-8', {fatal: true});
  let pending = '', data = [], size = 0;
  const line = text => {
    if (text === '') {
      const payload = data.join('\n'); data = []; size = 0;
      return payload.trim() ? receive(payload) : false;
    }
    // Comments, id, retry and event fields are not JSON-RPC payloads.
    if (text === 'data' || text.startsWith('data:')) {
      const value = text === 'data' ? '' : text.slice(5).replace(/^ /, '');
      size += Buffer.byteLength(value);
      if (size > MAX_OUTPUT) throw new TransportError(-32000, 'King SSE event exceeded the size limit.');
      data.push(value);
    }
    return false;
  };
  try {
    for (;;) {
      const {value, done} = await reader.read();
      pending += done ? decoder.decode() : decoder.decode(value, {stream: true});
      let match;
      while ((match = (done ? /\r\n|\r|\n/ : /\r\n|\r(?!$)|\n/).exec(pending))) {
        const current = pending.slice(0, match.index);
        pending = pending.slice(match.index + match[0].length);
        if (line(current)) return;
      }
      if (Buffer.byteLength(pending) > MAX_OUTPUT) throw new TransportError(-32000, 'King SSE line exceeded the size limit.');
      if (done) {
        // SSE dispatch requires a blank line. A truncated final event is an error.
        return;
      }
    }
  } finally { await reader.cancel().catch(() => {}); reader.releaseLock(); }
}

export async function runBridge() {
  let bridge;
  try {
    bridge = new KingHttpBridge({token: process.env.KING_MCP_TOKEN,
      emit: rpc => process.stdout.write(JSON.stringify(rpc) + '\n')});
  } catch {
    process.stderr.write('King bridge cannot start: KING_MCP_TOKEN is missing or invalid.\n');
    process.exitCode = 2;
    return;
  }
  process.stdout.on('error', () => process.exit(1));
  const input = readline.createInterface({input: process.stdin, crlfDelay: Infinity});
  for await (const text of input) {
    if (!text.trim()) continue;
    let rpc;
    try {
      if (Buffer.byteLength(text) > MAX_INPUT) throw new Error();
      rpc = JSON.parse(text);
      if (!rpc || Array.isArray(rpc) || rpc.jsonrpc !== '2.0' ||
          (typeof rpc.method !== 'string' && !hasId(rpc))) throw new Error();
    } catch {
      process.stdout.write(JSON.stringify({jsonrpc: '2.0', id: null,
        error: {code: -32700, message: 'Invalid or oversized JSON-RPC message.'}}) + '\n');
      continue;
    }
    // Serial ordering preserves initialize -> initialized -> discovery. King is
    // POST-only and offers no background GET stream or resumable SSE event IDs.
    await bridge.send(rpc);
  }
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) await runBridge();
