"""Read-only page/header diagnostics; does not purge caches or authenticate."""
import concurrent.futures
import hashlib
import json
import re
import time
import urllib.request
import urllib.error
from pathlib import Path

root = Path(__file__).parent
stamp = str(int(time.time()))
cases = [
    ('normal','https://khanelsf.ir/services',{}),
    ('fresh','https://khanelsf.ir/services?king_diagnostic='+stamp,{'Cache-Control':'no-cache, no-store','Pragma':'no-cache'}),
    ('www','https://www.khanelsf.ir/services?king_diagnostic='+stamp,{'Cache-Control':'no-cache'}),
    ('preview','https://khanelsf.ir/admin/preview/templates/13',{'Accept':'text/html','Cache-Control':'no-cache'}),
]
def get(case):
    name,url,headers = case
    try:
        req=urllib.request.Request(url,headers={'User-Agent':'KingCMS-ReadOnly-Diagnostics/1.0',**headers})
        try:
            r=urllib.request.urlopen(req,timeout=25)
        except urllib.error.HTTPError as e:
            r=e
        body=r.read()
        html=body.decode('utf-8',errors='replace')
        (root/(name+'.html')).write_bytes(body)
        return {'case':name,'requested_url':url,'final_url':r.url,'status':r.code,
          'headers':{k:v for k,v in r.headers.items() if k.lower() not in ['set-cookie']},
          'bytes':len(body),'sha256':hashlib.sha256(body).hexdigest(),
          'presets':re.findall(r'data-(?:feature-design|design)-preset=["\']([^"\']+)',html),
          'old_hero_markup':'hero-template-3--right' in html,
          'csrf_meta':re.findall(r'<meta\s+name="csrf-token"\s+content="([^"]+)"',html),
          'has_interactive_steps':'data-interactive-steps' in html or 'block-interactive-steps' in html,
          'has_split_tabs':'interactive_split_tabs' in html,
          'template_markers':re.findall(r'data-(?:template|block)-(?:id|type)=["\']([^"\']+)',html)[:35],
          'h1':re.findall(r'<h1\b[^>]*>(.*?)</h1>',html,re.S)}
    except Exception as e:
        return {'case':name,'url':url,'error':str(e)}
with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:
    results=list(pool.map(get,cases))
(root/'public-http.json').write_text(json.dumps(results,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(results,ensure_ascii=False))
