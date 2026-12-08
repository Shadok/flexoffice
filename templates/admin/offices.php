<?php // templates/admin/offices.php ?>
<h1><?= __('admin.manage_offices_title') ?></h1>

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
        <select id="filter-status">
            <option value=""><?= __('admin.all_statuses') ?></option>
            <option value="closed"><?= __('admin.status_closed') ?></option>
            <option value="fixed"><?= __('admin.status_fixed') ?></option>
            <option value="flex_full"><?= __('admin.status_flex_full') ?></option>
            <option value="flex_partial"><?= __('admin.status_flex_partial') ?></option>
        </select>
    </div>
    <button class="btn btn-primary" id="btn-add-office">+ <?= __('admin.add_office') ?></button>
</div>

<table class="admin-table" id="offices-table">
    <thead><tr><th><?= __('admin.number') ?></th><th><?= __('admin.floor') ?></th><th><?= __('admin.sector') ?></th><th><?= __('admin.status') ?></th><th><?= __('admin.team') ?></th><th><?= __('admin.capacity') ?></th><th><?= __('admin.actions') ?></th></tr></thead>
    <tbody></tbody>
</table>

<!-- Modal ajout/édition -->
<div class="admin-modal-overlay" id="office-modal" style="display:none;">
    <div class="admin-modal admin-modal-lg">
        <div class="admin-modal-header">
            <h3 id="office-modal-title"><?= __('admin.add_office') ?></h3>
            <button type="button" class="admin-modal-close" id="office-modal-close">&times;</button>
        </div>
        <form id="office-form">
            <input type="hidden" id="office-id">
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.number') ?> <span class="form-required">*</span></label>
                    <input type="text" id="office-number" required placeholder="<?= __('admin.office_example') ?>">
                </div>
                <div class="form-row">
                    <label><?= __('admin.capacity') ?></label>
                    <input type="number" id="office-capacity" min="1" max="20" value="1">
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.floor') ?> <span class="form-required">*</span></label>
                    <select id="office-floor" required>
                        <option value=""><?= __('admin.select') ?></option>
                        <?php foreach ($floors as $f): ?><option value="<?= $f['id'] ?>"><?= __('admin.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label><?= __('admin.sector') ?> <span class="form-required">*</span></label>
                    <select id="office-sector" required disabled>
                        <option value=""><?= __('admin.select_floor_first') ?></option>
                    </select>
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.status') ?></label>
                    <select id="office-status">
                        <option value="closed">🔴 <?= __('admin.status_closed') ?></option>
                        <option value="fixed">🟠 <?= __('admin.status_fixed') ?></option>
                        <option value="flex_full">🟢 <?= __('admin.status_flex_full') ?></option>
                        <option value="flex_partial">🟡 <?= __('admin.status_flex_partial') ?></option>
                    </select>
                </div>
                <div class="form-row">
                    <label><?= __('admin.allowed_teams') ?></label>
                    <div id="office-teams-tags" class="multi-select-tags"></div>
                    <select id="office-teams" multiple size="4">
                        <?php foreach ($teams as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-muted" style="font-size:11px;margin-top:4px;"><?= __('admin.multiselect_hint') ?></p>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="office-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal configuration flex partiel -->
<div class="admin-modal-overlay" id="flex-modal" style="display:none;">
    <div class="admin-modal admin-modal-lg">
        <div class="admin-modal-header">
            <h3 id="flex-modal-title"><?= __('admin.flex_config_title') ?></h3>
            <button type="button" class="admin-modal-close" id="flex-modal-close">&times;</button>
        </div>
        <div id="flex-modal-body">
            <input type="hidden" id="flex-office-id">

            <!-- Section créneaux -->
            <div style="margin-bottom:20px;">
                <h4 style="font-size:14px;margin-bottom:10px;">📅 <?= __('admin.flex_slots') ?></h4>
                <p class="text-muted" style="font-size:12px;margin-bottom:12px;"><?= __('admin.flex_slots_hint') ?></p>
                <table class="admin-table" style="font-size:12px;">
                    <thead><tr><th><?= __('admin.day') ?></th><th><?= __('period.full') ?></th><th><?= __('period.morning') ?></th><th><?= __('period.afternoon') ?></th></tr></thead>
                    <tbody id="flex-slots-grid"></tbody>
                </table>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="flex-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="button" class="btn btn-primary" id="flex-modal-save"><?= __('admin.save') ?></button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const table = document.querySelector('#offices-table tbody');
    const modal = document.getElementById('office-modal');
    const form = document.getElementById('office-form');
    const flexModal = document.getElementById('flex-modal');
    const filterFloor = document.getElementById('filter-floor');
    const filterSector = document.getElementById('filter-sector');
    const filterStatus = document.getElementById('filter-status');
    const officeFloor = document.getElementById('office-floor');
    const officeSector = document.getElementById('office-sector');

    const sectors = <?= json_encode(array_map(
        fn($s) => [
            'id' => (int)$s['id'],
            'floor_id' => (int)$s['floor_id'],
            'name' => $s['label'] ?? $s['name']
        ],
        $sectors
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    const DAYS = [flexT('admin.monday'), flexT('admin.tuesday'), flexT('admin.wednesday'), flexT('admin.thursday'), flexT('admin.friday')];
    const teams = <?= json_encode(array_map(fn($t) => ['id' => $t['id'], 'name' => $t['name']], $teams)) ?>;

    const statusLabels = {
        closed: `<span class="badge badge-grey">${flexT('admin.status_closed')}</span>`,
        fixed: `<span class="badge badge-orange">${flexT('admin.status_fixed')}</span>`,
        flex_full: `<span class="badge badge-green">${flexT('admin.status_flex_full')}</span>`,
        flex_partial: `<span class="badge badge-blue">${flexT('admin.status_flex_partial')}</span>`
    };

    // Initialiser le multi-select du formulaire principal
    const officeTeamsSelect = initMultiSelect(document.getElementById('office-teams'), document.getElementById('office-teams-tags'));

    loadOffices();

    // Filtres
    filterFloor.addEventListener('change', () => {
        document.querySelectorAll('#filter-sector option[data-floor]').forEach(opt => {
            opt.style.display = (!filterFloor.value || opt.dataset.floor === filterFloor.value) ? '' : 'none';
        });
        if (filterSector.selectedOptions[0]?.style.display === 'none') filterSector.value = '';
        loadOffices();
    });
    filterSector.addEventListener('change', loadOffices);
    filterStatus.addEventListener('change', loadOffices);

    function populateOfficeSectors(floorId, selectedSectorId = '') {
        officeSector.innerHTML = '';

        if (!floorId) {
            officeSector.innerHTML =
                `<option value="">${flexT('admin.select_floor_first')}</option>`;
            officeSector.disabled = true;
            return;
        }

        const filteredSectors = sectors.filter(
            sector => String(sector.floor_id) === String(floorId)
        );

        officeSector.disabled = false;
        officeSector.innerHTML = `<option value="">${flexT('admin.select')}</option>`;

        filteredSectors.forEach(sector => {
            const option = document.createElement('option');
            option.value = sector.id;
            option.textContent = sector.name;

            if (String(sector.id) === String(selectedSectorId)) {
                option.selected = true;
            }

            officeSector.appendChild(option);
        });

        if (filteredSectors.length === 0) {
            officeSector.innerHTML =
                `<option value="">${flexT('admin.no_sector_for_floor')}</option>`;
            officeSector.disabled = true;
        }
    }

    // Modal ajout
    document.getElementById('btn-add-office').addEventListener('click', () => {
        document.getElementById('office-modal-title').textContent = flexT('admin.add_office');
        form.reset();
        document.getElementById('office-id').value = '';
        officeTeamsSelect.setValues([]);

        populateOfficeSectors('');

        modal.style.display = 'flex';
    });
    document.getElementById('office-modal-cancel').addEventListener('click', () => modal.style.display = 'none');
    document.getElementById('office-modal-close').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

    // Filtre secteurs dans modal selon étage
    officeFloor.addEventListener('change', function() {
        populateOfficeSectors(this.value);
    });

    // Submit ajout/édition
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('office-id').value;
        const body = {
            number: document.getElementById('office-number').value.trim(),
            floor_id: parseInt(document.getElementById('office-floor').value),
            sector_id: parseInt(document.getElementById('office-sector').value),
            capacity: parseInt(document.getElementById('office-capacity').value) || 1,
            status: document.getElementById('office-status').value,
            team_ids: officeTeamsSelect.getValues()
        };
        const url = id ? `/api/admin/offices/${id}` : '/api/admin/offices';
        const method = id ? 'PUT' : 'POST';
        const resp = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await resp.json();
        if (data.success) { modal.style.display = 'none'; loadOffices(); }
        else { alert(data.error || flexT('admin.error')); }
    });

    // Modal flex partiel — fermeture
    document.getElementById('flex-modal-close').addEventListener('click', () => flexModal.style.display = 'none');
    document.getElementById('flex-modal-cancel').addEventListener('click', () => flexModal.style.display = 'none');
    flexModal.addEventListener('click', e => { if (e.target === flexModal) flexModal.style.display = 'none'; });

    // Modal flex partiel — sauvegarde
    document.getElementById('flex-modal-save').addEventListener('click', async () => {
        const officeId = document.getElementById('flex-office-id').value;

        // Récupérer les slots cochés
        const slots = [];
        document.querySelectorAll('#flex-slots-grid input[type="checkbox"]:checked').forEach(cb => {
            slots.push({ day_of_week: parseInt(cb.dataset.day), period: cb.dataset.period });
        });

        // Sauvegarder les slots
        const resp = await fetch(`/api/admin/offices/${officeId}/flex-slots`, {
            method: 'PUT',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ slots })
        });
        const data = await resp.json();

        if (data.success) {
            flexModal.style.display = 'none';
            loadOffices();
        } else {
            alert(flexT('admin.save_error'));
        }
    });

    // Chargement des bureaux
    async function loadOffices() {
        let url = '/api/admin/offices?';
        if (filterFloor.value) url += `floor_id=${filterFloor.value}&`;
        if (filterSector.value) url += `sector_id=${filterSector.value}&`;
        if (filterStatus.value) url += `status=${filterStatus.value}&`;
        const resp = await fetch(url);
        const data = await resp.json();
        const offices = data.offices || data;
        table.innerHTML = '';
        if (!offices || offices.length === 0) {
            table.innerHTML = `<tr><td colspan="7" class="text-center text-muted" style="padding:24px;">${flexT('admin.no_office')}</td></tr>`;
            return;
        }
        offices.forEach(o => {
            const flexBtn = o.status === 'flex_partial'
                ? `<button class="btn btn-sm btn-outline btn-flex-config" data-id="${o.id}" data-number="${esc(o.number)}" title="${flexT('admin.configure_partial_flex')}">⚙️</button>`
                : '';
            table.innerHTML += `<tr>
                <td><strong>${esc(o.number)}</strong></td>
                <td>${flexT('admin.floor')} ${esc(o.floor_label || o.floor_name || '')}</td>
                <td>${esc(o.sector_label || o.sector_name || '')}</td>
                <td>${statusLabels[o.status] || o.status}</td>
                <td>${o.team_names && o.team_names.length ? o.team_names.map(n => `<span class="badge badge-blue">${esc(n)}</span>`).join(' ') : `<span class="text-muted">${flexT('admin.all')}</span>`}</td>
                <td class="text-center">${o.capacity || 1}</td>
                <td>
                    ${flexBtn}
                    <button class="btn btn-sm btn-outline btn-edit" data-id="${o.id}" data-number="${esc(o.number)}" data-floor="${o.floor_id}" data-sector="${o.sector_id}" data-status="${o.status}" data-capacity="${o.capacity||1}">✏️</button>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="${o.id}" data-number="${esc(o.number)}">🗑️</button>
                </td>
            </tr>`;
        });
    }

    // Event delegation sur le tableau
    table.addEventListener('click', function(e) {
        // Édition
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            document.getElementById('office-modal-title').textContent = flexT('admin.edit_office');
            document.getElementById('office-id').value = editBtn.dataset.id;
            document.getElementById('office-number').value = editBtn.dataset.number;
            officeFloor.value = editBtn.dataset.floor;
            populateOfficeSectors(
                editBtn.dataset.floor,
                editBtn.dataset.sector
            );
            document.getElementById('office-status').value = editBtn.dataset.status;
            document.getElementById('office-capacity').value = editBtn.dataset.capacity;
            // Charger les team_ids AVANT d'ouvrir le modal
            fetch(`/api/admin/offices/${editBtn.dataset.id}/restrictions`)
                .then(r => r.json())
                .then(restrictions => {
                    const ids = (Array.isArray(restrictions) ? restrictions : []).map(r => r.team_id);
                    officeTeamsSelect.setValues(ids);
                    modal.style.display = 'flex';
                });
            return;
        }

        // Suppression
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            if (!confirm(flexT('admin.delete_office', { number: delBtn.dataset.number }))) return;
            fetch(`/api/admin/offices/${delBtn.dataset.id}`, { method: 'DELETE' }).then(r => r.json()).then(d => {
                if (d.success) loadOffices();
                else alert(d.error || flexT('admin.error'));
            });
            return;
        }

        // Configuration flex partiel
        const flexBtn = e.target.closest('.btn-flex-config');
        if (flexBtn) {
            openFlexConfig(flexBtn.dataset.id, flexBtn.dataset.number);
        }
    });

    // Ouvrir le modal de config flex
    async function openFlexConfig(officeId, officeNumber) {
        document.getElementById('flex-office-id').value = officeId;
        document.getElementById('flex-modal-title').textContent = `⚙️ ${flexT('admin.flex_modal_title', { number: officeNumber })}`;

        // Construire la grille des jours
        const grid = document.getElementById('flex-slots-grid');
        grid.innerHTML = '';
        DAYS.forEach((day, i) => {
            const dow = i + 1;
            grid.innerHTML += `<tr>
                <td><strong>${day}</strong></td>
                <td><label><input type="checkbox" data-day="${dow}" data-period="full" class="flex-slot-cb"> ${flexT('period.full')}</label></td>
                <td><label><input type="checkbox" data-day="${dow}" data-period="morning" class="flex-slot-cb"> ${flexT('period.morning')}</label></td>
                <td><label><input type="checkbox" data-day="${dow}" data-period="afternoon" class="flex-slot-cb"> ${flexT('period.afternoon')}</label></td>
            </tr>`;
        });

        // Logique d'exclusion mutuelle
        document.querySelectorAll('.flex-slot-cb').forEach(cb => {
            cb.addEventListener('change', function() {
                const day = this.dataset.day;
                const period = this.dataset.period;
                if (period === 'full' && this.checked) {
                    document.querySelectorAll(`.flex-slot-cb[data-day="${day}"]:not([data-period="full"])`).forEach(other => {
                        other.checked = false;
                    });
                } else if (this.checked) {
                    const fullCb = document.querySelector(`.flex-slot-cb[data-day="${day}"][data-period="full"]`);
                    if (fullCb) fullCb.checked = false;
                }
            });
        });

        // Charger les slots existants
        const slotsResp = await fetch(`/api/admin/offices/${officeId}/flex-slots`);
        const slots = await slotsResp.json();
        (Array.isArray(slots) ? slots : []).forEach(s => {
            const cb = grid.querySelector(`input[data-day="${s.day_of_week}"][data-period="${s.period}"]`);
            if (cb) cb.checked = true;
        });

        flexModal.style.display = 'flex';
    }

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    // Composant multi-select réutilisable
    function initMultiSelect(selectEl, tagsEl) {
        function renderTags() {
            tagsEl.innerHTML = '';
            Array.from(selectEl.selectedOptions).forEach(opt => {
                const tag = document.createElement('span');
                tag.className = 'multi-select-tag';
                tag.innerHTML = `${esc(opt.text)} <span class="tag-remove" data-value="${opt.value}">&times;</span>`;
                tagsEl.appendChild(tag);
            });
        }
        selectEl.addEventListener('change', renderTags);
        tagsEl.addEventListener('click', e => {
            const rm = e.target.closest('.tag-remove');
            if (rm) {
                const opt = selectEl.querySelector(`option[value="${rm.dataset.value}"]`);
                if (opt) opt.selected = false;
                renderTags();
            }
        });
        return {
            renderTags,
            setValues(ids) {
                Array.from(selectEl.options).forEach(o => o.selected = ids.includes(parseInt(o.value)));
                renderTags();
            },
            getValues() {
                return Array.from(selectEl.selectedOptions).map(o => parseInt(o.value));
            }
        };
    }
})();
</script>