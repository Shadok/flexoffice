/**
 * booking.js — Modal d'information et réservation au clic sur un bureau ou une salle
 */
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

(function() {
    'use strict';

    const tr = (key, values = {}) => {
        let text = window.FLEX_I18N?.[key] || key;
        Object.entries(values).forEach(([name, value]) => {
            text = text.replace(`{${name}}`, value);
        });
        return text;
    };
    const container = document.querySelector('.plan-container');
    if (!container) return;

    const date = container.dataset.date;
    const isReadonly = container.dataset.readonly === '1';
    const periodLabels = {
        full: tr('period.full'),
        morning: tr('period.morning'),
        afternoon: tr('period.afternoon')
    };

    // ─── Clic sur un bureau ou une salle ───
    container.addEventListener('click', function(e) {
        const desk = e.target.closest('.desk[data-office-id]:not(.room)');
        if (desk) {
            const status = desk.dataset.status;
            if (status === 'closed' || status === 'unknown') return;
            openInfoModal(desk);
            return;
        }
        const room = e.target.closest('.room[data-room-name]');
        if (room) {
            if (room.dataset.status === 'closed') return;
            openRoomModal(room);
        }
    });

    // ─── Modal d'information bureau ───
    async function openInfoModal(desk) {
        const number = desk.dataset.deskNumber;
        const officeId = desk.dataset.officeId;
        const status = desk.dataset.status;

        let resp, data;
        try {
            resp = await fetch(`/api/office-details?office_id=${officeId}&date=${date}`);
            data = await resp.json();
        } catch (err) {
            return;
        }
        if (!data.success) return;

        let content = '';

        // Afficher les équipes restreintes
        if (data.office.team_names && data.office.team_names.length > 0) {
            content += `<p><strong>${tr('js.team')} :</strong> ${data.office.team_names.map(esc).join(', ')}</p>`;
        }

        // Afficher l'occupant fixe
        if (status === 'fixed' && data.office.fixed_occupant) {
            content += `<p><strong>${tr('js.occupant')} :</strong> ${esc(data.office.fixed_occupant)}</p>`;
        }

        if (status === 'booked' && data.today_bookings.length > 0) {
            content += `<p><strong>${tr('js.booked_today')} :</strong></p><ul style="margin:4px 0 8px 16px;font-size:13px;">`;
            data.today_bookings.forEach(b => {
                content += `<li>${esc(b.user_display_name)} (${esc(b.user_sam)}) — ${periodLabels[b.period]}</li>`;
            });
            content += `</ul>`;
        }
        if (status === 'free' && data.upcoming_bookings.length > 0) {
            content += `<p><strong>${tr('js.upcoming_bookings')} :</strong></p><ul style="margin:4px 0 8px 16px;font-size:13px;">`;
            data.upcoming_bookings.forEach(b => {
                content += `<li>${formatDate(b.booking_date)} — ${periodLabels[b.period]} — ${esc(b.user_display_name)} (${esc(b.user_sam)})</li>`;
            });
            content += `</ul>`;
        }

        const statusBadge = status === 'free' ? `<span class="badge badge-green">${tr('status.free')}</span>` : status === 'booked' ? `<span class="badge badge-red">${tr('status.booked')}</span>` : `<span class="badge badge-orange">${tr('status.fixed')}</span>`;
        let actions = `<button class="btn btn-secondary btn-cancel-modal">${tr('js.close')}</button>`;
        if (status === 'free' && !isReadonly) actions += `<button class="btn btn-primary btn-book-from-info">${tr('js.book')}</button>`;

        const overlay = document.createElement('div');
        overlay.className = 'booking-modal-overlay';
        overlay.innerHTML = `<div class="booking-modal"><h3>${tr('js.office')} ${esc(number)}</h3><div class="booking-modal-info"><p><strong>${tr('js.status')} :</strong> ${statusBadge}</p>${content || `<p class="text-muted">${tr('js.no_additional_information')}</p>`}</div><div class="booking-modal-actions">${actions}</div></div>`;
        document.body.appendChild(overlay);
        overlay.querySelector('.btn-cancel-modal').addEventListener('click', () => overlay.remove());
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.remove();
        });
        const bookBtn = overlay.querySelector('.btn-book-from-info');
        if (bookBtn) bookBtn.addEventListener('click', () => {
            overlay.remove();
            openBookingModal(desk);
        });
    }

    // ─── Modal de confirmation de réservation bureau ───
    function openBookingModal(desk) {
        const number = desk.dataset.deskNumber;
        const officeId = desk.dataset.officeId;
        const periodSelect = document.getElementById('period-selector');
        const period = periodSelect ? periodSelect.value : 'full';

        const overlay = document.createElement('div');
        overlay.className = 'booking-modal-overlay';
        overlay.innerHTML = `
            <div class="booking-modal">
                <h3>${tr('js.book_office', { number: esc(number) })}</h3>
                <div class="booking-modal-info">
                    <p><strong>${tr('js.office')} :</strong> ${esc(number)}</p>
                    <p><strong>${tr('js.date')} :</strong> ${formatDate(date)}</p>
                    <p><strong>${tr('js.period')} :</strong> ${periodLabels[period]}</p>
                    <div style="margin-top:12px;padding-top:12px;border-top:1px solid #eee;">
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
                            <input type="checkbox" id="booking-for-guest"> ${tr('js.book_for_guest')}
                        </label>
                        <div id="guest-fields" style="display:none;margin-top:8px;">
                            <input type="text" id="guest-sam" placeholder="${tr('js.guest_placeholder')}" style="width:100%;padding:6px 10px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
                        </div>
                    </div>
                </div>
                <div class="booking-modal-actions">
                    <button class="btn btn-secondary btn-cancel-modal">${tr('js.cancel')}</button>
                    <button class="btn btn-primary btn-confirm-booking">${tr('js.confirm')}</button>
                </div>
            </div>`;
        document.body.appendChild(overlay);
        overlay.querySelector('.btn-cancel-modal').addEventListener('click', () => overlay.remove());
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.remove();
        });

        const guestCheck = overlay.querySelector('#booking-for-guest');
        const guestFields = overlay.querySelector('#guest-fields');
        guestCheck.addEventListener('change', () => {
            guestFields.style.display = guestCheck.checked ? 'block' : 'none';
        });

        overlay.querySelector('.btn-confirm-booking').addEventListener('click', async () => {
            const btn = overlay.querySelector('.btn-confirm-booking');
            btn.disabled = true;
            btn.textContent = '...';
            const body = {
                office_id: parseInt(officeId),
                date: date,
                period: period
            };
            if (guestCheck.checked) {
                const guestSam = overlay.querySelector('#guest-sam').value.trim();
                if (!guestSam) {
                    showToast(tr('js.guest_required'), 'error');
                    btn.disabled = false;
                    btn.textContent = tr('js.confirm');
                    return;
                }
                body.guest_sam = guestSam;
            }
            try {
                const resp = await fetch('/api/booking', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(body)
                });
                const data = await resp.json();
                if (data.success) {
                    showToast(data.message || tr('js.booking_confirmed'), 'success');
                    overlay.remove();
                    if (typeof refreshPlan === 'function') refreshPlan();
                } else {
                    showToast(data.error || tr('js.error'), 'error');
                    btn.disabled = false;
                    btn.textContent = tr('js.confirm');
                }
            } catch (err) {
                showToast(tr('js.network_error'), 'error');
                btn.disabled = false;
                btn.textContent = tr('js.confirm');
            }
        });
    }

    // ─── Modal salle de réunion ───
    async function openRoomModal(roomEl) {
        const roomName = roomEl.dataset.roomName;
        const sectorId = container.dataset.sectorId;
        let resp, data;
        try {
            resp = await fetch(`/api/room-details?room_name=${encodeURIComponent(roomName)}&sector_id=${sectorId}&date=${date}`);
            data = await resp.json();
        } catch (err) {
            return;
        }
        if (!data.success) return;

        const room = data.room;
        let content = `<p><strong>${tr('js.capacity')} :</strong> ${room.capacity} ${tr('js.seat')}</p>`;
        if (data.bookings.length > 0) {
            content += `<p><strong>Réservations :</strong></p><ul style="margin:4px 0 8px 16px;font-size:13px;">`;
            data.bookings.forEach(b => {
                const subj = b.subject ? ` — ${esc(b.subject)}` : '';
                content += `<li>${b.start_time.slice(0,5)}–${b.end_time.slice(0,5)} : ${esc(b.user_display_name)}${subj}</li>`;
            });
            content += `</ul>`;
        } else {
            content += `<p class="text-muted">${tr('js.no_room_bookings_today')}</p>`;
        }

        let actions = `<button class="btn btn-secondary btn-cancel-modal">${tr('js.close')}</button>`;
        if (!isReadonly) actions += `<button class="btn btn-primary btn-book-room">${tr('js.book_room')}</button>`;

        const overlay = document.createElement('div');
        overlay.className = 'booking-modal-overlay';
        overlay.innerHTML = `<div class="booking-modal"><h3>🏢 ${esc(room.label || room.name)}</h3><div class="booking-modal-info">${content}</div><div class="booking-modal-actions">${actions}</div></div>`;
        document.body.appendChild(overlay);
        overlay.querySelector('.btn-cancel-modal').addEventListener('click', () => overlay.remove());
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.remove();
        });
        const bookBtn = overlay.querySelector('.btn-book-room');
        if (bookBtn) bookBtn.addEventListener('click', () => {
            overlay.remove();
            openRoomBookingModal(roomName, sectorId, room);
        });
    }

    // ─── Modal de réservation salle ───
    function openRoomBookingModal(roomName, sectorId, room) {
        const overlay = document.createElement('div');
        overlay.className = 'booking-modal-overlay';
        overlay.innerHTML = `
            <div class="booking-modal">
                <h3>${tr('js.book')} ${esc(room.label || room.name)}</h3>
                <div class="booking-modal-info">
                    <p><strong>${tr('js.date')} :</strong> ${formatDate(date)}</p>
                    <div style="display:flex;gap:8px;align-items:center;margin:8px 0;">
                        <label>${tr('js.from')}</label>
                        <select id="room-start-time" class="room-time-select">${timeOptions('09:00')}</select>
                        <label>${tr('js.to')}</label>
                        <select id="room-end-time" class="room-time-select">${timeOptions('10:00')}</select>
                    </div>
                    <div style="margin:8px 0;">
                        <label>${tr('js.subject_optional')}</label>
                        <input type="text" id="room-subject" style="width:100%;padding:6px 10px;border:1px solid #ddd;border-radius:6px;font-size:13px;" placeholder="${tr('js.subject_placeholder')}">
                    </div>
                </div>
                <div class="booking-modal-actions">
                    <button class="btn btn-secondary btn-cancel-modal">${tr('js.cancel')}</button>
                    <button class="btn btn-primary btn-confirm-room-booking">${tr('js.confirm')}</button>
                </div>
            </div>`;
        document.body.appendChild(overlay);
        overlay.querySelector('.btn-cancel-modal').addEventListener('click', () => overlay.remove());
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.remove();
        });

        overlay.querySelector('.btn-confirm-room-booking').addEventListener('click', async () => {
            const btn = overlay.querySelector('.btn-confirm-room-booking');
            const startTime = overlay.querySelector('#room-start-time').value;
            const endTime = overlay.querySelector('#room-end-time').value;
            const subject = overlay.querySelector('#room-subject').value;
            if (startTime >= endTime) {
                showToast(tr('js.end_time_after_start'), 'error');
                return;
            }
            btn.disabled = true;
            btn.textContent = '...';
            try {
                const resp = await fetch('/api/room-booking', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        room_name: roomName,
                        sector_id: parseInt(sectorId),
                        date: date,
                        start_time: startTime,
                        end_time: endTime,
                        subject: subject
                    })
                });
                const data = await resp.json();
                if (data.success) {
                    showToast(data.message || tr('js.room_booking_confirmed'), 'success');
                    overlay.remove();
                    if (typeof refreshPlan === 'function') refreshPlan();
                } else {
                    showToast(data.error || tr('js.error'), 'error');
                    btn.disabled = false;
                    btn.textContent = tr('js.confirm');
                }
            } catch (err) {
                showToast(tr('js.network_error'), 'error');
                btn.disabled = false;
                btn.textContent = tr('js.confirm');
            }
        });
    }

    // ─── Utilitaires ───
    function timeOptions(defaultVal) {
        let html = '';
        for (let h = 8; h <= 18; h++) {
            for (let m = 0; m < 60; m += 30) {
                if (h === 18 && m > 0) break;
                const val = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
                html += `<option value="${val}" ${val === defaultVal ? 'selected' : ''}>${val}</option>`;
            }
        }
        return html;
    }

    function formatDate(dateStr) {
        const [y, m, d] = dateStr.split('-');
        return `${d}/${m}/${y}`;
    }

    function showToast(message, type) {
        let tc = document.querySelector('.toast-container');
        if (!tc) {
            tc = document.createElement('div');
            tc.className = 'toast-container';
            document.body.appendChild(tc);
        }
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        tc.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    }
})();