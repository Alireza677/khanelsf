"""Run an actual MCP Inspector client against an isolated King HTTP fixture.

Usage: python tests/Support/verify-mcp-client.py --inspector-cli <Inspector cli/build/index.js>
Secrets live only in parent/child process memory. Never print captured seed output.
"""
import argparse
import json
import os
from pathlib import Path
import socket
import subprocess
import time

parser = argparse.ArgumentParser()
parser.add_argument('--inspector-cli', required=True)
args = parser.parse_args()
root = Path(__file__).resolve().parents[2]
os.chdir(root)
sandbox = (root/'storage/framework/testing').resolve()
sandbox.mkdir(parents=True, exist_ok=True)
database = sandbox/'mcp_client_testing.sqlite'
# Only this exact, verified dedicated test file may be recreated.
assert database.parent == sandbox and database.name == 'mcp_client_testing.sqlite'
if database.exists():
    database.unlink()
database.touch()

def php(operation):
    result = subprocess.run(['php','tests/Support/mcp-client-fixture.php', operation], capture_output=True, text=True, encoding='utf-8', timeout=60)
    if result.returncode:
        raise RuntimeError('Fixture operation failed; inspect isolated logs, not credential output.')
    return result.stdout.strip()

fixture = json.loads(php('seed'))
environment = {**os.environ, 'KING_MCP_TOKEN': fixture['secret']}
server = subprocess.Popen(['php','-S','127.0.0.1:8765','tests/Support/mcp-http-router.php'], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
results = []
try:
    for _ in range(50):
        if server.poll() is not None:
            raise RuntimeError('Fixture HTTP server could not start.')
        try:
            with socket.create_connection(('127.0.0.1',8765), timeout=0.2): break
        except OSError: time.sleep(0.1)
    requests = [('tools/list',None,{})] + [('tools/call',name,inputs) for name,inputs in [
        ('get_site_context',{}),('list_pages',{}),('get_page',{'page_id':fixture['page_id']}),
        ('list_block_types',{}),('get_block_schema',{'type':'hero'}),('get_block_capabilities',{'type':'feature_grid'}),
        ('search_media',{}),('list_block_templates',{'type':'hero'}),('list_templates',{}),('list_recipes',{}),
        ('list_action_targets',{}),('list_internal_link_targets',{}),('get_media',{'media_id':fixture['media_id']}),('get_media',{'media_id':999}),
    ]]
    for method, name, inputs in requests:
        command = ['node',args.inspector_cli,'node',str(root/'tests/Support/mcp-inspector-http-bridge.mjs'),'--method',method]
        if name: command += ['--tool-name',name]
        for key,value in inputs.items(): command += ['--tool-arg',f'{key}={value}']
        run = subprocess.run(command, env=environment, capture_output=True, text=True, encoding='utf-8', timeout=60)
        # Do not echo CLI stderr/commands, which may contain third-party diagnostics.
        if run.returncode:
            safe_error = run.stderr.replace(fixture['secret'], '[REDACTED]')[:1500]
            raise RuntimeError(f'Inspector failed: {name or method}; {safe_error}')
        data = json.loads(run.stdout)
        if method == 'tools/list':
            assert len(data['tools']) == 13
        elif name == 'get_media' and inputs.get('media_id') == 999:
            assert data['isError'] and data['structuredContent']['error']['code']=='not_found'
        else:
            assert not data.get('isError'), f'{name}: tool returned error'
            assert data['structuredContent']['schema_version']==1
        results.append({'method':method,'tool':name,'verified':True})
        print('Verified:',name or method,flush=True)
    after = php('snapshot')
    assert after == fixture['snapshot'], 'CMS database changed during MCP reads.'
    php('catalog')
    summary = {'client':'MCP Inspector CLI 0.15.0 via test-only bearer HTTP bridge','http_endpoint':'http://127.0.0.1:8765/mcp/page-builder',
               'environment':'testing','database':'dedicated mcp_client_testing.sqlite','real_site_connected':False,
               'handshake_verified':True,'checks':results,'cms_before_after_equal':True}
    (sandbox/'mcp-client-verification.json').write_text(json.dumps(summary,indent=2),encoding='utf-8')
    print('Verified: CMS before/after snapshot unchanged.',flush=True)
finally:
    server.terminate()
    server.wait(timeout=10)
    environment.pop('KING_MCP_TOKEN',None)
