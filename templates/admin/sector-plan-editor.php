<?php // templates/admin/sector-plan-editor.php ?>
<h1><?= __('admin.plan_editor_title', ['floor' => htmlspecialchars($sector['floor_name'] ?? $sector['floor_label']), 'sector' => htmlspecialchars($sector['label'] ?? $sector['name'])]) ?></h1>
<div class="plan-editor-toolbar">
    <div class="plan-editor-tools">
        <label><?= __('admin.grid') ?></label>
        L <input type="number" id="grid-cols" min="1" max="40" value="18" style="width:60px;"> × 
        H <input type="number" id="grid-rows" min="1" max="30" value="8" style="width:60px;">
        <button class="btn btn-secondary btn-sm" id="btn-resize-grid"><?= __('admin.apply') ?></button>
        <span class="separator">|</span>
        <button class="btn btn-sm btn-outline tool-btn active" data-tool="desk-v" title="<?= __('admin.desk_v_title') ?>">↕ <?= __('admin.desk_v_short') ?></button>
        <button class="btn btn-sm btn-outline tool-btn" data-tool="desk-h" title="<?= __('admin.desk_h_title') ?>">↔ <?= __('admin.desk_h_short') ?></button>
        <button class="btn btn-sm btn-outline tool-btn" data-tool="room" title="<?= __('admin.meeting_room') ?>">🏢 <?= __('admin.room') ?></button>
        <button class="btn btn-sm btn-outline tool-btn" data-tool="erase" title="<?= __('admin.erase') ?>">🗑️</button>
        <span class="separator">|</span>
        <button class="btn btn-sm btn-outline" id="btn-clear-all"><?= __('admin.clear_all') ?></button>
    </div>
    <div class="plan-editor-actions">
        <button class="btn btn-secondary" id="btn-preview-html">👁️ <?= __('admin.html_preview') ?></button>
        <button class="btn btn-primary" id="btn-save-plan">💾 <?= __('admin.save') ?></button>
        <button class="btn btn-outline" id="btn-sync-desks" title="<?= __('admin.sync_db_title') ?>">🔄 <?= __('admin.sync_db') ?></button>
    </div>
</div>

<!-- Modal salle de réunion -->
<div class="admin-modal-overlay" id="room-place-modal" style="display:none;">
    <div class="admin-modal">
        <div class="admin-modal-header">
            <h3><?= __('admin.place_room') ?></h3>
            <button type="button" class="admin-modal-close" id="room-place-modal-close">&times;</button>
        </div>
        <form id="room-place-form">
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.room') ?> <span class="form-required">*</span></label>
                    <select id="room-place-room" required>
                        <option value=""><?= __('admin.select_room') ?></option>
                    </select>
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.width_cols') ?></label>
                    <input type="number" id="room-place-colspan" min="1" max="10" value="4">
                </div>
                <div class="form-row">
                    <label><?= __('admin.height_rows') ?></label>
                    <input type="number" id="room-place-rowspan" min="1" max="10" value="3">
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="room-place-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.place') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal édition salle de réunion -->
<div class="admin-modal-overlay" id="room-edit-modal" style="display:none;">
    <div class="admin-modal">
        <div class="admin-modal-header">
            <h3><?= __('admin.edit_room') ?></h3>
            <button type="button" class="admin-modal-close" id="room-edit-modal-close">&times;</button>
        </div>
        <form id="room-edit-form">
            <input type="hidden" id="room-edit-id">
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.room') ?> <span class="form-required">*</span></label>
                    <select id="room-edit-room" required>
                        <option value=""><?= __('admin.select_room') ?></option>
                    </select>
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.width_cols') ?></label>
                    <input type="number" id="room-edit-colspan" min="1" max="10">
                </div>
                <div class="form-row">
                    <label><?= __('admin.height_rows') ?></label>
                    <input type="number" id="room-edit-rowspan" min="1" max="10">
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-danger" id="room-edit-delete" style="margin-right:auto;">🗑️ <?= __('admin.delete') ?></button>
                <button type="button" class="btn btn-secondary" id="room-edit-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.apply') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal aperçu HTML -->
<div class="admin-modal-overlay" id="html-preview-modal" style="display:none;">
    <div class="admin-modal admin-modal-lg" style="max-width:800px;">
        <div class="admin-modal-header">
            <h3><?= __('admin.generated_html') ?></h3>
            <button type="button" class="admin-modal-close" id="html-preview-close">&times;</button>
        </div>
        <textarea id="html-preview-code" readonly style="width:100%;height:400px;font-family:monospace;font-size:12px;padding:12px;border:1px solid #ddd;border-radius:6px;background:#f9f9f9;resize:vertical;"></textarea>
        <div class="form-actions">
            <button type="button" class="btn btn-secondary" id="html-preview-copy">📋 <?= __('admin.copy') ?></button>
            <button type="button" class="btn btn-primary" id="html-preview-close-btn"><?= __('admin.close') ?></button>
        </div>
    </div>
</div>

<div class="admin-toolbar">
    <p class="text-muted" style="font-size:13px;"><?= __('admin.plan_editor_hint') ?></p>
</div>

<!-- Canvas de l'éditeur -->
<div class="plan-editor-canvas-wrapper">
    <div class="plan-editor-canvas" id="plan-canvas"></div>
</div>

<div class="admin-toolbar">
    <p class="text-warning" style="font-size:13px;"><?= __('admin.plan_editor_warning') ?></p>
</div>

<link rel="stylesheet" href="/assets/css/plan-editor.min.css">
<script>
    window.__sectorId = <?= $sector['id'] ?>;
    window.__existingPlanHtml = <?= json_encode($sector['plan_html'] ?? '') ?>;
</script>
<script src="/assets/js/plan-editor.min.js"></script>