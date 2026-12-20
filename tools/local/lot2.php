<?php
require __DIR__ . '/../../build/phase3-vendor/autoload.php';
require __DIR__ . '/../../scripts/config/index.php';
$config = private_configuration()['database'];
if ([$config['host'], $config['name'], $config['user']] !== ['db', 'lic_dev', 'lic_app']) throw new RuntimeException('Fixture required');
$db = new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app', $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
function check($ok, $label) { if (!$ok) throw new RuntimeException($label); }
$mailer = new App\Service\NotificationMailer(static function () { usleep(100000); return true; }, static fn($s) => htmlspecialchars($s));
if (($argv[1] ?? '') === 'admin') {
    $result = (new App\Service\AdminNotificationService($db, new App\Repository\AdminNotificationRepository($db)))->create(5, [2], false, 'Lot2 concurrent', 'Identique intentionnel', $argv[2]);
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
$outbox=new App\Service\MailOutbox($db);
// Actual business action commits even when its transport refuses the message.
$db->exec("INSERT INTO lic_liste(nom,partage,lien_partage) VALUES ('Lot2 métier','limite','lot2-business')");
$listId=$db->lastInsertId();
$db->exec("INSERT INTO lic_autorisation(id_compte,id_liste,type) VALUES (5,$listId,'proprietaire')");
$db->exec("INSERT INTO lic_idee(id_liste,nom,buy_from) VALUES ($listId,'Lot2 réservée',2)");
$ideaId=$db->lastInsertId();
$service=new App\Service\IdeaEditService($db,new App\Repository\IdeaEditRepository($db));
$action=$service->process(5,$ideaId,true,true,false,['name'=>'Lot2 achetée','comment'=>'','link'=>'','price'=>'','bought'=>1,'reserve'=>false]);
check($action && $action['mailId']!==null,'business outbox missing');
$refusal=new App\Service\NotificationMailer(static fn()=>false,static fn($s)=>$s);
check(!$outbox->deliver($action['mailId'],$refusal),'expected refusal');
$saved=$db->query('SELECT is_buy,buy_from FROM lic_idee WHERE id='.$ideaId)->fetch(PDO::FETCH_ASSOC);
check((int)$saved['is_buy']===1 && $saved['buy_from']===null,'business reverted after refusal');
$replay=$service->process(5,$ideaId,true,true,false,['name'=>'Lot2 achetée','comment'=>'','link'=>'','price'=>'','bought'=>1,'reserve'=>false]);
check($replay['mailId']===null,'business replay duplicated email');
$db->beginTransaction(); $id=$outbox->enqueue('reservation','reader@example.invalid',['name'=>'Cadeau','link'=>'fixture','deleted'=>true]); $db->commit();
$calls=0;
$failure=new App\Service\NotificationMailer(static function () use (&$calls) { $calls++; return false; }, static fn($s)=>$s);
check(!$outbox->deliver($id,$failure) && $calls===1,'transport refusal');
check($db->query('SELECT state FROM lic_mail_outbox WHERE id='.$id)->fetchColumn()==='pending','retry lost');
concurrent('deliver',$id);
check($db->query('SELECT state FROM lic_mail_outbox WHERE id='.$id)->fetchColumn()==='sent','retry failed');
check((int)$db->query('SELECT attempts FROM lic_mail_outbox WHERE id='.$id)->fetchColumn()===2,'concurrent double transport');
check(!$outbox->deliver($id,$failure) && $calls===1,'sent replay');
$db->beginTransaction(); $uncertain=$outbox->enqueue('reservation','reader@example.invalid',['name'=>'X','link'=>'fixture','deleted'=>false]); $db->commit();
$throws=new App\Service\NotificationMailer(static function () { throw new RuntimeException('simulated after acceptance'); }, static fn($s)=>$s);
check(!$outbox->deliver($uncertain,$throws),'exception result');
check($db->query('SELECT state FROM lic_mail_outbox WHERE id='.$uncertain)->fetchColumn()==='uncertain','ambiguous state');
check(!$outbox->deliver($uncertain,$failure) && $calls===1,'ambiguous resend');
$db->beginTransaction(); $rolled=$outbox->enqueue('reservation','reader@example.invalid',[]); $db->rollBack();
check(!$db->query('SELECT id FROM lic_mail_outbox WHERE id='.$rolled)->fetchColumn(),'queue survived rollback');
echo "OK lot2 MariaDB: historical bytes, Unicode/encoded boundaries, concurrent submissions and delivery, refusal/retry, uncertain handoff, rollback\n";
