import test from 'node:test';
import assert from 'node:assert/strict';
import http from 'node:http';
import {spawnSync} from 'node:child_process';
import {KingHttpBridge} from '../../scripts/mcp/king-http-bridge.mjs';

// Synthetic fixture only; no real credential enters these tests.
const token = 'a'.repeat(64);
const initialize = {jsonrpc: '2.0', id: 1, method: 'initialize', params: {protocolVersion: '2025-11-25'}};
const initResult = {protocolVersion: '2025-11-25', capabilities: {tools: {}}, serverInfo: {name: 'fixture', version: '1'}};
async function fixture(t, handler) {
  const server = http.createServer(async (req, res) => {
    let text = ''; for await (const part of req) text += part;
    handler(req, res, JSON.parse(text));
  });
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  t.after(() => {server.closeAllConnections(); server.close();});
  const emitted = [];
  const bridge = new KingHttpBridge({token: ' ' + token + ' ',
    endpoint: `http://127.0.0.1:${server.address().port}/mcp/page-builder`, emit: rpc => emitted.push(rpc), timeout: 2000});
  return {bridge, emitted};
}
const reply = (res, rpc) => {res.writeHead(200, {'Content-Type': 'application/json'});res.end(JSON.stringify(rpc));};

test('forwards bearer, negotiated protocol/session, notifications, discovery and tool calls', async t => {
  let calls = 0;
  const {bridge, emitted} = await fixture(t, (req, res, rpc) => {
    assert.ok(req.headers.authorization === `Bearer ${token}`, 'credential mismatch (redacted)');
    assert.equal(req.headers.accept, 'application/json, text/event-stream');
    if (calls++ === 0) {
      assert.equal(req.headers['mcp-session-id'], undefined);
      res.setHeader('MCP-Session-Id', 'fixture-session');
      return reply(res, {jsonrpc: '2.0', id: rpc.id, result: initResult});
    }
    assert.equal(req.headers['mcp-session-id'], 'fixture-session');
    assert.equal(req.headers['mcp-protocol-version'], '2025-11-25');
    if (!Object.hasOwn(rpc, 'id')) {res.writeHead(202); return res.end();}
    reply(res, {jsonrpc: '2.0', id: rpc.id, result: rpc.method === 'tools/list' ? {tools: []} : {content: [], isError: false}});
  });
  await bridge.send(initialize);
  await bridge.send({jsonrpc: '2.0', method: 'notifications/initialized'});
  await bridge.send({jsonrpc: '2.0', id: 2, method: 'tools/list'});
  await bridge.send({jsonrpc: '2.0', id: 3, method: 'tools/call', params: {name: 'get_page', arguments: {page_id: 7}}});
  assert.equal(calls, 4); assert.deepEqual(emitted.map(r => r.id), [1, 2, 3]);
});

test('parses chunked multiline SSE, comments, CRLF and UTF-8 without leaking SSE framing', async t => {
  const {bridge, emitted} = await fixture(t, (req, res, rpc) => {
    res.writeHead(200, {'Content-Type': 'text/event-stream'});
    const sse = ': keepalive\r\nid: fixture\r\ndata:\r\n\r\ndata: {"jsonrpc":"2.0",\r\ndata: "method":"notifications/progress","params":{}}\r\n\r\n' +
      `data: ${JSON.stringify({jsonrpc: '2.0', id: rpc.id, result: {text: 'خانه'}})}\r\n\r\n`;
    const bytes = Buffer.from(sse);
    let i = 0;
    const timer = setInterval(() => {if (i === bytes.length) {clearInterval(timer);res.end();} else res.write(bytes.subarray(i, ++i));}, 1);
  });
  await bridge.send({jsonrpc: '2.0', id: 9, method: 'tools/list'});
  assert.equal(emitted[0].method, 'notifications/progress');
  assert.equal(emitted[1].result.text, 'خانه');
});

test('401 errors are correlated and discard sensitive HTTP response bodies', async t => {
  const {bridge, emitted} = await fixture(t, (req, res) => {res.writeHead(401);res.end(token);});
  await bridge.send(initialize);
  assert.equal(emitted[0].id, 1); assert.equal(emitted[0].error.code, -32001);
  assert.ok(!JSON.stringify(emitted).includes(token), 'credential redaction failed');
});

test('accepts SSE with CR-only line endings, including the final delimiter', async t => {
  const {bridge, emitted} = await fixture(t, (req, res, rpc) => {
    res.writeHead(200, {'Content-Type': 'text/event-stream'});
    res.end(`data: ${JSON.stringify({jsonrpc: '2.0', id: rpc.id, result: initResult})}\r\r`);
  });
  await bridge.send(initialize);
  assert.equal(emitted[0].result.protocolVersion, '2025-11-25');
});

test('session expiry clears metadata and never replays tool calls', async t => {
  let calls = 0;
  const {bridge, emitted} = await fixture(t, (req, res, rpc) => {
    calls++;
    if (rpc.method === 'initialize') {res.setHeader('MCP-Session-Id', 's');reply(res, {jsonrpc: '2.0', id: rpc.id, result: initResult});}
    else {res.writeHead(404);res.end();}
  });
  await bridge.send(initialize);
  await bridge.send({jsonrpc: '2.0', id: 2, method: 'tools/call'});
  assert.equal(calls, 2);assert.equal(bridge.session, undefined);assert.equal(emitted[1].error.code, -32002);
  await bridge.send(initialize);assert.equal(calls, 3);
});

test('redirects cannot transmit authorization to another location', async t => {
  let calls = 0;
  const {bridge, emitted} = await fixture(t, (req, res) => {calls++;res.writeHead(307, {Location: '/elsewhere'});res.end();});
  await bridge.send(initialize);
  assert.equal(calls, 1);assert.equal(emitted[0].error.code, -32000);
});

test('HTTP 200 with JSON-RPC error is never mistaken for initialization success', async t => {
  const {bridge, emitted} = await fixture(t, (req, res, rpc) => reply(res, {jsonrpc: '2.0', id: rpc.id, error: {code: -32602, message: 'unsupported'}}));
  await bridge.send(initialize);
  assert.equal(emitted[0].error.code, -32602);assert.equal(bridge.protocol, undefined);
});

test('malformed, mismatched and missing JSON-RPC responses become safe errors', async t => {
  for (const body of ['<html>error</html>', '{"jsonrpc":"2.0","id":999,"result":{}}', '']) {
    const {bridge, emitted} = await fixture(t, (req, res) => {res.writeHead(200, {'Content-Type': 'application/json'});res.end(body);});
    await bridge.send(initialize);
    assert.equal(emitted[0].id, 1);assert.equal(emitted[0].error.code, -32000);
  }
});

test('invalid credentials fail before HTTP and stdout remains protocol-only', () => {
  const run = spawnSync(process.execPath, ['scripts/mcp/king-http-bridge.mjs'], {
    env: {...process.env, KING_MCP_TOKEN: 'invalid-fixture-secret'}, input: JSON.stringify(initialize)+'\n', encoding: 'utf8'});
  assert.equal(run.status, 2);assert.equal(run.stdout, '');
  assert.ok(!run.stderr.includes('invalid-fixture-secret'), 'credential redaction failed');
});
