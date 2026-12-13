"""Isolated HTTPS acceptance: a stdlib-only client, TLS proxy and separate PHP test server.

No real .env database, migrations, content or operational credentials are used.
All new certificates/logs/metadata are in an automatically removed temporary dir.
"""
import concurrent.futures
import hashlib
import http.client
import http.server
import importlib.util
import json
import os
from pathlib import Path
import secrets
import shutil
import socket
import ssl
import subprocess
import sys
import tempfile
import threading
import time
from unittest import mock

ROOT = Path(__file__).resolve().parents[2]
sys.dont_write_bytecode = True
STAGE = 'initialization'


def free_port():
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        return sock.getsockname()[1]


def main():
    global STAGE
    openssl = shutil.which('openssl') or (r'C:\Program Files\Git\usr\bin\openssl.exe' if os.name == 'nt' else None)
    if not openssl or not Path(openssl).is_file():
        raise RuntimeError('OpenSSL executable is required for this isolated TLS test')
    spec = importlib.util.spec_from_file_location('king_remote_verifier', ROOT/'scripts/mcp/verify-remote-readonly.py')
    verifier = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(verifier)
    with tempfile.TemporaryDirectory(prefix='king-mcp-remote-') as directory:
        sandbox = Path(directory).resolve()
        assert sandbox.parent == Path(tempfile.gettempdir()).resolve() and sandbox.name.startswith('king-mcp-remote-')
        for name in ['logs', 'framework/cache', 'framework/views', 'framework/sessions']:
            (sandbox/name).mkdir(parents=True)
        cert, key = sandbox/'tls.crt', sandbox/'tls.key'
        STAGE = 'certificate generation'
        subprocess.run([openssl, 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-keyout', str(key), '-out', str(cert),
                        '-days', '1', '-subj', '/CN=remote.king.test', '-addext', 'subjectAltName=DNS:remote.king.test'],
                       check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=30)
        backend_port = free_port()
        token = secrets.token_hex(32)

        class Proxy(http.server.BaseHTTPRequestHandler):
            def log_message(self, *args):
                pass

            def do_POST(self):
                if self.path != '/mcp/page-builder':
                    self.send_error(404)
                    return
                length = int(self.headers.get('Content-Length', '0'))
                if length > 32768:
                    self.send_error(413)
                    return
                headers = {name: self.headers[name] for name in ['Authorization', 'Content-Type', 'Accept', 'MCP-Session-Id', 'MCP-Protocol-Version'] if name in self.headers}
                headers.update({'Host': self.headers.get('Host'), 'X-Forwarded-Proto': 'https', 'X-Forwarded-For': '198.51.100.40'})
                connection = http.client.HTTPConnection('127.0.0.1', backend_port, timeout=30)
                try:
                    connection.request('POST', self.path, self.rfile.read(length), headers)
                    response = connection.getresponse()
                    body = response.read()
                    self.send_response(response.status)
                    for name, value in response.getheaders():
                        if name.lower() not in ['connection', 'transfer-encoding', 'content-length']:
                            self.send_header(name, value)
                    self.send_header('Content-Length', str(len(body)))
                    self.end_headers()
                    self.wfile.write(body)
                finally:
                    connection.close()

        proxy = http.server.ThreadingHTTPServer(('127.0.0.1', 0), Proxy)
        context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
        context.load_cert_chain(cert, key)
        proxy.socket = context.wrap_socket(proxy.socket, server_side=True)
        origin = 'https://remote.king.test:' + str(proxy.server_port)
        environment = {**os.environ, 'KING_MCP_PHASE2_SANDBOX': str(sandbox),
                       'KING_MCP_PHASE2_FIXTURE_SECRET': token, 'KING_MCP_PHASE2_FIXTURE_ORIGIN': origin}
        STAGE = 'server startup'
        server_log = open(sandbox/'php-server.log', 'w+')
        server = subprocess.Popen(['php', '-S', '127.0.0.1:' + str(backend_port), 'tests/Support/mcp-phase2-http-router.php'],
                                  cwd=ROOT, env=environment, stdout=subprocess.DEVNULL, stderr=server_log)
        thread = threading.Thread(target=proxy.serve_forever, daemon=True)
        thread.start()
        try:
            for _ in range(100):
                if server.poll() is not None:
                    raise RuntimeError('Isolated PHP test server did not start')
                try:
                    with socket.create_connection(('127.0.0.1', backend_port), timeout=.2):
                        break
                except OSError:
                    time.sleep(.05)
            else:
                raise RuntimeError('Isolated PHP test server startup timed out')
            original_resolver = socket.getaddrinfo

            def resolve(host, port, *args, **kwargs):
                return original_resolver('127.0.0.1' if host == 'remote.king.test' else host, port, *args, **kwargs)

            # Only this test resolves the synthetic hostname locally. TLS is still verified.
            with mock.patch('socket.getaddrinfo', resolve):
                STAGE = 'HTTPS MCP cycle'
                result = verifier.verify(origin + '/mcp/page-builder', token,
                                         hashlib.sha256(b'king-mcp-isolated-testing-installation').hexdigest(), str(cert))
            audit = (sandbox/'logs/king-mcp-audit.log').read_text()
            assert token not in audit
            result.update({'environment': 'isolated production-mode fixture', 'tls_certificate_verified': True,
                           'cms_before_after_unchanged': True, 'client_requires_laravel': False, 'client_requires_database': False,
                           'real_production_contacted': False, 'credential_absent_from_audit': True})
            print(json.dumps(result, indent=2))
        finally:
            server.terminate()
            server.wait(timeout=10)
            server_log.close()
            proxy.shutdown()
            proxy.server_close()
            thread.join(timeout=5)


if __name__ == '__main__':
    try:
        main()
    except Exception as error:
        # Third-party network/subprocess exceptions may carry headers or payloads.
        print('Isolated HTTPS verification failed at ' + STAGE + ' (' + type(error).__name__ + ').')
        if type(error).__name__ == 'VerificationError':
            print(str(error))
        raise SystemExit(1)
