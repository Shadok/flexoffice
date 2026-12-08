<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<body style="font-family: -apple-system, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #4caf50;"><?= $t('mail.room_confirmation.title') ?></h2>
    <p><?= $t('mail.hello', ['name' => htmlspecialchars($user['display_name'])]) ?></p>
    <p><?= $t('mail.room_confirmation.intro') ?></p>
    <table style="border-collapse: collapse; width: 100%; margin: 15px 0;">
        <?php if( $user['sam'] == "VISITEUR" ) { ?>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.third_party') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($user['display_name']) ?></td></tr>
        <?php } ?>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">
                <?= $t('mail.label.room') ?>
            </td>
            <td style="padding: 8px; border: 1px solid #ddd;">
                <?= htmlspecialchars($room['label'] ?: $room['name']) ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">
                <?= $t('mail.label.date') ?>
            </td>
            <td style="padding: 8px; border: 1px solid #ddd;">
                <?= date('d/m/Y', strtotime($booking['booking_date'])) ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">
                <?= $t('mail.label.time') ?>
            </td>
            <td style="padding: 8px; border: 1px solid #ddd;">
                <?= date('H:i', strtotime($booking['start_time'])) ?>
                –
                <?= date('H:i', strtotime($booking['end_time'])) ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">
                <?= $t('mail.label.capacity') ?>
            </td>
            <td style="padding: 8px; border: 1px solid #ddd;">
                <?= $t('mail.seats', ['count' => (int)$room['capacity']]) ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">
                <?= $t('mail.label.floor') ?>
            </td>
            <td style="padding: 8px; border: 1px solid #ddd;">
                <?= htmlspecialchars($room['floor_label'] ?: $room['floor_name']) ?>
            </td>
        </tr>
        <tr>
            <td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">
                <?= $t('mail.label.sector') ?>
            </td>
            <td style="padding: 8px; border: 1px solid #ddd;">
                <?= htmlspecialchars($room['sector_label'] ?: $room['sector_name']) ?>
            </td>
        </tr>
        <?php if (!empty($booking['subject'])): ?>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.subject') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($booking['subject']) ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($booking['participants'])): ?>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.participants') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($booking['participants']) ?></td></tr>
        <?php endif; ?>
    </table>
    <p><?= $t('mail.room_confirmation.cancel_intro') ?></p>
    <a href="<?= htmlspecialchars($cancel_url) ?>" style="display: inline-block; padding: 10px 20px; background: #e53935; color: white; text-decoration: none; border-radius: 6px;"><?= $t('mail.cancel_button') ?></a>
    <p style="color: #999; font-size: 12px; margin-top: 30px;"><?= $t('mail.footer') ?></p>
</body>
</html>