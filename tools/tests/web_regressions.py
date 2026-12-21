"""Isolated PHP CLI requests: real pages/session/CSRF, synthetic PDO and mail.

No HTTP server, browser, real SQL, application configuration or mail transport.
PHP starts without php.ini, with remote URL streams and native mail disabled.
"""
import json
import re
from urllib.parse import urlencode
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import sys

ROOT = Path(__file__).resolve().parents[2]

HARNESS = r"""<?php
$input = json_decode(file_get_contents(__DIR__ . '/request.json'), true);
$_SERVER = array('HTTPS' => 'on', 'REQUEST_METHOD' => $input['method'], 'DOCUMENT_ROOT' => __DIR__ . '/web',
    'PHP_SELF' => '/', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '127.0.0.1');
$_GET = $input['get'];
$_POST = $input['post'];
require __DIR__ . '/web/scripts/session/index.php';
$original = session_id();
$csrf = bin2hex(random_bytes(32));
$_SESSION = array('csrf_token' => $csrf);
$_SESSION['session_started_at'] = $_SESSION['session_seen_at'] = time();
$_SESSION['admin_forms'] = ['aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa'
    => time() + (empty($input['expired_form']) ? 3600 : 0)];
if ($input['account']) {
    $_SESSION['id_compte'] = $input['account'];
    $_SESSION['fonction'] = 'admin';
}
if (!empty($input['changed'])) { $_SESSION['password_stamp'] = 'outdated'; }
if ($input['csrf'] === 'header') { $_SERVER['HTTP_X_CSRF_TOKEN'] = $csrf; }
if ($input['csrf'] === 'form') { $_POST['_csrf_token'] = $csrf; }
$events = array();
ob_start();
register_shutdown_function(static function () use ($original, $csrf) {
    global $events;
    $body = ob_get_clean();
    $cookie = session_get_cookie_params();
    $checks = array(
        'status' => http_response_code() ?: 200, 'events' => $events,
        'secure' => $cookie['secure'] && $cookie['httponly'] && $cookie['samesite'] === 'Strict' && ini_get('session.use_strict_mode'),
        'regenerated' => $original !== session_id(), 'csrf_rotated' => ($_SESSION['csrf_token'] ?? '') !== $csrf,
        'account' => $_SESSION['id_compte'] ?? null, 'role' => $_SESSION['fonction'] ?? null,
        'stamped' => isset($_SESSION['password_stamp']), 'closed' => session_status() !== PHP_SESSION_ACTIVE,
        'generic' => $body === 'Service temporairement indisponible.',
        'leak' => str_contains($body, 'fixture-private') || str_contains($body, 'Stack trace') || str_contains($body, __DIR__),
        'member' => str_contains($body, 'FixtureReader'), 'reserved' => str_contains($body, 'Réservé par') || str_contains($body, 'Déjà réservé') || str_contains($body, 'idea-row-reserved'),
        'title' => str_contains($body, 'FixtureList'), 'danger' => str_contains($body, '<svg onload=') || str_contains($body, 'href="javascript:'),
        'safe' => str_contains($body, '&lt;svg'), 'public_form' => str_contains($body, 'name="acces_public"') && str_contains($body, 'name="_csrf_token"'),
        'bought' => str_contains($body, 'Acheté par Zoé &amp; Léa'),
        'print_denied' => str_contains($body, "pas les droits nécessaires pour y accéder"),
        'create' => str_contains($body, 'name="save" value=""'), 'delete_idea' => str_contains($body, 'name="delete"'), 'admin' => str_contains($body, 'Panel Admin'),
        'queued' => str_contains($_SESSION['admin_result'] ?? '', 'mis en attente'),
    );
    if (in_array($GLOBALS['input']['route'], array('pages/admin', 'pages/listes', 'pages/idees', 'pages/modif-listes', 'pages/modif-idees', 'pages/compte', 'pages/connexion', 'pages/inscription', 'pages/reset-password'), true)) {
        preg_match('~<main\b.*?</main>~s', $body, $main);
        $checks['main'] = $main[0] ?? '';
    }
    echo json_encode($checks);
});
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });
class WebPDO extends PDO {
    private bool $active = false;
    private bool $quota = false;
    private string $hash;
    public function __construct() {
        global $input;
        $password = 'fixture&pass phrase';
        $this->hash = password_hash(!empty($input['legacy']) ? htmlentities($password) : $password, PASSWORD_BCRYPT, array('cost' => 4));
        if ($input['account'] && empty($input['changed']) && empty($input['unstamped'])) {
            $_SESSION['password_stamp'] = hash('sha256', $this->hash);
        }
    }
    public function beginTransaction(): bool { $this->active = true; return true; }
    public function inTransaction(): bool { return $this->active; }
    public function commit(): bool { global $events; if (!$this->quota) $events[] = 'commit'; $this->quota = false; $this->active = false; return true; }
    public function rollBack(): bool { global $events; $events[] = 'rollback'; $this->active = false; return true; }
    public function lastInsertId(?string $name = null): string|false { return '42'; }
    public function prepare(string $query, array $options = array()): PDOStatement|false {
        return new WebStatement($this, preg_replace('/\s+/', ' ', trim($query)));
    }
    public function run($q, $p) {
        global $events, $input;
        if (str_starts_with($q, 'INSERT INTO lic_auth_limit')) { $this->quota = in_array($p[0], ['registration', 'sharing-ip', 'sharing-account'], true); return []; }
        if (str_starts_with($q, 'SELECT attempts FROM lic_auth_limit')) { return [['attempts' => 1]]; }
        if (substr_count($q, '?') !== count($p) || (str_contains($q, 'FOR UPDATE') && !$this->active)) {
            throw new LogicException('incorrect binding or transaction');
        }
        if (str_starts_with($q, 'SELECT id, fonction, motdepasse')) {
            if (!empty($input['db_error'])) { throw new RuntimeException('fixture-private'); }
            return !empty($input['deleted']) ? array() : array(array('id' => 1, 'fonction' => $input['role'], 'motdepasse' => $this->hash));
        }
        if (str_starts_with($q, 'SELECT id, mail, password_format, motdepasse FROM')) {
            $account = array('id' => 1, 'mail' => 'historical&amp;name@example.invalid', 'motdepasse' => $this->hash);
            return !empty($input['auth_missing']) ? array()
                : (!empty($input['auth_ambiguous']) ? array($account, $account) : array($account));
        }
        if (str_starts_with($q, 'SELECT mail, password_format, motdepasse FROM')) {
            return [['mail' => empty($input['email_changed']) ? 'historical&amp;name@example.invalid' : 'new@example.invalid',
                'motdepasse' => empty($input['race']) ? $this->hash : 'changed']];
        }
        if (str_starts_with($q, 'SELECT id FROM lic_compte WHERE mail')) {
            return !empty($input['email_exists']) ? array(array('id' => 1)) : array();
        }
        if (str_starts_with($q, 'UPDATE lic_compte SET last_activity_at')) return [];
        if (str_starts_with($q, 'INSERT INTO lic_compte') || str_starts_with($q, 'UPDATE lic_compte SET motdepasse')) {
            if (str_starts_with($q, 'INSERT') && !empty($input['duplicate_email'])) {
                $error = new PDOException('fixture duplicate');
                $error->errorInfo = array('23000', 1062);
                throw $error;
            }
            $hash = str_starts_with($q, 'INSERT') ? $p[2] : $p[0];
            if (!$this->active || !password_verify('fixture&pass phrase', $hash)) { throw new LogicException('password'); }
            $events[] = 'raw_hash'; return array();
        }
        if (str_starts_with($q, 'INSERT INTO lic_connexion')) {
            if (!empty($input['history_failure'])) { throw new RuntimeException('fixture-private'); }
            $events[] = 'history:' . $p[0]; return array();
        }
        if (str_starts_with($q, 'SELECT id FROM lic_compte WHERE id = ? AND fonction')) {
            return empty($input['revoked']) ? array(array('id' => 1)) : array();
        }
        if (str_starts_with($q, 'SELECT id, mail FROM lic_compte')) {
            if (($input['deadlocks'] ?? 0) > 0) {
                $input['deadlocks']--;
                $error = new PDOException('fixture deadlock');
                $error->errorInfo = ['40001', 1213, 'fixture'];
                throw $error;
            }
            return array(array('id' => 2, 'mail' => !empty($input['missing_mail']) ? '' : 'a@example.invalid'), array('id' => 3, 'mail' => 'b@example.invalid'));
        }
        if (str_starts_with($q, 'SELECT admin_id, payload_fingerprint FROM lic_admin_submission')) {
            return empty($input['prior_admin']) ? [] : [['admin_id' => $input['prior_admin'], 'payload_fingerprint' => null]];
        }
        if (str_starts_with($q, 'INSERT INTO lic_admin_submission')) return [];
        if (str_starts_with($q, 'INSERT INTO lic_mail_outbox')) {
            if (!$this->active) throw new LogicException('enqueue outside transaction');
            $events[] = 'queue:' . $p[3];
            return [];
        }
        if (str_starts_with($q, 'UPDATE lic_mail_outbox')) return [];
        if (str_starts_with($q, 'SELECT kind, recipient, payload, recipient_account_id')) return [$GLOBALS['queue'][$p[0]]];
        if (str_starts_with($q, 'SELECT mail FROM lic_compte') && str_contains($q, 'LOCK IN SHARE MODE') && $this->active) {
            return [['mail' => $p[0] === 2 ? 'a@example.invalid' : 'b@example.invalid']];
        }
        if (str_starts_with($q, 'INSERT INTO lic_notif')) {
            if (!empty($input['notification_error']) && $p[0] == 3) { throw new RuntimeException('fixture-private'); }
            $events[] = 'notify:' . $p[0]; return array();
        }
        if (str_starts_with($q, 'UPDATE lic_notif')) {
            if ($p !== array('8', 1) || !str_contains($q, 'id_compte = ?')) { throw new LogicException('notif_scope'); }
            $events[] = 'ack'; return array();
        }
        if (str_starts_with($q, 'SELECT lic_liste.nom as nom')) {
            if ($p != [1]) { throw new LogicException('list_scope'); }
            return isset($input['owners']) ? [['id' => 10, 'nom' => 'Id&eacute;e & <Test>', 'lien_partage' => 'a /&?']] : [];
        }
        if (str_starts_with($q, 'SELECT lic_compte.prenom') && isset($input['owners'])) {
            if ($p !== [10]) { throw new LogicException('owner_scope'); }
            return $input['owners'];
        }
        if (str_starts_with($q, 'SELECT lic_liste.id, lic_liste.partage FROM lic_liste')) {
            $events[] = 'owned';
            return empty($input['absent']) && $input['right'] === 'proprietaire'
                ? array(array('id' => 10, 'partage' => $input['visibility'] ?? 'limite')) : array();
        }
        if (str_starts_with($q, 'SELECT lic_liste.id, lic_liste.nom, lic_liste.partage')
            && str_contains($q, 'FROM lic_autorisation INNER JOIN lic_liste')) {
            $events[] = 'editable';
            return empty($input['absent']) && $input['right'] === 'proprietaire'
                ? array(array('id' => 10, 'nom' => 'Liste <test>', 'partage' => $input['visibility'] ?? 'limite', 'droit' => 'proprietaire'))
                : array();
        }
        if ($input['route'] === 'pages/modif-listes' && str_starts_with($q, 'SELECT id,prenom,nom,mail')) {
            $events[] = 'candidates';
            return array(array('id' => 2, 'prenom' => 'Zoé', 'nom' => 'Test', 'mail' => 'a@example.invalid'));
        }
        if ($input['route'] === 'pages/admin' && str_starts_with($q, 'SELECT id,prenom,nom,mail')) {
            return array(array('id' => 2, 'prenom' => 'Zoé <test>', 'nom' => 'Fixture', 'mail' => 'a@example.invalid'));
        }
        if (str_starts_with($q, 'SELECT lic_compte.id as compteId')) {
            $events[] = 'rights';
            return $input['rights'] ?? array(array('compteId' => 2, 'authId' => 3, 'mail' => 'a@example.invalid',
                'prenom' => 'Personne', 'nom' => 'Fixture', 'droit' => 'lecteur', 'created_to' => '2020-01-02 12:00:00', 'fonction' => 'client'));
        }
        if (str_starts_with($q, 'SELECT lic_liste.id, lic_liste.nom, lic_liste.partage')) {
            if (!str_contains($q, 'ORDER BY (lic_autorisation.type = "proprietaire") DESC')) { throw new LogicException('owner_priority'); }
            return !empty($input['absent']) ? array() : array(array('id' => 10, 'nom' => 'FixtureList',
                'partage' => 'public', 'droit' => $input['right']));
        }
        if (str_starts_with($q, 'INSERT INTO lic_autorisation')) {
            if (!$this->active || !str_contains($q, '"lecteur"')) { throw new LogicException('public_grant'); }
            $events[] = 'grant'; return array();
        }
        if (str_starts_with($q, 'SELECT lic_autorisation.type as droit')) {
            return array(array('id' => 101, 'nom' => 'Idea <test>', 'partage' => 'link', 'droit' => $input['right'],
                'is_buy' => $input['idea_bought'] ?? 0, 'buy_from' => $input['idea_reserver'] ?? 6));
        }
        if (str_contains($q, 'FROM lic_idee WHERE id_liste')) {
            if (!str_contains($q, 'THEN NULL ELSE buy_from') || $p !== array($input['right'] ?? 'lecteur', 10)) { throw new LogicException('privacy'); }
            // Même si le pilote renvoie un identifiant, le rendu doit rester confidentiel.
            if (!empty($input['ideas_empty'])) { return array(); }
            return array(array('id' => 101, 'nom' => $input['idea_name'] ?? '<svg onload=1>', 'commentaire' => 'test', 'lien' => $input['idea_url'] ?? 'javascript:bad',
                'price' => '10', 'is_buy' => !empty($input['bought']), 'buy_from' => array_key_exists('reserver', $input) ? $input['reserver'] : 6));
        }
        if (str_starts_with($q, 'SELECT prenom FROM lic_compte')) { $events[] = 'lookup'; return array(array('prenom' => 'FixtureReader')); }
        if (str_starts_with($q, 'SELECT prenom,nom,mail FROM lic_compte')) {
            if ($p !== [1]) { throw new LogicException('profile_scope'); }
            $events[] = 'profile';
            return empty($input['profile_missing'])
                ? [['prenom' => 'Zo&eacute; <test>', 'nom' => 'Fixture', 'mail' => 'a@example.invalid']] : [];
        }
        if (str_starts_with($q, 'SELECT connected_to,adresse_ip_v4 FROM lic_connexion')) {
            if ($p !== [1]) { throw new LogicException('history_scope'); }
            $events[] = 'connections';
            return empty($input['history_empty']) ? [['connected_to' => '2020-01-02 12:34:56', 'adresse_ip_v4' => '127.0.0.1']] : [];
        }
        if (str_contains($q, 'FROM lic_notif') || str_starts_with($q, 'SELECT id,prenom,nom,mail')
            || str_starts_with($q, 'SELECT lic_compte.prenom')) { return array(); }
        throw new LogicException('unexpected_query');
    }
}
class WebStatement extends PDOStatement {
    private array $rows = array();
    public function __construct(private WebPDO $db, private string $q) {}
    public function execute(?array $params = null): bool { $this->rows = $this->db->run($this->q, $params ?? array()); return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed { return array_shift($this->rows) ?? false; }
    public function fetchColumn(int $column = 0): mixed { $r=array_shift($this->rows); return $r ? array_values($r)[$column] : false; }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array { return $this->rows; }
    public function closeCursor(): bool { return true; }
    public function rowCount(): int { return 1; }
}
function fixture_mail($to, $subject, $body, $headers) {
    global $input, $events;
    if (str_contains($body, '<svg onload=') || !str_contains($headers, 'Bcc: c@example.invalid')) {
        throw new LogicException('mail_html_or_headers');
    }
    $events[] = 'mail';
    return empty($input['mail_error']);
}
chdir(__DIR__ . '/web/' . $input['route']);
require $input['file'];
"""


def check_cgi(base):
    """Inspect real CGI headers and session files. HTTPS is simulated, no listener."""
    cgi = shutil.which("php-cgi")
    if not cgi:
        print("SKIP: php-cgi unavailable; cookie headers not verified")
        return
    web = base / "web"
    (web / "start.php").write_text(
        "<?php require 'scripts/session/index.php'; require 'scripts/csrf/index.php';"
        "$_SESSION['id_compte'] = 1; echo csrf_token();", encoding="utf-8")

    def request(script, cookie="", post=None, https="on"):
        body = urlencode(post or {}).encode()
        target = web / script
        env = {
            **os.environ, "REDIRECT_STATUS": "200", "REQUEST_METHOD": "POST" if post is not None else "GET",
            "SCRIPT_FILENAME": str(target), "SCRIPT_NAME": "/" + script, "DOCUMENT_ROOT": str(web),
            "REQUEST_URI": "/" + script, "SERVER_PROTOCOL": "HTTP/1.1", "SERVER_NAME": "test.invalid",
            "HTTP_COOKIE": cookie, "HTTPS": https, "CONTENT_LENGTH": str(len(body)),
            "CONTENT_TYPE": "application/x-www-form-urlencoded", "LIC_CONFIG_FILE": "",
        }
        result = subprocess.run([cgi, "-n", "-d", "disable_functions=mail", "-d", "allow_url_fopen=0",
                                 "-d", "session.save_path=" + str(base / "sessions")], cwd=target.parent,
                                env=env, input=body, capture_output=True, timeout=15,
                                creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
        assert not result.returncode, "CGI request failed"
        headers, _, content = result.stdout.decode().replace("\r\n", "\n").partition("\n\n")
        return headers.lower(), content

    headers, token = request("start.php")
    assert re.fullmatch("[a-f0-9]{64}", token) and all(key in headers for key in ("secure", "httponly", "samesite=strict"))
    cookie = "PHPSESSID=" + re.search(r"set-cookie: phpsessid=([^;]+)", headers)[1]
    session = base / "sessions" / ("sess_" + cookie.split("=")[1])
    assert session.is_file()
    logout = "scripts/deconnexion/index.php"
    assert "status: 405" in request(logout, cookie)[0]
    assert "status: 403" in request(logout, cookie, {})[0]
    assert "status: 307" in request(logout, cookie, {}, https="off")[0] and session.is_file()
    headers, _ = request(logout, cookie, {"_csrf_token": token})
    assert "status: 303" in headers and "max-age=0" in headers and not session.exists()
    assert "status: 403" in request(logout, cookie, {"_csrf_token": token})[0]
    headers, content = request("pages/connexion/index.php")
    assert "status: 503" in headers and content == "Service temporairement indisponible."
    print("OK: 7 CGI requests; cookie attributes, logout, replay, generic 503 (simulated HTTPS)")


def check_snapshot_links(base):
    source = base / "snapshot-source"
    (source / "tools/local").mkdir(parents=True)
    shutil.copyfile(ROOT / "tools/local/fixture-captcha.js", source / "tools/local/fixture-captcha.js")
    (source / ".htaccess").touch()
    origin = "https://localhost:8443"
    local = [origin + suffix for suffix in ("", "/", "/pages/listes/", "?test=1", "#main")]
    external = [origin + ".example.invalid/", origin + "@example.invalid/", origin + "0/",
                "https://localhost:8444/", "https://example.invalid/"]
    links = local + external + ["https://family.matthieudevilliers.fr"]
    (source / "index.php").write_text("\n".join(f'<a href="{link}">Lien</a>' for link in links), encoding="utf-8")
    dest = base / "snapshot-dest"
    subprocess.run([sys.executable, "-B", str(ROOT / "tools/local/snapshot.py"), str(source), str(dest)], check=True)
    staged = re.findall(r'href="([^"]+)"', (dest / "index.php").read_text(encoding="utf-8"))
    assert staged == local + ["#external-link-disabled"] * len(external) + [origin]
    print(f"OK: {len(links)} isolated snapshot link checks")


def run_checks():
    checked = 0
    with tempfile.TemporaryDirectory(prefix="lic-web-") as directory:
        base = Path(directory)
        web = base / "web"
        for folder in ("scripts", "pages", "widgets", "src", "templates"):
            for path in (ROOT / folder).rglob("*.php"):
                target = web / path.relative_to(ROOT)
                target.parent.mkdir(parents=True, exist_ok=True)
                source = path.read_text(encoding="utf-8")
                if path.parent.name == "verif":
                    start = source.index("$bdd = new PDO(")
                    source = source[:start] + "$bdd = new WebPDO();\n" + source[source.index("unset($database);"):]
                if path.parent.name == "mail":
                    assert source.count("return mail(") == 1
                    source = source.replace("return mail(", "return fixture_mail(")
                assert "new PDO(" not in source
                target.write_text(source, encoding="utf-8")
        autoload = web / "build" / "phase3-vendor" / "autoload.php"
        autoload.parent.mkdir(parents=True)
        autoload.write_text(
            "<?php spl_autoload_register(static function ($class) {"
            " if (str_starts_with($class, 'App\\\\')) {"
            " require __DIR__ . '/../../src/' . str_replace('\\\\', '/', substr($class, 4)) . '.php';"
            " } });", encoding="utf-8")
        (base / "sessions").mkdir()
        (base / "run.php").write_text(HARNESS, encoding="utf-8")
        config = {
            "database": {"host": "db.invalid", "port": 3306, "name": "fixture", "user": "fixture", "password": "fixture-private"},
            "mail": {"transport": "native", "from": "a@example.invalid", "reply_to": "b@example.invalid", "webmaster": "c@example.invalid"},
            "recaptcha": {"site_key": "test", "secret_key": "fixture-private"},
        }
        private = base / "private.json"
        private.write_text(json.dumps(config), encoding="utf-8")

        def case(route, post=None, *, get=None, account=1, role="client", csrf="form", right="proprietaire",
                 path=private, file="index.php", **extra):
            nonlocal checked
            params = dict(route=route, file=file, method="POST" if post is not None else "GET",
                          post=post or {}, get=get or {}, account=account, role=role, csrf=csrf, right=right, **extra)
            (base / "request.json").write_text(json.dumps(params), encoding="utf-8")
            env = {**os.environ, "LIC_CONFIG_FILE": str(path)}
            result = subprocess.run([shutil.which("php"), "-n", "-d", "disable_functions=mail",
                                     "-d", "allow_url_fopen=0", "-d", "session.save_path=" + str(base / "sessions"),
                                     str(base / "run.php")], env=env, cwd=base, timeout=15, capture_output=True,
                                    creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
            assert result.returncode == 0, (route, checked)
            value = json.loads(result.stdout)
            assert not value["leak"] and value["secure"], (route, checked)
            checked += 1
            return value

        lists = "pages/listes"
        guest = case(lists, account=None)
        assert guest["status"] == 302 and not guest["main"], guest
        empty = case(lists)
        assert empty["status"] == 200 and ">Mes listes</h1>" in empty["main"] and "<li " not in empty["main"]
        me = {"id": "1", "prenom": "Moi"}
        amy = {"id": 2, "prenom": "Am&eacute;lie & <A>"}
        bob = {"id": 3, "prenom": "Bob"}
        cam = {"id": 4, "prenom": "Cam"}
        you = "<strong>&thinsp;vous&thinsp;</strong>"
        name = "Amélie &amp; &lt;A&gt;"
        for owners, label in (([], ""), ([me], you), ([amy], name), ([amy, me], name + " et " + you),
                              ([me, bob], you + " et Bob"), ([amy, bob, me], you + " et 2 autres"),
                              ([amy, bob, cam], name + " et 2 autres")):
            result = case(lists, owners=owners)
            main = result["main"]
            assert result["status"] == 200 and main.count('class="list-card"') == 1
            assert 'href="https://family.matthieudevilliers.fr/pages/idees/?liste=a%20%2F%26%3F"' in main
            assert ">Idée &amp; &lt;Test&gt;</span>" in main
            assert re.search(r'<small class="list-card-owners">de\s*' + re.escape(label) + r'\s*</small>', main)

        page = "pages/connexion"
        profile = case("pages/compte")
        assert profile["events"] == ["profile", "connections"]
        assert "Zoé &lt;test&gt; FIXTURE" in profile["main"] and "02/01/2020 12:34:56" in profile["main"]
        assert "Aucune connexion enregistrée" in case("pages/compte", history_empty=True)["main"]
        invalid_profile = case("pages/compte", {"Prénom": "A &amp; <B>", "Nom": "Test",
                                                 "Mail": "bad", "MDP": "secret-fixture"})
        assert 'value="A &amp;amp; &lt;B&gt;"' in invalid_profile["main"]
        assert 'aria-invalid="true"' in invalid_profile["main"] and "secret-fixture" not in invalid_profile["main"]
        missing_profile = case("pages/compte", profile_missing=True)
        assert missing_profile["events"] == ["profile"]
        credentials = {"Mail": "test@example.invalid", "MDP": "fixture&pass phrase"}
        for legacy in (False, True):
            v = case(page, credentials, legacy=legacy, account=None)
            assert v["account"] == 1 and v["stamped"] and v["regenerated"] and v["csrf_rotated"]
            assert v["events"] == ["commit", "history:1", "commit"]
        for bad in ([], "", "wrong", "pass\0bad"):
            v = case(page, {**credentials, "MDP": bad}, account=None)
            assert v["events"] == ["commit"] and not v["account"] and v["status"] == 200
        for state_change in ("race", "email_changed"):
            v = case(page, credentials, account=None, legacy=True, **{state_change: True})
            assert not v["account"] and v["events"] == ["commit", "rollback"]
        for options in ({"auth_missing": True}, {"auth_ambiguous": True}):
            v = case(page, credentials, account=None, **options)
            assert not v["account"] and v["events"] == ["commit"]
        v = case(page, credentials, account=None, history_failure=True, legacy=True)
        assert v["generic"] and v["status"] == 503 and not v["account"]
        assert v["events"] == ["commit", "rollback"]
        signup = {**credentials, "Nom": "Test", "Prénom": "Bob", "CGU": "on"}
        v = case("pages/inscription", signup, account=None)
        assert v["account"] == "42" and v["regenerated"] and v["csrf_rotated"] and v["events"] == ["raw_hash", "history:42", "commit"]
        v = case("pages/inscription", signup, account=None, history_failure=True)
        assert v["generic"] and v["status"] == 503 and not v["account"] and v["events"][-1] == "rollback"
        v = case("pages/inscription", signup, account=None, email_exists=True)
        assert not v["account"] and not v["events"] and v["status"] == 200
        assert "déjà utilisée" not in v["main"]
        assert 'value="test@example.invalid"' in v["main"] and 'aria-invalid="true"' in v["main"]
        assert 'checked' in v["main"] and "fixture&amp;pass" not in v["main"]
        invalid_signup = case("pages/inscription", {**signup, "Prénom": "A &amp; <B>", "MDP": "a" * 73}, account=None)
        assert 'value="A &amp;amp; &lt;B&gt;"' in invalid_signup["main"] and "a" * 73 not in invalid_signup["main"]
        v = case("pages/inscription", signup, account=None, duplicate_email=True)
        assert not v["account"] and v["events"] == ["rollback"] and v["status"] == 200
        for fields in ({"CGU": ""}, {"Prénom": []}, {"MDP": "a" * 73}):
            v = case("pages/inscription", {**signup, **fields}, account=None)
            assert not v["account"] and not v["events"]
        for options in ({"deleted": True}, {"account": ["1"]}, {"changed": True}, {"unstamped": True}):
            v = case("pages/admin", **options)
            assert v["regenerated"] and not v["account"] and not v["role"] and not v["admin"]
        assert not case("pages/admin")["admin"]
        admin_page = case("pages/admin", role="admin")
        assert admin_page["admin"] and 'value="2">Zoé &lt;test&gt; FIXTURE - a@example.invalid</option>' in admin_page["main"]
        assert 'name="_csrf_token"' in admin_page["main"] and 'value="tous"' in admin_page["main"]
        v = case("pages/admin", db_error=True)
        assert not v["admin"] and v["generic"] and v["status"] == 503
        admin = {"Comptes": ["tous"], "Titre": "<svg onload=1>", "Message": "Test", "submission": "a" * 64}
        for invalid_form in ({"expired_form": True}, {}):
            forged = admin if invalid_form else {**admin, "submission": "b" * 64}
            v = case("pages/admin", forged, role="admin", **invalid_form)
            assert v["status"] == 400 and not v["events"] and "formulaire a expiré" in v["main"]
        v = case("pages/admin", admin, role="admin")
        queued_events = ["notify:2", "notify:3", "queue:2", "queue:3", "commit"]
        assert v["events"] == queued_events and v["queued"]
        v = case("pages/admin", admin, role="admin", deadlocks=1)
        assert v["events"] == ["rollback", *queued_events] and v["queued"]
        v = case("pages/admin", admin, role="admin", deadlocks=3)
        assert v["status"] == 503 and v["events"] == ["rollback"] * 3 and not v["queued"]
        v = case("pages/admin", admin, role="admin", mail_error=True)
        assert v["queued"] and v["events"] == queued_events
        v = case("pages/admin", admin, role="admin", missing_mail=True)
        assert v["events"] == ["notify:2", "notify:3", "queue:3", "commit"]
        for owner, status in ((1, 409), (9, 403)):
            v = case("pages/admin", admin, role="admin", prior_admin=owner)
            assert v["status"] == status and v["events"] == ["rollback"]
            if status == 409:
                assert "nouveau formulaire" in v["main"] and 'value="' + "a" * 64 + '"' not in v["main"]
        v = case("pages/admin", admin, role="admin", notification_error=True)
        assert v["status"] == 503 and "Vos saisies" in v["main"] and v["events"] == ["notify:2", "rollback"]
        v = case("pages/admin", admin, role="admin", revoked=True)
        assert v["status"] == 403 and v["events"] == ["rollback"]
        for ids in (["2", "tous"], ["2", "2"], "2", ["2abc"], [[]]):
            v = case("pages/admin", {**admin, "Comptes": ids}, role="admin")
            assert v["status"] == 400 and not v["events"]
        link = {"liste": "old-link"}
        owner_cards = case("pages/idees", get=link)
        assert '<article class="idea-card">' in owner_cards["main"] and 'Modifier</a>' in owner_cards["main"]
        assert 'Réservé' not in owner_cards["main"] and 'Disponible' not in owner_cards["main"]
        assert '<h2>0</h2>' in case("pages/idees", get=link, idea_name="0")["main"]
        for role in ("proprietaire", "moderateur", "lecteur"):
            empty_ideas = case("pages/idees", get=link, right=role, ideas_empty=True)
            assert "Aucune idée pour le moment" in empty_ideas["main"]
            assert ("Ajouter une idée" in empty_ideas["main"]) == (role != "lecteur")
        for reserver, label in ((None, "Réserver"), (1, "Annuler ma réservation"), (6, "Réservation indisponible")):
            reader_card = case("pages/idees", get=link, right="lecteur", reserver=reserver)
            assert label in reader_card["main"]
            assert ('name="AchatFrom"' in reader_card["main"]) == (reserver != 6)
            if reserver is None:
                assert 'name="reservation" value="1"' in reader_card["main"] and 'name="_csrf_token"' in reader_card["main"]
        linked = case("pages/idees", get=link, idea_url="https://example.invalid/?a=1&b=2")
        assert 'href="https://example.invalid/?a=1&amp;b=2"' in linked["main"] and 'rel="noopener noreferrer"' in linked["main"]
        for route in ("pages/idees", "pages/print-liste"):
            v = case(route, get=link)
            assert v["safe"] and not v["danger"] and not v["member"] and not v["reserved"] and not v["events"]
            for role in ("lecteur", "moderateur"):
                v = case(route, get=link, right=role)
                assert v["safe"] and v["member"] and v["reserved"] and v["events"] == ["lookup"]
            v = case(route, get=link, bought=True, owners=[{"id": 1, "prenom": "Zoé & Léa"}])
            assert v["bought"] and not v["member"] and not v["events"]
            v = case(route, get=link, absent=True)
            assert not v["title"] and not v["member"] and not v["safe"]
        for options in ({"get": link, "right": None}, {"get": {"liste": []}}, {}):
            v = case("pages/print-liste", **options)
            assert v["status"] == 200 and v["print_denied"] and not v["events"] and not v["safe"]
        owner_idea = case("pages/modif-idees", get={"idee": "101"})
        moderator_idea = case("pages/modif-idees", get={"idee": "101"}, right="moderateur")
        assert owner_idea["status"] == 200 and owner_idea["delete_idea"] and not owner_idea["reserved"]
        assert moderator_idea["status"] == 200 and not moderator_idea["delete_idea"]
        assert 'Idea &lt;test&gt;' in owner_idea["main"] and 'name="Achat"' in owner_idea["main"]
        assert 'aria-describedby="aide-lien"' in owner_idea["main"]
        assert 'formnovalidate hidden data-confirm-title=' in owner_idea["main"] and 'class="confirmation-fallback"' in owner_idea["main"]
        assert "Déjà réservé" in moderator_idea["main"] and "checked disabled" in moderator_idea["main"]
        mine = case("pages/modif-idees", get={"idee": "101"}, right="moderateur", idea_reserver=1)
        assert "Je réserve cette idée" in mine["main"] and 'id="LabelAchat" checked' in mine["main"]
        bought = case("pages/modif-idees", get={"idee": "101"}, right="moderateur", idea_bought=1)
        assert "Déjà acheté par le propriétaire" in bought["main"]
        denied_idea = case("pages/modif-idees", get={"idee": "101"}, right="lecteur")
        assert denied_idea["status"] == 302 and not denied_idea["main"]
        assert case("pages/modif-idees", get=link)["create"]
        invalid_idea = {"save": "101", "Nom": "Essai &amp; <test>", "Commentaire": "À conserver",
                        "Prix": "10", "Lien": "javascript:alert(1)", "Achat": "1"}
        invalid = case("pages/modif-idees", invalid_idea, get={"idee": "101"})
        assert invalid["status"] == 400 and not invalid["events"]
        assert 'value="Essai &amp;amp; &lt;test&gt;"' in invalid["main"]
        assert 'value="À conserver"' in invalid["main"] and 'value="10"' in invalid["main"]
        assert 'aria-describedby="aide-lien erreur-idee" aria-invalid="true" autofocus' in invalid["main"]
        assert 'id="LabelAchat" checked' in invalid["main"]
        invalid_name = case("pages/modif-idees", {**invalid_idea, "Nom": " ", "Lien": ""}, get={"idee": "101"})
        assert invalid_name["status"] == 400 and 'aria-invalid="true" aria-describedby="erreur-idee" autofocus' in invalid_name["main"]
        for rejected in (invalid, invalid_name):
            assert 'data-confirm-title="Supprimer l’idée « Idea &lt;test&gt; » ?"' in rejected["main"]
            assert "<p>Supprimer « Idea &lt;test&gt; » ?" in rejected["main"]
        denied_invalid = case("pages/modif-idees", invalid_idea, get={"idee": "101"}, right="lecteur")
        assert denied_invalid["status"] == 302 and not denied_invalid["main"] and not denied_invalid["events"]
        list_form = "pages/modif-listes"
        assert case(list_form)["create"]
        duo = case(list_form, get={"type": "duo"})
        assert duo["events"] == [] and "a@example.invalid" not in duo["main"] and 'name="Co-propriétaire"' in duo["main"]
        owner = case(list_form, get=link)
        assert owner["events"] == ["editable", "rights"] and "Liste &lt;test&gt;" in owner["main"]
        assert 'for="LabelNom"' in owner["main"] and 'for="share-email"' in owner["main"]
        cancelled = case(list_form, {"cancel": "1", "Nom": ""}, get=link)
        assert cancelled["status"] == 302 and not cancelled["events"]
        conflicting = case(list_form, {"cancel": "1", "delete": "10", "Nom": ""}, get=link)
        assert conflicting["status"] == 400 and not conflicting["events"]
        wrong_list = case(list_form, {"delete": "11", "Nom": ""}, get=link)
        assert wrong_list["status"] == 302 and "commit" not in wrong_list["events"]
        assert 'formnovalidate hidden data-confirm-title=' in owner["main"] and 'class="confirmation-fallback"' in owner["main"]
        assert "a@example.invalid" not in owner["main"] and "02/01/2020 12:00:00" in owner["main"]
        invalid_list = {"save": "10", "Nom": "   ", "Partage": "public"}
        invalid = case(list_form, invalid_list, get=link)
        assert invalid["status"] == 400 and "commit" not in invalid["events"]
        assert 'value="   "' in invalid["main"] and 'aria-invalid="true" aria-describedby="erreur-nom-liste" autofocus' in invalid["main"]
        assert 'selected value="public"' in invalid["main"]
        denied = case(list_form, invalid_list, get=link, right="lecteur")
        assert denied["status"] == 302 and not denied["main"]
        invalid_duo = case(list_form, {"save": "0", "Nom": " ", "Partage": "limite", "Co-propriétaire": "person@example.invalid"}, get={"type": "duo"})
        assert invalid_duo["status"] == 400 and 'value="person@example.invalid"' in invalid_duo["main"]
        assert 'selected value="limite"' in invalid_duo["main"] and "commit" not in invalid_duo["events"]
        invalid_visibility = case(list_form, {"save": "10", "Nom": "Essai", "Partage": "invalid"}, get=link)
        assert invalid_visibility["status"] == 400 and "commit" not in invalid_visibility["events"]
        assert 'value="Essai"' in invalid_visibility["main"] and 'aria-describedby="erreur-visibilite" autofocus' in invalid_visibility["main"]
        for rejected in (invalid, invalid_visibility):
            assert 'data-confirm-title="Supprimer la liste « Liste &lt;test&gt; » ?"' in rejected["main"]
            assert "<p>Supprimer « Liste &lt;test&gt; » ?" in rejected["main"]
        invalid_email = case(list_form, {"share": "10", "share_email": "adresse invalide"}, get=link)
        assert invalid_email["status"] == 400 and "commit" not in invalid_email["events"]
        assert 'value="adresse invalide"' in invalid_email["main"] and 'aria-describedby="erreur-partage" autofocus' in invalid_email["main"]
        invalid_role = case(list_form, {"new_droit_auth_id": "3", "new_droit": "invalid"}, get=link)
        assert invalid_role["status"] == 400 and "commit" not in invalid_role["events"]
        assert 'aria-describedby="erreur-partage" autofocus' in invalid_role["main"]
        rights = [{"compteId": 2, "authId": 3, "mail": "a@example.invalid", "prenom": "Premier", "nom": "Fixture", "droit": "lecteur",
                   "created_to": "2020-01-02 12:00:00", "fonction": "client"},
                  {"compteId": 3, "authId": 4, "mail": "b@example.invalid", "prenom": "Deuxième", "nom": "Fixture", "droit": "moderateur",
                   "created_to": "2020-01-02 12:00:00", "fonction": "client"}]
        invalid_role = case(list_form, {"new_droit_auth_id": "3", "new_droit": "invalid"}, get=link, rights=rights)
        other_row = re.search(r'<tr>[^<]*<th scope="row">[^<]*Deuxième Fixture.*?</tr>', invalid_role["main"], re.S).group()
        assert 'selected value="moderateur"' in other_row
        for account_id, role, function, role_disabled, removal_disabled in (
            (2, "lecteur", "client", False, False),
            (2, "lecteur", "admin", True, False),
            (2, "proprietaire", "client", True, True),
            (1, "lecteur", "client", False, True),
        ):
            rights = [{"compteId": account_id, "authId": 3, "mail": "a@example.invalid",
                       "droit": role, "created_to": "2020-01-02 12:00:00", "fonction": function, "prenom": "Personne", "nom": "Fixture"}]
            main = case(list_form, get=link, rights=rights)["main"]
            select = re.search(r'<select[^>]+name="new_droit"[^>]*>', main).group()
            removal = re.search(r'<button[^>]+name="share_delete"[^>]*>', main).group()
            assert ("disabled" in select) == role_disabled and ("disabled" in removal) == removal_disabled
            assert (">ADMIN</span>" in main) == (function == "admin")
        assert case(list_form, get=link, visibility="prive")["events"] == ["editable"]
        denied = case(list_form, get={**link, "type": "duo"}, right="lecteur")
        assert denied["events"] == ["editable"] and "Vous n'avez pas les droits" in denied["main"]
        v = case("pages/idees", get=link, right=None)
        assert v["public_form"] and not v["events"]
        for csrf in ("none", "form"):
            v = case("pages/idees", {"acces_public": "1"}, get=link, right=None, csrf=csrf)
            assert v["events"] == (["grant", "commit"] if csrf == "form" else [])
            assert v["status"] == (303 if csrf == "form" else 403)
        ajax = "scripts/mark-notif-read"
        for bad in ("0", "8xyz", "9.0", [], "-1", "9223372036854775808"):
            v = case(ajax, {"notif_id": bad}, csrf="header")
            assert v["status"] == 400 and not v["events"]
        assert case(ajax, {"notif_id": "8"}, csrf="header")["events"] == ["ack"]
        assert case(ajax, {"notif_id": "8"}, csrf="none")["status"] == 403
        assert case(ajax, {"notif_id": "8", "response": "html"})["status"] == 303
        assert case(ajax, {"notif_id": "8", "response": "html"}, csrf="none")["status"] == 403
        assert case("scripts/deconnexion", path="")["status"] == 405
        assert case("scripts/deconnexion", {}, csrf="none", path="")["status"] == 403
        v = case("scripts/deconnexion", {}, path="")
        assert not v["account"] and v["closed"] and v["status"] == 303
        for code in (401, 403, 404):
            assert not case("pages/erreur", file=str(code) + ".php", account=None)["generic"]
        for path, content in ((web / "config.json", config), (base / "broken.json", {}),
                              (base / "bad-host.json", {**config, "database": {**config["database"], "host": "db;port=1"}}),
                              (base / "bad-mail.json", {**config, "mail": {**config["mail"], "from": "invalid\n"}})):
            path.write_text(json.dumps(content), encoding="utf-8")
            v = case(page, path=path, account=None)
            assert v["status"] == 503 and v["generic"]
        assert case(page, path="", account=None)["generic"]
        v = case("pages/reset-password", account=None)
        assert v["status"] == 200 and not v["generic"]
        check_cgi(base)
        check_snapshot_links(base)
        print(f"OK: {checked} isolated CLI page, session, CSRF, configuration and rendering scenarios")


if __name__ == "__main__":
    run_checks()
