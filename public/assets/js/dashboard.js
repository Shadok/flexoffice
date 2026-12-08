/**
 * dashboard.js — Annulation de réservation depuis le dashboard
 */
(function() {
    'use strict';
    const tr = key => window.FLEX_I18N?.[key] || key;

    document.addEventListener('click', async function(e) {
        const btn = e.target.closest('.cancel-booking-btn, .btn-cancel-booking');
        if (!btn) return;

        const bookingId = btn.dataset.bookingId;
        if (!bookingId) return;

        if (!confirm(tr('js.cancel_booking_confirm'))) return;

        btn.disabled = true;
        try {
            const resp = await fetch(`/api/booking/${bookingId}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();
            if (data.success) {
                const item = btn.closest('.booking-item');
                if (item) item.remove();
            } else {
                alert(data.error || tr('js.error'));
                btn.disabled = false;
            }
        } catch (err) {
            alert(tr('js.cancel_booking_error'));
            btn.disabled = false;
        }
    });

    document.querySelectorAll('.btn-cancel-room-booking').forEach(button => {
        button.addEventListener('click', async () => {
            const bookingId = button.dataset.roomBookingId;

            if (!confirm(tr('js.cancel_room_booking_confirm'))) {
                return;
            }

            button.disabled = true;

            try {
                const response = await fetch(
                    `/api/room-booking/${encodeURIComponent(bookingId)}`,
                    {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        data.error || 'Impossible d’annuler la réservation'
                    );
                }

                const item = button.closest('.booking-item');

                if (item) {
                    item.remove();
                }

                const section = button.closest('.dashboard-section');

                if (section && !section.querySelector('.booking-item')) {
                    section.remove();
                }
            } catch (error) {
                console.error(
                    'Erreur annulation réservation de salle :',
                    error
                );

                alert(error.message);
                button.disabled = false;
            }
        });
    });
})();