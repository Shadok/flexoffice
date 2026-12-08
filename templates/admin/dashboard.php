<?php // templates/admin/dashboard.php ?>
<h1><?= __('admin.title') ?></h1>

<div class="admin-stats-grid">
    <div class="card">
        <div class="card-header"><?= __('admin.infrastructure') ?></div>
        <p><strong><?= $stats['floors'] ?></strong> <?= __('admin.total_floors') ?></p>
        <p><strong><?= $stats['sectors'] ?></strong> <?= __('admin.total_sectors') ?></p>
        <p><strong><?= $stats['rooms'] ?></strong> <?= __('admin.total_rooms') ?></p>
    </div>
    <div class="card">
        <div class="card-header">🪑 <?= __('admin.offices') ?></div>
        <p><strong><?= $stats['offices'] ?></strong> <?= __('admin.total_offices') ?></p>
        <p><span class="badge badge-green"><?= $stats['offices_flex'] ?> <?= __('admin.flex') ?></span> <span class="badge badge-orange"><?= $stats['offices_fixed'] ?> <?= __('admin.fixed') ?></span> <span class="badge badge-grey"><?= $stats['offices_closed'] ?> <?= __('admin.closed') ?></span></p>
    </div>
    <div class="card">
        <div class="card-header">📅 <?= __('admin.bookings') ?></div>
        <p><strong><?= $stats['bookings_today'] ?></strong> <?= __('admin.today') ?></p>
        <p><strong><?= $stats['bookings_week'] ?></strong> <?= __('admin.this_week') ?></p>
    </div>
    <div class="card">
        <div class="card-header">👥 <?= __('admin.teams') ?></div>
        <p><strong><?= $stats['teams'] ?></strong> <?= __('admin.configured_teams') ?></p>
    </div>
</div>

<div class="admin-quick-links mt-3">
    <h2><?= __('admin.quick_access') ?></h2>
    <div class="admin-links-grid">
        <a href="/admin/floors" class="card">🏢 <?= __('admin.manage_floors') ?></a>
        <a href="/admin/sectors" class="card">📐 <?= __('admin.manage_sectors') ?></a>
        <a href="/admin/offices" class="card">🪑 <?= __('admin.manage_offices') ?></a>
        <a href="/admin/rooms" class="card">🚪 <?= __('admin.manage_rooms') ?></a>
        <a href="/admin/teams" class="card">👥 <?= __('admin.manage_teams') ?></a>
        <a href="/admin/assignments" class="card">📌 <?= __('admin.fixed_assignments') ?></a>
        <a href="/admin/bookings" class="card">📅 <?= __('admin.view_bookings') ?></a>
        <a href="/admin/access" class="card">🔑 <?= __('admin.manage_access') ?></a>
        <a href="/admin/logs" class="card">📓 <?= __('admin.view_logs') ?></a>
    </div>
</div>