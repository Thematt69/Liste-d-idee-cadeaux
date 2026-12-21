<?php
// Container-only fixture; pin endpoint and schema, never use an incoming DSN.
require __DIR__ . '/../../scripts/config/index.php';
$db = private_configuration()['database'];
if ([$db['host'], $db['port'], $db['user'], $db['name']] !== ['db', 3306, 'lic_app', 'lic_dev']) {
    throw new RuntimeException('Unexpected fixture destination');
}
$pdo = new PDO('mysql:host=db;dbname=lic_dev;charset=utf8mb4', 'lic_app', $db['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->query('SELECT token_hash FROM lic_password_reset LIMIT 0')->closeCursor();
$pdo->beginTransaction();
if ($pdo->query('SELECT COUNT(*) FROM lic_compte')->fetchColumn() > 0) {
    $pdo->rollBack();
    exit;
}
$insert = $pdo->prepare('INSERT INTO lic_compte(id,prenom,nom,mail,motdepasse,fonction) VALUES(?,?,?,?,?,?)');
$password = password_hash(file_get_contents('/run/lic/fixture-password'), PASSWORD_DEFAULT);
foreach (['Owner','Reader','Second','Moderator','Admin','Visitor','Deleted'] as $i => $name) {
    $insert->execute([$i+1, $name, 'Fixture', strtolower($name).'@example.invalid', $password,
        $name === 'Admin' ? 'admin' : 'client']);
}
$pdo->exec("UPDATE lic_compte SET deleted_to=NOW() WHERE id=7");
$insert = $pdo->prepare('INSERT INTO lic_liste(id,nom,partage,lien_partage) VALUES(?,?,?,?)');
foreach (['limite','public','prive'] as $i => $mode) {
    $insert->execute([$i+1, 'Liste '.$mode, $mode, str_repeat((string)($i+1),32)]);
}
$pdo->exec("INSERT INTO lic_autorisation(id_compte,id_liste,type) VALUES
    (1,1,'proprietaire'),(2,1,'lecteur'),(3,1,'lecteur'),(4,1,'moderateur'),(5,1,'moderateur'),
    (1,2,'proprietaire'),(1,3,'proprietaire')");
$pdo->exec("INSERT INTO lic_idee(id,id_liste,nom,buy_from) VALUES
    (1,1,'Puzzle',NULL),(2,1,'Cerf-volant',2),(3,2,'Ballon',NULL),(4,3,'Dominos',NULL)");
$pdo->exec("INSERT INTO lic_notif(id_compte,titre,message) VALUES (1,'Notification fictive','Lecture locale')");
$pdo->commit();
