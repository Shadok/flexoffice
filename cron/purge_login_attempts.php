<?php
// cron/purge_login_attempts.php
/*
/ Cron à lancer avec l'utilisateur www-data ou root
/
/ # Purge des tentatives de connexion échouées
/ 30 5 * * * /usr/bin/php /var/www/flexoffice/cron/purge_login_attempts.php >/dev/null 2>&1
*/
$config = require __DIR__ . '/../config/database.php';

$db = new PDO($config['dsn'], $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

// La fenêtre de limitation est de 15 minutes : on conserve 1 jour pour l'analyse
$db->exec("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");

echo "Tentatives de connexion purgées.\n";

?>
