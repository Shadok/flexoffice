<?php
// templates/sector_view.php

// Déterminer si on est aujourd'hui après 13h
$isAfternoonOnly = ($selectedDate === date('Y-m-d') && (int)date('H') >= 13);
?>
<div class="plan-page-header">
    <div>
        <h1 class="plan-page-title"><?= __('sector.title', ['sector' => htmlspecialchars($sector['label']), 'floor' => htmlspecialchars($sector['floor_label'])]) ?></h1>
        <div class="plan-page-breadcrumb">
            <a href="/"><?= __('floor.breadcrumb') ?></a> › <a href="/floor/<?= $sector['floor_id'] ?>"><?= __('nav.floor') ?> <?= htmlspecialchars($sector['floor_label']) ?></a> › <?= htmlspecialchars($sector['label']) ?>
        </div>
    </div>
</div>
<div class="sector-tabs">
    <?php foreach ($siblingsSectors as $s): ?>
        <a href="/sector/<?= $s['id'] ?>?date=<?= $selectedDate ?>" class="sector-tab <?= $s['id'] == $sector['id'] ? 'active' : '' ?>"><?= htmlspecialchars($s['label'] ?? $s['name']) ?></a>
    <?php endforeach; ?>
</div>
<?php if ($isPast): ?><div class="readonly-banner"><?= __('sector.readonly') ?></div><?php endif; ?>
<div class="plan-controls">
    <label><?= __('sector.period') ?></label>
    <select id="period-selector">
        <?php if (!$isAfternoonOnly): ?>
        <option value="full"><?= __('sector.full_day') ?></option>
        <option value="morning"><?= __('period.morning') ?></option>
        <?php endif; ?>
        <option value="afternoon" <?= $isAfternoonOnly ? 'selected' : '' ?>><?= __('period.afternoon') ?></option>
    </select>
    <div class="plan-legend">
        <span class="legend-item"><span class="legend-dot free"></span> <?= __('sector.legend_free') ?></span>
        <span class="legend-item"><span class="legend-dot booked"></span> <?= __('sector.legend_booked') ?></span>
        <span class="legend-item"><span class="legend-dot fixed"></span> <?= __('sector.legend_fixed') ?></span>
        <span class="legend-item"><span class="legend-dot closed"></span> <?= __('sector.legend_closed') ?></span>
    </div>
</div>
<div class="plan-container" data-sector-id="<?= $sector['id'] ?>" data-date="<?= $selectedDate ?>" data-readonly="<?= $isPast ? '1' : '0' ?>" data-csrf="<?= htmlspecialchars($csrfToken) ?>">
    <?php if ($sector['orientation']): ?><div class="plan-compass"><?= strtoupper(substr($sector['orientation'], 0, 1)) ?></div><?php endif; ?>
    <div class="plan-wrapper">
        <?php if (!empty($sector['plan_html'])): ?><?= $sector['plan_html'] ?><?php else: ?><div class="plan-empty"><div class="plan-empty-icon">🗺️</div><p><?= __('sector.no_plan') ?></p></div><?php endif; ?>
    </div>
</div>
<?php if (!empty($sector['description'])): ?>
<div class="info-banner mt-2"><?= htmlspecialchars($sector['description']) ?></div>
<?php endif; ?>