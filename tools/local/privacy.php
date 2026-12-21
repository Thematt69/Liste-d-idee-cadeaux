<?php
// Only ephemeral Compose fixtures; never read host/private production credentials.
require __DIR__ . '/../../build/phase3-vendor/autoload.php';
require __DIR__ . '/../../scripts/config/index.php';
$config=private_configuration()['database'];
if ([$config['host'],$config['name'],$config['user']]!==['db','lic_dev','lic_app']) throw new RuntimeException('Fixture required');
$db=new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4','lic_app',$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
function privacyCheck($ok,$label) { if (!$ok) throw new RuntimeException($label); }
if (($argv[1]??'')==='quota') {
    echo (int)(new App\Security\AttemptLimiter($db))->allowSharing(987654,'198.51.100.'.(int)$argv[2]); exit;
}
$repo=new App\Repository\ListManagementRepository($db);
privacyCheck(!method_exists($repo,'coOwnerCandidates'),'directory still available');
$service=new App\Service\ListCreationService($db,$repo);
$count=(int)$db->query('SELECT COUNT(*) FROM lic_liste')->fetchColumn();
foreach (['absent@example.invalid','deleted@example.invalid','admin@example.invalid'] as $email) {
    privacyCheck($service->create('Confidentialité','limite',5,$email)===false,'ineligible co-owner');
}
privacyCheck((int)$db->query('SELECT COUNT(*) FROM lic_liste')->fetchColumn()===$count,'invalid duo left list/rights');
foreach (['read','reader@','2','reader%'] as $partial) {
    try { $service->create('Confidentialité','limite',5,$partial); throw new RuntimeException('partial accepted'); }
    catch (InvalidArgumentException $expected) {}
}
// Nonmatching complete addresses do not become wildcards.
$db->beginTransaction();
privacyCheck($repo->lockAccountByEmail('read%@example.invalid')===false,'wildcard search');
privacyCheck((int)$repo->lockAccountByEmail('second@example.invalid')['id']===3,'exact lookup');
$db->rollBack();
$link=$service->create('Confidentialité','limite',5,'second@example.invalid');
privacyCheck(is_string($link),'eligible exact duo');
$id=$db->query("SELECT id FROM lic_liste WHERE lien_partage=".$db->quote($link))->fetchColumn();
$rights=$repo->listRights($id);
privacyCheck(count(array_filter($rights,static fn($r)=>$r['droit']==='proprietaire'))===2,'owners lost');
privacyCheck(!array_key_exists('mail',$rights[0]),'mail in related view model');
$update=new App\Service\ListUpdateService($db,$repo);
$a=$update->share($link,5,$id,'add','absent@example.invalid');
$b=$update->share($link,5,$id,'add','reader@example.invalid');
$c=$update->share($link,5,$id,'add','reader@example.invalid');
$d=$update->share($link,5,$id,'add','deleted@example.invalid');
privacyCheck($a===$b && $b===$c && $c===$d,'existence-specific feedback');
privacyCheck(count(array_filter($repo->listRights($id),static fn($r)=>(int)$r['compteId']===2))===1,'duplicate reader');
privacyCheck(!$update->share($link,2,$id,'add','visitor@example.invalid')['allowed'],'reader changed rights');
privacyCheck(!$update->share($link,1,$id,'add','visitor@example.invalid')['allowed'],'foreign owner changed rights');
privacyCheck($update->update($link,5,$id,'Confidentialité','prive'),'private transition');
privacyCheck(!$update->share($link,5,$id,'add','visitor@example.invalid')['allowed'],'private share accepted');
privacyCheck(count($repo->listRights($id))===2,'owners removed on private transition');
// Separate process concurrency, with a different source per process: account budget is global.
$children=[];
for($i=1;$i<=12;$i++) {
    $proc=proc_open([PHP_BINARY,__FILE__,'quota',(string)$i],[0=>['file','/dev/null','r'],1=>['pipe','w'],2=>STDERR],$pipes);
    privacyCheck(is_resource($proc),'worker launch');
    $children[]=[$proc,$pipes[1]];
}
$admitted=0;
foreach($children as [$proc,$pipe]) {
    $admitted+=(int)stream_get_contents($pipe); fclose($pipe);
    privacyCheck(proc_close($proc)===0,'worker exit');
}
privacyCheck($admitted===5,'account concurrent limit');
$limiter=new App\Security\AttemptLimiter($db);
privacyCheck(!$limiter->allowSharing(987654,'203.0.113.200'),'IP rotation bypass');
for($i=1;$i<=6;$i++) privacyCheck($limiter->allowSharing(888000+$i,'203.0.113.111')===($i<=5),'network budget');
for($i=1;$i<=6;$i++) privacyCheck($limiter->allow('registration','203.0.113.112')===($i<=5),'signup budget');
$db->exec("CREATE TEMPORARY TABLE lot3_limit LIKE lic_auth_limit");
$db->exec("ALTER TABLE lot3_limit MODIFY purpose ENUM('login','recovery') NOT NULL");
$db->exec("INSERT INTO lot3_limit VALUES ('login',X'01020304',7,'2030-01-01')");
$db->exec(str_replace('lic_auth_limit','lot3_limit',file_get_contents(__DIR__.'/../migrations/004_privacy_limits.sql')));
privacyCheck((int)$db->query('SELECT attempts FROM lot3_limit')->fetchColumn()===7,'migration reset old quota');
privacyCheck((new App\Repository\AdminNotificationRepository($db))->lockAdmin(5)===true,'admin access lost');
echo "OK lot3 MariaDB: exact/partial/wildcard email, absent/deleted/self duo rollback, generic sharing, names without email, roles, 12 concurrent quotas, rotation and additive migration\n";
