<?php // templates/admin/floors.php ?>
<h1><?= __('admin.manage_floors_title') ?></h1>

<div class="admin-toolbar">
    <div></div>
    <button class="btn btn-primary" id="btn-add-floor">+ <?= __('admin.add_floor') ?></button>
</div>

<table class="admin-table" id="floors-table">
    <thead><tr><th><?= __('admin.name') ?></th><th><?= __('admin.label') ?></th><th><?= __('admin.description') ?></th><th><?= __('admin.order') ?></th><th><?= __('admin.sectors') ?></th><th><?= __('admin.offices') ?></th><th><?= __('admin.rooms') ?></th><th><?= __('admin.actions') ?></th></tr></thead>
    <tbody></tbody>
</table>

<div class="admin-modal-overlay" id="floor-modal" style="display:none;">
    <div class="admin-modal">
        <h3 id="floor-modal-title"><?= __('admin.add_floor') ?></h3>
        <form id="floor-form">
            <input type="hidden" id="floor-id">
            <div class="form-row">
                <label><?= __('admin.name') ?> <span class="form-required">*</span></label>
                <input type="text" id="floor-name" required placeholder="2">
            </div>
            <div class="form-row">
                <label><?= __('admin.label') ?> <small>(<?= __('admin.displayed') ?>)</small> <span class="form-required">*</span></label>
                <input type="text" id="floor-label" required placeholder="<?= __('admin.floor_example') ?>">
            </div>
            <div class="form-row">
                <label><?= __('admin.description') ?></label>
                <textarea id="floor-description" placeholder="<?= __('admin.floor_description_placeholder') ?>"></textarea>
            </div>
            <div class="form-row">
                <label><?= __('admin.order') ?></label>
                <input type="number" id="floor-sort" value="0">
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="floor-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const table = document.querySelector('#floors-table tbody');
    const modal = document.getElementById('floor-modal');
    const form = document.getElementById('floor-form');
    loadFloors();

    document.getElementById('btn-add-floor').addEventListener('click', () => {
        document.getElementById('floor-modal-title').textContent = flexT('admin.add_floor');
        form.reset(); document.getElementById('floor-id').value = '';
        modal.style.display = 'flex';
    });
    document.getElementById('floor-modal-cancel').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('floor-id').value;
        const body = {
            name: document.getElementById('floor-name').value.trim(),
            label: document.getElementById('floor-label').value.trim(),
            description: document.getElementById('floor-description').value.trim(),
            sort_order: parseInt(document.getElementById('floor-sort').value)
        };
        const url = id ? `/api/admin/floors/${id}` : '/api/admin/floors';
        const method = id ? 'PUT' : 'POST';
        const resp = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await resp.json();
        if (data.success) { modal.style.display = 'none'; loadFloors();         } else { alert(data.error || flexT('admin.error')); }
    });

    async function loadFloors() {
        const resp = await fetch('/api/admin/floors');
        const data = await resp.json();
        table.innerHTML = '';
        data.floors.forEach(f => {
            const desc = f.description ? esc(f.description).substring(0, 50) + (f.description.length > 50 ? '…' : '') : '<span class="text-muted">—</span>';
            table.innerHTML += `<tr>
                <td><strong>${esc(f.name)}</strong></td>
                <td>${esc(f.label || '')}</td>
                <td style="font-size:12px;">${desc}</td>
                <td class="text-center">${f.sort_order}</td>
                <td class="text-center">${f.sector_count}</td>
                <td class="text-center">${f.office_count}</td>
                <td class="text-center">${f.room_count}</td>
                <td>
                    <button class="btn btn-sm btn-outline btn-edit" data-id="${f.id}" data-name="${esc(f.name)}" data-label="${esc(f.label||'')}" data-description="${esc(f.description||'')}" data-sort="${f.sort_order}">✏️</button>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="${f.id}">🗑️</button>
                </td>
            </tr>`;
        });
    }

    table.addEventListener('click', function(e) {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            document.getElementById('floor-modal-title').textContent = flexT('admin.edit_floor');
            document.getElementById('floor-id').value = editBtn.dataset.id;
            document.getElementById('floor-name').value = editBtn.dataset.name;
            document.getElementById('floor-label').value = editBtn.dataset.label;
            document.getElementById('floor-description').value = editBtn.dataset.description;
            document.getElementById('floor-sort').value = editBtn.dataset.sort;
            modal.style.display = 'flex';
            return;
        }
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn && confirm(flexT('admin.delete_confirm_floor'))) {
            fetch(`/api/admin/floors/${delBtn.dataset.id}`, { method: 'DELETE' }).then(r => r.json()).then(d => {
                if (d.success) loadFloors(); else alert(d.error || flexT('admin.error'));
            });
        }
    });

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
})();
</script>