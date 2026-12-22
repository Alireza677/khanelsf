"""Loopback-only QA server. Serves rendered Blade fixtures; never loads a real DB."""
from http.server import ThreadingHTTPServer, BaseHTTPRequestHandler
from pathlib import Path
from urllib.parse import urlparse, parse_qs, unquote
import subprocess, mimetypes, json

root = Path(__file__).resolve().parents[3]
class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        parsed=urlparse(self.path)
        path=unquote(parsed.path)
        if path == '/admin/preview/editorial/1/articles':
            query=parse_qs(parsed.query)
            params={k: v if k.endswith('[]') else v[0] for k,v in query.items()}
            if 'ids[]' in params: params['ids'] = params.pop('ids[]')
            process=subprocess.run(['php',str(root/'tests/Fixtures/editorial/render.php'),'api','http://127.0.0.1:8786',json.dumps(params)],capture_output=True,timeout=20)
            data=process.stdout
            self.send_response(200 if process.returncode==0 else 500)
            self.send_header('Content-Type','application/json; charset=utf-8');self.end_headers();self.wfile.write(data)
            return
        if path.startswith('/build/') or path.startswith('/assets/'):
            file=root/'public'/path.lstrip('/')
        elif path.startswith('/shiften-v2/'):
            file=root/path.lstrip('/')
        elif path.startswith('/fixture-') and path.endswith('.html'):
            file=root/'output/editorial-industrial'/path.lstrip('/')
        else:
            self.send_error(404);return
        file=file.resolve()
        allowed=[(root/'public/build').resolve(),(root/'public/assets').resolve(),(root/'shiften-v2').resolve(),(root/'output/editorial-industrial').resolve()]
        if not any(file.is_relative_to(base) for base in allowed) or not file.is_file(): self.send_error(404);return
        self.send_response(200);self.send_header('Content-Type',mimetypes.guess_type(file)[0] or 'application/octet-stream');self.end_headers();self.wfile.write(file.read_bytes())
    def log_message(self,*args): pass

if __name__=='__main__':
    print('Database-free Blade QA: http://127.0.0.1:8786/fixture-24.html',flush=True)
    ThreadingHTTPServer(('127.0.0.1',8786),Handler).serve_forever()
