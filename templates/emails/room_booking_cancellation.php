<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<body style="font-family: -apple-system, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #d32f2f;"><?= $t('mail.room_cancellation.title') ?></h2>
    <p><?= $t('mail.hello', ['name' => htmlspecialchars($user['display_name'])]) ?></p>
    <p><?= $t('mail.room_cancellation.intro') ?></p>

    <table style="border-collapse: collapse; width: 100%; margin: 15px 0;">
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.room') ?></td>
            <td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($room['name']) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.date') ?></td>
            <td style="padding: 8px; border: 1px solid #ddd;"><?= date('d/m/Y', strtotime($booking['booking_date'])) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.time') ?></td>
            <td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($time_range) ?></td>
        </tr>
        <?php if (!empty($booking['subject'])): ?>
            <tr>
                <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.subject') ?></td>
                <td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($booking['subject']) ?></td>
            </tr>
        <?php endif; ?>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.floor') ?></td>
            <td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($room['floor_name']) ?></td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.sector') ?></td>
            <td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($room['sector_name']) ?></td>
        </tr>
    </table>

    <p><?= $t('mail.room_cancellation.outro') ?></p>
    <a href="<?= htmlspecialchars($this->config['app_url'] ?? '/') ?>" style="display: inline-block; padding: 10px 20px; background: #1976d2; color: white; text-decoration: none; border-radius: 6px;"><?= $t('mail.open_app') ?></a>

    <p style="color: #999; font-size: 12px; margin-top: 30px;"><?= $t('mail.footer') ?></p>
</body>
</html>