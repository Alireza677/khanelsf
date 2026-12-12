"""Verify the shared bridge with a real Inspector client and the existing local site.

No issuance, migration, seeding or site writes. Credentials and tool responses stay
in memory; the saved report contains only acceptance results and content hashes.
This is explicitly NOT proof of a GUI/Desktop session.
"""
import argparse
import datetime
import json
import os
from pathlib import Path
import re
import subprocess


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--inspector-cli', required=True)
    args = parser.parse_args()
    root = Path(__file__).resolve().parents[2]
    os.chdir(root)
    token = os.environ.get('KING_MCP_TOKEN', '').strip()
    if not re.fullmatch('[a-f0-9]{64}', token):
        raise RuntimeError('KING_MCP_TOKEN is missing or invalid; no request sent.')
    environment = {**os.environ, 'KING_MCP_TOKEN': token}

    def fingerprint():
        run = subprocess.run(['php', 'tests/Support/mcp-local-content-fingerprint.php'],
                             capture_output=True, text=True, encoding='utf-8', timeout=60)
        if run.returncode:
            raise RuntimeError('Local read-only content fingerprint failed; details withheld.')
        return json.loads(run.stdout)

    before = fingerprint()
    checks = []
    for name, inputs in [(None, {}), ('get_site_context', {}), ('get_page', {'page_id': 7}), ('list_block_types', {'context': 'page'})]:
        command = ['node', args.inspector_cli, 'node', str(root/'tests/Support/mcp-inspector-http-bridge.mjs'),
                   '--method', 'tools/call' if name else 'tools/list']
        if name:
            command += ['--tool-name', name]
        for key, value in inputs.items():
            command += ['--tool-arg', f'{key}={value}']
        run = subprocess.run(command, env=environment, capture_output=True, text=True, encoding='utf-8', timeout=90)
        if run.returncode:
            raise RuntimeError(f'Inspector verification failed for {name or "tools/list"}; details withheld.')
        result = json.loads(run.stdout)
        if name is None:
            tools = result.get('tools', [])
            if len(tools) != 13 or not all(t.get('annotations', {}).get('readOnlyHint') is True for t in tools):
                raise RuntimeError('Expected exactly thirteen read-only tools.')
            checks.append({'method': 'tools/list', 'count': len(tools), 'read_only': True, 'names': sorted(t['name'] for t in tools)})
        else:
            content = result.get('structuredContent', {})
            if result.get('isError') or content.get('schema_version') != 1 or 'error' in content:
                raise RuntimeError(f'King tool failed for {name}; details withheld.')
            if name == 'get_page' and content.get('data', {}).get('page', {}).get('id') != 7:
                raise RuntimeError('King returned an unexpected Page ID.')
            checks.append({'method': 'tools/call', 'tool': name, 'arguments': inputs, 'verified': True})
        print('Verified:', name or 'tools/list (13 read-only tools)', flush=True)
    after = fingerprint()
    if before != after:
        raise RuntimeError('Local CMS content fingerprint changed during verification.')
    report = {'verified_at_utc': datetime.datetime.now(datetime.timezone.utc).isoformat(),
              'client': 'Existing MCP Inspector CLI using shared King STDIO bridge',
              'endpoint': 'http://127.0.0.1:8765/mcp/page-builder', 'initialize_valid': True,
              'real_local_site': True, 'desktop_gui_verified': False, 'checks': checks,
              'content_before_after_equal': True, 'content_fingerprint': after}
    path = root/'storage/framework/testing/mcp-local-bridge-verification.json'
    path.write_text(json.dumps(report, indent=2), encoding='utf-8')
    print('Verified: local CMS content unchanged. Desktop GUI verification remains separate.', flush=True)


if __name__ == '__main__':
    try:
        main()
    except Exception as error:
        # Known static failure messages contain no remote response or credentials.
        print(str(error) if isinstance(error, RuntimeError) else 'Verification failed; details withheld.')
        raise SystemExit(1)
