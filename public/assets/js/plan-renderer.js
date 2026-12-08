/**
 * plan-renderer.js — Affichage des plans
 */
(function() {
    'use strict';
    const container = document.querySelector('.plan-container');
    if (!container) return;
    const sectorId = container.dataset.sectorId;
    const wrapper = container.querySelector('.plan-wrapper');
    const periodSelect = document.getElementById('period-selector');

    if (wrapper && wrapper.querySelector('.desk')) applyStatuses();
    if (periodSelect) periodSelect.addEventListener('change', () => applyStatuses());

    async function applyStatuses() {
        const date = container.dataset.date;
        const period = periodSelect ? periodSelect.value : 'full';
        try {
            const resp = await fetch(`/api/offices?sector_id=${sectorId}&date=${date}&period=${period}`);
            const data = await resp.json();
            // Bureaux
            if (data.offices) {
                wrapper.querySelectorAll('.desk').forEach(d => {
                    d.removeAttribute('data-status'); d.removeAttribute('data-office-id'); d.removeAttribute('data-occupant');
                    d.classList.remove('desk-free', 'desk-booked', 'desk-fixed', 'desk-closed', 'desk-unknown');
                });
                data.offices.forEach(office => {
                    const desk = wrapper.querySelector(`.desk[data-desk-number="${office.number}"]`);
                    if (!desk) return;
                    desk.dataset.status = office.visual_status;
                    desk.dataset.officeId = office.id;
                    desk.classList.add(`desk-${office.visual_status}`);

                    // Mode "journée", si la réservation est partielle, on le marque en hachurant le bureau
                    if (office.visual_status === 'booked' && office.is_partial && period === 'full') {
                        desk.classList.add('partial'); // ← Hachurage uniquement en mode "journée"
                    }

                    // Construire le tooltip
                    let titleParts = [office.number];
                    if (office.occupant) titleParts.push(office.occupant);
                    else if (office.visual_status === 'free') titleParts.push('Libre');
                    if (office.restrictions && office.restrictions.length > 0) {
                        const teams = office.restrictions.join(', ');
                        // Si le bureau est fixe, on ajoute le(s) équipe(s) liées
                        if (office.status === 'fixed') {
                            titleParts.push(`${teams}`);
                        // Si il est en flex et libre, on indique qu'il est restreint à certaines équipes
                        } else if (office.visual_status === 'free' ) {
                            desk.classList.add('restricted');
                            titleParts.push(`⚠️ Réservé : ${teams}`);
                        }
                    }
                    desk.title = titleParts.join(' — ');

                    if (office.occupant) desk.dataset.occupant = office.occupant;
                });
            }
            // Salles de réunion
            if (data.rooms) {
                data.rooms.forEach(room => {
                    const el = wrapper.querySelector(`.room[data-room-name="${room.name}"]`);
                    if (!el) return;
                    el.classList.remove('room-open', 'room-booked', 'room-closed');
                    el.classList.add(`room-${room.visual_status}`);
                    el.dataset.status = room.visual_status;
                    
                    // Afficher la capacité dans le contenu
                    el.textContent = room.capacity ? `${room.label || room.name} (${room.capacity})` : (room.label || room.name);
                    
                    // Tooltip avec statut et capacité
                    if (room.visual_status === 'open') 
                        el.title = `${room.label || room.name} — Libre (${room.capacity} places)`;
                    else if (room.visual_status === 'booked') 
                        el.title = `${room.label || room.name} — Réservée (${room.capacity} places)`;
                    else 
                        el.title = `${room.label || room.name} — Fermée`;
                });
            }
        } catch (err) { console.error('Erreur chargement statuts:', err); }
    }
    window.refreshPlan = applyStatuses;
})();