<?php
require __DIR__ . '/../../build/phase3-vendor/autoload.php';
require __DIR__ . '/../../scripts/config/index.php';
$config = private_configuration()['database'];
if ([$config['host'], $config['name'], $config['user']] !== ['db', 'lic_dev', 'lic_app']) throw new RuntimeException('Fixture required');
$db = new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app', $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
function check($ok, $label) { if (!$ok) throw new RuntimeException($label); }
$mailer = new App\Service\NotificationMailer(static function () { usleep(100000); return true; }, static fn($s) => htmlspecialchars($s));
if (in_array($argv[1] ?? '', ['retire-recipient', 'restore-recipient'], true)) {
    $db->exec('UPDATE lic_compte SET deleted_to='
        . ($argv[1] === 'retire-recipient' ? 'CURRENT_TIMESTAMP' : 'NULL') . ' WHERE id=6');
    exit;
}
if (($argv[1] ?? '') === 'admin') {
    $differentAdmin = isset($argv[3]);
    $result = (new App\Service\AdminNotificationService($db, new App\Repository\AdminNotificationRepository($db)))
        ->create($differentAdmin ? (int) $argv[3] : 5, $differentAdmin ? [] : [2], $differentAdmin,
            $differentAdmin ? 'Lot2 deux administrateurs' : 'Lot2 concurrent', 'Identique intentionnel', $argv[2]);
    check($result['status'] === 200, 'worker admin'); exit;
}
if (($argv[1] ?? '') === 'deliver') {
    (new App\Service\MailOutbox($db))->deliver((int) $argv[2], $mailer); exit;
}
function concurrent($mode, $argument) {
    $children = [];
    for ($i=0; $i<2; $i++) {
        $children[] = proc_open([PHP_BINARY, __FILE__, $mode, (string) $argument], [0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>STDERR], $pipes);
    }
    foreach ($children as $child) check(proc_close($child) === 0, 'concurrent child');
}
// Historic charset/entity byte preservation on a synthetic copy, not a production dump.
$db->exec('CREATE TEMPORARY TABLE lot2_legacy (value VARCHAR(255) CHARACTER SET utf8mb3)');
$insert = $db->prepare('INSERT INTO lot2_legacy VALUES (?)');
foreach (['été', '&eacute;t&eacute;', '&amp;lt;', str_repeat('a',255)] as $legacy) $insert->execute([$legacy]);
$before = $db->query('SELECT HEX(value) FROM lot2_legacy')->fetchAll(PDO::FETCH_COLUMN);
$db->exec('ALTER TABLE lot2_legacy MODIFY value VARCHAR(255) CHARACTER SET utf8mb4');
check($before === $db->query('SELECT HEX(value) FROM lot2_legacy')->fetchAll(PDO::FETCH_COLUMN), 'historic bytes changed');
$insert->execute([str_repeat('🎁',255)]);
check(App\Support\Validation::text(str_repeat('🎁',255)), 'Unicode boundary');
check(!App\Support\Validation::text(str_repeat('🎁',256)), 'Unicode overflow');
check(App\Support\Validation::text(str_repeat('&',51)) && !App\Support\Validation::text(str_repeat('&',52)), 'encoded boundary');
check(!App\Http\RequestValidation::ideaFields(['Nom'=>'X','Commentaire'=>str_repeat('a',256),'Prix'=>'','Lien'=>'']), 'optional overflow');
check(App\Support\Validation::message(str_repeat('a',65535)) && !App\Support\Validation::message(str_repeat('a',65536)), 'TEXT bytes');
foreach (['lic_compte'=>['prenom','nom'], 'lic_liste'=>['nom'], 'lic_idee'=>['nom','commentaire','lien','price']] as $table=>$columns) {
    foreach ($columns as $column) {
        $q=$db->prepare('SELECT CHARACTER_SET_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
        $q->execute([$table,$column]); check($q->fetchColumn()==='utf8mb4','migration charset');
    }
}
$token=bin2hex(random_bytes(32));
$count=(int)$db->query("SELECT COUNT(*) FROM lic_notif WHERE titre='Lot2 concurrent'")->fetchColumn();
concurrent('admin',$token);
check((int)$db->query("SELECT COUNT(*) FROM lic_notif WHERE titre='Lot2 concurrent'")->fetchColumn()===$count+1,'duplicate submission');
concurrent('admin',bin2hex(random_bytes(32)));
check((int)$db->query("SELECT COUNT(*) FROM lic_notif WHERE titre='Lot2 concurrent'")->fetchColumn()===$count+2,'intentional resend blocked');
$admin = new App\Service\AdminNotificationService($db, new App\Repository\AdminNotificationRepository($db));
$key = bin2hex(random_bytes(32));
$body = 'Été 🎁 &copy; &amp; <strong>Texte</strong>';
check($admin->create(5, [3, 2], false, 'Lot2 brut', $body, $key) === ['status' => 200, 'mailCount' => 2], 'initial submission');
check($admin->create(5, ['2', '3'], false, 'Lot2 brut', $body, $key) === ['status' => 200], 'recipient order changed replay');
foreach ([[[2,3],false,'Autre titre',$body], [[2,3],false,'Lot2 brut','Autre message'],
          [[2],false,'Lot2 brut',$body], [[],true,'Lot2 brut',$body]] as [$ids,$all,$title,$message]) {
    check($admin->create(5, $ids, $all, $title, $message, $key)['status'] === 409, 'changed replay accepted');
}
$db->exec("INSERT INTO lic_admin_submission (token,admin_id) VALUES (REPEAT('b',64),5)");
check($admin->create(5, [2], false, 'Lot2 brut', $body, str_repeat('b', 64))['status'] === 409, 'legacy key accepted');
$rows = $db->query("SELECT message, content_format FROM lic_notif WHERE titre='Lot2 brut'")->fetchAll(PDO::FETCH_ASSOC);
check($rows === array_fill(0, 2, ['message' => $body, 'content_format' => 'plain-v1']), 'format or duplicate');
$db->exec("UPDATE lic_compte SET fonction='admin' WHERE id=6");
try {
    check($admin->create(6, [2,3], false, 'Lot2 brut', $body, $key)['status'] === 403, 'foreign key accepted');
    $workers = [];
    foreach ([5, 6] as $sender) {
        $workers[] = proc_open([PHP_BINARY, __FILE__, 'admin', bin2hex(random_bytes(32)), (string) $sender],
            [0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>STDERR], $pipes);
    }
    foreach ($workers as $worker) check(proc_close($worker) === 0, 'concurrent all-account submission');
    $activeAccounts = (int) $db->query('SELECT COUNT(*) FROM lic_compte WHERE deleted_to IS NULL')->fetchColumn();
    check((int) $db->query("SELECT COUNT(*) FROM lic_notif WHERE titre='Lot2 deux administrateurs'")->fetchColumn()
        === 2 * $activeAccounts, 'all-account notification lost or duplicated');
} finally {
    $db->exec("UPDATE lic_compte SET fonction='client' WHERE id=6");
}
// Earlier browser/HTTP and admin scenarios may have left untouched fixture mail.
$db->exec("UPDATE lic_mail_outbox SET attempts=2 WHERE state='pending' AND attempts<2");
$outbox=new App\Service\MailOutbox($db);
// Actual business action commits even when its transport refuses the message.
$db->exec("INSERT INTO lic_liste(nom,partage,lien_partage) VALUES ('Lot2 métier','limite','lot2-business')");
$listId=$db->lastInsertId();
$db->exec("INSERT INTO lic_autorisation(id_compte,id_liste,type) VALUES (5,$listId,'proprietaire')");
$db->exec("INSERT INTO lic_idee(id_liste,nom,buy_from) VALUES ($listId,'Lot2 réservée',2)");
$ideaId=$db->lastInsertId();
$service=new App\Service\IdeaEditService($db,new App\Repository\IdeaEditRepository($db));
$latest=(int)$db->query('SELECT COALESCE(MAX(id),0) FROM lic_mail_outbox')->fetchColumn();
$action=$service->process(5,$ideaId,true,true,false,['name'=>'Lot2 achetée','comment'=>'','link'=>'','price'=>'','bought'=>1,'reserve'=>false]);
$id=(int)$db->query("SELECT id FROM lic_mail_outbox WHERE id>$latest AND kind='reservation' AND recipient_account_id=2")->fetchColumn();
check($action && array_keys($action)===['idea'] && !array_key_exists('buy_from', $action['idea']) && $id>0,'business outbox or privacy');
$refusal=new App\Service\NotificationMailer(static fn()=>false,static fn($s)=>$s);
check(!$outbox->deliver($id,$refusal),'expected refusal');
$saved=$db->query('SELECT is_buy,buy_from FROM lic_idee WHERE id='.$ideaId)->fetch(PDO::FETCH_ASSOC);
check((int)$saved['is_buy']===1 && $saved['buy_from']===null,'business reverted after refusal');
$replay=$service->process(5,$ideaId,true,true,false,['name'=>'Lot2 achetée','comment'=>'','link'=>'','price'=>'','bought'=>1,'reserve'=>false]);
check($replay && (int)$db->query('SELECT MAX(id) FROM lic_mail_outbox')->fetchColumn()===$id,'business replay duplicated email');
$db->beginTransaction(); $id=$outbox->enqueue('reservation','reader@example.invalid',['name'=>'Cadeau','link'=>'fixture','deleted'=>true], 2); $db->commit();
$calls=0;
$failure=new App\Service\NotificationMailer(static function () use (&$calls) { $calls++; return false; }, static fn($s)=>$s);
check(!$outbox->deliver($id,$failure) && $calls===1,'transport refusal');
check($db->query('SELECT state FROM lic_mail_outbox WHERE id='.$id)->fetchColumn()==='pending','retry lost');
concurrent('deliver',$id);
check($db->query('SELECT state FROM lic_mail_outbox WHERE id='.$id)->fetchColumn()==='sent','retry failed');
check((int)$db->query('SELECT attempts FROM lic_mail_outbox WHERE id='.$id)->fetchColumn()===2,'concurrent double transport');
check(!$outbox->deliver($id,$failure) && $calls===1,'sent replay');
$db->beginTransaction(); $uncertain=$outbox->enqueue('reservation','reader@example.invalid',['name'=>'X','link'=>'fixture','deleted'=>false], 2); $db->commit();
$acceptedBeforeError = 0;
$throws=new App\Service\NotificationMailer(static function () use (&$acceptedBeforeError) {
    $acceptedBeforeError++;
    throw new RuntimeException('simulated after acceptance');
}, static fn($s)=>$s);
check(!$outbox->deliver($uncertain,$throws),'exception result');
check($db->query('SELECT state FROM lic_mail_outbox WHERE id='.$uncertain)->fetchColumn()==='uncertain','ambiguous state');
check(!$outbox->deliver($uncertain,$throws) && $acceptedBeforeError===1,'ambiguous resend');
$db->beginTransaction(); $rolled=$outbox->enqueue('reservation','reader@example.invalid',[]); $db->rollBack();
$payload = ['name'=>'X','link'=>'fixture','deleted'=>false];
$state = $db->prepare('SELECT state FROM lic_mail_outbox WHERE id=?');
$getState = static function (int $id) use ($state): string {
    $state->execute([$id]);
    $value = $state->fetchColumn();
    $state->closeCursor();
    return $value;
};
$db->beginTransaction();
$changed = $outbox->enqueue('reservation', 'reader@example.invalid', $payload, 2);
$deleted = $outbox->enqueue('reservation', 'second@example.invalid', $payload, 3);
$legacy = $outbox->enqueue('reservation', 'reader@example.invalid', $payload);
$encoded = $outbox->enqueue('reservation', 'reader&amp;test@example.invalid', $payload, 2);
$caseMismatch = $outbox->enqueue('reservation', 'Reader&test@example.invalid', $payload, 2);
$db->commit();
$db->exec("UPDATE lic_compte SET mail='reader&test@example.invalid' WHERE id=2");
$db->exec('UPDATE lic_compte SET deleted_to=CURRENT_TIMESTAMP WHERE id=3');
try {
    foreach ([$changed, $deleted, $legacy, $caseMismatch] as $unverifiable) {
        check(!$outbox->deliver($unverifiable, $failure) && $calls === 1
            && $getState($unverifiable) === 'uncertain', 'unverifiable address reached transport');
    }
    // Older refused mail must not take the whole batch before unattempted mail.
    $delivered = [];
    $other = new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app', $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $other->exec('SET SESSION innodb_lock_wait_timeout=1');
    $accepted = new App\Service\NotificationMailer(static function ($address) use (&$delivered, $other) {
        $blocked = false;
        foreach (["UPDATE lic_compte SET mail='new@example.invalid' WHERE id=2",
                  'UPDATE lic_compte SET deleted_to=CURRENT_TIMESTAMP WHERE id=2'] as $change) {
            $blocked = false;
            try {
                $other->exec($change);
            } catch (PDOException $error) {
                $blocked = (int) ($error->errorInfo[1] ?? 0) === 1205;
            }
            check($blocked, 'account changed or deleted while transport still running');
        }
        $delivered[] = $address;
        return true;
    }, static fn ($value) => $value);
    check($outbox->retryPending($accepted, 1) === 1 && $getState($encoded) === 'sent'
        && $delivered === ['reader&amp;test@example.invalid'], 'entity comparison or queue fairness');
} finally {
    $db->exec("UPDATE lic_compte SET mail='reader@example.invalid' WHERE id=2");
    $db->exec('UPDATE lic_compte SET deleted_to=NULL WHERE id=3');
}
$db->beginTransaction();
$commitFailure = $outbox->enqueue('reservation', 'reader@example.invalid', $payload, 2);
$db->commit();
$db->exec("CREATE TRIGGER lot2_handoff_failure BEFORE UPDATE ON lic_mail_outbox FOR EACH ROW
    BEGIN IF OLD.id=$commitFailure AND NEW.state='sent' THEN SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT='simulated state write failure'; END IF; END");
try {
    $handoffs = 0;
    $accepted = new App\Service\NotificationMailer(static function () use (&$handoffs) {
        $handoffs++;
        return true;
    }, static fn ($value) => $value);
    try {
        $outbox->deliver($commitFailure, $accepted);
        throw new RuntimeException('Expected state write failure');
    } catch (PDOException) {
        check($handoffs === 1 && $getState($commitFailure) === 'sending', 'ambiguous handoff not preserved');
    }
    check(!$outbox->deliver($commitFailure, $accepted) && $handoffs === 1, 'ambiguous handoff replayed');
} finally {
    $db->exec('DROP TRIGGER lot2_handoff_failure');
}
check(!$db->query('SELECT id FROM lic_mail_outbox WHERE id='.$rolled)->fetchColumn(),'queue survived rollback');
echo "OK lot2 MariaDB: encoding, concurrent submissions/delivery, recipient lock, reconciliation, fair retry and rollback\n";
