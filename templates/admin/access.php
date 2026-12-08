<?php // templates/admin/access.php ?>
<h1><?= __('admin.manage_access_title') ?></h1>

<div class="admin-toolbar">
    <p class="text-muted" style="font-size:13px;"><?= __('admin.access_description') ?></p>
    <button class="btn btn-primary" id="btn-add-access">+ <?= __('admin.add_access') ?></button>
</div>

<table class="admin-table" id="access-table">
    <thead><tr><th><?= __('admin.type') ?></th><th><?= __('admin.identifier') ?></th><th><?= __('admin.role') ?></th><th><?= __('admin.actions') ?></th></tr></thead>
    <tbody></tbody>
</table>

<div class="admin-modal-overlay" id="access-modal" style="display:none;">
    <div class="admin-modal">
        <h3><?= __('admin.add_access') ?></h3>
        <form id="access-form">
            <div class="form-row">
                <label><?= __('admin.type') ?> <span class="form-required">*</span></label>
                <select id="access-type">
                    <option value="group"><?= __('admin.group') ?></option>
                    <option value="user"><?= __('admin.user_cp') ?></option>
                </select>
            </div>
            <div class="form-row">
                <label id="access-identifier-label"><?= __('admin.group') ?> <span class="form-required">*</span></label>
                <input type="text" id="access-group" required placeholder="<?= __('admin.group_cn') ?>">
            </div>
            <div class="form-row">
                <label><?= __('admin.role') ?></label>
                <select id="access-role">
                    <option value="user"><?= __('admin.user') ?></option>
                    <option value="admin"><?= __('admin.administrator') ?></option>
                </select>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" id="access-modal-cancel"><?= __('admin.cancel') ?></button>
                <button type="submit" class="btn btn-primary"><?= __('admin.add_access') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const table = document.querySelector('#access-table tbody');
    const modal = document.getElementById('access-modal');
    const form = document.getElementById('access-form');
    const typeSelect = document.getElementById('access-type');
    const identifierLabel = document.getElementById('access-identifier-label');
    const identifierInput = document.getElementById('access-group');
    loadAccess();

    // Adapter le libellé et le placeholder selon le type choisi
    typeSelect.addEventListener('change', updateIdentifierField);

    function updateIdentifierField() {
        if (typeSelect.value === 'user') {
            identifierLabel.innerHTML = `${flexT('admin.sam')} <span class="form-required">*</span>`;
            identifierInput.placeholder = flexT('admin.sam_hint');
        } else {
            identifierLabel.innerHTML = `${flexT('admin.group')} <span class="form-required">*</span>`;
            identifierInput.placeholder = flexT('admin.group_cn');
        }
    }

    document.getElementById('btn-add-access').addEventListener('click', () => {
        form.reset();
        updateIdentifierField();
        modal.style.display = 'flex';
    });
    document.getElementById('access-modal-cancel').addEventListener('click', () => modal.style.display = 'none');
    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const body = {
            identifier: identifierInput.value.trim(),
            role: document.getElementById('access-role').value,
            principal_type: typeSelect.value
        };
        const resp = await fetch('/api/admin/access', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify(body) });
        const data = await resp.json();
        if (data.success) { modal.style.display = 'none'; loadAccess(); } else { alert(data.error || flexT('admin.error')); }
    });

    async function loadAccess() {
        const resp = await fetch('/api/admin/access');
        const data = await resp.json();
        table.innerHTML = '';
        data.access.forEach(a => {
            const roleBadge = a.role === 'admin' ? `<span class="badge badge-orange">${flexT('admin.role_admin')}</span>` : `<span class="badge badge-blue">${flexT('admin.role_user')}</span>`;
            const typeBadge = a.principal_type === 'user' ? `<span class="badge badge-grey">${flexT('admin.user')}</span>` : `<span class="badge badge-green">${flexT('admin.group')}</span>`;
            table.innerHTML += `<tr><td>${typeBadge}</td><td>${esc(a.identifier)}</td><td>${roleBadge}</td><td><button class="btn btn-sm btn-danger btn-delete" data-id="${a.id}">🗑️</button></td></tr>`;
        });
    }

    table.addEventListener('click', function(e) {
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn && confirm(flexT('admin.delete_access'))) {
            fetch(`/api/admin/access/${delBtn.dataset.id}`, { method: 'DELETE' }).then(r => r.json()).then(d => {
                if (d.success) loadAccess(); else alert(d.error || flexT('admin.error'));
            });
        }
    });

    function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
})();
</script>