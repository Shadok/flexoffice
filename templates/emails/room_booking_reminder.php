<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<body style="font-family: -apple-system, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;">
    <?php if ($type === 'imminent'): ?>
        <h2 style="color: #e53935;"><?= $t('mail.room_reminder.title_imminent') ?></h2>
        <p><?= $t('mail.hello', ['name' => htmlspecialchars($user['display_name'])]) ?></p>
        <p><?= $t('mail.room_reminder.intro_imminent') ?></p>
    <?php else: ?>
        <h2 style="color: #1976d2;"><?= $t('mail.room_reminder.title_day_before') ?></h2>
        <p><?= $t('mail.hello', ['name' => htmlspecialchars($user['display_name'])]) ?></p>
        <p><?= $t('mail.room_reminder.intro_day_before') ?></p>
    <?php endif; ?>

    <table style="border-collapse: collapse; width: 100%; margin: 15px 0;">
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.room') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($room['name']) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.floor') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($room['floor_name']) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.sector') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($room['sector_name']) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.time') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($time_range) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.capacity') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= $t('mail.seats', ['count' => (int)$room['capacity']]) ?></td></tr>
        <?php if (!empty($booking['subject'])): ?>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.subject') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($booking['subject']) ?></td></tr>
        <?php endif; ?>
    </table>

    <?php if ($type === 'day_before'): ?>
        <p><?= $t('mail.room_reminder.cancel_intro') ?></p>
        <a href="<?= htmlspecialchars($cancel_url) ?>" style="display: inline-block; padding: 10px 20px; background: #e53935; color: white; text-decoration: none; border-radius: 6px;"><?= $t('mail.cancel_button') ?></a>
    <?php endif; ?>

    <p style="color: #999; font-size: 12px; margin-top: 30px;"><?= $t('mail.footer') ?></p>
</body>
</html>