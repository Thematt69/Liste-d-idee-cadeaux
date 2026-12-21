"""Execute the real reset controller with SQL, CAPTCHA and mail boundaries replaced.

No application bootstrap, SQL connection or external request is loaded. This is
not a MariaDB/concurrency test. Only the CAPTCHA I/O expression is substituted.
"""

import hashlib
import json
import re
from pathlib import Path
import shutil
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[2]

HARNESS = r'''<?php
spl_autoload_register(static function ($class) {
    if (str_starts_with($class, 'App\\')) {
        require __DIR__ . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});
require __DIR__ . '/output.php';
require __DIR__ . '/auth.php';
$fixture = json_decode(file_get_contents(__DIR__ . '/case.json'), true);
$_SESSION = array(); $_POST = $fixture['post']; $_GET = $fixture['get'] ?? array();
class ResetPDO extends PDO {
    public array $state;
    public ?array $snapshot = null;
    public int $affected = 0;
    public function __construct() {
        global $fixture;
        $this->state = array('password' => $fixture['password'] ?? password_hash('old-password', PASSWORD_BCRYPT, array('cost' => 4)),
            'tokens' => $fixture['tokens'] ?? array(), 'notifications' => 0, 'mail' => array());
    }
    public function prepare(string $query, array $options = array()): PDOStatement|false {
        return new ResetStatement($this, preg_replace('/\s+/', ' ', trim($query)));
    }
    public function beginTransaction(): bool { $this->snapshot = $this->state; return true; }
    public function inTransaction(): bool { return $this->snapshot !== null; }
    public function commit(): bool { $this->snapshot = null; return true; }
    public function rollBack(): bool { $this->state = $this->snapshot; $this->snapshot = null; return true; }
    public function queryFixture(string $query, array $params): array {
        global $fixture;
        $this->affected = 0;
        if (str_starts_with($query, 'INSERT INTO lic_auth_limit')) { return []; }
        if (str_starts_with($query, 'SELECT attempts FROM lic_auth_limit')) { return [['attempts' => 1]]; }
        if (substr_count($query, '?') !== count($params)) { throw new LogicException('parameter_count'); }
        if (str_contains($query, 'FOR UPDATE') && !$this->inTransaction()) { throw new LogicException('missing_transaction'); }
        if (str_starts_with($query, 'SELECT lic_compte.id FROM lic_password_reset')) {
            if (!str_contains($query, 'expires_at > UTC_TIMESTAMP()') || !str_contains($query, 'lic_compte.deleted_to IS NULL')
                || (count($params) > 1 && !str_contains($query, 'FOR UPDATE'))) { throw new LogicException('token_guards'); }
            $token = $this->state['tokens'][$params[0]] ?? null;
            return $token && $token['valid'] && empty($fixture['deleted'])
                && (count($params) === 1 || $params[1] === 'account@example.invalid') ? array(array('id' => 1)) : array();
        }
        if (str_starts_with($query, 'SELECT id, mail FROM lic_compte')) {
            return strtolower($params[0]) === 'account@example.invalid' && empty($fixture['deleted']) ? array(array('id' => 1, 'mail' => 'account@example.invalid')) : array();
        }
        if (str_starts_with($query, 'SELECT token_hash FROM lic_password_reset')) { return []; }
        if (str_starts_with($query, 'INSERT INTO lic_password_reset')) {
            $this->state['tokens'][$params[0]] = array('valid' => true); return array();
        }
        if (str_starts_with($query, 'UPDATE lic_compte SET motdepasse')) {
            if (empty($fixture['zero_update'])) { $this->state['password'] = $params[0]; $this->affected = 1; }
            return array();
        }
        if (str_starts_with($query, 'DELETE FROM lic_password_reset WHERE id_compte')) {
            if (!empty($fixture['zero_delete'])) { return array(); }
            $this->affected = count($this->state['tokens']);
            $this->state['tokens'] = array(); return array();
        }
        if (str_starts_with($query, 'DELETE FROM lic_password_reset WHERE token_hash')) {
            unset($this->state['tokens'][$params[0]]); return array();
        }
        if (str_starts_with($query, 'INSERT INTO lic_notif')) {
            if (!empty($fixture['fail_notification'])) { throw new RuntimeException('fixture failure'); }
            $this->state['notifications']++; return array();
        }
        throw new LogicException('Unexpected SQL in fixture');
    }
}
class ResetStatement extends PDOStatement {
    private array $rows = array();
    public function __construct(private ResetPDO $db, private string $query) {}
    public function execute(?array $params = null): bool { $this->rows = $this->db->queryFixture($this->query, $params ?? array()); return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return array_shift($this->rows) ?? false; }
    public function closeCursor(): bool { return true; }
    public function rowCount(): int { return $this->db->affected; }
}
function private_configuration() { return array('recaptcha' => array('secret_key' => 'fictional')); }
function fixture_captcha($options) {
    global $fixture, $captchaSent;
    parse_str($options['http']['content'], $parameters);
    $captchaSent = $parameters['response'];
    return empty($fixture['bad_captcha']) ? '{"success":true}' : false;
}
function envoiMail($to, $subject, $body, $bcc = true) {
    global $bdd, $fixture;
    if ($bdd->inTransaction()) { throw new LogicException('mail_before_commit'); }
    $bdd->state['mail'][] = array('to' => $to, 'body' => $body, 'bcc' => $bcc);
    return empty($fixture['mail_failure']);
}
$bdd = new ResetPDO(); $before = $bdd->state; $failure = null;
ob_start();
try { require __DIR__ . '/controller.php'; } catch (Throwable $error) { $failure = get_class($error); }
ob_end_clean();
echo json_encode(array('state' => $bdd->state, 'old_valid' => password_verify('old-password', $bdd->state['password']),
    'new_valid' => password_verify('new-password phrase', $bdd->state['password']), 'info' => $info, 'alert' => $alert,
    'in_transaction' => $bdd->inTransaction(), 'status' => http_response_code(), 'failure' => $failure,
    'invalid' => $invalide, 'captcha_sent' => $captchaSent ?? null));
'''


def run_checks():
    source = (ROOT / 'pages/reset-password/index.php').read_text(encoding='utf-8')
    source = source[:source.index("require __DIR__ . '/../../templates/reset-password/index.php'")]
    source = '\n'.join(line for line in source.splitlines()
                       if not line.strip().startswith(('include(', 'require_once __DIR__')))
    transport = '@file_get_contents($url, false, stream_context_create($options))'
    assert source.count(transport) == 1
    source = source.replace(transport, 'fixture_captcha($options)')
    checked = 0
    with tempfile.TemporaryDirectory(prefix='lic-reset-fixture-') as temporary:
        base = Path(temporary)
        shutil.copytree(ROOT / 'src', base / 'src')
        (base / 'controller.php').write_text(source, encoding='utf-8')
        (base / 'run.php').write_text(HARNESS, encoding='utf-8')
        shutil.copyfile(ROOT / 'scripts/auth/index.php', base / 'auth.php')
        shutil.copyfile(ROOT / 'scripts/output/index.php', base / 'output.php')

        def case(post, **options):
            nonlocal checked
            (base / 'case.json').write_text(json.dumps({'post': post, **options}), encoding='utf-8')
            result = subprocess.run([shutil.which('php'), '-n', '-d', 'disable_functions=mail',
                                     '-d', 'allow_url_fopen=0', str(base / 'run.php')], cwd=base,
                                    capture_output=True, timeout=15,
                                    creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
            assert result.returncode == 0, 'Reset fixture process failed'
            value = json.loads(result.stdout)
            assert value['failure'] is None and not value['in_transaction'], value['failure']
            checked += 1
            return value

        request = {'Mail': 'account@example.invalid', 'g-recaptcha-response': 'fictional-captcha'}
        result = case(request)
        assert result['old_valid'] and len(result['state']['tokens']) == 1
        sent = result['state']['mail'][0]
        assert not sent['bcc'] and '30 minutes' in sent['body'] and 'seule fois' in sent['body']
        raw = re.search(r'reset=([a-f0-9]{64})', sent['body'])[1]
        assert list(result['state']['tokens']) == [hashlib.sha256(raw.encode()).hexdigest()]
        alternate = case({**request, 'Mail': 'ACCOUNT@example.invalid'})
        assert alternate['state']['mail'][0]['to'] == 'account@example.invalid'
        absent = case({**request, 'Mail': 'absent@example.invalid'})
        assert absent['info'] == result['info'] and absent['old_valid'] and not absent['state']['tokens']
        result = case(request, mail_failure=True)
        assert result['old_valid'] and not result['state']['tokens']
        result = case(request, bad_captcha=True)
        assert result['old_valid'] and not result['state']['mail']
        long_response = 'synthetic+=&opaque-' * 150
        result = case({**request, 'g-recaptcha-response': long_response})
        assert result['captcha_sent'] == long_response and result['state']['mail']
        for invalid_response in ('', '  ', ['not-a-string']):
            result = case({**request, 'g-recaptcha-response': invalid_response})
            assert result['captcha_sent'] is None and not result['state']['mail']
        token = raw
        tokens = {hashlib.sha256(token.encode()).hexdigest(): {'valid': True}}
        reset = {'reset': token, 'Mail': 'account@example.invalid', 'MDP': 'new-password phrase'}
        result = case(reset, get={'reset': token}, tokens=tokens)
        assert result['new_valid'] and not result['state']['tokens'] and result['state']['notifications'] == 1
        replay = case({**reset, 'MDP': 'unexpected-change'}, get={'reset': token},
                      tokens=result['state']['tokens'], password=result['state']['password'])
        assert replay['new_valid'] and replay['alert'] and not replay['info'] and not replay['state']['notifications']
        for options in ({'tokens': {}}, {'tokens': {next(iter(tokens)): {'valid': False}}},
                        {'tokens': tokens, 'deleted': True}):
            result = case(reset, get={'reset': token}, **options)
            assert result['old_valid'] and result['invalid'] and not result['info'] and not result['state']['notifications']
        for invalid in ([], '', 'invalid'):
            result = case({}, get={'reset': invalid}, tokens=tokens)
            assert result['alert'] and result['old_valid']
        for change in ({'MDP': 'court'}, {'MDP': 'a' * 73}, {'MDP': 'foo\0bar'}, {'Mail': 'other@example.invalid'}, {'reset': 'b' * 64}, {'MDP': []}):
            result = case({**reset, **change}, get={'reset': token}, tokens=tokens)
            assert result['old_valid'] and not result['invalid'] and not result['info']
        for options in ({'zero_update': True}, {'zero_delete': True}, {'fail_notification': True}):
            result = case(reset, get={'reset': token}, tokens=tokens, **options)
            assert result['old_valid'] and result['state']['tokens'] == tokens
            assert not result['info'] and result['status'] == 503
    print(f'OK: {checked} reset controller scenarios; fake PDO/CAPTCHA/mail, no SQL engine or external request')


if __name__ == '__main__':
    run_checks()
