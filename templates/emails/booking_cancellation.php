<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<body style="font-family: -apple-system, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #e53935;"><?= $t('mail.booking_cancellation.title') ?></h2>
    <p><?= $t('mail.hello', ['name' => htmlspecialchars($user['display_name'])]) ?></p>
    <p><?= $t('mail.booking_cancellation.intro', ['office' => '<strong>' . htmlspecialchars($office['number']) . '</strong>']) ?></p>
    <p><?= $t('mail.booking_cancellation.available') ?></p>
    <p style="color: #999; font-size: 12px; margin-top: 30px;"><?= $t('mail.footer') ?></p>
</body>
</html>
