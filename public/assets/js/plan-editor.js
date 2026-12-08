/**
 * plan-editor.js — Éditeur visuel de plans de bureaux (grille CSS)
 */
(function() {
    'use strict';

    const tr = (key, values = {}) => {
        let text = window.FLEX_I18N?.[key] || key;
        Object.entries(values).forEach(([name, value]) => {
            text = text.replace(`{${name}}`, value);
        });
        return text;
    };

    const canvas = document.getElementById('plan-canvas');
    if (!canvas) return;

    let gridCols = 18;
    let gridRows = 8;
    let currentTool = 'desk-v';
    let items = []; // { id, type, col, row, colspan, rowspan, number?, name?, label? }
    let nextId = 1;
    let selectedItem = null;
    let pendingRoomCell = null;
    let sectorRoomsCache = null;

    // Init
    buildGrid();
    loadExistingPlan();

    // ─── Toolbar: outil sélectionné ───
    document.querySelectorAll('.tool-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tool-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentTool = btn.dataset.tool;
            clearSelection();
        });
    });

    // ─── Toolbar: redimensionner grille ───
    document.getElementById('btn-resize-grid').addEventListener('click', () => {
        gridCols = parseInt(document.getElementById('grid-cols').value) || 18;
        gridRows = parseInt(document.getElementById('grid-rows').value) || 8;
        buildGrid();
        renderItems();
    });

    // ─── Toolbar: tout effacer ───
    document.getElementById('btn-clear-all').addEventListener('click', () => {
        if (!confirm(tr('admin.clear_plan_confirm'))) return;
        items = [];
        renderItems();
    });

    // ─── Toolbar: aperçu HTML ───
    document.getElementById('btn-preview-html').addEventListener('click', () => {
        const html = generateHtml();
        document.getElementById('html-preview-code').value = html;
        document.getElementById('html-preview-modal').style.display = 'flex';
    });
    document.getElementById('html-preview-close').addEventListener('click', () => document.getElementById('html-preview-modal').style.display = 'none');
    document.getElementById('html-preview-close-btn').addEventListener('click', () => document.getElementById('html-preview-modal').style.display = 'none');
    document.getElementById('html-preview-copy').addEventListener('click', () => {
        const code = document.getElementById('html-preview-code');
        code.select(); document.execCommand('copy');
        alert(tr('admin.copied'));
    });

    // ─── Toolbar: sauvegarder ───
    document.getElementById('btn-save-plan').addEventListener('click', async () => {
        const html = generateHtml();
        const resp = await fetch(`/api/admin/sectors/${window.__sectorId}/plan`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ plan_html: html })
        });
        const data = await resp.json();
        if (data.success) alert(tr('admin.plan_saved'));
        else alert(data.error || tr('admin.error'));
    });

    // ─── Toolbar: synchroniser les bureaux avec la BDD ───
    document.getElementById('btn-sync-desks').addEventListener('click', async () => {
        if (!confirm(tr('admin.sync_desks_confirm'))) return;
        const resp = await fetch(`/api/admin/sectors/${window.__sectorId}/sync-desks`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });
        const data = await resp.json();
        if (data.success) {
            alert(tr('admin.sync_done', { created: data.created ?? 0, skipped: data.skipped ?? 0 }));
        } else {
            alert(data.error || tr('admin.error'));
        }
    });

    // ─── Modal création salle de réunion ───
    const roomModal = document.getElementById('room-place-modal');
    document.getElementById('room-place-modal-close').addEventListener('click', () => { roomModal.style.display = 'none'; pendingRoomCell = null; });
    document.getElementById('room-place-cancel').addEventListener('click', () => { roomModal.style.display = 'none'; pendingRoomCell = null; });

    /**
     * Charger les salles déclarées en BDD pour le secteur courant.
     */
    async function loadSectorRooms() {
        if (sectorRoomsCache) return sectorRoomsCache;
        const resp = await fetch(`/api/admin/rooms?sector_id=${encodeURIComponent(window.__sectorId)}`);
        if (!resp.ok) throw new Error(`Erreur HTTP ${resp.status}`);
        const data = await resp.json();
        if (data.success === false) throw new Error(data.error || 'Impossible de charger les salles');
        sectorRoomsCache = Array.isArray(data.rooms) ? data.rooms : [];
        return sectorRoomsCache;
    }

    /**
     * Remplir un sélecteur avec les salles du secteur.
     *
     * Les salles déjà placées sont retirées de la liste, sauf la salle
     * actuellement modifiée.
     */
    async function populateRoomSelect(select, selectedName = '') {
        select.disabled = true;
        select.innerHTML = `<option value="">${tr('admin.loading')}</option>`;

        try {
            const rooms = await loadSectorRooms();

            const placedRoomNames = new Set(
                items
                    .filter(item =>
                        item.type === 'room' &&
                        item.name !== selectedName
                    )
                    .map(item => item.name)
            );

            select.innerHTML =
                `<option value="">${tr('admin.select_room')}</option>`;

            rooms
                .filter(room => !placedRoomNames.has(room.name))
                .forEach(room => {
                    const option = document.createElement('option');

                    option.value = room.name;
                    option.dataset.label = room.label || room.name;
                    option.textContent = room.label
                        ? `${room.name} — ${room.label}`
                        : room.name;

                    if (room.name === selectedName) {
                        option.selected = true;
                    }

                    select.appendChild(option);
                });

            /*
            * Cas d'un ancien plan contenant une salle qui n'existe plus
            * dans la base.
            */
            if (
                selectedName &&
                !rooms.some(room => room.name === selectedName)
            ) {
                const warningOption = document.createElement('option');
                warningOption.value = '';
                warningOption.textContent =
                    tr('admin.room_not_found', { name: selectedName });
                warningOption.selected = true;

                select.insertBefore(
                    warningOption,
                    select.options[1] || null
                );
            }

            select.disabled = false;

            if (select.options.length === 1) {
                select.innerHTML =
                    `<option value="">${tr('admin.no_room_available')}</option>`;
                select.disabled = true;
            }
        } catch (error) {
            console.error('Erreur chargement salles :', error);

            select.innerHTML =
                `<option value="">${tr('admin.loading_error')}</option>`;
            select.disabled = true;

            throw error;
        }
    }

    document.getElementById('room-place-form').addEventListener('submit', (e) => {
        e.preventDefault();

        if (!pendingRoomCell) return;

        const roomSelect = document.getElementById('room-place-room');
        const selectedOption = roomSelect.selectedOptions[0];

        if (!selectedOption || !selectedOption.value) {
            alert(tr('admin.select_room_required'));
            return;
        }

        const name = selectedOption.value;
        const label = selectedOption.dataset.label || name;

        const colspan =
            parseInt(document.getElementById('room-place-colspan').value, 10) || 1;

        const rowspan =
            parseInt(document.getElementById('room-place-rowspan').value, 10) || 1;

        const col = pendingRoomCell.col;
        const row = pendingRoomCell.row;

        // Éviter de placer deux fois la même salle.
        if (items.some(item =>
            item.type === 'room' &&
            item.name === name
        )) {
            alert(tr('admin.room_already_placed'));
            return;
        }

        if (!isAreaFree(col, row, colspan, rowspan, null)) {
            alert(tr('admin.area_unavailable'));
            return;
        }

        items.push({
            id: nextId++,
            type: 'room',
            col,
            row,
            colspan,
            rowspan,
            name,
            label
        });

        renderItems();

        roomModal.style.display = 'none';
        pendingRoomCell = null;
    });

    // ─── Modal édition salle ───
    const roomEditModal = document.getElementById('room-edit-modal');
    const roomEditForm = document.getElementById('room-edit-form');

    document.getElementById('room-edit-modal-close').addEventListener('click', () => roomEditModal.style.display = 'none');
    document.getElementById('room-edit-cancel').addEventListener('click', () => roomEditModal.style.display = 'none');
    roomEditModal.addEventListener('click', e => { if (e.target === roomEditModal) roomEditModal.style.display = 'none'; });

    async function openRoomEditModal(item) {
        document.getElementById('room-edit-id').value = item.id;
        document.getElementById('room-edit-colspan').value = item.colspan;
        document.getElementById('room-edit-rowspan').value = item.rowspan;

        const roomSelect = document.getElementById('room-edit-room');

        roomEditModal.style.display = 'flex';

        try {
            await populateRoomSelect(roomSelect, item.name || '');
        } catch (error) {
            alert(tr('admin.rooms_load_error'));
        }
    }

    roomEditForm.addEventListener('submit', (e) => {
        e.preventDefault();

        const id = parseInt(
            document.getElementById('room-edit-id').value,
            10
        );

        const item = items.find(item => item.id === id);

        if (!item) return;

        const roomSelect = document.getElementById('room-edit-room');
        const selectedOption = roomSelect.selectedOptions[0];

        if (!selectedOption || !selectedOption.value) {
            alert(tr('admin.select_room_required'));
            return;
        }

        const newName = selectedOption.value;
        const newLabel = selectedOption.dataset.label || newName;

        const newColspan =
            parseInt(
                document.getElementById('room-edit-colspan').value,
                10
            ) || item.colspan;

        const newRowspan =
            parseInt(
                document.getElementById('room-edit-rowspan').value,
                10
            ) || item.rowspan;

        // Sécurité supplémentaire contre les doublons.
        const alreadyPlaced = items.some(otherItem =>
            otherItem.type === 'room' &&
            otherItem.id !== item.id &&
            otherItem.name === newName
        );

        if (alreadyPlaced) {
            alert(tr('admin.room_already_placed'));
            return;
        }

        if (
            newColspan !== item.colspan ||
            newRowspan !== item.rowspan
        ) {
            if (
                !isAreaFree(
                    item.col,
                    item.row,
                    newColspan,
                    newRowspan,
                    item.id
                )
            ) {
                alert(
                    tr('admin.area_unavailable_dimensions')
                );
                return;
            }
        }

        item.name = newName;
        item.label = newLabel;
        item.colspan = newColspan;
        item.rowspan = newRowspan;

        renderItems();
        roomEditModal.style.display = 'none';
    });

    document.getElementById('room-edit-delete').addEventListener('click', () => {
        const id = parseInt(document.getElementById('room-edit-id').value);
        if (!confirm(tr('admin.delete_room_from_plan'))) return;

        items = items.filter(i => i.id !== id);

        // Réinitialiser le cache des salles pour forcer un rechargement
        sectorRoomsCache = null;

        // Si la modale de placement est ouverte, recharger son sélecteur
        if (roomModal.style.display === 'flex') {
            populateRoomSelect(document.getElementById('room-place-room')).catch(console.error);
        }

        renderItems();
        roomEditModal.style.display = 'none';
    });

    // ─── Clic sur un élément placé ───
    canvas.addEventListener('click', (e) => {
        const cell = e.target.closest('.grid-cell');
        const placedItem = e.target.closest('.placed-item');

        // Clic sur un élément placé
        if (placedItem) {
            const id = parseInt(placedItem.dataset.id);
            const item = items.find(i => i.id === id);
            if (!item) return;

            if (currentTool === 'erase') {
                items = items.filter(i => i.id !== id);
                renderItems();
            } else if (item.type === 'room') {
                // Clic simple sur une salle → ouvrir le modal d'édition
                openRoomEditModal(item);
            } else {
                // Clic sur un bureau → sélectionner
                selectItem(id);
            }
            return;
        }

        // Clic sur une cellule vide
        if (!cell) { clearSelection(); return; }
        if (cell.classList.contains('occupied')) {
            // Cellule occupée mais pas cliquée directement sur l'élément
            // (peut arriver si le z-index ne couvre pas tout)
            if (currentTool === 'erase') {
                const col = parseInt(cell.dataset.col);
                const row = parseInt(cell.dataset.row);
                const itemAtCell = items.find(i => col >= i.col && col < i.col + i.colspan && row >= i.row && row < i.row + i.rowspan);
                if (itemAtCell) { items = items.filter(i => i.id !== itemAtCell.id); renderItems(); }
            }
            return;
        }

        const col = parseInt(cell.dataset.col);
        const row = parseInt(cell.dataset.row);

        if (currentTool === 'desk-v') {
            if (!isAreaFree(col, row, 1, 2, null)) return;
            items.push({ id: nextId++, type: 'desk-v', col, row, colspan: 1, rowspan: 2, number: '' });
            renderItems();
        } else if (currentTool === 'desk-h') {
            if (!isAreaFree(col, row, 2, 1, null)) return;
            items.push({ id: nextId++, type: 'desk-h', col, row, colspan: 2, rowspan: 1, number: '' });
            renderItems();
        } else if (currentTool === 'room') {
            pendingRoomCell = { col, row };
            const roomPlaceForm = document.getElementById('room-place-form');
            const roomPlaceSelect = document.getElementById('room-place-room');
            roomPlaceForm.reset();
            roomModal.style.display = 'flex';

            // Recharger à chaque ouverture
            populateRoomSelect(roomPlaceSelect).catch(error => {
                console.error('Erreur chargement salles:', error);
                alert(tr('admin.rooms_load_error'));
            });
        }
    });

    // ─── Supprimer l'élément sélectionné avec la touche Delete ───
    document.addEventListener('keydown', (e) => {
        if ((e.key === 'Delete' || e.key === 'Backspace') && selectedItem !== null) {
            // Ne pas supprimer si on est dans un input
            if (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA') return;
            items = items.filter(i => i.id !== selectedItem);
            selectedItem = null;
            renderItems();
        }
    });

    // ─── Fonctions ───

    function buildGrid() {
        canvas.innerHTML = '';
        canvas.style.gridTemplateColumns = `repeat(${gridCols}, 48px)`;
        canvas.style.gridTemplateRows = `repeat(${gridRows}, 48px)`;
        document.getElementById('grid-cols').value = gridCols;
        document.getElementById('grid-rows').value = gridRows;

        for (let r = 1; r <= gridRows; r++) {
            for (let c = 1; c <= gridCols; c++) {
                const cell = document.createElement('div');
                cell.className = 'grid-cell';
                cell.dataset.col = c;
                cell.dataset.row = r;
                canvas.appendChild(cell);
            }
        }
    }

    function renderItems() {
        // Retirer les anciens éléments placés
        canvas.querySelectorAll('.placed-item').forEach(el => el.remove());
        // Retirer les classes occupied
        canvas.querySelectorAll('.grid-cell').forEach(c => c.classList.remove('occupied'));

        // Obtenir la position du canvas pour le calcul relatif
        const canvasRect = canvas.getBoundingClientRect();

        items.forEach(item => {
            // Marquer les cellules comme occupées
            for (let r = item.row; r < item.row + item.rowspan; r++) {
                for (let c = item.col; c < item.col + item.colspan; c++) {
                    const cell = canvas.querySelector(`.grid-cell[data-col="${c}"][data-row="${r}"]`);
                    if (cell) cell.classList.add('occupied');
                }
            }

            // Créer l'élément visuel
            const el = document.createElement('div');
            el.className = `placed-item placed-${item.type}`;
            el.dataset.id = item.id;
            if (selectedItem === item.id) el.classList.add('selected');

            // Position basée sur la cellule réelle (top-left) et la cellule bottom-right
            const topLeftCell = canvas.querySelector(`.grid-cell[data-col="${item.col}"][data-row="${item.row}"]`);
            const bottomRightCell = canvas.querySelector(`.grid-cell[data-col="${item.col + item.colspan - 1}"][data-row="${item.row + item.rowspan - 1}"]`);

            if (topLeftCell && bottomRightCell) {
                const tlRect = topLeftCell.getBoundingClientRect();
                const brRect = bottomRightCell.getBoundingClientRect();
                el.style.left = (tlRect.left - canvasRect.left) + 'px';
                el.style.top = (tlRect.top - canvasRect.top) + 'px';
                el.style.width = (brRect.right - tlRect.left) + 'px';
                el.style.height = (brRect.bottom - tlRect.top) + 'px';
            }

            if (item.type === 'room') {
                const label = document.createElement('span');
                label.style.fontSize = '10px';
                label.style.pointerEvents = 'none';
                label.textContent = item.label || item.name;
                el.appendChild(label);
            } else {
                const input = document.createElement('input');
                input.className = 'item-number';
                input.type = 'text';
                input.value = item.number || '';
                input.placeholder = '?';
                input.maxLength = 5;
                input.addEventListener('change', () => { item.number = input.value.trim(); });
                input.addEventListener('click', (e) => e.stopPropagation());
                el.appendChild(input);
            }

            canvas.appendChild(el);
        });
    }

    function isAreaFree(col, row, colspan, rowspan, excludeId) {
        if (col + colspan - 1 > gridCols || row + rowspan - 1 > gridRows) return false;
        for (const item of items) {
            if (excludeId && item.id === excludeId) continue;
            // Intersection ?
            if (col < item.col + item.colspan && col + colspan > item.col &&
                row < item.row + item.rowspan && row + rowspan > item.row) return false;
        }
        return true;
    }

    function selectItem(id) {
        selectedItem = (selectedItem === id) ? null : id;
        renderItems();
    }

    function clearSelection() {
        if (selectedItem !== null) { selectedItem = null; renderItems(); }
    }

    function generateHtml() {
        let html = `<!-- Plan généré — Grille ${gridCols} cols × ${gridRows} rows -->\n`;
        html += `<div class="plan-grid cols-${gridCols} rows-${gridRows}">\n`;

        // Trier par row puis col
        const sorted = [...items].sort((a, b) => a.row - b.row || a.col - b.col);

        sorted.forEach(item => {
            const indent = '    ';
            if (item.type === 'desk-v') {
                html += `${indent}<div class="desk desk-v desk-unknown col-${item.col} row-${item.row}" data-desk-number="${esc(item.number)}">${esc(item.number)}</div>\n`;
            } else if (item.type === 'desk-h') {
                html += `${indent}<div class="desk desk-h desk-unknown col-${item.col} row-${item.row}" data-desk-number="${esc(item.number)}">${esc(item.number)}</div>\n`;
            } else if (item.type === 'room') {
                html += `${indent}<div class="desk room room-open col-${item.col} row-${item.row} colspan-${item.colspan} rowspan-${item.rowspan}" data-room-name="${esc(item.name)}">${esc(item.label || item.name)}</div>\n`;
            }
        });

        html += `</div>`;
        return html;
    }

    function loadExistingPlan() {
        const html = window.__existingPlanHtml;
        if (!html) return;

        // Parser les dimensions de la grille
        const gridMatch = html.match(/cols-(\d+)\s+rows-(\d+)/);
        if (gridMatch) {
            gridCols = parseInt(gridMatch[1]);
            gridRows = parseInt(gridMatch[2]);
            buildGrid();
        }

        // Parser les bureaux verticaux
        const deskVRegex = /desk desk-v[^"]*\s+col-(\d+)\s+row-(\d+)"[^>]*data-desk-number="([^"]*)"/g;
        let match;
        while ((match = deskVRegex.exec(html)) !== null) {
            items.push({ id: nextId++, type: 'desk-v', col: parseInt(match[1]), row: parseInt(match[2]), colspan: 1, rowspan: 2, number: match[3] });
        }

        // Parser les bureaux horizontaux
        const deskHRegex = /desk desk-h[^"]*\s+col-(\d+)\s+row-(\d+)"[^>]*data-desk-number="([^"]*)"/g;
        while ((match = deskHRegex.exec(html)) !== null) {
            items.push({ id: nextId++, type: 'desk-h', col: parseInt(match[1]), row: parseInt(match[2]), colspan: 2, rowspan: 1, number: match[3] });
        }

        // Parser les salles
        const roomRegex = /room[^"]*\s+col-(\d+)\s+row-(\d+)\s+colspan-(\d+)\s+rowspan-(\d+)"[^>]*data-room-name="([^"]*)"[^>]*>([^<]*)</g;
        while ((match = roomRegex.exec(html)) !== null) {
            items.push({ id: nextId++, type: 'room', col: parseInt(match[1]), row: parseInt(match[2]), colspan: parseInt(match[3]), rowspan: parseInt(match[4]), name: match[5], label: match[6].trim() });
        }

        renderItems();
    }

    function esc(s) { if (!s) return ''; const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
})();