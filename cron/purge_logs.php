<?php
// scripts/purge_logs.php
/*
/ Cron à lancer avec l'utilisateur www-data ou root
/
/ # Purge des logs en bdd
/ 0 5 * * * /usr/bin/php /var/www/flexoffice/cron/purge_logs.php >/dev/null 2>&1
*/
$config = require __DIR__ . '/../config/database.php';
$appConfig = require __DIR__.'/../config/app.php';

$db = new PDO($config['dsn'], $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

$db->exec("DELETE FROM action_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL " . $appConfig['max_logs_days'] . " DAY)");

echo "Logs purgés.\n";

?>