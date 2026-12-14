"""Export committed runtime differences from the original confirmed C2 deployment.

This is packaging, not a test/build/audit/deployment command. It never includes Git
history, SQL, environment files, vendor, media, node_modules or generated assets.
"""
from pathlib import Path
import argparse
import gzip
import hashlib
import io
import json
import subprocess
import tarfile

parser = argparse.ArgumentParser()
parser.add_argument('--baseline-manifest', required=True)
parser.add_argument('--output', required=True)
args = parser.parse_args()
root = Path(__file__).resolve().parents[2]

def git(*arguments):
    return subprocess.check_output(['git', '-C', str(root), *arguments])

base = 'feba7df2949d995c2fac59cdee2e71c710f54c50'
target = git('rev-parse', 'HEAD').decode().strip()
branch = git('branch', '--show-current').decode().strip()
if branch != 'upgrade/laravel13-c2':
    raise SystemExit('Package must be exported from upgrade/laravel13-c2.')
subprocess.run(['git', '-C', str(root), 'merge-base', '--is-ancestor', base, target], check=True)
baseline_bytes = Path(args.baseline_manifest).read_bytes()
baseline = json.loads(baseline_bytes)
if baseline['source_commit'] != base:
    raise SystemExit('Baseline manifest is not the user-confirmed deployed C2 artifact.')
before = {item['path']: item for item in baseline['files']}
changes = git('diff', '--name-status', '--no-renames', base, target).decode().splitlines()
entries = {}
files = []
runtime_roots = ('app/', 'config/', 'resources/views/', 'database/migrations/')
for line in changes:
    status, name = line.split('\t', 1)
    if not name.startswith(runtime_roots):
        continue
    if status not in ('A', 'M') or '..' in name:
        raise SystemExit('Unsupported runtime change; no overlay package created: '+name)
    content = git('show', target+':'+name)
    entries['payload/'+name] = content
    files.append({'path': name, 'before_sha256': before.get(name, {}).get('sha256'),
        'sha256': hashlib.sha256(content).hexdigest(), 'bytes': len(content)})
anchors = []
for name in ['composer.json', 'composer.lock', 'package.json', 'package-lock.json',
    'app/Models/Revision.php', 'app/Services/ModuleService.php', 'app/Models/KingMcpToken.php',
    'app/Mcp/Security/McpAccessPolicy.php', 'app/Mcp/Security/McpSecurityAudit.php',
    'app/Console/Commands/ManageKingMcpToken.php',
    'database/migrations/2026_12_12_000001_add_remote_identity_to_king_mcp_tokens.php']:
    if git('show', base+':'+name) != git('show', target+':'+name):
        raise SystemExit('Existing upgrade/Remote foundation changed unexpectedly: '+name)
    anchors.append({'path': name, 'sha256': before[name]['sha256']})
manifest = {'schema_version': 1, 'branch': branch, 'base_commit': base, 'target_commit': target,
    'baseline_confirmation': 'User confirmed king-c2-feba7df2949d-no-dev.zip as the original pre-OAuth Production base; this exporter retains that historical overlay base.',
    'baseline_manifest_sha256': hashlib.sha256(baseline_bytes).hexdigest(),
    'dependency_changes': False, 'frontend_build_required': False, 'tests_executed_for_this_transfer': False,
    'migration': 'database/migrations/2026_12_14_000001_create_king_ai_oauth_tables.php',
    'files': files, 'anchors': anchors}
entries['manifest.json'] = (json.dumps(manifest, ensure_ascii=False, indent=2)+'\n').encode()
ops_paths = git('ls-tree', '-r', '--name-only', target, 'scripts/deploy/ai-oauth').decode().splitlines()
for name in ops_paths:
    entries['ops/'+Path(name).name] = git('show', target+':'+name)
entries['DEPLOY-FA.md'] = git('show', target+':docs/mcp/25-AI-OAUTH-PRODUCTION-UPDATE.md')
entries['SHA256SUMS'] = ''.join(hashlib.sha256(content).hexdigest()+'  '+name+'\n'
    for name, content in sorted(entries.items())).encode()
stamp = int(git('show', '-s', '--format=%ct', target).decode().strip())
output = Path(args.output).resolve()
output.mkdir(parents=True, exist_ok=True)
archive = output/f'king-ai-oauth-{target[:12]}.tar.gz'
if archive.exists():
    raise SystemExit('Package already exists; choose an unused output directory.')
with archive.open('wb') as stream, gzip.GzipFile(fileobj=stream, mode='wb', mtime=0) as compressed, tarfile.open(fileobj=compressed, mode='w') as bundle:
    for name, content in sorted(entries.items()):
        record = tarfile.TarInfo(name)
        record.size = len(content)
        record.mtime = stamp
        record.mode = 0o755 if name.endswith('.sh') else 0o644
        record.uid = record.gid = 0
        bundle.addfile(record, io.BytesIO(content))
digest = hashlib.sha256(archive.read_bytes()).hexdigest()
(output/(archive.name+'.sha256')).write_text(digest+'  '+archive.name+'\n', encoding='ascii')
(output/'DEPLOY-FA.md').write_bytes(entries['DEPLOY-FA.md'])
(output/'manifest.json').write_bytes(entries['manifest.json'])
print(json.dumps({'archive': str(archive), 'bytes': archive.stat().st_size, 'sha256': digest,
    'runtime_files': len(files), 'base_commit': base, 'target_commit': target}, indent=2))
