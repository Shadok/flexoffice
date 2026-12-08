/**
 * search.js — Recherche de personnes et d'équipes
 */
(function() {
    'use strict';
    const tr = key => window.FLEX_I18N?.[key] || key;

    const input = document.getElementById('search-input');
    const resultsContainer = document.getElementById('search-results');
    const tabs = document.querySelectorAll('.search-tab');
    if (!input || !resultsContainer) return;

    let searchType = 'person';
    let debounceTimer = null;

    const periodLabels = {
        full: tr('period.full'),
        morning: tr('period.morning'),
        afternoon: tr('period.afternoon')
    };

    // Tabs
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            searchType = tab.dataset.type;
            input.placeholder = searchType === 'team'
                ? tr('js.team_placeholder')
                : tr('js.person_placeholder');
            if (input.value.length >= 2) doSearch();
            input.focus();
        });
    });

    // Input
    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        if (input.value.trim().length < 2) {
            resultsContainer.innerHTML = '';
            resultsContainer.classList.remove('open');
            return;
        }
        debounceTimer = setTimeout(doSearch, 300);
    });

    // Fermer au clic extérieur
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.search-container')) {
            resultsContainer.classList.remove('open');
        }
    });

    // Focus → réouvrir
    input.addEventListener('focus', () => {
        if (resultsContainer.innerHTML.trim()) resultsContainer.classList.add('open');
    });

    async function doSearch() {
        const q = input.value.trim();
        if (q.length < 2) return;

        // Récupérer la date sélectionnée
        const dateEl = document.getElementById('datepicker-toggle') || document.getElementById('date-selector');
        let date = window.FLEX_SELECTED_DATE || new Date().toISOString().slice(0, 10);

        try {
            const resp = await fetch(`/api/search?q=${encodeURIComponent(q)}&type=${searchType}&date=${date}`);
            const data = await resp.json();
            renderResults(data.results || []);
        } catch (err) {
            resultsContainer.innerHTML = `<div class="search-no-results">${tr('js.search_error')}</div>`;
            resultsContainer.classList.add('open');
        }
    }

    function renderResults(results) {
        if (results.length === 0) {
            resultsContainer.innerHTML = `<div class="search-no-results">${tr('js.no_results')}</div>`;
            resultsContainer.classList.add('open');
            return;
        }

        let html = '';

        if (searchType === 'team') {
            results.forEach(r => {
                const floor = r.floor_label || r.floor_name || '—';
                const sector = r.sector_label || r.sector_name || '—';
                const offices = r.offices || '—';
                const sectorLink = r.sector_id ? `/sector/${r.sector_id}` : '#';
                html += `
                    <a href="${sectorLink}" class="search-result-item">
                        <div class="search-result-main">
                            <span class="search-result-name">${escHtml(r.team_name)}</span>
                            <span class="search-result-detail">${escHtml(r.ad_group)}</span>
                        </div>
                        <div class="search-result-location">
                            <span class="badge badge-blue">${tr('js.floor')} ${escHtml(floor)}</span>
                            <span class="badge badge-grey">${escHtml(sector)}</span>
                        </div>
                        <div class="search-result-offices">${tr('js.office_label')} : ${escHtml(offices)}</div>
                    </a>
                `;
            });
        } else {
            results.forEach(r => {
                const floor = r.floor_label || r.floor_name || '—';
                const sector = r.sector_label || r.sector_name || '—';
                const sectorLink = r.sector_id ? `/sector/${r.sector_id}` : '#';
                const typeBadge = r.type === 'fixed'
                    ? `<span class="badge badge-orange">${tr('status.fixed')}</span>`
                    : `<span class="badge badge-green">${tr('js.reserved')} (${periodLabels[r.period] || r.period})</span>`;

                html += `
                    <a href="${sectorLink}" class="search-result-item">
                        <div class="search-result-main">
                            <span class="search-result-name">${escHtml(r.user_display_name)}</span>
                            <span class="search-result-detail">${escHtml(r.user_sam)}</span>
                        </div>
                        <div class="search-result-location">
                            ${typeBadge}
                            <span class="badge badge-blue">${tr('js.office')} ${escHtml(r.number)}</span>
                            <span class="badge badge-grey">${tr('js.floor')} ${escHtml(floor)} — ${escHtml(sector)}</span>
                        </div>
                    </a>
                `;
            });
        }

        resultsContainer.innerHTML = html;
        resultsContainer.classList.add('open');
    }

    function escHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
})();