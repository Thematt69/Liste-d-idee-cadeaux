"""Opt-in MariaDB tests in a newly created, synthetic database only.

Requires the approved local Docker project. Never imports production rows,
reuses an existing test schema, drops databases or prints connection secrets.
The dedicated database is retained for inspection after the run.
"""

import argparse
import hashlib
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess
import tempfile
import time

ROOT = Path(__file__).resolve().parents[2]

CONTROL = r'''<?php
require $argv[1] . '/vendor/autoload.php';
$config = \App\Support\PrivateConfiguration::load(getenv('LIC_CONFIG_FILE'), $argv[1])->database();
if (!in_array(array($config['host'], $config['port']), array(array('127.0.0.1', 3307), array('db', 3306)), true)
    || !str_starts_with($config['name'], 'lic_security_')) { exit(2); }
$pdo = new PDO('mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';dbname=' . $config['name'] . ';charset=utf8mb4',
    $config['user'], $config['password'], array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci'));
$queries = json_decode(file_get_contents($argv[2]), true);
$results = array();
foreach ($queries as $index => $query) {
    try {
    $statement = $pdo->prepare($query[0]); $statement->execute($query[1] ?? array());
    $results[] = $statement->columnCount() ? $statement->fetchAll(PDO::FETCH_ASSOC) : $statement->rowCount();
    $statement->closeCursor();
    } catch (PDOException $error) {
        echo json_encode(array('query_index' => $index, 'sqlstate' => $error->getCode(),
            'driver_code' => $error->errorInfo[1] ?? null));
        exit(3);
    }
}
echo json_encode($results);
'''

WORKER = r'''<?php
$root = $argv[1]; $fixture = json_decode(file_get_contents($argv[2]), true);
$_SERVER['HTTPS'] = 'on'; // CLI fixture only; not evidence of real TLS/cookies.
$_SERVER['REQUEST_METHOD'] = 'POST'; $_SERVER['DOCUMENT_ROOT'] = $root;
$_SERVER['PHP_SELF'] = '/pages/' . $fixture['page'] . '/index.php';
require $root . '/scripts/session/index.php';
$_SESSION = array('csrf_token' => str_repeat('f', 64));
if ($fixture['user'] !== null) { $_SESSION['id_compte'] = $fixture['user']; }
$_POST = $fixture['post']; $_POST['_csrf_token'] = str_repeat('f', 64);
$_GET = $fixture['get'] ?? array();
$failure = null;
register_shutdown_function(function () use ($fixture, &$failure) {
    global $info, $alert;
    file_put_contents($fixture['result'], json_encode(array('failure' => $failure,
        'status' => http_response_code() ?: 200, 'info' => $info ?? false, 'alert' => $alert ?? false)));
});
ob_start();
chdir($root . '/pages/' . $fixture['page']);
while (microtime(true) < ($fixture['start'] ?? 0)) { usleep(1000); }
try {
    if (!empty($fixture['captcha_fixture'])) {
        // Replace only the external CAPTCHA transport, never application guards or SQL.
        $source = file_get_contents('index.php');
        $expression = '@file_get_contents($url, false, stream_context_create($options))';
        if (substr_count($source, $expression) !== 1) { throw new LogicException('CAPTCHA boundary changed'); }
        $source = str_replace($expression, "'{\"success\":true}'", $source);
        file_put_contents($fixture['controller'], $source);
        require $fixture['controller'];
    } else { require 'index.php'; }
} catch (Throwable $error) { $failure = get_class($error); }
ob_end_clean();
'''


def run(args):
    docker = args.docker or shutil.which('docker')
    assert docker, 'Docker CLI missing; pass --docker with its installed path'
    base = args.database_directory.resolve(strict=True)
    source = (base / 'schema-only.sql').read_text(encoding='utf-8-sig')
    assert not re.search(r'(?im)^\s*(INSERT|REPLACE)\s+INTO', source), 'Schema must contain no data'
    result = subprocess.run([docker, 'compose', '--project-directory', str(base), 'config', '--format', 'json'],
                            capture_output=True, text=True, timeout=30)
    assert result.returncode == 0, 'Local Compose configuration unavailable'
    service = json.loads(result.stdout)['services']['db']
    assert service['image'] == 'mariadb:10.11.19'
    assert all(p.get('host_ip') == '127.0.0.1' and str(p.get('published')) == '3307' for p in service['ports'])
    container = service['container_name']
    env = service['environment']
    user = env['MARIADB_USER']
    assert re.fullmatch(r'[a-zA-Z0-9_]+', user)
    name = 'lic_security_' + secrets.token_hex(6)
    ddl = re.findall(r'(?ims)^\s*((?:CREATE TABLE|ALTER TABLE)\s+`.*?;)', source)
    assert len(ddl) >= 6, 'Incomplete schema'
    sql = f'CREATE DATABASE `{name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n'
    sql += f"GRANT ALL ON `{name}`.* TO '{user}'@'%';\nUSE `{name}`;\nSET FOREIGN_KEY_CHECKS=0;\n"
    sql += '\n'.join(ddl) + '\nSET FOREIGN_KEY_CHECKS=1;\n'
    sql += (ROOT / 'tools/migrations/001_password_reset_tokens.sql').read_text(encoding='utf-8')
    result = subprocess.run([docker, 'exec', '-i', container, 'sh', '-c',
        'export MYSQL_PWD="$MARIADB_ROOT_PASSWORD"; exec mariadb --user=root --batch --skip-column-names'],
        input=sql.encode('utf-8'), capture_output=True, timeout=30)
    assert result.returncode == 0, 'Synthetic schema initialization failed; no credentials printed'
    print('Dedicated synthetic database created: ' + name)
    with tempfile.TemporaryDirectory(prefix='lic-sql-') as temporary:
        directory = Path(temporary)
        capture = directory / 'mail'; capture.mkdir()
        diagnostics = directory / 'logs'; diagnostics.mkdir()
        config = {'database': {'host':'127.0.0.1','port':3307,'name':name,'user':user,
                              'password':env['MARIADB_PASSWORD']},
                  'recaptcha':{'site_key':'fictional','secret_key':'fictional'},
                  'mail':{'transport':'capture','capture_directory':str(capture)},
                  'observability':{'log_directory':str(diagnostics)}}
        if args.php_image:
            network = subprocess.run([docker,'network','inspect',args.network],capture_output=True,text=True,check=True)
            assert json.loads(network.stdout)[0]['Internal'], 'PHP runtime network must be internal'
            config['database'].update(host='db',port=3306)
            config['mail']['capture_directory']='/fixtures/mail'
            config['observability']['log_directory']='/fixtures/logs'
        config_file = directory / 'private.json'
        config_file.write_text(json.dumps(config), encoding='utf-8')
        environment = {**os.environ, 'LIC_CONFIG_FILE':str(config_file)}
        php = shutil.which('php')
        common = [php, '-d', 'auto_prepend_file=', '-d', 'auto_append_file=', '-d', 'allow_url_fopen=0']
        if args.php_image:
            common = [docker,'run','--rm','--network',args.network,
                '--mount',f'type=bind,source={ROOT},target=/workspace',
                '--mount',f'type=bind,source={directory},target=/fixtures',
                '--env','LIC_CONFIG_FILE=/fixtures/private.json','--workdir','/workspace',args.php_image,
                'php','-d','auto_prepend_file=','-d','auto_append_file=','-d','allow_url_fopen=0']

        def arguments(items):
            if not args.php_image:
                return items
            return [str(item).replace(str(ROOT),'/workspace').replace(str(directory),'/fixtures').replace('\\','/')
                    for item in items]
        (directory / 'control.php').write_text(CONTROL, encoding='utf-8')
        (directory / 'worker.php').write_text(WORKER, encoding='utf-8')
        session_dir = directory / 'sessions'; session_dir.mkdir()

        def query(*queries):
            (directory / 'query.json').write_text(json.dumps(queries), encoding='utf-8')
            response = subprocess.run(common + arguments([str(directory/'control.php'),str(ROOT),str(directory/'query.json')]),
                                      env=environment, capture_output=True, timeout=30)
            assert response.returncode == 0, 'Isolated SQL control failed: ' + response.stdout.decode('utf-8')
            return json.loads(response.stdout)

        def launch(page, post, user=1, get=None, start=0, captcha=False):
            identifier = secrets.token_hex(6)
            result_path = directory / (identifier + '.result.json')
            fixture = {'page':page,'post':post,'user':user,'get':get or {'liste':'a'*32},
                       'start':start,'result':str(result_path),'captcha_fixture':captcha,
                       'controller':str(directory/(identifier+'.controller.php'))}
            if args.php_image:
                for key in ('result','controller'):
                    fixture[key]=arguments([fixture[key]])[0]
            case_path = directory / (identifier+'.json'); case_path.write_text(json.dumps(fixture),encoding='utf-8')
            process = subprocess.Popen(common + arguments(['-d','session.save_path='+str(session_dir),
                str(directory/'worker.php'),str(ROOT),str(case_path)]), env=environment,
                stdout=subprocess.PIPE,stderr=subprocess.PIPE,
                creationflags=getattr(subprocess,'CREATE_NO_WINDOW',0))
            return process,result_path

        def finish(job, expected_failure=False):
            process,result_path=job
            process.communicate(timeout=30)
            assert process.returncode == 0 and result_path.exists(), 'Controller process failed'
            result=json.loads(result_path.read_text(encoding='utf-8'))
            assert bool(result['failure']) == expected_failure, 'Unexpected controller exception: '+str(result['failure'])
            return result

        def case(page, post, **options):
            return finish(launch(page,post,**options))

        settings=query(['SELECT VERSION() AS version, @@collation_connection AS collation_name'])[0][0]
        assert settings['version'].startswith('10.11.19-') and settings['collation_name']=='utf8mb4_unicode_ci'
        hashed=subprocess.run([php,'-r',"echo password_hash('fixture-password', PASSWORD_BCRYPT, ['cost'=>4]);"],
                              capture_output=True,text=True,check=True).stdout
        seed=[]
        for account in range(1,8):
            seed.append(['INSERT INTO lic_compte (id,prenom,nom,motdepasse,mail,fonction) VALUES (?,?,?,?,?,?)',
                [account,'User'+str(account),'Fictional',hashed,f'user{account}@example.invalid',
                 'admin' if account in (2,3,4) else 'client']])
        for identifier, visibility in [(10,'public'),(20,'public'),(30,'public'),(40,'prive')]:
            seed.append(['INSERT INTO lic_liste (id,nom,partage,lien_partage) VALUES (?,?,?,?)',
                         [identifier,'List'+str(identifier),visibility,chr(96+identifier//10)*32]])
        for identifier,account,lst,role in [(1,1,10,'proprietaire'),(2,2,10,'proprietaire'),
            (3,3,10,'moderateur'),(4,4,20,'proprietaire'),(5,5,10,'lecteur'),(6,6,10,'lecteur')]:
            seed.append(['INSERT INTO lic_autorisation (id,id_compte,id_liste,type) VALUES (?,?,?,?)',
                         [identifier,account,lst,role]])
        for identifier,lst in [(101,10),(102,20),(103,10),(104,10),(105,30)]:
            seed.append(['INSERT INTO lic_idee (id,id_liste,nom) VALUES (?,?,?)',[identifier,lst,'Homonym']])
        seed += [["UPDATE lic_liste SET deleted_to=UTC_TIMESTAMP() WHERE id=30"],
                 ["UPDATE lic_idee SET deleted_to=UTC_TIMESTAMP() WHERE id=103"],
                 ["UPDATE lic_idee SET is_buy=1 WHERE id=104"]]
        query(*seed)

        # T1: both profile paths, collision and cross-account integrity.
        for password in ('','new-password'):
            result=case('compte',{'Mail':'free@example.invalid','MDP':'fixture-password','NewMDP':password,
                                 'Prénom':'Changed','Nom':'Fictional'})
            assert result['info']
            assert query(['SELECT mail FROM lic_compte WHERE id=2'])[0][0]['mail']=='user2@example.invalid'
            query(['UPDATE lic_compte SET mail=?,motdepasse=? WHERE id=1',['user1@example.invalid',hashed]])
        result=case('compte',{'Mail':'user2@example.invalid','MDP':'fixture-password','NewMDP':'',
                             'Prénom':'Changed','Nom':'Fictional'})
        assert result['alert'] and not result['info']
        query(['UPDATE lic_compte SET deleted_to=UTC_TIMESTAMP() WHERE id=6'])
        result=case('compte',{'Mail':'user6@example.invalid','MDP':'fixture-password','NewMDP':'',
                             'Prénom':'Changed','Nom':'Fictional'})
        assert result['alert'] and not result['info']
        query(['UPDATE lic_compte SET deleted_to=NULL WHERE id=6'])
        assert case('compte',{'Mail':'invalid@example.invalid','MDP':[],'NewMDP':'',
                             'Prénom':'Changed','Nom':'Fictional'})['status']==400
        query(["CREATE TRIGGER fixture_fail_profile BEFORE UPDATE ON lic_compte FOR EACH ROW "
               "BEGIN IF NEW.id=1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture failure'; END IF; END"])
        result=case('compte',{'Mail':'sql-error@example.invalid','MDP':'fixture-password','NewMDP':'',
                             'Prénom':'Changed','Nom':'Fictional'})
        assert result['status']==503 and not result['info']
        query(['DROP TRIGGER fixture_fail_profile'])

        # T2: roles, cross-list IDs and valid share/role/removal operations.
        for actor in (3,5,7):
            for post in ({'delete':'10'},{'Nom':'Forbidden','save':'10','Partage':'prive'},
                         {'share':'10','share_email':'user7@example.invalid'}):
                case('modif-listes',post,user=actor)
                assert query(['SELECT nom,deleted_to FROM lic_liste WHERE id=10'])[0][0]=={
                    'nom':'List10','deleted_to':None}
        case('modif-listes',{'share_delete':'4'})
        assert query(['SELECT type FROM lic_autorisation WHERE id=4'])[0][0]['type']=='proprietaire'
        assert case('modif-listes',{'new_droit_auth_id':'5','new_droit':'proprietaire'})['status']==400
        case('modif-listes',{'share':'10','share_email':'user7@example.invalid'})
        right=query(['SELECT id,type FROM lic_autorisation WHERE id_liste=10 AND id_compte=7'])[0][0]
        assert right['type']=='lecteur'
        case('modif-listes',{'new_droit_auth_id':str(right['id']),'new_droit':'moderateur'})
        assert query(['SELECT type FROM lic_autorisation WHERE id=?',[right['id']]])[0][0]['type']=='moderateur'
        case('modif-listes',{'share_delete':str(right['id'])})
        assert not query(['SELECT id FROM lic_autorisation WHERE id=?',[right['id']]])[0]

        # T3: two independent connections contend for a single available idea.
        start=time.time()+(3 if args.php_image else 1)
        jobs=[launch('idees',{'AchatFrom':'101','reservation':'1'},user=u,start=start) for u in (5,6)]
        results=[finish(job) for job in jobs]
        assert sorted(r['status'] for r in results)==[200,409]
        winner=int(query(['SELECT buy_from FROM lic_idee WHERE id=101'])[0][0]['buy_from'])
        assert winner in (5,6)
        assert case('idees',{'AchatFrom':'101'},user=11-winner)['status']==409
        assert case('idees',{'AchatFrom':'101'},user=winner)['status']==200
        for idea in (102,103,104,105):
            assert case('idees',{'AchatFrom':str(idea),'reservation':'1'},user=5)['status']==409

        # T4 creation uses an active parent/current permission locked through insertion.
        idea={'Nom':'New idea','Commentaire':'','Lien':'','Prix':''}
        for actor in (1,3):
            case('modif-idees',{**idea,'Nom':'Created'+str(actor)},user=actor)
            created=query(['SELECT buy_from,is_buy FROM lic_idee WHERE nom=?',['Created'+str(actor)]])[0]
            assert len(created)==1 and created[0]['buy_from'] is None and int(created[0]['is_buy'])==0
        for actor in (5,7):
            case('modif-idees',{**idea,'Nom':'Denied'+str(actor)},user=actor)
            assert not query(['SELECT id FROM lic_idee WHERE nom=?',['Denied'+str(actor)]])[0]
        query(["INSERT INTO lic_autorisation (id_compte,id_liste,type) VALUES (1,30,'proprietaire')"])
        case('modif-idees',{**idea,'Nom':'Deleted parent'},get={'liste':'c'*32})
        assert not query(["SELECT id FROM lic_idee WHERE nom='Deleted parent'"])[0]
        case('modif-idees',{**idea,'Nom':'Deleted parent edit','save':'105'})
        assert query(['SELECT nom FROM lic_idee WHERE id=105'])[0][0]['nom']=='Homonym'
        query(['UPDATE lic_idee SET buy_from=6 WHERE id=101'])
        case('modif-idees',{**idea,'Nom':'Moderator update','save':'101','AchatFrom':'1'},user=3)
        assert int(query(['SELECT buy_from FROM lic_idee WHERE id=101'])[0][0]['buy_from'])==6
        query(["UPDATE lic_idee SET buy_from=NULL,nom='Homonym' WHERE id=101"])

        # T4/T5: reader cannot edit; purchase affects only its ID, not its homonym.
        change={'Nom':'Homonym','Commentaire':'','Lien':'','Prix':'','save':'101','Achat':'1'}
        case('modif-idees',change,user=5)
        assert not int(query(['SELECT COALESCE(is_buy,0) AS bought FROM lic_idee WHERE id=101'])[0][0]['bought'])
        query(['UPDATE lic_idee SET buy_from=5 WHERE id IN (101,102)'])
        case('modif-idees',change)
        state=query(['SELECT id,buy_from,is_buy FROM lic_idee WHERE id IN (101,102) ORDER BY id'])[0]
        assert state[0]['buy_from'] is None and int(state[0]['is_buy'])==1 and int(state[1]['buy_from'])==5

        # T2/T11: rollback on a real intermediate write failure; concurrent insertion IDs.
        query(["CREATE TRIGGER fixture_fail_admin BEFORE INSERT ON lic_autorisation FOR EACH ROW "
               "BEGIN IF NEW.id_liste > 40 AND NEW.type='moderateur' THEN SIGNAL SQLSTATE '45000' "
               "SET MESSAGE_TEXT='fixture failure'; END IF; END"])
        before=query(['SELECT COUNT(*) AS n FROM lic_liste'])[0][0]['n']
        finish(launch('modif-listes',{'Nom':'Rollback','Partage':'public','Co-propriétaire':'2'}),True)
        assert query(['SELECT COUNT(*) AS n FROM lic_liste'])[0][0]['n']==before
        query(['DROP TRIGGER fixture_fail_admin'])
        start=time.time()+(3 if args.php_image else 1)
        jobs=[launch('modif-listes',{'Nom':'Concurrent'+str(user),'Partage':'public',
                                    'Co-propriétaire':'2'},user=user,start=start) for user in (1,4)]
        for job in jobs: finish(job)
        owners=query(["SELECT l.nom,a.id_compte,a.type FROM lic_liste l JOIN lic_autorisation a ON a.id_liste=l.id "
                      "WHERE l.nom LIKE 'Concurrent%' AND a.type='proprietaire' ORDER BY l.nom,a.id_compte"])[0]
        assert {(r['nom'],int(r['id_compte'])) for r in owners}=={
            ('Concurrent1',1),('Concurrent1',2),('Concurrent4',4),('Concurrent4',2)}
        assert not query(["SELECT id_liste,id_compte FROM lic_autorisation GROUP BY id_liste,id_compte HAVING COUNT(*)>1"])[0]
        case('modif-listes',{'delete':'20'},user=1)
        assert query(['SELECT deleted_to FROM lic_liste WHERE id=20'])[0][0]['deleted_to'] is None

        for source in ('prive','limite','public'):
            for target in ('prive','limite','public'):
                query(["DELETE FROM lic_autorisation WHERE id_liste=10 AND type!='proprietaire'"],
                      ['UPDATE lic_liste SET partage=? WHERE id=10',[source]])
                if source!='prive':
                    query(*[['INSERT INTO lic_autorisation (id_compte,id_liste,type) VALUES (?,10,?)',
                             [actor,'moderateur' if actor in (3,4) else 'lecteur']] for actor in (3,4,5,6)])
                case('modif-listes',{'Nom':'List10','save':'10','Partage':target})
                assert query(['SELECT partage FROM lic_liste WHERE id=10'])[0][0]['partage']==target
                owners=query(["SELECT id_compte FROM lic_autorisation WHERE id_liste=10 AND type='proprietaire'"])[0]
                assert {int(r['id_compte']) for r in owners}=={1,2}
                assert not query(["SELECT id_compte FROM lic_autorisation WHERE id_liste=10 GROUP BY id_compte HAVING COUNT(*)>1"])[0]
        before=query(['SELECT COUNT(*) AS n FROM lic_autorisation WHERE id_liste=10'])[0][0]['n']
        query(["CREATE TRIGGER fixture_fail_list BEFORE UPDATE ON lic_liste FOR EACH ROW BEGIN "
               "IF NEW.id=10 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture failure'; END IF; END"])
        for post in ({'Nom':'List10','save':'10','Partage':'prive'},{'delete':'10'}):
            finish(launch('modif-listes',post),True)
            assert query(['SELECT COUNT(*) AS n FROM lic_autorisation WHERE id_liste=10'])[0][0]['n']==before
            assert query(['SELECT deleted_to FROM lic_liste WHERE id=10'])[0][0]['deleted_to'] is None
        query(['DROP TRIGGER fixture_fail_list'])

        # T6: issuance is tested with only the CAPTCHA I/O substituted; mail is captured.
        result=case('reset-password',{'Mail':'user1@example.invalid','g-recaptcha-response':'fictional'},
                    user=None,captcha=True)
        assert result['info']
        assert query(['SELECT motdepasse FROM lic_compte WHERE id=1'])[0][0]['motdepasse']==hashed
        messages=list(capture.glob('*.eml'))
        assert messages
        reset_mail=next(p.read_text(encoding='utf-8') for p in messages if 'reset=' in p.read_text(encoding='utf-8'))
        assert 'Bcc:' not in reset_mail and '30 minutes' in reset_mail and 'seule fois' in reset_mail
        token=re.search(r'reset=([a-f0-9]{64})',reset_mail)[1]
        token_hash=hashlib.sha256(token.encode()).hexdigest()
        start=time.time()+(3 if args.php_image else 1)
        jobs=[launch('reset-password',{'reset':token,'Mail':'user1@example.invalid','MDP':'new-password'+str(i)},
                     user=None,get={'reset':token},start=start) for i in (1,2)]
        results=[finish(job) for job in jobs]
        assert sum(bool(r['info']) for r in results)==1
        assert not query(['SELECT token_hash FROM lic_password_reset WHERE token_hash=?',[token_hash]])[0]
        assert not case('reset-password',{'reset':token,'Mail':'user1@example.invalid','MDP':'replay'},
                        user=None,get={'reset':token})['info']
        expired='b'*64
        query(['INSERT INTO lic_password_reset VALUES (?,?,DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 MINUTE))',
               [hashlib.sha256(expired.encode()).hexdigest(),1]])
        assert not case('reset-password',{'reset':expired,'Mail':'user1@example.invalid','MDP':'expired'},
                        user=None,get={'reset':expired})['info']
        failing='c'*64
        digest=hashlib.sha256(failing.encode()).hexdigest()
        old_hash=query(['SELECT motdepasse FROM lic_compte WHERE id=1'])[0][0]['motdepasse']
        query(['INSERT INTO lic_password_reset VALUES (?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE))',[digest,1]],
              ["CREATE TRIGGER fixture_fail_notification BEFORE INSERT ON lic_notif FOR EACH ROW "
               "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture failure'"])
        result=case('reset-password',{'reset':failing,'Mail':'user1@example.invalid','MDP':'rolled-back'},
                    user=None,get={'reset':failing})
        assert result['status']==503 and not result['info']
        assert query(['SELECT motdepasse FROM lic_compte WHERE id=1'])[0][0]['motdepasse']==old_hash
        assert query(['SELECT token_hash FROM lic_password_reset WHERE token_hash=?',[digest]])[0]
        query(['DROP TRIGGER fixture_fail_notification'])

        # T14: current repository returns rights/public lists once, excluding deleted/private lists.
        repo=directory/'repository.php'
        repo.write_text(CONTROL.split('$queries =')[0] +
            "echo json_encode((new \\App\\Repository\\ListReadRepository($pdo))->accessibleTo(1));",encoding='utf-8')
        result=subprocess.run(common+arguments([str(repo),str(ROOT)]),env=environment,capture_output=True,timeout=30)
        assert result.returncode==0
        rows=json.loads(result.stdout)
        ids=[r['id'] for r in rows]
        assert 10 in ids and 20 in ids and 30 not in ids and 40 not in ids and len(ids)==len(set(ids))
        print('OK: MariaDB 10.11.19, real controllers, profile/rights/homonyms, rollback, '
              'concurrent reservations/list creation/reset, captured mail and list repository')
        print('Database retained for inspection: '+name+'; no production access or automatic database deletion')


if __name__ == '__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--database-directory',type=Path,required=True)
    parser.add_argument('--docker')
    parser.add_argument('--php-image',help='Optional local PHP image; requires an internal network connected to db')
    parser.add_argument('--network',default='lic-security-tests')
    args=parser.parse_args()
    run(args)
