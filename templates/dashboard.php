<?php 
// templates/dashboard.php 
$isPast = ($selectedDate < date('Y-m-d'));
?>

<h1 class="dashboard-title"><?= __('dashboard.hello', ['name' => htmlspecialchars($user['display_name'])]) ?></h1>

<section class="dashboard-section today-section">
    <?php if (!empty($todayBookings) || !empty($todayRoomBookings) || $fixedOffice): ?>
        <!-- Réservations de bureaux -->
        <?php if (!empty($todayBookings)): ?>
            <?php foreach ($todayBookings as $todayBooking): ?>
                <?php
                    $periodLabel = match ($todayBooking['period']) {
                        'morning'   => 'Matin',
                        'afternoon' => 'Après-midi',
                        default     => 'Journée',
                    };
                ?>
                <div class="today-card today-card-booked">
                    <span class="today-icon">🪑</span>                     <?= __('dashboard.your_booking') ?>
                    <strong><?= __('js.office') ?> <?= htmlspecialchars($todayBooking['office_number']) ?></strong>
                    <span class="text-muted"><?= __('nav.floor') ?> <?= htmlspecialchars($todayBooking['floor_label'] ?? $todayBooking['floor_name']) ?>, <?= htmlspecialchars($todayBooking['sector_label'] ?? $todayBooking['sector_name']) ?></span>
                    <span class="booking-period period-<?= $todayBooking['period'] ?>"><?= __('period.' . $todayBooking['period']) ?></span>
                    <a href="/sector/<?= $todayBooking['sector_id'] ?>?date=<?= $selectedDate ?>" class="btn btn-secondary btn-sm"><?= __('dashboard.view_plan') ?></a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Réservations de salles -->
        <?php if (!empty($todayRoomBookings)): ?>
            <?php foreach ($todayRoomBookings as $roomBooking): ?>
                <div class="today-card today-card-booked">
                    <span class="today-icon">🚪</span>                     <?= __('dashboard.your_booking') ?>
                    <strong><?= __('js.room') ?> <?= htmlspecialchars($roomBooking['room_label'] ?? $roomBooking['room_name']) ?></strong>
                    <span class="text-muted"><?= __('nav.floor') ?> <?= htmlspecialchars($roomBooking['floor_label'] ?? $roomBooking['floor_name']) ?>, <?= htmlspecialchars($roomBooking['sector_label'] ?? $roomBooking['sector_name']) ?></span>
                    <span class="booking-period">
                        <?= date('H:i', strtotime($roomBooking['start_time'])) ?> –
                        <?= date('H:i', strtotime($roomBooking['end_time'])) ?>
                    </span>
                    <a href="/sector/<?= $roomBooking['sector_id'] ?>?date=<?= $selectedDate ?>" class="btn btn-secondary btn-sm"><?= __('dashboard.view_plan') ?></a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Bureau fixe (affiché en plus des réservations éventuelles) -->
        <?php if ($fixedOffice): ?>
            <div class="today-card today-card-fixed">
                <span class="today-icon">                📌</span> <?= __('dashboard.your_location') ?>
                <strong><?= __('js.office') ?> <?= htmlspecialchars($fixedOffice['office_number']) ?></strong>
                <span class="text-muted"><?= __('nav.floor') ?> <?= htmlspecialchars($fixedOffice['floor_label'] ?? $fixedOffice['floor_name']) ?>, <?= htmlspecialchars($fixedOffice['sector_label'] ?? $fixedOffice['sector_name']) ?></span>
                <span class="booking-period period-fixed"><?= __('status.fixed') ?></span>
                <a href="/sector/<?= $fixedOffice['sector_id'] ?>?date=<?= $selectedDate ?>" class="btn btn-secondary btn-sm"><?= __('dashboard.view_plan') ?></a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="today-card today-card-empty">
            <div class="today-icon">🔍</div>
            <div class="today-info">
                <strong><?= __('dashboard.none_today', ['day' => $isToday ? __('dashboard.today') : __('dashboard.this_day')]) ?></strong>
                <?php if (!$isPast): ?>
                    <span><?= __('dashboard.book_prompt') ?></span>
                <?php else: ?>
                    <span><?= __('dashboard.no_booking_date') ?></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($indexMessage)): ?>
<section class="dashboard-section infos-section">
    <h2><?= __('dashboard.information') ?></h2>
    <div class="infos-grid">
        <div class="info-banner"><?= $indexMessage ?></div>
    </div>
</section>
<?php endif; ?>

<section class="dashboard-section search-section">
    <h2><?= __('dashboard.search') ?></h2>
    <div class="search-container">
        <div class="search-tabs">
            <button class="search-tab active" data-type="person"><?= __('dashboard.person') ?></button>
            <button class="search-tab" data-type="team"><?= __('dashboard.team') ?></button>
        </div>
        <div class="search-input-wrapper">
            <input type="text" id="search-input" class="search-input" placeholder="<?= __('dashboard.search_placeholder') ?>" autocomplete="off">
            <span class="search-icon">🔍</span>
        </div>
        <div class="search-results" id="search-results"></div>
    </div>
</section>

<section class="dashboard-section stats-section">
    <h2><?= __('dashboard.occupation') ?></h2>
    <div class="stats-grid">
        <div class="stat-card"><span class="stat-label"><?= __('dashboard.available_offices') ?></span> : <span class="stat-value"><?= $stats['available_today'] ?></span></div>
        <div class="stat-card"><span class="stat-label"><?= __('dashboard.booked_offices') ?></span> : <span class="stat-value"><?= $stats['booked_today'] ?></span></div>
        <div class="stat-card"><span class="stat-label"><?= __('dashboard.occupancy_rate') ?></span> : <span class="stat-value"><?= $stats['occupancy_rate'] ?>%</span></div>
        <div class="stat-card"><span class="stat-label"><?= __('dashboard.flex_offices') ?></span> : <span class="stat-value"><?= $stats['total_flex'] ?></span></div>
    </div>
</section>

<?php if (!$isPast): ?>
<section class="dashboard-section floors-section">
    <h2><?= __('dashboard.book_office') ?></h2>
    <div class="floors-grid">
        <?php foreach ($floors as $floor): ?>
            <a href="/floor/<?= $floor['id'] ?>?date=<?= $selectedDate ?>" class="floor-card">
                <span class="floor-name"><?= __('nav.floor') ?> <?= htmlspecialchars($floor['label'] ?? $floor['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php else: ?>
<section class="dashboard-section mt-3">
    <div class="readonly-banner"><?= __('dashboard.past_readonly') ?></div>
</section>
<?php endif; ?> 

<?php if (!empty($upcomingBookings)): ?>
<section class="dashboard-section upcoming-section">
    <h2><?= __('dashboard.upcoming_offices') ?></h2>
    <div class="bookings-list">
        <?php foreach ($upcomingBookings as $booking): ?>
        <div class="booking-item" data-booking-id="<?= $booking['id'] ?>">
            <span class="booking-date"><?= date('d/m/Y', strtotime($booking['booking_date'])) ?></span>
            <span class="booking-location"><?= __('js.office') ?> <?= htmlspecialchars($booking['office_number']) ?> — <?= __('nav.floor') ?> <?= htmlspecialchars($booking['floor_label'] ?? $booking['floor_name']) ?>, <?= htmlspecialchars($booking['sector_label'] ?? $booking['sector_name']) ?></span>
            <span class="booking-period period-<?= $booking['period'] ?>"><?= __('period.' . $booking['period']) ?></span>
            <button class="btn-cancel-booking" data-booking-id="<?= $booking['id'] ?>" title="<?= __('dashboard.cancel_title') ?>">✕</button>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($upcomingRoomBookings)): ?>
<section class="dashboard-section upcoming-section">
    <h2><?= __('dashboard.upcoming_rooms') ?></h2>
    <div class="bookings-list">
        <?php foreach ($upcomingRoomBookings as $booking): ?>
        <div class="booking-item" data-room-booking-id="<?= (int)$booking['id'] ?>">
            <span class="booking-date"><?= date('d/m/Y', strtotime($booking['booking_date'])) ?></span>
            <span class="booking-location">Salle <strong><?= htmlspecialchars($booking['room_label'] ?: $booking['room_name']) ?></strong> — Étage <?= htmlspecialchars($booking['floor_label'] ?: $booking['floor_name']) ?>, <?= htmlspecialchars($booking['sector_label'] ?: $booking['sector_name']) ?></span>
            <?php if (!empty($booking['subject'])): ?>
            <span class="text-muted"><?= htmlspecialchars($booking['subject']) ?></span>
            <?php endif; ?>
            <span class="booking-period"><?= date('H:i', strtotime($booking['start_time'])) ?> – <?= date('H:i', strtotime($booking['end_time'])) ?></span>
            <button type="button" class="btn-cancel-room-booking" data-room-booking-id="<?= (int)$booking['id'] ?>" title="Annuler cette réservation de salle">✕</button>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($guestBookings)): ?>
<section class="dashboard-section guest-section">
    <h2>👥 Réservations effectuées pour des tiers</h2>
    <div class="bookings-list">
        <?php foreach ($guestBookings as $booking): ?>
        <div class="booking-item" data-booking-id="<?= $booking['id'] ?>">
            <span class="booking-date"><?= date('d/m/Y', strtotime($booking['booking_date'])) ?></span>
            <span class="badge badge-blue"><?= htmlspecialchars($booking['guest_name']) ?></span>
            <span class="booking-location">Bureau <?= htmlspecialchars($booking['office_number']) ?> — Étage <?= htmlspecialchars($booking['floor_label'] ?? $booking['floor_name']) ?>, <?= htmlspecialchars($booking['sector_label'] ?? $booking['sector_name']) ?></span>
            <span class="booking-period period-<?= $booking['period'] ?>"><?= $booking['period'] === 'full' ? 'Journée' : ($booking['period'] === 'morning' ? 'Matin' : 'Après-midi') ?></span>
            <button class="btn-cancel-booking" data-booking-id="<?= $booking['id'] ?>" title="Annuler cette réservation">✕</button>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>