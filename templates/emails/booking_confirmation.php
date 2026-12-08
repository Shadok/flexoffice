<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>">
<body style="font-family: -apple-system, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #1976d2;"><?= $t('mail.booking_confirmation.title') ?></h2>
    <p><?= $t('mail.hello', ['name' => htmlspecialchars($user['display_name'])]) ?></p>
    <p><?= $t('mail.booking_confirmation.intro') ?></p>
    <table style="border-collapse: collapse; width: 100%; margin: 15px 0;">
        <?php if( !empty( $booked_by ) ) { ?>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.third_party') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($user['display_name']) ?></td></tr>
        <?php } ?>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.office') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($office['number']) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.floor') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($office['floor_label'] ?? $office['floor_name']) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.sector') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= htmlspecialchars($office['sector_label'] ?? $office['sector_name']) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.date') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= date('d/m/Y', strtotime($booking['booking_date'])) ?></td></tr>
        <tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;"><?= $t('mail.label.period') ?></td><td style="padding: 8px; border: 1px solid #ddd;"><?= $period_label ?></td></tr>
    </table>
    <p><?= $t('mail.booking_confirmation.cancel_intro') ?></p>
    <a href="<?= htmlspecialchars($cancel_url) ?>" style="display: inline-block; padding: 10px 20px; background: #e53935; color: white; text-decoration: none; border-radius: 6px;"><?= $t('mail.cancel_button') ?></a>
    <p style="color: #999; font-size: 12px; margin-top: 30px;"><?= $t('mail.footer') ?></p>
</body>
</html>
