"""Package only this change, with source fingerprints; no secrets, input ZIP or demo UI."""
from pathlib import Path
import subprocess, hashlib, json, zipfile

root=Path(__file__).resolve().parents[2]
def git(*args):
    return subprocess.run(['git',*args],cwd=root,capture_output=True,check=True).stdout
changed=git('diff','--name-only','--diff-filter=AM').decode().splitlines()
allowed=('app/','resources/','database/migrations/','routes/','tests/','docs/shiften-','scripts/deploy/')
files={p for p in changed if p.startswith(allowed) or p in ['vite.config.js','public/build/manifest.json']}
for folder in ['app/CMS/Editorial','resources/views/editorial','resources/editorial','resources/fonts/editorial-industrial','tests/Fixtures/editorial','scripts/deploy/editorial']:
    files.update(p.relative_to(root).as_posix() for p in (root/folder).rglob('*') if p.is_file() and '__pycache__' not in p.parts)
files.update(['app/Console/Commands/InstallEditorialHomepage.php','app/Http/Controllers/EditorialArticlesController.php',
    'docs/shiften-editorial-v2.fa.md','docs/shiften-editorial-mcp-audit.fa.md',
    'database/migrations/2026_12_22_000001_add_sponsorship_to_posts.php','database/migrations/2026_12_22_000002_add_parent_to_blog_categories.php',
    'resources/css/editorial-industrial.css','resources/js/editorial-industrial.js','resources/js/editorial-calculators.mjs',
    'tests/Unit/EditorialIndustrialTest.php','tests/js/editorial-calculators.test.mjs'])
files.update(p.relative_to(root).as_posix() for p in (root/'public/build').rglob('*') if p.is_file())
out=root/'output/editorial-industrial';out.mkdir(parents=True,exist_ok=True)
manifest={'base_commit':git('rev-parse','HEAD').decode().strip(),'expected_origin':'https://shiften.ir','files':{}}
archive=out/'shiften-editorial-v2-release.zip'
with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED) as z:
    def write(name,data):
        info=zipfile.ZipInfo(name)
        info.create_system=3
        info.external_attr=0o100644 << 16
        info.compress_type=zipfile.ZIP_DEFLATED
        z.writestr(info,data)
    for name in sorted(files):
        path=root/name
        if not path.is_file():continue
        data=path.read_bytes()
        previous=subprocess.run(['git','show','HEAD:'+name],cwd=root,capture_output=True)
        manifest['files'][name]={'sha256':hashlib.sha256(data).hexdigest(),'base_sha256':hashlib.sha256(previous.stdout).hexdigest() if previous.returncode==0 else None}
        write('payload/'+name,data)
    write('manifest.json',json.dumps(manifest,indent=2))
    for script in ['verify-source.php','backup-before-deploy.php']:
        write('ops/'+script,(root/'scripts/deploy/editorial'/script).read_bytes())
checksum=hashlib.sha256(archive.read_bytes()).hexdigest()
(out/'shiften-editorial-v2-release.zip.sha256').write_bytes((checksum+'  '+archive.name+'\n').encode('ascii'))
(out/'release-manifest.json').write_text(json.dumps(manifest,indent=2))
print(json.dumps({'archive':str(archive),'files':len(manifest['files']),'sha256':checksum}))
