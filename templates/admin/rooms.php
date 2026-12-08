<?php // templates/admin/rooms.php ?>
<h1><?= __('admin.manage_rooms_title') ?></h1>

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
    <button class="btn btn-primary" id="btn-add-room">+ <?= __('admin.add_room') ?></button>
</div>

<table class="admin-table" id="rooms-table">
    <thead><tr><th><?= __('admin.name') ?></th><th><?= __('admin.label') ?></th><th><?= __('admin.floor') ?></th><th><?= __('admin.sector') ?></th><th><?= __('admin.capacity') ?></th><th><?= __('admin.status') ?></th><th><?= __('admin.upcoming_bookings') ?></th><th><?= __('admin.actions') ?></th></tr></thead>
    <tbody></tbody>
</table>

<!-- Modal ajout/édition -->
<div class="admin-modal-overlay" id="room-modal" style="display:none;">
    <div class="admin-modal admin-modal-lg">
        <div class="admin-modal-header">
            <h3 id="room-modal-title"><?= __('admin.add_room') ?></h3>
            <button type="button" class="admin-modal-close" id="room-modal-close">&times;</button>
        </div>
        <form id="room-form">
            <input type="hidden" id="room-id">
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.name') ?> <small>(<?= __('admin.room_name_hint') ?>)</small> <span class="form-required">*</span></label>
                    <input type="text" id="room-name" required placeholder="Ex : confluence">
                </div>
                <div class="form-row">
                    <label><?= __('admin.label') ?> <small>(<?= __('admin.displayed') ?>)</small> <span class="form-required">*</span></label>
                    <input type="text" id="room-label" required placeholder="Ex : Salle Confluence - RDC">
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.floor') ?> <span class="form-required">*</span></label>
                    <select id="room-floor" required>
                        <option value=""><?= __('admin.select') ?></option>
                        <?php foreach ($floors as $f): ?><option value="<?= $f['id'] ?>"><?= __('admin.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label><?= __('admin.sector') ?> <span class="form-required">*</span></label>
                    <select id="room-sector" required disabled>
                        <option value=""><?= __('admin.select_floor_first') ?></option>
                    </select>
                </div>
            </div>
            <div class="form-grid form-grid-2">
                <div class="form-row">
                    <label><?= __('admin.capacity') ?> (<?= __('js.seat') ?>)</label>
                    <input type="number" id="room-capacity" min="1" max="100" value="6">
                </div>
                <div class="form-row">
                    <label><?= __('admin.status') ?></label>
                    <select id="room-status">
                        <option value="open">🟢 <?= __('admin.open') ?></option>
                        <option value="closed">🔴 <?= __('admin.closed_feminine') ?></option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="room-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const table = document.querySelector('#rooms-table tbody');
    const modal = document.getElementById('room-modal');
    const form = document.getElementById('room-form');
    const filterFloor = document.getElementById('filter-floor');
    const filterSector = document.getElementById('filter-sector');

    const roomFloor = document.getElementById('room-floor');
    const roomSector = document.getElementById('room-sector');

    const sectors = <?= json_encode(array_map(
        fn($s) => [
            'id' => (int)$s['id'],
            'floor_id' => (int)$s['floor_id'],
            'name' => $s['label'] ?? $s['name']
        ],
        $sectors
    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    loadRooms();

    filterFloor.addEventListener('change', () => {
        document.querySelectorAll('#filter-sector option[data-floor]').forEach(opt => {
            opt.style.display = (!filterFloor.value || opt.dataset.floor === filterFloor.value) ? '' : 'none';
        });
        if (filterSector.selectedOptions[0]?.style.display === 'none') filterSector.value = '';
        loadRooms();
    });
    filterSector.addEventListener('change', loadRooms);

    function populateRoomSectors(floorId, selectedSectorId = '') {
        roomSector.innerHTML = '';

        if (!floorId) {
            roomSector.innerHTML =
                `<option value="">${flexT('admin.select_floor_first')}</option>`;
            roomSector.disabled = true;
            return;
        }

        const filteredSectors = sectors.filter(
            sector => String(sector.floor_id) === String(floorId)
        );

        if (filteredSectors.length === 0) {
            roomSector.innerHTML =
                `<option value="">${flexT('admin.no_sector_for_floor')}</option>`;
            roomSector.disabled = true;
            return;
        }

        roomSector.disabled = false;

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = flexT('admin.select');
        roomSector.appendChild(placeholder);

        filteredSectors.forEach(sector => {
            const option = document.createElement('option');
            option.value = sector.id;
            option.textContent = sector.name;
            option.selected =
                String(sector.id) === String(selectedSectorId);

            roomSector.appendChild(option);
        });
    }

    document.getElementById('btn-add-room').addEventListener('click', () => {
        document.getElementById('room-modal-title').textContent = flexT('admin.add_room');
        form.reset();
        document.getElementById('room-id').value = '';

        populateRoomSectors('');

        modal.style.display = 'flex';
    });
    document.getElementById('room-modal-cancel').addEventListener('click', () => modal.style.display = 'none');
    document.getElementById('room-modal-close').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

    roomFloor.addEventListener('change', function() {
        populateRoomSectors(this.value);
    });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('room-id').value;
        const body = {
            name: document.getElementById('room-name').value.trim(),
            label: document.getElementById('room-label').value.trim(),
            floor_id: parseInt(document.getElementById('room-floor').value),
            sector_id: parseInt(document.getElementById('room-sector').value),
            capacity: parseInt(document.getElementById('room-capacity').value),
            status: document.getElementById('room-status').value
        };
        const url = id ? `/api/admin/rooms/${id}` : '/api/admin/rooms';
        const method = id ? 'PUT' : 'POST';
        const resp = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await resp.json();
        if (data.success) { modal.style.display = 'none'; loadRooms(); }
        else { alert(data.error || flexT('admin.error')); }
    });

    async function loadRooms() {
        let url = '/api/admin/rooms?';
        if (filterFloor.value) url += `floor_id=${filterFloor.value}&`;
        if (filterSector.value) url += `sector_id=${filterSector.value}&`;
        const resp = await fetch(url);
        const data = await resp.json();
        table.innerHTML = '';
        data.rooms.forEach(r => {
            const statusBadge = r.status === 'open' ? `<span class="badge badge-green">${flexT('admin.open')}</span>` : `<span class="badge badge-grey">${flexT('admin.closed_feminine')}</span>`;
            table.innerHTML += `<tr>
                <td><strong>${esc(r.name)}</strong></td>
                <td>${esc(r.label || '')}</td>
                <td>${flexT('admin.floor')} ${esc(r.floor_label || r.floor_name)}</td>
                <td>${esc(r.sector_label || r.sector_name)}</td>
                <td class="text-center">${r.capacity}</td>
                <td>${statusBadge}</td>
                <td class="text-center">${r.upcoming_bookings}</td>
                <td>
                    <button class="btn btn-sm btn-outline btn-edit" data-id="${r.id}" data-name="${esc(r.name)}" data-label="${esc(r.label||'')}" data-floor="${r.floor_id}" data-sector="${r.sector_id}" data-capacity="${r.capacity}" data-status="${r.status}">✏️</button>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="${r.id}" data-name="${esc(r.name)}">🗑️</button>
                </td>
            </tr>`;
        });
    }

    table.addEventListener('click', function(e) {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            document.getElementById('room-modal-title').textContent = flexT('admin.edit_room');
            document.getElementById('room-id').value = editBtn.dataset.id;
            document.getElementById('room-name').value = editBtn.dataset.name;
            document.getElementById('room-label').value = editBtn.dataset.label;
            roomFloor.value = editBtn.dataset.floor;
            populateRoomSectors(
                editBtn.dataset.floor,
                editBtn.dataset.sector
            );
            document.getElementById('room-capacity').value = editBtn.dataset.capacity;
            document.getElementById('room-status').value = editBtn.dataset.status;
            modal.style.display = 'flex';
            return;
        }
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            if (!confirm(flexT('admin.delete_room', {name: delBtn.dataset.name}))) return;
            fetch(`/api/admin/rooms/${delBtn.dataset.id}`, { method: 'DELETE' }).then(r => r.json()).then(d => {
                if (d.success) loadRooms();
                else alert(d.error || flexT('admin.error'));
            });
        }
    });

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
})();
</script>