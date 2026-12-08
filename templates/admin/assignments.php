<?php // templates/admin/assignments.php ?>
<h1><?= __('admin.assignments_title') ?></h1>

<div class="admin-toolbar">
    <div class="admin-filters">
        <select id="filter-floor">
            <option value=""><?= __('admin.all_floors') ?></option>
            <?php foreach ($floors as $f): ?>
                <option value="<?= $f['id'] ?>"><?= __('admin.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filter-sector">
            <option value=""><?= __('admin.all_sectors') ?></option>
            <?php foreach ($sectors as $s): ?>
                <option value="<?= $s['id'] ?>" data-floor="<?= $s['floor_id'] ?>"><?= htmlspecialchars(($s['floor_label'] ?? $s['floor_name']) . ' — ' . ($s['label'] ?? $s['name'])) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary" id="btn-add-assignment">+ <?= __('admin.add_assignment') ?></button>
</div>

<table class="admin-table" id="assignments-table">
    <thead><tr><th><?= __('admin.office') ?></th><th><?= __('admin.floor') ?></th><th><?= __('admin.sector') ?></th><th><?= __('admin.user') ?></th><th><?= __('admin.cp') ?></th><th><?= __('admin.since') ?></th><th><?= __('admin.actions') ?></th></tr></thead>
    <tbody></tbody>
</table>

<div class="admin-modal-overlay" id="assignment-modal" style="display:none;">
    <div class="admin-modal">
        <div class="admin-modal-header">
            <h3 id="assignment-modal-title"><?= __('admin.add_assignment') ?></h3>
            <button type="button" class="admin-modal-close" id="assignment-modal-close">&times;</button>
        </div>
        <form id="assignment-form">
            <input type="hidden" id="assignment-id" value="">
            <div class="form-row">
                <label><?= __('admin.floor') ?> <span class="form-required">*</span></label>
                <select id="assignment-floor" required>
                    <option value=""><?= __('admin.select') ?></option>
                    <?php foreach ($floors as $f): ?><option value="<?= $f['id'] ?>"><?= __('admin.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label><?= __('admin.sector') ?> <span class="form-required">*</span></label>
                <select id="assignment-sector" required disabled>
                    <option value=""><?= __('admin.select_floor_first') ?></option>
                </select>
            </div>
            <div class="form-row">
                <label><?= __('admin.offices') ?> <span class="form-required">*</span></label>
                <select id="assignment-office" required disabled>
                    <option value=""><?= __('admin.select_sector_first') ?></option>
                </select>
            </div>
            <div class="form-row">
                <label><?= __('admin.cp') ?> <span class="form-required">*</span></label>
                <input type="text" id="assignment-sam" required placeholder="<?= __('admin.cp_example') ?>">
            </div>
            <div class="form-row">
                <label><?= __('admin.display_name') ?></label>
                <input type="text" id="assignment-display-name" placeholder="<?= __('admin.display_name_example') ?>">
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="assignment-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.assign') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const table = document.querySelector('#assignments-table tbody');
    const modal = document.getElementById('assignment-modal');
    const form = document.getElementById('assignment-form');
    const filterFloor = document.getElementById('filter-floor');
    const filterSector = document.getElementById('filter-sector');
    const floorSelect = document.getElementById('assignment-floor');
    const sectorSelect = document.getElementById('assignment-sector');
    const officeSelect = document.getElementById('assignment-office');

    const sectors = <?= json_encode(array_map(
        fn($s) => [
            'id' => (int)$s['id'],
            'floor_id' => (int)$s['floor_id'],
            'name' => $s['label'] ?? $s['name']
        ],
        $sectors
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const statusLabels = { closed: flexT('admin.status_closed'), fixed: flexT('admin.status_fixed'), flex_full: flexT('admin.status_flex_full'), flex_partial: flexT('admin.status_flex_partial') };

    loadAssignments();

    // Filtres
    filterFloor.addEventListener('change', () => {
        document.querySelectorAll('#filter-sector option[data-floor]').forEach(opt => {
            opt.style.display = (!filterFloor.value || opt.dataset.floor === filterFloor.value) ? '' : 'none';
        });
        if (filterSector.selectedOptions[0]?.style.display === 'none') filterSector.value = '';
        loadAssignments();
    });
    filterSector.addEventListener('change', loadAssignments);

    function populateAssignmentSectors(floorId, selectedSectorId = '') {
        sectorSelect.innerHTML = '';

        if (!floorId) {
            sectorSelect.innerHTML =
                `<option value="">${flexT('admin.select_floor_first')}</option>`;
            sectorSelect.disabled = true;
            officeSelect.innerHTML = `<option value="">${flexT('admin.select_sector_first')}</option>`;
            officeSelect.disabled = true;
            return;
        }

        const filteredSectors = sectors.filter(
            sector => String(sector.floor_id) === String(floorId)
        );

        if (filteredSectors.length === 0) {
            sectorSelect.innerHTML =
                `<option value="">${flexT('admin.no_sector_for_floor')}</option>`;
            sectorSelect.disabled = true;
            officeSelect.innerHTML = `<option value="">${flexT('admin.select_sector_first')}</option>`;
            officeSelect.disabled = true;
            return;
        }

        sectorSelect.disabled = false;
        sectorSelect.innerHTML = `<option value="">${flexT('admin.select')}</option>`;

        filteredSectors.forEach(sector => {
            const option = document.createElement('option');
            option.value = sector.id;
            option.textContent = sector.name;
            option.selected = String(sector.id) === String(selectedSectorId);
            sectorSelect.appendChild(option);
        });

        // Réinitialiser les bureaux si on change d'étage
        officeSelect.innerHTML = `<option value="">${flexT('admin.select_sector_first')}</option>`;
        officeSelect.disabled = true;
    }

    // Modal
    document.getElementById('btn-add-assignment').addEventListener('click', () => {
        document.getElementById('assignment-modal-title').textContent = flexT('admin.add_assignment');
        document.getElementById('assignment-id').value = '';
        form.reset();
        populateAssignmentSectors('');
        modal.style.display = 'flex';
    });
    document.getElementById('assignment-modal-cancel').addEventListener('click', () => modal.style.display = 'none');
    document.getElementById('assignment-modal-close').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

    // Filtrer secteurs selon étage (modal)
    floorSelect.addEventListener('change', function() {
        populateAssignmentSectors(this.value);
    });

    // Charger les bureaux du secteur sélectionné (modal)
    sectorSelect.addEventListener('change', async function() {
        officeSelect.innerHTML = `<option value="">${flexT('admin.loading')}</option>`;
        if (!this.value) { officeSelect.innerHTML = `<option value="">${flexT('admin.select_sector_first')}</option>`; officeSelect.disabled = true; return; }
        const resp = await fetch(`/api/admin/offices?sector_id=${this.value}`);
        const data = await resp.json();
        const offices = data.offices || [];
        officeSelect.innerHTML = `<option value="">${flexT('admin.select')}</option>`;
        offices.forEach(o => {
            const label = `${flexT('admin.office')} ${o.number} (${statusLabels[o.status] || o.status})`;
            officeSelect.innerHTML += `<option value="${o.id}">${esc(label)}</option>`;
        });
        officeSelect.disabled = false;
    });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('assignment-id').value;
        const body = {
            office_id: parseInt(officeSelect.value),
            user_sam: document.getElementById('assignment-sam').value.trim(),
            user_display_name: document.getElementById('assignment-display-name').value.trim()
        };
        if (!body.office_id) { alert(flexT('admin.select_office_required')); return; }

        const url = id ? `/api/admin/assignments/${id}` : '/api/admin/assignments';
        const method = id ? 'PUT' : 'POST';
        const resp = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await resp.json();
        if (data.success) { modal.style.display = 'none'; loadAssignments(); }
        else { alert(data.error || flexT('admin.error')); }
    });

    async function loadAssignments() {
        let url = '/api/admin/assignments?';
        if (filterFloor.value) url += `floor_id=${filterFloor.value}&`;
        if (filterSector.value) url += `sector_id=${filterSector.value}&`;
        const resp = await fetch(url);
        const data = await resp.json();
        table.innerHTML = '';
        if (!data.assignments || data.assignments.length === 0) {
            table.innerHTML = `<tr><td colspan="7" class="text-center text-muted" style="padding:24px;">${flexT('admin.no_assignment')}</td></tr>`;
            return;
        }
        data.assignments.forEach(a => {
            const date = a.assigned_at ? new Date(a.assigned_at).toLocaleDateString(window.FLEX_INTL_LOCALE || 'fr-FR') : '—';
            table.innerHTML += `<tr>
                <td><strong>${esc(a.office_number)}</strong></td>
                <td>${esc(a.floor_label)}</td>
                <td>${esc(a.sector_label)}</td>
                <td>${esc(a.user_display_name || '')}</td>
                <td><code>${esc(a.user_sam)}</code></td>
                <td>${date}</td>
                <td>
                    <button class="btn btn-sm btn-outline btn-edit" data-id="${a.id}" data-office-id="${a.office_id}" data-floor-id="${a.floor_id || ''}" data-sector-id="${a.sector_id || ''}" data-sam="${esc(a.user_sam)}" data-display-name="${esc(a.user_display_name || '')}">✏️</button>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="${a.id}" data-name="${esc(a.user_display_name || a.user_sam)}">🗑️</button>
                </td>
            </tr>`;
        });
    }

    table.addEventListener('click', async function(e) {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            document.getElementById('assignment-modal-title').textContent = flexT('admin.edit_assignment');
            document.getElementById('assignment-id').value = editBtn.dataset.id;
            document.getElementById('assignment-sam').value = editBtn.dataset.sam;
            document.getElementById('assignment-display-name').value = editBtn.dataset.displayName;

            // Gestion select étage/secteur/bureau
            if (editBtn.dataset.floorId) {
                floorSelect.value = editBtn.dataset.floorId;
                populateAssignmentSectors(
                    editBtn.dataset.floorId,
                    editBtn.dataset.sectorId
                );

                // Charger les bureaux du secteur sélectionné
                if (editBtn.dataset.sectorId) {
                    const resp = await fetch(`/api/admin/offices?sector_id=${editBtn.dataset.sectorId}`);
                    const data = await resp.json();
                    const offices = data.offices || [];
                    officeSelect.innerHTML = `<option value="">${flexT('admin.select')}</option>`;
                    offices.forEach(o => {
                        const label = `${flexT('admin.office')} ${o.number} (${statusLabels[o.status] || o.status})`;
                        officeSelect.innerHTML += `<option value="${o.id}">${esc(label)}</option>`;
                    });
                    officeSelect.value = editBtn.dataset.officeId;
                }
            }

            modal.style.display = 'flex';
            return;
        }

        const delBtn = e.target.closest('.btn-delete');
        if (delBtn && confirm(flexT('admin.delete_assignment', { name: delBtn.dataset.name }))) {
            fetch(`/api/admin/assignments/${delBtn.dataset.id}`, { method: 'DELETE' }).then(r => r.json()).then(d => {
                if (d.success) loadAssignments();
                else alert(d.error || flexT('admin.error'));
            });
        }
    });

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
})();
</script>