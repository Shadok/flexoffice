<?php // templates/floor_view.php ?>
<div class="plan-page-header">
    <div>
        <h1 class="plan-page-title"><?= __('floor.title', ['floor' => htmlspecialchars($floor['label'] ?? $floor['name'])]) ?></h1>
        <div class="plan-page-breadcrumb">
            <a href="/"><?= __('floor.breadcrumb') ?></a> › <?= __('nav.floor') ?> <?= htmlspecialchars($floor['label'] ?? $floor['name']) ?>
        </div>
    </div>
</div>

<?php if ($isPast): ?>
    <div class="readonly-banner"><?= __('floor.readonly') ?></div>
<?php endif; ?>

<?php if (empty($sectors)): ?>
    <div class="plan-empty">
        <div class="plan-empty-icon">🗺️</div>
        <p><?= __('floor.no_sector') ?></p>
    </div>
<?php else: ?>
    <div class="sectors-grid">
        <?php foreach ($sectors as $sector): ?>
            <a href="/sector/<?= $sector['id'] ?>" class="sector-card">
                <div class="sector-card-name"><?= htmlspecialchars($sector['label'] ?? $sector['name']) ?></div>
                <?php if ($sector['orientation']): ?>
                    <div class="sector-card-orientation">🧭 <?= ucfirst($sector['orientation']) ?></div>
                <?php endif; ?>
                <div class="sector-card-stats">
                    <span class="sector-stat">
                        <span class="sector-stat-value green"><?= $sector['available'] ?></span> <?= __('floor.available') ?><?= $sector['available'] > 1 && Language::locale() === 'fr' ? 's' : '' ?>
                    </span>
                    <span class="sector-stat">
                        <span class="sector-stat-value orange"><?= $sector['booked_today'] ?></span> <?= __('floor.booked') ?><?= $sector['booked_today'] > 1 && Language::locale() === 'fr' ? 's' : '' ?>
                    </span>
                    <span class="sector-stat">
                        <span class="sector-stat-value grey"><?= $sector['total_flex'] ?></span> flex
                    </span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php 
endif; 

if (!empty($floor['description'])):
?>
<div class="info-banner mt-2"><?= htmlspecialchars($floor['description']) ?></div>
<?php endif; ?>