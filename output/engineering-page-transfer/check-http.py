"""Read-only HTTP checks; no authentication, form submission, or browser emulation."""
import concurrent.futures
import hashlib
import json
import re
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

root = Path(__file__).parent
media = json.loads((root / 'production-media.json').read_text(encoding='utf-8'))
targets = json.loads((root / 'production-action-targets.json').read_text(encoding='utf-8'))
form = next(f for f in targets['forms']['data']['targets']['items'] if f['subtitle'] == 'frm-drkhoast-mshaorh')

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

opener = urllib.request.build_opener(NoRedirect())
def get(url):
    try:
        request = urllib.request.Request(url, headers={'User-Agent': 'KingCMS-Draft-Transfer-Verification/1.0'})
        try:
            response = opener.open(request, timeout=25)
        except urllib.error.HTTPError as error:
            response = error
        data = response.read()
        result = {'url':url,'status':response.code,'content_type':response.headers.get('Content-Type'), 'bytes':len(data),'sha256':hashlib.sha256(data).hexdigest()}
        if response.headers.get('Location'):
            result['redirect_to'] = urllib.parse.urljoin(url, response.headers['Location'])
        return result, data
    except Exception as error:
        return {'url':url,'error':str(error)}, b''

form_page_url = form['url'].removesuffix('/context')
urls = ['https://khanelsf.ir/services','https://khanelsf.ir/admin/preview/templates/13','https://khanelsf.ir/about',form_page_url] + [m['url'] for m in media]
with concurrent.futures.ThreadPoolExecutor(max_workers=7) as pool:
    fetched = list(pool.map(get, urls))
results = [result for result, data in fetched]
services = fetched[0][1].decode('utf-8', errors='replace')
stylesheets = re.findall(r'<link\b[^>]*href=["\']([^"\']+\.css(?:\?[^"\']*)?)["\']', services)
assets = []
for path in dict.fromkeys(stylesheets):
    url = urllib.parse.urljoin(urls[0], path)
    if urllib.parse.urlparse(url).netloc != 'khanelsf.ir': continue
    result, body = get(url)
    if result.get('status') == 200 and '/build/assets/app-' in url:
        local_manifest = json.loads((root.parents[1] / 'public/build/manifest.json').read_text(encoding='utf-8'))
        entry = local_manifest.get('resources/css/app.css') or {}
        local_file = root.parents[1] / 'public/build' / entry.get('file','missing')
        result['local_build_file'] = entry.get('file')
        result['matches_current_local_css_bytes'] = local_file.is_file() and local_file.read_bytes() == body
        result['contains_connected_grid_preset'] = b'connected_grid' in body
        result['contains_editorial_split_hero_preset'] = b'editorial_split_hero' in body
    assets.append(result)
out = {'checks':results,'stylesheets':assets,'browser_verification_completed':False,'browser_blocker':'CUA browser access host unavailable; no browser/session exposed','form_submitted':False,'form_check_scope':'GET public form page only. POST context/modal routes were not invoked. No modal-open or submission claim.'}
(root / 'http-verification.json').write_text(json.dumps(out,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(out,ensure_ascii=False))
