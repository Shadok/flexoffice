<?php // templates/room_booking_cancel_confirm.php ?>
<!DOCTYPE html>
<html lang="<?= Language::locale() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('cancel.page_title') ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
    <link rel="stylesheet" href="/assets/css/app.min.css">
    <style>
        .cancel-container { max-width: 500px; margin: 20px auto; padding: 40px; background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); text-align: center; font-family: -apple-system, sans-serif; }
        .cancel-success { color: #2e7d32; }
        .booking-details { background: #f5f5f5; padding: 15px; border-radius: 8px; margin: 20px 0; text-align: left; font-size: 14px; }
        .booking-details strong { display: inline-block; width: 100px; }
    </style>
</head>
<body style="background: #f5f5f5;">
    <div class="cancel-container">
    <?php if (!empty($message)): ?>
        <h1 class="<?= !empty($success) ? 'cancel-success' : 'text-danger' ?>">
            <?= !empty($success) ? '✅' : '⛔' ?>
        </h1>
        <h2><?= htmlspecialchars($message) ?></h2>
        <a href="/" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #1976d2; color: white; text-decoration: none; border-radius: 6px;">
            <?= __('cancel.open_app') ?>
        </a>
    <?php else: ?>
        <h1>🗑️</h1>
        <h2><?= __('cancel.room_question') ?></h2>
        <div class="booking-details">
            <p><strong><?= __('cancel.room') ?> :</strong> <?= htmlspecialchars($booking['room_label'] ?? $booking['room_name']) ?></p>
            <p><strong><?= __('cancel.date') ?> :</strong> <?= date('d/m/Y', strtotime($booking['booking_date'])) ?></p>
            <p><strong><?= __('cancel.time') ?> :</strong> <?= date('H:i', strtotime($booking['start_time'])) ?> – <?= date('H:i', strtotime($booking['end_time'])) ?></p>
            <p><strong><?= __('cancel.floor') ?> :</strong> <?= htmlspecialchars($booking['floor_label'] ?? $booking['floor_name']) ?></p>
            <p><strong><?= __('cancel.sector') ?> :</strong> <?= htmlspecialchars($booking['sector_label'] ?? $booking['sector_name']) ?></p>
            <?php if (!empty($booking['subject'])): ?>
                <p><strong><?= __('cancel.subject') ?> :</strong> <?= htmlspecialchars($booking['subject']) ?></p>
            <?php endif; ?>
        </div>
        <form method="POST">
            <button type="submit" style="padding: 12px 30px; background: #e53935; color: white; border: none; border-radius: 6px; font-size: 15px; cursor: pointer;">
                <?= __('cancel.confirm') ?>
            </button>
        </form>
        <p style="margin-top: 15px;"><a href="/" style="color: #666; font-size: 13px;"><?= __('cancel.open_app') ?></a></p>
    <?php endif; ?>
    </div>
</body>
</html>