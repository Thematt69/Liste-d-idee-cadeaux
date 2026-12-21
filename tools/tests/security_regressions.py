"""Controller regression checks with a PDO test double; no database or mail access.

Run from any directory: python tools/tests/security_regressions.py
Requires PHP CLI. Temporary PHP fixtures contain no application DB configuration.
These checks do not validate SQL execution, table engines or real concurrency.
"""

import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile


ROOT = Path(__file__).resolve().parents[2]
PHP = shutil.which("php")


def check_mail_worker(directory):
    base = directory / "worker"
    worker = base / "tools/mail/retry.php"
    autoload = base / "build/phase3-vendor/autoload.php"
    for path in (worker.parent, autoload.parent):
        path.mkdir(parents=True)
    shutil.copyfile(ROOT / "tools/mail/retry.php", worker)
    for component in ("config", "mail", "output"):
        shutil.copytree(ROOT / "scripts" / component, base / "scripts" / component)
    diagnostics = base / "php-errors.log"
    private_file = directory / "fixture-private.json"
    env = {**os.environ, "LIC_CONFIG_FILE": str(private_file)}
    command = [PHP, "-n", "-d", "display_errors=1", "-d", "log_errors=1",
               "-d", "zend.exception_ignore_args=0", "-d", f"error_log={diagnostics}",
               "-d", "allow_url_fopen=0", "-d", "disable_functions=mail", str(worker)]

    def assert_generic():
        result = subprocess.run(command, cwd=base, env=env, capture_output=True, timeout=10)
        assert result.returncode == 1 and not result.stdout
        assert result.stderr.decode().strip() == "Échec de la reprise des courriels."
        assert not diagnostics.exists()

    assert_generic()  # No autoload.
    autoload.write_text("<?php throw new RuntimeException('fixture-private');", encoding="utf-8")
    assert_generic()  # A bootstrap exception.
    autoload.write_text("<?php", encoding="utf-8")
    assert_generic()  # Configuration not found.
    private_file.write_text(json.dumps({
        "database": {"host": "127.0.0.1", "port": 1, "name": "fixture_db", "user": "fixture_user", "password": "fixture-private"},
        "mail": {"transport": "native", "from": "a@example.invalid", "reply_to": "b@example.invalid", "webmaster": "c@example.invalid"},
        "recaptcha": {"site_key": "fixture-site", "secret_key": "fixture-private"},
    }), encoding="utf-8")
    assert_generic()  # Constructor failure: no MySQL driver in -n, or port 1 on loopback.

    # Replace only the externally connected PDO constructor; run the real worker and outbox.
    shutil.copytree(ROOT / "src", base / "src")
    source = worker.read_text(encoding="utf-8")
    assert source.count("new PDO(") == 1
    worker.write_text(source.replace("new PDO(", "new FixturePDO("), encoding="utf-8")
    autoload.write_text(r"""<?php
require __DIR__ . '/../../src/Service/MailOutbox.php';
require __DIR__ . '/../../src/Service/NotificationMailer.php';
class FixturePDO extends PDO {
    public function __construct(...$args) {}
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        file_put_contents(__DIR__ . '/reached-query', 'fixture');
        throw new PDOException('fixture-private ' . $query);
    }
}
""", encoding="utf-8")
    assert_generic()
    assert (autoload.parent / "reached-query").is_file()
    print("OK: 5 isolated mail worker failures, no sensitive diagnostics")

HARNESS = r'''<?php
spl_autoload_register(static function ($class) {
    if (str_starts_with($class, 'App\\')) {
        require __DIR__ . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});
require __DIR__ . '/session.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/auth.php';
$config = json_decode(file_get_contents(__DIR__ . '/config.json'), true);
$_SESSION = array('id_compte' => $config['user'] ?? 1);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = $config['post'];
$_GET = $config['get'] ?? array();
class TestPDO extends PDO {
    public $data;
    public $before;
    public $events = array();
    public $affected = 0;
    public $lastId = '0';
    public $failure = null;
    private $snapshot = null;
    private $authReads = 0;
    public function __construct() {
        $this->data = array(
            'accounts' => array(),
            'lists' => array(
                10 => array('id' => 10, 'nom' => 'Before', 'partage' => 'public', 'lien_partage' => str_repeat('a', 32), 'deleted_to' => null),
                20 => array('id' => 20, 'nom' => 'Other', 'partage' => 'public', 'lien_partage' => str_repeat('b', 32), 'deleted_to' => null)),
            'rights' => array(
                array('id' => 1, 'id_compte' => 1, 'id_liste' => 10, 'type' => 'proprietaire'),
                array('id' => 2, 'id_compte' => 2, 'id_liste' => 10, 'type' => 'proprietaire'),
                array('id' => 3, 'id_compte' => 5, 'id_liste' => 10, 'type' => 'lecteur'),
                array('id' => 4, 'id_compte' => 3, 'id_liste' => 20, 'type' => 'proprietaire')),
            'ideas' => array(),
            'reservations' => array(
                101 => array('id_liste' => 10, 'buy_from' => null, 'is_buy' => 0, 'deleted_to' => null),
                102 => array('id_liste' => 20, 'buy_from' => null, 'is_buy' => 0, 'deleted_to' => null)));
        $hash = password_hash('fixture-password', PASSWORD_BCRYPT, array('cost' => 4));
        foreach (array(1 => 'membre', 2 => 'admin', 3 => 'admin', 4 => 'admin', 5 => 'membre', 6 => 'membre') as $id => $role) {
            $this->data['accounts'][$id] = array('id' => $id, 'fonction' => $role, 'deleted_to' => $id === 4 ? '2020-01-01' : null,
                'motdepasse' => $hash, 'mail' => 'user' . $id . '@example.invalid', 'prenom' => 'Before', 'nom' => 'Before');
        }
        global $config;
        if (isset($config['visibility'])) { $this->data['lists'][10]['partage'] = $config['visibility']; }
        if (!empty($config['account_deleted'])) { $this->data['accounts'][1]['deleted_to'] = '2020-01-01'; }
        if (!empty($config['moderator'])) { $this->data['rights'][2]['type'] = 'moderateur'; }
        $this->data['rights'][] = array('id' => 5, 'id_compte' => 6, 'id_liste' => 10, 'type' => 'lecteur');
        foreach (($config['reservation_state'] ?? array()) as $key => $value) { $this->data['reservations'][101][$key] = $value; }
        if (!empty($config['list_deleted'])) { $this->data['lists'][10]['deleted_to'] = '2020-01-01'; }
        $this->before = $this->data;
    }
    public function prepare(string $query, array $options = array()): PDOStatement|false { return new TestStatement($this, $query); }
    public function beginTransaction(): bool { $this->snapshot = $this->data; $this->events[] = 'begin'; return true; }
    public function inTransaction(): bool { return $this->snapshot !== null; }
    public function commit(): bool { $this->snapshot = null; $this->events[] = 'commit'; return true; }
    public function rollBack(): bool { $this->data = $this->snapshot; $this->snapshot = null; $this->events[] = 'rollback'; return true; }
    public function lastInsertId(?string $name = null): string|false {
        global $config;
        $this->events[] = 'last_id';
        return !empty($config['invalid_insert_id']) ? false : $this->lastId;
    }
    public function fault($stage) {
        global $config;
        $this->events[] = $stage;
        if (($config['fail'] ?? '') === $stage) { throw new RuntimeException('injected:' . $stage); }
    }
    public function active($id): bool { return isset($this->data['accounts'][$id]) && $this->data['accounts'][$id]['deleted_to'] === null; }
    public function right($user, $list) {
        foreach ($this->data['rights'] as $right) {
            if ($right['id_compte'] == $user && $right['id_liste'] == $list) { return $right; }
        }
        return null;
    }
    public function addRight($user, $list, $type) {
        if ($this->right($user, $list)) { throw new LogicException('duplicate_right'); }
        $this->data['rights'][] = array('id' => count($this->data['rights']) + 100, 'id_compte' => (int) $user, 'id_liste' => (int) $list, 'type' => $type);
    }
    public function executeQuery($q, $p) {
        global $config;
        $this->affected = 0;
        if (substr_count($q, '?') !== count($p)) { throw new LogicException('parameter_count'); }
        if (str_contains($q, 'FOR UPDATE') && !$this->inTransaction()) { throw new LogicException('lock_outside_transaction'); }
        if (str_starts_with($q, 'SELECT lic_liste.id, lic_liste.partage')) {
            $this->authReads++;
            if (str_contains($q, 'FOR UPDATE') && !$this->inTransaction()) { throw new LogicException('unlocked_transaction'); }
            if (!empty($config['lost_right']) && $this->authReads > 1) { return array(); }
            foreach ($this->data['lists'] as $list) {
                $right = $this->right($p[1], $list['id']);
                if ($list['lien_partage'] === $p[0] && $list['deleted_to'] === null && $this->active($p[1]) && ($right['type'] ?? '') === 'proprietaire') { return array($list); }
            }
            return array();
        }
        if (str_starts_with($q, 'INSERT INTO lic_liste')) {
            $this->lastId = '77';
            $this->data['lists'][77] = array('id' => 77, 'nom' => $p[0], 'partage' => $p[1], 'lien_partage' => $p[2], 'deleted_to' => null);
            $this->fault('insert_list'); return array();
        }
        if (str_starts_with($q, 'SELECT lic_compte.id FROM lic_compte LEFT JOIN')) {
            if (!str_contains($q, 'lic_autorisation.id IS NULL') || !str_contains($q, 'lic_compte.deleted_to IS NULL')) { throw new LogicException('admin_filters_missing'); }
            $rows = array();
            foreach ($this->data['accounts'] as $account) {
                if ($account['fonction'] === 'admin' && $this->active($account['id']) && !$this->right($account['id'], $p[0])) { $rows[] = array('id' => $account['id']); }
            }
            return $rows;
        }
        if (str_starts_with($q, 'SELECT id FROM lic_autorisation WHERE id_compte')) {
            $right = $this->right($p[0], $p[1]); return $right ? array($right) : array();
        }
        if (str_starts_with($q, 'UPDATE lic_autorisation')) {
            if (!str_contains($q, 'id_liste = ?') || !str_contains($q, 'type != "proprietaire"') || !str_contains($q, 'lic_compte.deleted_to IS NULL')) {
                throw new LogicException('role_scope');
            }
            foreach ($this->data['rights'] as &$right) {
                if ($right['id'] == $p[1] && $right['id_liste'] == $p[2] && $right['type'] !== 'proprietaire'
                    && $this->active($right['id_compte']) && $this->data['accounts'][$right['id_compte']]['fonction'] !== 'admin') {
                    $right['type'] = $p[0];
                }
            }
            $this->fault('role'); return array();
        }
        if (str_starts_with($q, 'DELETE FROM lic_autorisation WHERE id =')) {
            if (!str_contains($q, 'id_liste = ? AND type != "proprietaire"')) { throw new LogicException('delete_scope'); }
            $this->data['rights'] = array_values(array_filter($this->data['rights'], static fn($r) =>
                $r['id'] != $p[0] || $r['id_liste'] != $p[1] || $r['type'] === 'proprietaire' || $r['id_compte'] == $p[2]));
            $this->fault('remove_right'); return array();
        }
        if (str_starts_with($q, 'INSERT INTO lic_autorisation')) {
            if (str_contains($q, '"lecteur"')) {
                $this->addRight($p[0], $p[1], 'lecteur'); $this->fault('share'); return array();
            }
            if (str_contains($q, 'SELECT id')) {
                if ($this->active($p[1]) && $p[1] != $p[2]) { $this->addRight($p[1], $p[0], 'proprietaire'); $this->affected = 1; }
                $this->fault('insert_coowner');
            } else {
                $role = str_contains($q, '"proprietaire"') ? 'proprietaire' : 'moderateur';
                $this->addRight($p[0], $p[1], $role); $this->affected = 1;
                $this->fault($role === 'proprietaire' ? 'insert_owner' : 'insert_admin');
            }
            return array();
        }
        if (str_starts_with($q, 'DELETE FROM lic_autorisation')) {
            $this->data['rights'] = array_values(array_filter($this->data['rights'], static function ($right) use ($q, $p) {
                return $right['id_liste'] != $p[0] || (str_contains($q, 'type != "proprietaire"') && $right['type'] === 'proprietaire');
            }));
            $this->fault('delete_rights'); return array();
        }
        if (str_starts_with($q, 'UPDATE lic_liste SET')) {
            if (str_contains($q, 'deleted_to =')) { $this->data['lists'][$p[1]]['deleted_to'] = $p[0]; $this->affected = 1; $this->fault('soft_delete'); }
            else { $this->data['lists'][$p[2]]['nom'] = $p[0]; $this->data['lists'][$p[2]]['partage'] = $p[1]; $this->fault('update_list'); }
            return array();
        }
        if (str_starts_with($q, 'SELECT password_format, motdepasse')) {
            return $this->active($p[0]) ? array($this->data['accounts'][$p[0]]) : array();
        }
        if (str_starts_with($q, 'UPDATE lic_idee INNER JOIN')) {
            foreach (array('lic_idee.deleted_to IS NULL', 'lic_liste.deleted_to IS NULL', 'lic_compte.deleted_to IS NULL', 'lic_autorisation.type = "lecteur"', 'COALESCE(lic_idee.is_buy, 0) = 0') as $guard) {
                if (!str_contains($q, $guard)) { throw new LogicException('reservation_guard'); }
            }
            $idea = $this->data['reservations'][$p[1]] ?? null;
            $list = $idea ? $this->data['lists'][$idea['id_liste']] : null;
            $right = $idea ? $this->right($p[3], $idea['id_liste']) : null;
            $available = $p[0] === null ? ($idea['buy_from'] ?? null) == ($p[4] ?? -1) : ($idea['buy_from'] ?? null) === null;
            if (!str_contains($q, $p[0] === null ? 'lic_idee.buy_from = ?' : 'lic_idee.buy_from IS NULL')) { throw new LogicException('reservation_condition'); }
            if ($idea && $list['lien_partage'] === $p[2] && $list['deleted_to'] === null && $idea['deleted_to'] === null && !$idea['is_buy'] && $available && $this->active($p[3]) && ($right['type'] ?? '') === 'lecteur') {
                $this->data['reservations'][$p[1]]['buy_from'] = $p[0]; $this->affected = 1;
            }
            return array();
        }
        if (str_starts_with($q, 'INSERT INTO lic_auth_limit')) return [];
        if (str_starts_with($q, 'SELECT attempts FROM lic_auth_limit')) return [['attempts'=>1]];
        if (str_starts_with($q, 'SELECT id FROM lic_compte WHERE mail')) {
            foreach ($this->data['accounts'] as $account) {
                if ($account['mail'] === $p[0] && $account['id'] != ($p[2] ?? 0)
                    && (!str_contains($q, 'deleted_to IS NULL') || $this->active($account['id']))) {
                    return array(array('id' => $account['id']));
                }
            }
            return array();
        }
        if (str_starts_with($q, 'DELETE FROM lic_password_reset WHERE id_compte')) {
            if (!$this->inTransaction() || $p !== array(1)) { throw new LogicException('token_scope'); }
            $this->fault('invalidate_tokens'); return array();
        }
        if (str_starts_with($q, 'UPDATE lic_compte')) {
            if (!str_contains($q, 'WHERE id = ? AND deleted_to IS NULL')) { throw new LogicException('wrong_profile_selector'); }
            if (empty($config['zero_update'])) {
                $id = $p[count($p) - 1];
                $fields = str_contains($q, 'motdepasse =') ? array('prenom', 'nom', 'motdepasse', 'mail') : array('prenom', 'nom', 'mail');
                foreach ($fields as $i => $field) { $this->data['accounts'][$id][$field] = $p[$i]; }
                $this->affected = 1;
            }
            $this->fault('update_profile'); return array();
        }
        if (str_starts_with($q, 'SELECT lic_autorisation.type as droit')) {
            foreach (array('lic_liste.deleted_to IS NULL', 'lic_compte.deleted_to IS NULL',
                'lic_autorisation.type IN ("proprietaire", "moderateur")') as $guard) {
                if (!str_contains($q, $guard)) { throw new LogicException('idea_guard'); }
            }
            if ($this->inTransaction() && !str_contains($q, 'FOR UPDATE')) { throw new LogicException('idea_lock'); }
            $editing = str_contains($q, 'lic_idee.id = ?');
            foreach ($this->data['lists'] as $list) {
                $idea = $this->data['reservations'][$p[1]] ?? null;
                if ($editing ? (!$idea || $idea['id_liste'] != $list['id'] || $idea['deleted_to']) : $list['lien_partage'] !== $p[1]) { continue; }
                $right = $this->right($p[0], $list['id']);
                if (!$right || !$this->active($p[0]) || $list['deleted_to']) { return array(); }
                return array(array('droit' => $right['type'], 'id_liste' => $list['id'], 'partage' => $list['lien_partage'],
                    'id' => $p[1], 'nom' => 'Same name', 'buy_from' => $idea['buy_from'] ?? null));
            }
            return array();
        }
        if (str_starts_with($q, 'UPDATE lic_idee SET')) {
            if (!str_contains($q, 'WHERE id = ? AND deleted_to IS NULL') || !$this->inTransaction()) { throw new LogicException('idea_scope'); }
            $id = end($p);
            $idea = &$this->data['reservations'][$id];
            if (str_contains($q, 'SET deleted_to')) {
                $idea['deleted_to'] = $p[0];
            } elseif (str_contains($q, 'is_buy = ?')) {
                $idea['is_buy'] = $p[3];
                if ($p[5]) { $idea['buy_from'] = null; }
            } elseif (str_contains($q, 'WHEN ? = 0 AND buy_from = ?')) {
                if (!$idea['is_buy'] && !$idea['buy_from'] && $p[4]) { $idea['buy_from'] = $p[5]; }
                if (!$idea['is_buy'] && $idea['buy_from'] == $p[7] && !$p[6]) { $idea['buy_from'] = null; }
            } else { throw new LogicException('moderator_guard'); }
            $this->affected = 1;
            $this->fault('edit_idea'); return array();
        }
        if (str_starts_with($q, 'SELECT mail FROM lic_compte')) {
            return $this->active($p[0]) ? array($this->data['accounts'][$p[0]]) : array();
        }
        if (str_starts_with($q, 'INSERT INTO lic_mail_outbox')) { $this->data['outbox'] = $p; return []; }
        if (str_starts_with($q, 'INSERT INTO lic_notif')) {
            $this->data['notifications'][] = $p[0]; $this->fault('notify'); return array();
        }
        if (str_starts_with($q, 'INSERT INTO lic_idee')) {
            $this->data['ideas'][] = $p; $this->fault('insert_idea'); return array();
        }
        throw new LogicException('unhandled_fixture_query');
    }
}
class TestStatement extends PDOStatement {
    private $db;
    private $query;
    private $rows = array();
    private $affected = 0;
    public function __construct($db, $query) { $this->db = $db; $this->query = preg_replace('/\s+/', ' ', trim($query)); }
    public function execute(?array $params = null): bool { $this->rows = $this->db->executeQuery($this->query, $params ?? array()); $this->affected = $this->db->affected; return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return array_shift($this->rows) ?? false; }
    public function rowCount(): int { return $this->affected; }
    public function closeCursor(): bool { return true; }
}
function envoiMail($recipient, $subject, $body, $bcc = true) {
    global $bdd;
    if ($bdd->inTransaction() || $bcc) { throw new LogicException('mail_boundary'); }
    $bdd->data['messages'][] = $recipient;
    return true;
}
$bdd = new TestPDO();
register_shutdown_function(static function () use ($bdd) {
    global $info, $alert;
    file_put_contents(__DIR__ . '/result.json', json_encode(array('before' => $bdd->before, 'after' => $bdd->data,
        'status' => http_response_code(), 'events' => $bdd->events, 'failure' => $bdd->failure, 'info' => $info ?? false, 'alert' => $alert ?? false)));
});
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });
try { require __DIR__ . '/controller.php'; } catch (Throwable $e) { $bdd->failure = $e->getMessage(); }
'''


def run_checks():
    if not PHP:
        raise SystemExit("PHP CLI is required")
    checked = 0
    with tempfile.TemporaryDirectory(prefix="lic-security-") as temporary:
        directory = Path(temporary)
        (directory / "sessions").mkdir()
        shutil.copytree(ROOT / "src", directory / "src")
        (directory / "session.php").write_bytes((ROOT / "scripts/session/index.php").read_bytes())
        shutil.copyfile(ROOT / "scripts/session/lifetime.php", directory / "lifetime.php")
        (directory / "csrf.php").write_bytes((ROOT / "scripts/csrf/index.php").read_bytes())
        for folder, output in (("output", "helpers"), ("auth", "auth")):
            shutil.copyfile(ROOT / "scripts" / folder / "index.php", directory / (output + ".php"))
        (directory / "run.php").write_text(HARNESS, encoding="utf-8")
        helper_checks = r'''<?php
        require __DIR__ . '/src/Support/Validation.php';
        require __DIR__ . '/helpers.php'; require __DIR__ . '/csrf.php';
        $_SESSION = array(); $_POST = array(); $_SERVER = array();
        $token = csrf_token();
        if (strlen($token) !== 64 || csrf_token() !== $token || csrf_request_is_valid($_SESSION['csrf_token'] ?? null, $_POST, $_SERVER)) { throw new LogicException('csrf_generation'); }
        $_POST['_csrf_token'] = $token;
        if (!csrf_request_is_valid($_SESSION['csrf_token'] ?? null, $_POST, $_SERVER)) { throw new LogicException('csrf_valid'); }
        foreach (array('invalid', array($token), '') as $bad) {
            $_POST['_csrf_token'] = $bad;
            if (csrf_request_is_valid($_SESSION['csrf_token'] ?? null, $_POST, $_SERVER)) { throw new LogicException('csrf_invalid'); }
        }
        $_POST = array(); $_SERVER['HTTP_X_CSRF_TOKEN'] = $token;
        if (!csrf_request_is_valid($_SESSION['csrf_token'] ?? null, $_POST, $_SERVER)) { throw new LogicException('csrf_header'); }
        foreach (array('javascript:alert(1)', 'data:text/html,test', 'ftp://example.invalid', '//example.invalid', 'https://user@example.invalid') as $bad) {
            if (\App\Support\Validation::httpUrl($bad)) { throw new LogicException('url_scheme'); }
        }
        if (!\App\Support\Validation::httpUrl('https://example.invalid/path?x=1&y=2') || !\App\Support\Validation::httpUrl('http://example.invalid/')) { throw new LogicException('url_valid'); }
        if (validated_http_url('https://example.invalid/?x=1&amp;y=2') !== 'https://example.invalid/?x=1&y=2') { throw new LogicException('url_legacy'); }
        $escaped = safe_output('"<script>alert(1)</script>');
        if (str_contains($escaped, '<') || str_contains($escaped, '"') || safe_output("\xFF") === '') { throw new LogicException('html_escape'); }
        if (safe_output('Id&eacute;e') !== "Id\xC3\xA9e") { throw new LogicException('html_legacy'); }
        '''
        (directory / "helper_checks.php").write_text(helper_checks, encoding="utf-8")
        result = subprocess.run([PHP, "-n", "-d", "allow_url_fopen=0", "-d", "disable_functions=mail", str(directory / "helper_checks.php")],
                                cwd=directory, capture_output=True, timeout=10,
                                creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
        if result.returncode:
            raise AssertionError("CSRF/HTML/URL helper checks failed")

        def case(page, post, **options):
            nonlocal checked
            source = (ROOT / "pages" / page / "index.php").read_text(encoding="utf-8").split("?>", 1)[0]
            if page == "idees":
                source = source[:source.index("$accesPublic =")]
            if page == "modif-listes":
                source = source[:source.index("$controller = new \\App\\Controller\\ListFormController")]
            if page == "modif-idees":
                source = source[:source.index("$controller = new \\App\\Controller\\IdeaFormController")]
            if page == "compte":
                source = source[:source.index("$controller = new \\App\\Controller\\ProfileController")]
            source = "\n".join(line for line in source.splitlines()
                               if not line.strip().startswith(("include(", "require_once __DIR__")))
            (directory / "controller.php").write_text(source, encoding="utf-8")
            creating = page == "modif-listes" and "Nom" in post and post.get("save", "") in ("", "0")
            config = {"post": post, "get": {} if creating else {"liste": "a" * 32}, **options}
            (directory / "config.json").write_text(json.dumps(config), encoding="utf-8")
            result = subprocess.run([PHP, "-n", "-d", "allow_url_fopen=0", "-d", "disable_functions=mail", "-d",
                                     "session.save_path=" + str(directory / "sessions"), str(directory / "run.php")],
                                    cwd=directory, capture_output=True, timeout=10,
                                    creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
            if result.returncode:
                raise AssertionError("Fixture process failed: " + page)
            checked += 1
            return json.loads((directory / "result.json").read_text(encoding="utf-8"))

        create = {"Nom": "Test", "Partage": "public", "Co-propri\u00e9taire": "user2@example.invalid"}
        result = case("modif-listes", create)
        assert result["failure"] is None and result["events"][-1] == "commit"
        rights = [row for row in result["after"]["rights"] if row["id_liste"] == 77]
        assert {(row["id_compte"], row["type"]) for row in rights} == {(1, "proprietaire"), (2, "proprietaire"), (3, "moderateur")}
        assert len(rights) == 3 and len(result["after"]["lists"]["77"]["lien_partage"]) == 32
        assert result["after"]["lists"]["10"] == result["before"]["lists"]["10"]
        for stage in ("insert_list", "insert_owner", "insert_coowner", "insert_admin"):
            result = case("modif-listes", create, fail=stage)
            assert result["failure"] == "injected:" + stage and result["before"] == result["after"] and result["events"][-1] == "rollback"
        for options in ({"invalid_insert_id": True},):
            result = case("modif-listes", create, **options)
            assert result["failure"] and result["before"] == result["after"] and result["events"][-1] == "rollback"
        result = case("modif-listes", {**create, "Co-propri\u00e9taire": "user4@example.invalid"})
        assert result["failure"] is None and result["before"] == result["after"]
        for visibility in ("prive", "limite", "public"):
            for target in ("prive", "limite", "public"):
                post = {"Nom": "After", "save": "10", "Partage": target}
                result = case("modif-listes", post, visibility=visibility)
                assert result["failure"] is None and result["events"][-1] == "commit"
                assert result["after"]["lists"]["10"]["partage"] == target
                owners = [r for r in result["after"]["rights"] if r["id_liste"] == 10 and r["type"] == "proprietaire"]
                assert len(owners) == 2 and result["after"]["lists"]["20"] == result["before"]["lists"]["20"]
        update = {"Nom": "After", "save": "10", "Partage": "public"}
        for stage in ("insert_admin", "update_list"):
            result = case("modif-listes", update, visibility="prive", fail=stage)
            assert result["failure"] == "injected:" + stage and result["before"] == result["after"]
        result = case("modif-listes", {**update, "Partage": "prive"}, fail="update_list")
        assert result["before"] == result["after"] and result["events"][-1] == "rollback"
        for post in (update, {"delete": "10"}):
            for extra in ({"lost_right": True}, {"user": 5}):
                result = case("modif-listes", post, **extra)
                assert result["failure"] is None and result["before"] == result["after"]
        for stage in ("delete_rights", "soft_delete"):
            result = case("modif-listes", {"delete": "10"}, fail=stage)
            assert result["failure"] == "injected:" + stage and result["before"] == result["after"]
        result = case("modif-listes", {"delete": "10"})
        assert result["failure"] is None and result["after"]["lists"]["10"]["deleted_to"]
        assert not any(r["id_liste"] == 10 for r in result["after"]["rights"])
        for post in ({"delete": "20"}, {**update, "save": "20"}):
            result = case("modif-listes", post)
            assert result["before"] == result["after"] and not result["events"]

        for new_password in ("", "new-fixture-password"):
            profile = {"Mail": "free@example.invalid", "MDP": "fixture-password", "NewMDP": new_password, "Pr\u00e9nom": "After", "Nom": "After"}
            result = case("compte", profile)
            assert result["failure"] is None and result["after"]["accounts"]["1"]["mail"] == profile["Mail"]
            assert result["before"]["accounts"]["2"] == result["after"]["accounts"]["2"]
            for extra in ({"zero_update": True}, {"account_deleted": True}):
                result = case("compte", profile, **extra)
                assert result["before"] == result["after"] and result["info"] != "Vos informations ont bien \u00e9t\u00e9 modifi\u00e9es."
            for change in ({"Mail": "user2@example.invalid"}, {"MDP": "wrong"}):
                result = case("compte", {**profile, **change})
                assert result["before"] == result["after"] and result["events"] == ["begin", "rollback"] and not result["failure"]

        idea = {"Nom": "Idea", "Commentaire": "", "Lien": "", "Prix": ""}
        for user in (3, 5):
            result = case("modif-idees", idea, user=user)
            assert result["failure"] is None and not result["after"]["ideas"]
        for reserved in (False, True):
            result = case("modif-idees", {**idea, **({"AchatFrom": "1"} if reserved else {})}, user=5, moderator=True)
            assert result["failure"] is None and len(result["after"]["ideas"]) == 1
            assert result["after"]["ideas"][0][4] == (5 if reserved else None)
        result = case("modif-idees", idea)
        assert result["failure"] is None and len(result["after"]["ideas"]) == 1

        reserve = {"AchatFrom": "101", "reservation": "1"}
        result = case("idees", reserve, user=5)
        assert result["failure"] is None and result["after"]["reservations"]["101"]["buy_from"] == 5
        for extra in ({"user": 1}, {"user": 5, "moderator": True}, {"user": 5, "list_deleted": True},
                      {"user": 5, "reservation_state": {"buy_from": 6}}, {"user": 5, "reservation_state": {"is_buy": 1}},
                      {"user": 5, "reservation_state": {"deleted_to": "2020-01-01"}}):
            result = case("idees", reserve, **extra)
            assert result["failure"] is None and result["before"] == result["after"]
        result = case("idees", {"AchatFrom": "102", "reservation": "1"}, user=5)
        assert result["failure"] is None and result["before"] == result["after"]
        for reserver in (5, 6):
            result = case("idees", {"AchatFrom": "101"}, user=5, reservation_state={"buy_from": reserver})
            assert result["failure"] is None and result["after"]["reservations"]["101"]["buy_from"] == (None if reserver == 5 else 6)
        for save in ("", "0"):
            result = case("modif-listes", {**create, "save": save})
            assert not result["failure"] and "77" in result["after"]["lists"]
            result = case("modif-idees", {**idea, "save": save})
            assert not result["failure"] and result["after"]["ideas"] and result["events"][-1] == "commit"
        for page, data in (("modif-listes", create), ("modif-idees", idea), ("compte", profile)):
            result = case(page, {**data, "Nom": []})
            assert not result["failure"] and result["before"] == result["after"]
        for mail in ("user4@example.invalid", [], "bad"):
            result = case("compte", {**profile, "Mail": mail})
            assert not result["failure"] and result["before"] == result["after"]
        result = case("compte", profile, fail="invalidate_tokens")
        assert result["before"] == result["after"] and result["events"][-1] == "rollback"
        for visibility in ("prive", "public", "limite"):
            result = case("modif-listes", {"share": "10", "share_email": "user3@example.invalid"}, visibility=visibility)
            assert not result["failure"] and (result["before"] != result["after"]) == (visibility == "limite")
        for post in ({"new_droit_auth_id": "3", "new_droit": "moderateur"}, {"share_delete": "3"}):
            result = case("modif-listes", post)
            assert not result["failure"] and result["before"] != result["after"] and result["events"][-1] == "commit"
            extra_fields = {"share_email": ["ignored"]}
            if "share_delete" in post:
                extra_fields["new_droit"] = ["ignored"]
            result = case("modif-listes", {**post, **extra_fields})
            assert not result["failure"] and result["before"] != result["after"] and result["events"][-1] == "commit"
            for extra in ({"lost_right": True}, {"user": 5}, {"visibility": "prive"}):
                result = case("modif-listes", post, **extra)
                assert not result["failure"] and result["before"] == result["after"]
        for post in ({"new_droit_auth_id": "4", "new_droit": "moderateur"}, {"share_delete": "4"},
                     {"new_droit_auth_id": "3", "new_droit": "proprietaire"}, {"share_delete": "2"}):
            result = case("modif-listes", post)
            assert not result["failure"] and result["before"] == result["after"]
        edit = {**idea, "save": "101", "Achat": "1"}
        reserved = {"get": {"idee": "101"}, "reservation_state": {"buy_from": 6}}
        for extra in ({"user": 5}, {"list_deleted": True}, {"user": 3}, {"account_deleted": True}, {"get": {"idee": "102"}}):
            result = case("modif-idees", edit, **{**reserved, **extra})
            assert not result["failure"] and result["before"] == result["after"]
        result = case("modif-idees", edit, **reserved)
        assert not result["failure"] and result["after"]["reservations"]["101"]["buy_from"] is None
        assert "messages" not in result["after"] and result["after"]["outbox"][:2] == ["reservation", "user6@example.invalid"]
        no_reserver = case("modif-idees", edit, get={"idee": "101"}, reservation_state={"buy_from": None})
        assert "messages" not in no_reserver["after"] and "outbox" not in no_reserver["after"]
        assert result["after"]["reservations"]["102"] == result["before"]["reservations"]["102"]
        result = case("modif-idees", {**edit, "AchatFrom": "1"}, **reserved, user=5, moderator=True)
        assert not result["failure"] and result["after"]["reservations"] == result["before"]["reservations"]
        result = case("modif-idees", {"delete": "101"}, **reserved, fail="notify")
        assert result["before"] == result["after"] and result["events"][-1] == "rollback"
        result = case("modif-idees", {"delete": "101"}, **reserved)
        assert not result["failure"] and result["after"]["notifications"] == [6] and "messages" not in result["after"]
        assert result["after"]["outbox"][3] == 6 and json.loads(result["after"]["outbox"][2])["deleted"]
        result = case("modif-idees", idea, fail="insert_idea")
        assert result["before"] == result["after"] and result["events"][-1] == "rollback"
        print(f"OK: {checked} controller scenarios + CSRF/HTML/URL helpers; PDO test double, no SQL engine or mail")
        check_mail_worker(directory)


if __name__ == "__main__":
    run_checks()
