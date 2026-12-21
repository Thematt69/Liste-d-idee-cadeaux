<?php
// Uniquement dans checks, données fictives, aucune configuration entrante.
require __DIR__ . '/../../scripts/config/index.php';
require __DIR__ . '/../../build/phase3-vendor/autoload.php';
$config = private_configuration()['database'];
if ([$config['host'], $config['name'], $config['user']] !== ['db', 'lic_dev', 'lic_app']) {
    throw new RuntimeException('Unexpected fixture destination');
}
$connect = static fn() => new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app', $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db = $connect();
$check = static function (bool $valid): void {
    if (!$valid) {
        throw new RuntimeException('Identity security regression');
    }
};
if (($argv[1] ?? '') === 'worker') {
    echo (int) (new App\Security\AttemptLimiter($db))->allow('recovery', '2001:db8:ffff::1');
    exit;
}
// Rejouer la migration sur des tables préexistantes, sans altérer la fixture principale.
$db->exec('CREATE TABLE probe_compte (motdepasse VARCHAR(255) NOT NULL)');
$db->exec('CREATE TABLE probe_connexion (adresse_ip_v4 VARCHAR(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL)');
$db->exec("INSERT INTO probe_compte VALUES ('historical-hash')");
$db->exec("INSERT INTO probe_connexion VALUES ('192.0.2.1'), ('Introuvable')");
$migration = file_get_contents(__DIR__ . '/../migrations/002_identity_security.sql');
$db->exec(str_replace(['lic_compte', 'lic_connexion', 'lic_auth_limit'], ['probe_compte', 'probe_connexion', 'probe_auth_limit'], $migration));
$check($db->query('SELECT motdepasse FROM probe_compte')->fetchColumn() === 'historical-hash');
$check($db->query('SELECT password_format FROM probe_compte')->fetchColumn() === 'legacy-unknown');
$check($db->query('SELECT adresse_ip_v4 FROM probe_connexion')->fetchAll(PDO::FETCH_COLUMN) === ['192.0.2.1', 'Introuvable']);
$accounts = new App\Repository\AuthenticationRepository($db);
$registration = new App\Service\RegistrationService($db, $accounts);
$auth = new App\Service\AuthenticationService($db, $accounts);
$secret = 'exact &amp; phrase secret';
$ipv6 = '2001:db8:1234:5678:abcd:ef01:2345:6789';
$account = $registration->register('Security', 'Fixture', 'security-lot@example.invalid', $secret, $ipv6);
$id = $account['id'];
$check($db->query('SELECT adresse_ip_v4 FROM lic_connexion WHERE id_compte=' . (int) $id)->fetchColumn() === $ipv6);
$check($auth->authenticate('security-lot@example.invalid', $secret, '192.0.2.1') !== false);
$check($auth->authenticate('security-lot@example.invalid', html_entity_decode($secret), $ipv6) === false);
$check($auth->authenticate('security-lot@example.invalid', $secret . str_repeat('x', 80), $ipv6) === false);
// Deux connexions MariaDB : la seconde valide le changement juste avant le verrou.
$race = new class($config['password']) extends PDO {
    public ?Closure $beforeBegin = null;
    public function __construct(string $password)
    {
        parent::__construct('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app', $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    public function beginTransaction(): bool
    {
        ($this->beforeBegin)();
        return parent::beginTransaction();
    }
};
$emailUpdate = $db->prepare('UPDATE lic_compte SET mail=? WHERE id=?');
$emailUpdate->execute(['security&amp;lot@example.invalid', $id]);
$check($auth->authenticate('security&lot@example.invalid', $secret, $ipv6) !== false);
$connectionCount = $db->prepare('SELECT COUNT(*) FROM lic_connexion WHERE id_compte=?');
$connectionCount->execute([$id]);
$before = $connectionCount->fetchColumn();
$race->beforeBegin = static function () use ($emailUpdate, $id): void {
    $emailUpdate->execute(['security-new@example.invalid', $id]);
};
try {
    $raceAuth = new App\Service\AuthenticationService($race, new App\Repository\AuthenticationRepository($race));
    $check($raceAuth->authenticate('security&lot@example.invalid', $secret, $ipv6) === false);
    $connectionCount->execute([$id]);
    $check($connectionCount->fetchColumn() === $before);
    $check($auth->authenticate('security-new@example.invalid', $secret, $ipv6) !== false);
} finally {
    $emailUpdate->execute(['security-lot@example.invalid', $id]);
}
echo "OK C19: changement d’adresse entre les lectures, aucune connexion enregistrée\n";
$profile = new App\Service\ProfileService($db, new App\Repository\ProfileRepository($db));
$check($profile->update($id, 'Security', 'Fixture', 'security-lot@example.invalid', html_entity_decode($secret), '')['error'] !== null);
// Compte historique faible : pas de nouvelle politique à la connexion, pas de réécriture ambiguë.
$oldHash = password_hash(htmlentities('old&'), PASSWORD_DEFAULT);
$update = $db->prepare("UPDATE lic_compte SET motdepasse=?, password_format='legacy-unknown' WHERE id=?");
$update->execute([$oldHash, $id]);
$check($auth->authenticate('security-lot@example.invalid', 'old&', $ipv6) !== false);
$check($db->query('SELECT motdepasse FROM lic_compte WHERE id=' . (int) $id)->fetchColumn() === $oldHash);
$check($profile->update($id, 'Security', 'Fixture', 'security-lot@example.invalid', 'old&', $secret)['error'] === null);
$check($auth->authenticate('security-lot@example.invalid', 'old&', $ipv6) === false);
$resets = new App\Service\PasswordResetService($db, new App\Repository\PasswordResetRepository($db));
$token = $resets->issue('security-lot@example.invalid');
$check($resets->issue('security-lot@example.invalid') === null);
$check($resets->isValid($token['token']));
$check(!$resets->complete($token['token'], 'security-lot@example.invalid', 'x'));
$check($resets->complete($token['token'], 'security-lot@example.invalid', 'reset &amp; phrase secret'));
$check(!$resets->complete($token['token'], 'security-lot@example.invalid', $secret));
$check($auth->authenticate('security-lot@example.invalid', 'reset & phrase secret', $ipv6) === false);
$limiter = new App\Security\AttemptLimiter($db);
for ($i = 1; $i <= 31; $i++) {
    $check($limiter->allow('login', '192.0.2.50') === ($i <= 30));
}
$check(!$limiter->allow('login', '::ffff:192.0.2.50'));
$check($limiter->allow('login', '192.0.2.51'));
$check($limiter->allow('recovery', '192.0.2.50'));
$db->exec("UPDATE lic_auth_limit SET expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 SECOND) WHERE purpose='login'");
$check($limiter->allow('login', '192.0.2.50'));
// Courses réelles : douze processus, exactement cinq admissions par source /64.
$workers = [];
for ($i = 0; $i < 12; $i++) {
    $pipes = [];
    $process = proc_open([PHP_BINARY, __FILE__, 'worker'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $workers[] = [$process, $pipes];
}
$admitted = 0;
foreach ($workers as [$process, $pipes]) {
    $admitted += (int) stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $check(proc_close($process) === 0 && $errors === '');
}
$check($admitted === 5);
$check(!$limiter->allow('recovery', '2001:db8:ffff::abcd'));
$check($limiter->allow('recovery', '2001:db8:fffe::1'));
echo "OK lot 1 MariaDB: migration populated tables, IPv6, exact secrets, legacy, profile, reset, quotas, expiry and 12 concurrent workers\n";
