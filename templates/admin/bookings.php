<?php // templates/admin/bookings.php ?>
<h1><?= __('admin.bookings_title') ?></h1>

<div class="admin-toolbar">
    <div class="admin-filters">
        <label class="date-selector-bar">
            <span class="date-label">📅</span>
            <div class="datepicker-wrapper">
                <button type="button" class="datepicker-toggle" id="bk-datepicker-toggle">
                    <?php
                    $bkFmt = new IntlDateFormatter(Language::intlLocale(), IntlDateFormatter::FULL, IntlDateFormatter::NONE);
                    $bkFmt->setPattern('EEEE d MMMM y');
                    ?>
                    <span class="datepicker-value" id="bk-datepicker-value"><?= ucfirst($bkFmt->format(strtotime($date))) ?></span>
                    <span class="datepicker-arrow">▾</span>
                </button>
                <div class="datepicker-dropdown" id="bk-datepicker-dropdown"></div>
            </div>
            <input type="hidden" id="filter-date" value="<?= htmlspecialchars($date) ?>">
        </label>
        <select id="filter-floor">
            <option value=""><?= __('admin.all_floors') ?></option>
            <?php foreach ($floors as $f): ?>
                <option value="<?= $f['id'] ?>" <?= $floorId == $f['id'] ? 'selected' : '' ?>>
                    <?= __('admin.floor') ?> <?= htmlspecialchars($f['label'] ?? $f['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select id="filter-sector">
            <option value=""><?= __('admin.all_sectors') ?></option>
            <?php foreach ($sectors as $s): ?>
                <option value="<?= $s['id'] ?>"
                        data-floor="<?= $s['floor_id'] ?>"
                        <?= $sectorId == $s['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars(($s['floor_label'] ?? $s['floor_name']) . ' — ' . ($s['label'] ?? $s['name'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select id="filter-status">
            <option value=""><?= __('admin.all_statuses') ?></option>
            <option value="active" selected><?= __('admin.active') ?></option>
            <option value="cancelled"><?= __('admin.cancelled') ?></option>
        </select>
        <select id="filter-type">
            <option value="" selected><?= __('admin.all_types') ?></option>
            <option value="desk"><?= __('admin.offices') ?></option>
            <option value="room"><?= __('admin.rooms_short') ?></option>
        </select>
    </div>
</div>

<table class="admin-table" id="bookings-table">
    <thead>
        <tr>
            <th><?= __('admin.type') ?></th>
            <th><?= __('admin.location') ?></th>
            <th><?= __('admin.floor') ?></th>
            <th><?= __('admin.sector') ?></th>
            <th><?= __('admin.user') ?></th>
            <th><?= __('admin.cp') ?></th>
            <th><?= __('admin.slot') ?></th>
            <th><?= __('admin.status') ?></th>
            <th><?= __('admin.actions') ?></th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

<script>
(function() {
    const table = document.querySelector('#bookings-table tbody');
    const filterDate = document.getElementById('filter-date');
    const filterFloor = document.getElementById('filter-floor');
    const filterSector = document.getElementById('filter-sector');
    const filterStatus = document.getElementById('filter-status');
    const filterType = document.getElementById('filter-type');

    // Charger les réservations au démarrage
    loadBookings();

    // Filtre dynamique des secteurs en fonction de l'étage
    filterFloor.addEventListener('change', () => {
        document.querySelectorAll('#filter-sector option[data-floor]').forEach(opt => {
            opt.style.display = (!filterFloor.value || opt.dataset.floor === filterFloor.value) ? '' : 'none';
        });
        if (filterSector.selectedOptions[0]?.style.display === 'none') {
            filterSector.value = '';
        }
        loadBookings();
    });

    // Écouteurs pour les autres filtres
    filterSector.addEventListener('change', loadBookings);
    filterStatus.addEventListener('change', loadBookings);
    filterType.addEventListener('change', loadBookings);

    async function loadBookings() {
        let url = '/api/admin/bookings?';
        const params = [];

        if (filterDate.value) params.push(`date=${filterDate.value}`);
        if (filterFloor.value) params.push(`floor_id=${filterFloor.value}`);
        if (filterSector.value) params.push(`sector_id=${filterSector.value}`);
        if (filterStatus.value) params.push(`status=${filterStatus.value}`);
        if (filterType.value) params.push(`type=${filterType.value}`);

        url += params.join('&');

        const resp = await fetch(url);
        const data = await resp.json();

        table.innerHTML = '';
        if (data.bookings.length === 0) {
            const row = document.createElement('tr');
            row.innerHTML = `<td colspan="9" class="text-center text-muted">${flexT('admin.no_booking')}</td>`;
            table.appendChild(row);
            return;
        }

        data.bookings.forEach(b => {
            const statusBadge = b.is_cancelled
                ? `<span class="badge badge-red">${flexT('admin.booking_cancelled')}</span>`
                : `<span class="badge badge-green">${flexT('admin.booking_active')}</span>`;

            const typeIcon = b.type === 'room' ? '🚪' : '🪑';
            const typeLabel = b.type === 'room' ? flexT('admin.room') : flexT('admin.office');

            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${typeIcon} ${typeLabel}</td>
                <td><strong>${esc(b.location)}</strong></td>
                <td>${flexT('admin.floor')} ${esc(b.floor_label || b.floor_name)}</td>
                <td>${esc(b.sector_label || b.sector_name)}</td>
                <td>${esc(b.user_display_name)}</td>
                <td>${esc(b.user_sam)}</td>
                <td>${esc(b.slot)}</td>
                <td>${statusBadge}</td>
                <td>
                    ${!b.is_cancelled ? `
                        <button class="btn btn-sm btn-danger btn-cancel"
                                data-id="${b.id}"
                                data-type="${b.type}">
                            ${flexT('admin.cancel')}
                        </button>
                    ` : '<span class="text-muted">—</span>'}
                </td>
            `;
            table.appendChild(row);
        });
    }

    // Gestion de l'annulation
    table.addEventListener('click', function(e) {
        const cancelBtn = e.target.closest('.btn-cancel');
        if (!cancelBtn) return;

        const id = cancelBtn.dataset.id;
        const type = cancelBtn.dataset.type;
        const message = type === 'room'
            ? flexT('admin.cancel_room_booking_confirm')
            : flexT('admin.cancel_office_booking_confirm');

        if (!confirm(message)) return;

        const url = type === 'room'
            ? `/api/admin/room-bookings/${id}/cancel`
            : `/api/admin/bookings/${id}/cancel`;

        fetch(url, { method: 'POST' })
            .then(r => r.json())
            .then(d => {
                if (d.success) loadBookings();
                else alert(d.error || flexT('admin.error'));
            });
    });

    function esc(s) {
        if (!s) return '';
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    // ─── Datepicker maison (Lun-Ven), branché sur loadBookings ───
    const toggle = document.getElementById('bk-datepicker-toggle');
    const dropdown = document.getElementById('bk-datepicker-dropdown');
    const valueLabel = document.getElementById('bk-datepicker-value');
    if (!toggle || !dropdown) return;

    let selectedDate = filterDate.value || new Date().toISOString().slice(0, 10);
    let [viewYear, viewMonth] = (() => {
        const [y, m] = selectedDate.split('-').map(Number);
        return [y, m - 1];
    })();

    const dpLocale = window.FLEX_INTL_LOCALE || 'fr-FR';
    const joursSemaine = Array.from({ length: 5 }, (_, day) =>
        new Intl.DateTimeFormat(dpLocale, { weekday: 'short' }).format(new Date(2020, 0, 6 + day))
    ).map(day => day.replace('.', '').replace(/^./, first => first.toUpperCase()));
    const moisNoms = Array.from({ length: 12 }, (_, month) =>
        new Intl.DateTimeFormat(dpLocale, { month: 'long' }).format(new Date(2020, month, 1))
    ).map(month => month.charAt(0).toUpperCase() + month.slice(1));
    let isOpen = false;

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        isOpen = !isOpen;
        dropdown.classList.toggle('open', isOpen);
        if (isOpen) render();
    });

    document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target) && e.target !== toggle) {
            isOpen = false;
            dropdown.classList.remove('open');
        }
    });

    function render() {
        const today = new Date().toISOString().slice(0, 10);

        let html = `<div class="dp-header">
            <button type="button" class="dp-nav dp-prev">◂</button>
            <span class="dp-month-label">${moisNoms[viewMonth]} ${viewYear}</span>
            <button type="button" class="dp-nav dp-next">▸</button>
        </div>`;

        html += `<div class="dp-weekdays">`;
        joursSemaine.forEach(j => { html += `<span class="dp-wd">${j}</span>`; });
        html += `</div>`;

        html += `<div class="dp-days">`;
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

        for (let d = 1; d <= daysInMonth; d++) {
            const date = new Date(viewYear, viewMonth, d);
            const dow = date.getDay();
            if (dow === 0 || dow === 6) continue; // Skip week-ends

            if (d === 1 && dow !== 1) {
                for (let emptyCase = 1; emptyCase < dow; emptyCase++) {
                    html += '<span class="dp-day disabled"></span>';
                }
            }

            const iso = formatIso(viewYear, viewMonth + 1, d);
            let classes = 'dp-day';
            if (iso === selectedDate) classes += ' dp-selected';
            if (iso === today) classes += ' dp-today';

            html += `<button type="button" class="${classes}" data-date="${iso}">${d}</button>`;
        }

        html += `</div>`;
        dropdown.innerHTML = html;

        dropdown.querySelector('.dp-prev').addEventListener('click', (e) => {
            e.stopPropagation();
            viewMonth--;
            if (viewMonth < 0) { viewMonth = 11; viewYear--; }
            render();
        });
        dropdown.querySelector('.dp-next').addEventListener('click', (e) => {
            e.stopPropagation();
            viewMonth++;
            if (viewMonth > 11) { viewMonth = 0; viewYear++; }
            render();
        });
        dropdown.querySelectorAll('.dp-day:not(.disabled)').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                selectDate(btn.dataset.date);
            });
        });
    }

    function selectDate(date) {
        selectedDate = date;
        filterDate.value = date;

        // Mettre à jour le libellé (ex. "Lundi 17 août 2026")
        const d = new Date(date + 'T00:00:00');
        valueLabel.textContent = capitalize(
            d.toLocaleDateString(dpLocale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
        );

        isOpen = false;
        dropdown.classList.remove('open');
        loadBookings(); // ← rechargement AJAX, pas de reload de page
    }

    function formatIso(y, m, d) {
        return `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    }
    function capitalize(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
})();
</script>