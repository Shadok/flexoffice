<?php // templates/admin/sectors.php ?>
<h1><?= __('admin.manage_sectors_title') ?></h1>

<div class="admin-toolbar">
    <div class="admin-filters">
        <select id="filter-floor">
            <option value=""><?= __('admin.all_floors') ?></option>
            <?php foreach ($floors as $f): ?>
                <option value="<?= $f['id'] ?>"><?= __('admin.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary" id="btn-add-sector">+ <?= __('admin.add_sector') ?></button>
</div>

<table class="admin-table" id="sectors-table">
    <thead><tr><th><?= __('admin.name') ?></th><th><?= __('admin.label') ?></th><th><?= __('admin.description') ?></th><th><?= __('admin.floor') ?></th><th><?= __('admin.orientation') ?></th><th><?= __('admin.order') ?></th><th><?= __('admin.offices') ?></th><th><?= __('admin.plan') ?></th><th><?= __('admin.actions') ?></th></tr></thead>
    <tbody></tbody>
</table>

<!-- Modal ajout/édition -->
<div class="admin-modal-overlay" id="sector-modal" style="display:none;">
    <div class="admin-modal">
        <div class="admin-modal-header">
            <h3 id="sector-modal-title"><?= __('admin.add_sector') ?></h3>
            <button type="button" class="admin-modal-close" id="sector-modal-close">&times;</button>
        </div>
        <form id="sector-form">
            <input type="hidden" id="sector-id">
            <div class="form-row">
                <label><?= __('admin.floor') ?> <span class="form-required">*</span></label>
                <select id="sector-floor" required>
                    <option value=""><?= __('admin.select') ?></option>
                    <?php foreach ($floors as $f): ?>
                        <option value="<?= $f['id'] ?>"><?= __('admin.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.name') ?> <span class="form-required">*</span></label>
                    <input type="text" id="sector-name" required placeholder="<?= __('admin.sector_example') ?>">
                </div>
                <div class="form-row">
                    <label><?= __('admin.label') ?> <small>(<?= __('admin.displayed') ?>)</small> <span class="form-required">*</span></label>
                    <input type="text" id="sector-label" required placeholder="<?= __('admin.sector_label_example') ?>">
                </div>
            </div>
            <div class="form-row">
                <label><?= __('admin.description') ?></label>
                <textarea id="sector-description" placeholder="<?= __('admin.sector_description_placeholder') ?>"></textarea>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.orientation') ?></label>
                    <select id="sector-orientation">
                        <option value=""><?= __('admin.none') ?></option>
                        <option value="nord"><?= __('admin.north') ?></option>
                        <option value="sud"><?= __('admin.south') ?></option>
                        <option value="est"><?= __('admin.east') ?></option>
                        <option value="ouest"><?= __('admin.west') ?></option>
                        <option value="nord-est"><?= __('admin.north') ?>-<?= __('admin.east') ?></option>
                        <option value="nord-ouest"><?= __('admin.north') ?>-<?= __('admin.west') ?></option>
                        <option value="sud-est"><?= __('admin.south') ?>-<?= __('admin.east') ?></option>
                        <option value="sud-ouest"><?= __('admin.south') ?>-<?= __('admin.west') ?></option>
                    </select>
                </div>
                <div class="form-row">
                    <label><?= __('admin.order') ?></label>
                    <input type="number" id="sector-sort" value="0">
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="sector-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const table = document.querySelector('#sectors-table tbody');
    const modal = document.getElementById('sector-modal');
    const form = document.getElementById('sector-form');
    const filterFloor = document.getElementById('filter-floor');

    loadSectors();

    filterFloor.addEventListener('change', loadSectors);

    document.getElementById('btn-add-sector').addEventListener('click', () => {
        document.getElementById('sector-modal-title').textContent = flexT('admin.add_sector');
        form.reset();
        document.getElementById('sector-id').value = '';
        modal.style.display = 'flex';
    });
    document.getElementById('sector-modal-cancel').addEventListener('click', () => modal.style.display = 'none');
    document.getElementById('sector-modal-close').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('sector-id').value;
        const body = {
            floor_id: parseInt(document.getElementById('sector-floor').value),
            name: document.getElementById('sector-name').value.trim(),
            label: document.getElementById('sector-label').value.trim(),
            description: document.getElementById('sector-description').value.trim(),
            orientation: document.getElementById('sector-orientation').value || null,
            sort_order: parseInt(document.getElementById('sector-sort').value) || 0
        };
        const url = id ? `/api/admin/sectors/${id}` : '/api/admin/sectors';
        const method = id ? 'PUT' : 'POST';
        const resp = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await resp.json();
        if (data.success) { modal.style.display = 'none'; loadSectors(); }
        else { alert(data.error || flexT('admin.error')); }
    });

    async function loadSectors() {
        let url = '/api/admin/sectors';
        if (filterFloor.value) url += `?floor_id=${filterFloor.value}`;
        const resp = await fetch(url);
        const data = await resp.json();
        const sectors = data.sectors || data;
        table.innerHTML = '';
        if (!sectors || sectors.length === 0) {
            table.innerHTML = `<tr><td colspan="7" class="text-center text-muted" style="padding:24px;">${flexT('admin.no_sector')}</td></tr>`;
            return;
        }
        sectors.forEach(s => {
            const desc = s.description ? esc(s.description).substring(0, 50) + (s.description.length > 50 ? '…' : '') : '<span class="text-muted">—</span>';
            const orient = s.orientation ? s.orientation : '—';
            const officeCount = s.office_count ?? '—';
            table.innerHTML += `<tr>
                <td><strong>${esc(s.name)}</strong></td>
                <td>${esc(s.label || '')}</td>
                <td style="font-size:12px;">${desc}</td>
                <td>${flexT('admin.floor')} ${esc(s.floor_label || s.floor_name || '')}</td>
                <td class="text-center">${esc(orient)}</td>
                <td class="text-center">${s.sort_order}</td>
                <td class="text-center">${officeCount}</td>
                <td><a href="/admin/sectors/${s.id}/plan" class="btn btn-sm btn-outline">📐 ${flexT('admin.plan')}</a></td>
                <td>
                    <button class="btn btn-sm btn-outline btn-edit" data-id="${s.id}" data-floor="${s.floor_id}" data-name="${esc(s.name)}" data-label="${esc(s.label||'')}" data-description="${esc(s.description||'')}" data-orientation="${s.orientation||''}" data-sort="${s.sort_order}">✏️</button>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="${s.id}" data-name="${esc(s.name)}">🗑️</button>
                </td>
            </tr>`;
        });
    }

    table.addEventListener('click', function(e) {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            document.getElementById('sector-modal-title').textContent = flexT('admin.edit_sector');
            document.getElementById('sector-id').value = editBtn.dataset.id;
            document.getElementById('sector-floor').value = editBtn.dataset.floor;
            document.getElementById('sector-name').value = editBtn.dataset.name;
            document.getElementById('sector-label').value = editBtn.dataset.label;
            document.getElementById('sector-description').value = editBtn.dataset.description;
            document.getElementById('sector-orientation').value = editBtn.dataset.orientation;
            document.getElementById('sector-sort').value = editBtn.dataset.sort;
            modal.style.display = 'flex';
            return;
        }
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            if (!confirm(flexT('admin.delete_sector', { name: delBtn.dataset.name }))) return;
            fetch(`/api/admin/sectors/${delBtn.dataset.id}`, { method: 'DELETE' }).then(r => r.json()).then(d => {
                if (d.success) loadSectors();
                else alert(d.error || flexT('admin.error'));
            });
        }
    });

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
})();
</script>
</script>