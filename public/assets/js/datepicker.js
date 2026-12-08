/**
 * datepicker.js — Calendrier inline (lun-ven uniquement)
 */
(function() {
    'use strict';

    const toggle = document.getElementById('datepicker-toggle');
    const dropdown = document.getElementById('datepicker-dropdown');
    if (!toggle || !dropdown) return;

    const selectedDate = window.FLEX_SELECTED_DATE || new Date().toISOString().slice(0, 10);
    const [selYear, selMonth, selDay] = selectedDate.split('-').map(Number);

    let viewYear = selYear;
    let viewMonth = selMonth - 1;

    const locale = window.FLEX_INTL_LOCALE || 'fr-FR';
    const moisNoms = Array.from({ length: 12 }, (_, month) =>
        new Intl.DateTimeFormat(locale, { month: 'long' }).format(new Date(2020, month, 1))
    ).map(month => month.charAt(0).toUpperCase() + month.slice(1));
    const joursSemaine = Array.from({ length: 5 }, (_, day) =>
        new Intl.DateTimeFormat(locale, { weekday: 'short' }).format(new Date(2020, 0, 6 + day))
    ).map(day => day.replace('.', '').replace(/^./, first => first.toUpperCase()));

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

    // Bouton aujourd'hui
    const btnToday = document.getElementById('btn-today');
    if (btnToday) {
        btnToday.addEventListener('click', () => {
            const today = new Date().toISOString().slice(0, 10);
            navigateToDate(today);
        });
    }

    function formatIso(y, m, d) {
        return `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    }

    async function navigateToDate(date) {
        // Enregistrer la date en session, PUIS recharger
        try {
            await fetch('/api/set-selected-date', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'date=' + encodeURIComponent(date)
            });
        } catch (e) {
            console.error('Échec de la mise à jour de la date', e);
        }
        // Recharger sans paramètre ?date dans l'URL
        window.location.reload();
    }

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

        // Premier jour du mois (0=dim, 1=lun, ..., 6=sam)
        const firstDay = new Date(viewYear, viewMonth, 1).getDay();
        // Ajuster pour commencer lundi (0=lun)
        const startOffset = (firstDay === 0) ? 6 : firstDay - 1;

        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

        // Cases vides avant (uniquement jours ouvrés)
        // On calcule combien de jours ouvrés manquent avant le 1er
        let jourOuvre = 0;
        for (let d = 1; d <= daysInMonth; d++) {
            const date = new Date(viewYear, viewMonth, d);
            const dow = date.getDay(); // 0=dim, 6=sam
            if (dow === 0 || dow === 6) continue; // Skip weekends
            // Si le premier jour du mois n'est pas un lundi, on décale son affichage pour qu'il soit placé au bon jour de la semaine
            if (d == 1 && dow != 1) {
                for (let emptyCase = 1; emptyCase < dow; emptyCase++) {
                    html += '<span class="dp-day disabled"></span>';
                }
            }

            const iso = formatIso(viewYear, viewMonth + 1, d);
            const isSelected = (iso === selectedDate);
            const isToday = (iso === today);

            let classes = 'dp-day';
            if (isSelected) classes += ' dp-selected';
            if (isToday) classes += ' dp-today';

            html += `<button type="button" class="${classes}" data-date="${iso}">${d}</button>`;
        }

        html += `</div>`;
        dropdown.innerHTML = html;

        // Events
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
        dropdown.querySelectorAll('.dp-day').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const date = btn.dataset.date;
                navigateToDate(date);
            });
        });
    }
})();