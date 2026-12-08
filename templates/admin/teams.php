<?php // templates/admin/teams.php ?>
<h1><?= __('admin.manage_teams_title') ?></h1>

<div class="admin-toolbar">
    <p class="text-muted" style="font-size:13px;"><?= __('admin.team_description') ?></p>
    <button class="btn btn-primary" id="btn-add-team">+ <?= __('admin.add_team') ?></button>
</div>

<table class="admin-table" id="teams-table">
    <thead><tr><th><?= __('admin.name') ?></th><th><?= __('admin.ad_group') ?></th><th><?= __('admin.description') ?></th><th><?= __('admin.offices') ?></th><th><?= __('admin.actions') ?></th></tr></thead>
    <tbody></tbody>
</table>

<!-- Modal ajout/édition -->
<div class="admin-modal-overlay" id="team-modal" style="display:none;">
    <div class="admin-modal">
        <div class="admin-modal-header">
            <h3 id="team-modal-title"><?= __('admin.add_team') ?></h3>
            <button type="button" class="admin-modal-close" id="team-modal-close">&times;</button>
        </div>
        <form id="team-form">
            <input type="hidden" id="team-id">
            <div class="form-row">
                <label><?= __('admin.name') ?> <span class="form-required">*</span></label>
                <input type="text" id="team-name" required placeholder="<?= __('admin.team_example') ?>">
            </div>
            <div class="form-row">
                <label><?= __('admin.ad_group') ?> <span class="form-required">*</span></label>
                <input type="text" id="team-adgroup" required placeholder="<?= __('admin.ad_group_example') ?>">
            </div>
            <div class="form-row">
                <label><?= __('admin.description') ?></label>
                <input type="text" id="team-desc" placeholder="<?= __('admin.optional_description') ?>">
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="team-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const table = document.querySelector('#teams-table tbody');
    const modal = document.getElementById('team-modal');
    const form = document.getElementById('team-form');

    loadTeams();

    document.getElementById('btn-add-team').addEventListener('click', () => {
        document.getElementById('team-modal-title').textContent = flexT('admin.add_team');
        form.reset();
        document.getElementById('team-id').value = '';
        modal.style.display = 'flex';
    });
    document.getElementById('team-modal-cancel').addEventListener('click', () => modal.style.display = 'none');
    document.getElementById('team-modal-close').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const id = document.getElementById('team-id').value;
        const body = {
            name: document.getElementById('team-name').value.trim(),
            ad_group: document.getElementById('team-adgroup').value.trim(),
            description: document.getElementById('team-desc').value.trim()
        };
        const url = id ? `/api/admin/teams/${id}` : '/api/admin/teams';
        const method = id ? 'PUT' : 'POST';
        const resp = await fetch(url, { method, headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await resp.json();
        if (data.success) { modal.style.display = 'none'; loadTeams(); }
        else { alert(data.error || flexT('admin.error')); }
    });

    async function loadTeams() {
        const resp = await fetch('/api/admin/teams');
        const data = await resp.json();
        const teams = data.teams || data;
        table.innerHTML = '';
        if (!teams || teams.length === 0) {
            table.innerHTML = `<tr><td colspan="5" class="text-center text-muted" style="padding:24px;">${flexT('admin.no_team')}</td></tr>`;
            return;
        }
        teams.forEach(t => {
            table.innerHTML += `<tr>
                <td><strong>${esc(t.name)}</strong></td>
                <td>${esc(t.ad_group)}</td>
                <td>${esc(t.description || '—')}</td>
                <td class="text-center">${t.office_count ?? '—'}</td>
                <td>
                    <button class="btn btn-sm btn-outline btn-edit" data-id="${t.id}" data-name="${esc(t.name)}" data-adgroup="${esc(t.ad_group)}" data-desc="${esc(t.description||'')}">✏️</button>
                    <button class="btn btn-sm btn-danger btn-delete" data-id="${t.id}" data-name="${esc(t.name)}">🗑️</button>
                </td>
            </tr>`;
        });
    }

    table.addEventListener('click', function(e) {
        const editBtn = e.target.closest('.btn-edit');
        if (editBtn) {
            document.getElementById('team-modal-title').textContent = flexT('admin.edit_team');
            document.getElementById('team-id').value = editBtn.dataset.id;
            document.getElementById('team-name').value = editBtn.dataset.name;
            document.getElementById('team-adgroup').value = editBtn.dataset.adgroup;
            document.getElementById('team-desc').value = editBtn.dataset.desc;
            modal.style.display = 'flex';
            return;
        }
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            if (!confirm(flexT('admin.delete_team', {name: delBtn.dataset.name}))) return;
            fetch(`/api/admin/teams/${delBtn.dataset.id}`, { method: 'DELETE' }).then(r => r.json()).then(d => {
                if (d.success) loadTeams();
                else alert(d.error || flexT('admin.error'));
            });
        }
    });

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
})();
</script>