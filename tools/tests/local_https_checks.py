"""Exercise real PHP sessions/CSRF over local TLS against a synthetic MariaDB schema.

The ephemeral TLS proxy never follows redirects. PHP URL streams and native mail
are disabled, and mail uses private capture. SQL targets only the synthetic DB.
No certificate is installed in the OS trust store. No production URL is opened.
"""

import argparse
import http.client
from http.cookies import SimpleCookie
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
import json
from pathlib import Path
import re
import secrets
import socket
import ssl
import subprocess
import tempfile
import threading
import time
from urllib.parse import urlencode

ROOT = Path(__file__).resolve().parents[2]

ROUTER = r'''<?php
if (hash_equals(getenv('LIC_LOCAL_PROXY_TOKEN'), $_SERVER['HTTP_X_LIC_LOCAL_PROXY'] ?? '')) {
    $_SERVER['HTTPS'] = 'on'; // Trusted ephemeral TLS proxy only; application guard is unchanged.
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/_fixture/error') {
    require '/workspace/scripts/session/index.php';
    require '/workspace/scripts/verif/index.php';
    throw new RuntimeException('NEVER_LOG_THIS_PRIVATE_MESSAGE');
}
if (preg_match('~^/(config|src|templates|vendor)(/|$)~', $path)) { http_response_code(404); exit(); }
return false;
'''

SQL = r'''<?php
require '/workspace/vendor/autoload.php';
$db = \App\Support\PrivateConfiguration::load('/fixture/application.json','/workspace')->database();
if ($db['host'] !== 'db' || !str_starts_with($db['name'],'lic_security_')) { exit(2); }
$pdo = new PDO('mysql:host=db;dbname=' . $db['name'] . ';charset=utf8mb4',$db['user'],$db['password'],
    array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
$query = json_decode(file_get_contents('/fixture/query.json'),true);
if ($query[0] === 'fixture:legacy-password') {
    $query=array('UPDATE lic_compte SET motdepasse=? WHERE id=7',
        array(password_hash(htmlentities('old<&"'),PASSWORD_BCRYPT,array('cost'=>4))));
}
if ($query[0] === 'fixture:verify-legacy-migration') {
    echo json_encode(password_verify('old<&"',$pdo->query('SELECT motdepasse FROM lic_compte WHERE id=7')->fetchColumn()));
    exit();
}
$statement=$pdo->prepare($query[0]);$statement->execute($query[1] ?? array());
echo json_encode($statement->columnCount() ? $statement->fetchAll(PDO::FETCH_ASSOC) : $pdo->lastInsertId());
'''


def run(args):
    assert re.fullmatch(r'lic_security_[a-f0-9]{12}', args.database), 'Only generated synthetic schemas allowed'
    docker=args.docker
    application_root=args.application_root.resolve(strict=True) if args.application_root else ROOT
    assert (application_root/'vendor/autoload.php').is_file(), 'Application autoload missing'
    network=subprocess.run([docker,'network','inspect','lic-security-tests'],capture_output=True,text=True,check=True)
    assert json.loads(network.stdout)[0]['Internal']
    configuration=json.loads((args.database_directory/'application.local.json').read_text(encoding='utf-8'))
    configuration['database'].update(host='db',port=3306,name=args.database)
    container='lic-tls-fixture-'+secrets.token_hex(6)
    token=secrets.token_hex(32)
    server=None
    started=False
    restore_account=False
    with tempfile.TemporaryDirectory(prefix='lic-tls-') as temporary:
        fixture=Path(temporary)
        (fixture/'mail').mkdir()
        (fixture/'logs').mkdir()
        configuration['mail']={'transport':'capture','capture_directory':'/fixture/mail'}
        configuration['observability']={'log_directory':'/fixture/logs'}
        (fixture/'application.json').write_text(json.dumps(configuration),encoding='utf-8')
        (fixture/'router.php').write_text(ROUTER,encoding='utf-8')
        (fixture/'query.php').write_text(SQL,encoding='utf-8')
        cert=subprocess.run([docker,'run','--rm','--network','none','--mount',
            f'type=bind,source={fixture},target=/fixture',args.php_image,'openssl','req','-x509',
            '-newkey','rsa:2048','-nodes','-keyout','/fixture/localhost.key','-out','/fixture/localhost.crt',
            '-days','1','-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost,IP:127.0.0.1'],
            capture_output=True,timeout=30)
        assert cert.returncode==0,'Local TLS certificate creation failed'
        with socket.socket() as bound:
            bound.bind(('127.0.0.1',0)); backend=bound.getsockname()[1]
        try:
            response=subprocess.run([docker,'run','-d','--name',container,'--network','lic-security-tests',
                '--mount',f'type=bind,source={application_root},target=/workspace,readonly',
                '--mount',f'type=bind,source={fixture},target=/fixture',
                '--publish',f'127.0.0.1:{backend}:8000','--env','LIC_CONFIG_FILE=/fixture/application.json',
                '--env','LIC_LOCAL_PROXY_TOKEN='+token,args.php_image,'php','-d','allow_url_fopen=0',
                '-d','sendmail_path=/bin/false','-S','0.0.0.0:8000','-t','/workspace','/fixture/router.php'],
                capture_output=True,timeout=30)
            assert response.returncode==0,'Local PHP container did not start'
            started=True
            # Docker Desktop does not expose published ports on an internal-only network.
            # Keep the private DB network, and attach the existing local bridge for loopback ingress.
            subprocess.run([docker,'network','connect','matth1371558-db-test_default',container],
                           capture_output=True,check=True,timeout=15)
            for _ in range(100):
                try:
                    with socket.create_connection(('127.0.0.1',backend),timeout=.2): break
                except OSError: time.sleep(.05)
            else:
                raise AssertionError('Published loopback PHP port unavailable')

            class Proxy(BaseHTTPRequestHandler):
                def log_message(self,*unused): pass
                def forward(self):
                    body=self.rfile.read(int(self.headers.get('Content-Length','0')))
                    headers={k:v for k,v in self.headers.items() if k.lower() not in ('host','connection','x-lic-local-proxy')}
                    headers['X-LIC-Local-Proxy']=token
                    connection=http.client.HTTPConnection('127.0.0.1',backend,timeout=10)
                    try:
                        connection.request(self.command,self.path,body,headers)
                        result=connection.getresponse(); payload=result.read()
                        self.send_response(result.status)
                        for key,value in result.getheaders():
                            if key.lower() not in ('content-length','connection','transfer-encoding'):
                                self.send_header(key,value)
                        self.send_header('Content-Length',str(len(payload)));self.end_headers();self.wfile.write(payload)
                    finally: connection.close()
                do_GET=forward
                do_POST=forward

            server=ThreadingHTTPServer(('127.0.0.1',0),Proxy)
            context=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
            context.load_cert_chain(str(fixture/'localhost.crt'),str(fixture/'localhost.key'))
            server.socket=context.wrap_socket(server.socket,server_side=True)
            thread=threading.Thread(target=server.serve_forever,daemon=True);thread.start()
            client_context=ssl.create_default_context(cafile=str(fixture/'localhost.crt'))
            cookies=SimpleCookie()

            def request(path,post=None,headers=None):
                connection=http.client.HTTPSConnection('127.0.0.1',server.server_port,context=client_context,timeout=15)
                supplied={'Cookie':'; '.join(k+'='+v.value for k,v in cookies.items()),**(headers or {})}
                body=None if post is None else urlencode(post)
                if post is not None: supplied['Content-Type']='application/x-www-form-urlencoded'
                connection.request('GET' if post is None else 'POST',path,body,supplied)
                response=connection.getresponse(); html=response.read().decode('utf-8')
                response_headers=response.getheaders();status=response.status;connection.close()
                for key,value in response_headers:
                    if key.lower()=='set-cookie': cookies.load(value)
                return status,dict(response_headers),html

            def csrf(html):
                return re.search(r'name="csrf-token" content="([a-f0-9]{64})"',html)[1]

            def query(sql,parameters=None):
                (fixture/'query.json').write_text(json.dumps([sql,parameters or []]),encoding='utf-8')
                response=subprocess.run([docker,'exec',container,'php','/fixture/query.php'],capture_output=True,timeout=15)
                assert response.returncode==0,'Synthetic SQL fixture failed'
                return json.loads(response.stdout)

            # Direct HTTP retains the application HTTPS redirect; no redirect is followed.
            plain=http.client.HTTPConnection('127.0.0.1',backend,timeout=10)
            plain.request('GET','/pages/connexion/');response=plain.getresponse();response.read()
            assert response.status==307;plain.close()
            status,headers,html=request('/pages/connexion/')
            assert status==200
            cookie=headers.get('Set-Cookie','').lower()
            assert all(value in cookie for value in ('secure','httponly','samesite=strict'))
            previous=cookies['PHPSESSID'].value
            status,headers,_=request('/pages/connexion/',{'Mail':'user5@example.invalid','MDP':'fixture-password',
                                                        '_csrf_token':csrf(html)})
            assert status==302 and headers['Location'].endswith('/pages/listes/')
            assert cookies['PHPSESSID'].value!=previous
            status,_,html=request('/pages/listes/')
            assert status==200 and 'List10' in html
            current_csrf=csrf(html)
            status,headers,body=request('/_fixture/error')
            assert status==503 and 'NEVER_LOG_THIS_PRIVATE_MESSAGE' not in body
            error_id=headers.get('X-Error-Id','')
            assert re.fullmatch(r'[a-f0-9]{32}',error_id)
            diagnostics=(fixture/'logs/events.jsonl').read_text(encoding='utf-8')
            assert error_id in diagnostics and 'NEVER_LOG_THIS_PRIVATE_MESSAGE' not in diagnostics
            assert current_csrf not in diagnostics and cookies['PHPSESSID'].value not in diagnostics
            assert request('/pages/compte/',{'Mail':'ignored@example.invalid'})[0]==403
            notification=int(query('INSERT INTO lic_notif (id_compte,titre,message) VALUES (5,?,?)',
                                   ['Fictional','Fixture only']))
            assert request('/scripts/mark-notif-read/',{'notif_id':notification})[0]==403
            status,_,body=request('/scripts/mark-notif-read/',{'notif_id':notification},
                                  {'X-CSRF-Token':current_csrf})
            assert status==200 and json.loads(body)['success']
            assert request('/scripts/deconnexion/')[0]==405
            assert request('/scripts/deconnexion/',{})[0]==403
            status,headers,_=request('/scripts/deconnexion/',{'_csrf_token':current_csrf})
            assert status==303 and 'max-age=0' in headers.get('Set-Cookie','').lower()
            assert request('/scripts/deconnexion/',{'_csrf_token':current_csrf})[0]==403
            query('fixture:legacy-password')
            cookies.clear();status,_,html=request('/pages/connexion/')
            status,headers,_=request('/pages/connexion/',{'Mail':'user7@example.invalid','MDP':'old<&"',
                                                        '_csrf_token':csrf(html)})
            assert status==302 and headers['Location'].endswith('/pages/listes/')
            assert query('fixture:verify-legacy-migration') is True
            # Revocation and deleted accounts must be reloaded from MariaDB on each request.
            query("UPDATE lic_compte SET fonction='admin',deleted_to=NULL WHERE id=2")
            cookies.clear();status,_,html=request('/pages/connexion/')
            request('/pages/connexion/',{'Mail':'user2@example.invalid','MDP':'fixture-password','_csrf_token':csrf(html)})
            assert request('/pages/admin/')[0]==200
            query('INSERT INTO lic_idee (id_liste,nom,buy_from) VALUES (10,?,5)',['Secret surprise fixture'])
            for route in ('/pages/idees/?liste='+('a'*32),'/pages/print-liste/?liste='+('a'*32)):
                status,_,body=request(route)
                assert status==200
                row=next(r for r in re.findall(r'<tr\b[^>]*>.*?</tr>',body,re.S) if 'Secret surprise fixture' in r)
                assert 'User5' not in row and 'Réservé par' not in row and 'idea-row-reserved' not in row
            restore_account=True
            query("UPDATE lic_compte SET fonction='client' WHERE id=2")
            status,headers,_=request('/pages/admin/')
            assert status==302 and headers.get('Location','').endswith('/pages/listes/')
            query('UPDATE lic_compte SET deleted_to=UTC_TIMESTAMP() WHERE id=2')
            status,headers,_=request('/pages/listes/')
            assert status==302 and headers['Location'].endswith('/pages/connexion/')
            query("UPDATE lic_compte SET fonction='admin',deleted_to=NULL WHERE id=2")
            restore_account=False
            print('OK: real local TLS, PHP 8.2.35/MariaDB, secure cookies, session regeneration, '
                  'CSRF forms/AJAX, logout/replay, legacy login, owner privacy, role revocation and deleted account')
        finally:
            if restore_account:
                query("UPDATE lic_compte SET fonction='admin',deleted_to=NULL WHERE id=2")
            if server: server.shutdown();server.server_close()
            if started:
                subprocess.run([docker,'stop',container],capture_output=True,timeout=30)
                subprocess.run([docker,'rm',container],capture_output=True,timeout=15)


if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--docker',required=True)
    parser.add_argument('--database-directory',type=Path,required=True)
    parser.add_argument('--database',required=True)
    parser.add_argument('--php-image',default='lic-php-test:8.2.35')
    parser.add_argument('--application-root',type=Path,help='Optional fresh release artifact to exercise')
    run(parser.parse_args())
