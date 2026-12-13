"""Read-only HTTPS MCP acceptance client. Python stdlib; no Laravel, DB or bridge.

Token is read exclusively from an environment variable. Never print payloads,
headers, exception strings, raw content or credentials. Redirects are forbidden.
"""
import argparse
import json
import os
import re
import ssl
import urllib.error
import urllib.parse
import urllib.request


class VerificationError(Exception):
    pass


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        raise VerificationError("MCP redirect refused")


def verify(url, token, expected_installation, ca_file=None):
    parts = urllib.parse.urlsplit(url)
    if parts.scheme != 'https' or not parts.hostname or parts.username or parts.password or parts.query or parts.fragment:
        raise VerificationError('An HTTPS endpoint without credentials or query parameters is required')
    origin = urllib.parse.urlunsplit((parts.scheme, parts.netloc, '', '', ''))
    if not re.fullmatch(r'[a-f0-9]{64}', token or ''):
        raise VerificationError('Credential environment variable is missing or invalid')
    if not re.fullmatch(r'[a-f0-9]{64}', expected_installation):
        raise VerificationError('Expected installation public ID must be a SHA-256 hex string')
    opener = urllib.request.build_opener(NoRedirect(), urllib.request.ProxyHandler({}),
                                        urllib.request.HTTPSHandler(context=ssl.create_default_context(cafile=ca_file)))
    session = None
    protocol = None
    next_id = 0

    def rpc(method, params=None, notification=False):
        nonlocal next_id, session, protocol
        next_id += 1
        payload = {'jsonrpc': '2.0', 'method': method}
        if not notification:
            payload['id'] = next_id
        if params is not None:
            payload['params'] = params
        headers = {'Authorization': 'Bearer ' + token, 'Content-Type': 'application/json',
                   'Accept': 'application/json, text/event-stream'}
        if session:
            headers['MCP-Session-Id'] = session
        if protocol:
            headers['MCP-Protocol-Version'] = protocol
        try:
            with opener.open(urllib.request.Request(url, data=json.dumps(payload).encode(), headers=headers), timeout=60) as response:
                if notification:
                    if response.status != 202:
                        raise VerificationError('Initialized notification was not acknowledged with 202')
                    return None
                if response.status != 200:
                    raise VerificationError('Unexpected HTTP response status')
                if 'no-store' not in response.headers.get('Cache-Control', ''):
                    raise VerificationError('MCP response is missing no-store: ' + method)
                data = response.read(1048577)
                if len(data) > 1048576:
                    raise VerificationError('MCP response exceeded the verification budget')
                content_type = response.headers.get_content_type()
                if content_type == 'text/event-stream':
                    events = [json.loads(line[5:].strip()) for line in data.decode().splitlines() if line.startswith('data:')]
                    messages = [item for item in events if item.get('id') == next_id]
                    if len(messages) != 1:
                        raise VerificationError('MCP stream has no unique correlated response')
                    message = messages[0]
                elif content_type == 'application/json':
                    message = json.loads(data)
                else:
                    raise VerificationError('Unexpected MCP response content type')
                if not isinstance(message, dict) or message.get('jsonrpc') != '2.0' or message.get('id') != next_id or 'error' in message or 'result' not in message:
                    raise VerificationError('MCP response correlation or result failed')
                if method == 'initialize':
                    session = response.headers.get('MCP-Session-Id')
                    if session and not re.fullmatch(r'[\x21-\x7e]{1,128}', session):
                        raise VerificationError('Invalid MCP session header')
                    protocol = message['result'].get('protocolVersion')
                    if not re.fullmatch(r'\d{4}-\d{2}-\d{2}', protocol or ''):
                        raise VerificationError('Invalid negotiated MCP protocol')
                return message['result']
        except urllib.error.HTTPError as error:
            raise VerificationError('MCP HTTP status ' + str(error.code)) from None
        except (urllib.error.URLError, OSError, ValueError, KeyError, TypeError):
            raise VerificationError('MCP transport or response validation failed; details withheld') from None

    def tool(name, arguments=None):
        result = rpc('tools/call', {'name': name, 'arguments': arguments or {}})
        if result.get('isError') or result.get('structuredContent', {}).get('error'):
            raise VerificationError('Read tool failed: ' + name)
        envelope = result.get('structuredContent', {})
        if envelope.get('schema_version') != 1 or 'data' not in envelope:
            raise VerificationError('Read tool envelope is invalid: ' + name)
        return envelope['data']

    rpc('initialize', {'protocolVersion': '2025-11-25', 'capabilities': {},
                       'clientInfo': {'name': 'king-remote-readonly-verifier', 'version': '2'}})
    rpc('notifications/initialized', notification=True)
    tools = rpc('tools/list')['tools']
    expected_tools = {'get_site_context', 'list_pages', 'get_page', 'list_block_types', 'get_block_schema',
                      'get_block_capabilities', 'list_block_templates', 'list_templates', 'list_recipes',
                      'search_media', 'get_media', 'list_action_targets', 'list_internal_link_targets'}
    if {item['name'] for item in tools} != expected_tools or len(tools) != 13 or any(not item.get('annotations', {}).get('readOnlyHint') for item in tools):
        raise VerificationError('Expected exactly the 13 read-only King tools')
    site = tool('get_site_context')
    if site.get('base_url', '').rstrip('/') != origin or site.get('installation_public_id') != expected_installation:
        raise VerificationError('Site origin or installation identity mismatch')
    pages = tool('list_pages')
    catalog = tool('list_block_types', {'context': 'page', 'target': 'page'})
    schema = tool('get_block_schema', {'type': 'hero', 'context': 'page', 'target': 'page'})
    if not catalog.get('items') or not schema.get('fields'):
        raise VerificationError('Catalog or schema is empty')
    return {'verified': True, 'transport': 'HTTPS Streamable HTTP', 'tool_count': len(tools),
            'site_identity_matched': True, 'page_count_in_response': len(pages['items']),
            'block_type_count': len(catalog['items']), 'schema_completeness': schema.get('completeness'),
            'checks': ['initialize', 'notifications/initialized', 'tools/list', 'get_site_context', 'list_pages', 'list_block_types', 'get_block_schema']}


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--url', required=True)
    parser.add_argument('--expected-installation', required=True, help='Non-secret installation_public_id from the trusted operator')
    parser.add_argument('--token-env', default='KING_MCP_TOKEN')
    parser.add_argument('--ca-file', help='Optional trusted private CA; certificate verification is never disabled')
    options = parser.parse_args()
    try:
        print(json.dumps(verify(options.url, os.environ.get(options.token_env), options.expected_installation, options.ca_file), indent=2))
    except VerificationError as error:
        print(str(error))
        raise SystemExit(1)
