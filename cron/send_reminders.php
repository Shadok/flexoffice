<?php
// cron/send_reminders.php
/*
/ Crons à lancer avec l'utilisateur www-data ou root; il faudra un logrotate sur le fichier /var/log/flexoffice-reminders.log
/
/ # Rappels veille (bureaux + salles) — 17h, lun-ven
/ 0 17 * * 1-5 /usr/bin/php /var/www/flexoffice/cron/send_reminders.php daily >> /var/log/flexoffice-reminders.log 2>&1
/ # Rappels 30 min avant pour les salles — toutes les 5 min, lun-ven 8h-19h (retirer l'espace entre * et / au début de la ligne ci-dessous)
/ * /5 8-19 * * 1-5 /usr/bin/php /var/www/flexoffice/cron/send_reminders.php imminent >> /var/log/flexoffice-reminders.log 2>&1
*/

require __DIR__ . '/../vendor/autoload.php';
$appConfig = require __DIR__.'/../config/app.php';
date_default_timezone_set($appConfig['timezone']);
$config = require __DIR__ . '/../config/database.php';
$mailConfig = require __DIR__ . '/../config/mail.php';

$db = new PDO($config['dsn'], $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$mailService = new MailService($mailConfig, $db);
$reminderService = new ReminderService($db, $mailService);

// Rappels des réservations de salles de réunions
$mode = $argv[1] ?? 'daily';

if ($mode === 'imminent') {
    // Exécution régulièrement : uniquement les rappels de salle à H-30 min
    $reminderService->sendRoomRemindersImminent();
} else {
    // Exécution quotidienne (veille) : bureaux + salles
    $reminderService->sendReminders();
    $reminderService->sendRoomReminders();
}

?>