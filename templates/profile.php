<?php // templates/profile.php ?>
<div class="plan-page-header">
    <div>
        <h1 class="plan-page-title"><?= __('profile.title') ?></h1>
        <div class="plan-page-breadcrumb">
            <a href="/"><?= __('nav.home') ?></a> › <?= __('profile.title') ?>
        </div>
    </div>
</div>

<!-- Langue -->
<div class="card mb-3">
    <div class="card-header"><?= __('app.language') ?></div>
    <p class="text-muted mb-2"><?= __('profile.language_hint') ?></p>
    <form id="locale-form" class="language-switcher">
        <select name="locale" id="locale-select" aria-label="<?= __('app.language') ?>">
            <?php foreach (Language::locales() as $code): ?>
                <option value="<?= htmlspecialchars($code) ?>" <?= $code === Language::locale() ? 'selected' : '' ?>>
                    <?= htmlspecialchars(Language::localeName($code)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm"><?= __('profile.save') ?></button>
    </form>
</div>

<?php if ($fixedOffice): ?>
    <!-- Bureau fixe -->
    <div class="card mb-3">
        <div class="card-header"><?= __('profile.fixed_office') ?></div>
        <div style="display: flex; align-items: center; gap: 12px;">
            <span style="font-size: 1.5rem;">📌</span>
            <div>
                <strong><?= __('profile.office_number', ['number' => htmlspecialchars($fixedOffice['number'])]) ?></strong><br>
                <span class="text-muted">
                    <?= __('profile.location', [
                        'floor' => htmlspecialchars($fixedOffice['floor_label'] ?? $fixedOffice['floor_name']),
                        'sector' => htmlspecialchars($fixedOffice['sector_label'] ?? $fixedOffice['sector_name']),
                    ]) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Télétravail -->
    <div class="card mb-3">
        <div class="card-header"><?= __('profile.remote_work') ?></div>
        <p class="text-muted mb-2">
            <?= __('profile.remote_work_hint') ?>
        </p>
        <form id="remote-work-form">
            <input type="hidden" name="office_id" value="<?= $fixedOffice['id'] ?>">

            <div style="display: flex; flex-wrap: wrap; gap: 16px; margin-bottom: 16px;">
                <?php
                foreach ([1, 2, 3, 4, 5] as $dayNum):
                ?>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="checkbox" name="days[]" value="<?= $dayNum ?>"
                            <?= in_array($dayNum, $remoteWorkDays) ? 'checked' : '' ?>>
                        <span><?= __('profile.day.' . $dayNum) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary"><?= __('profile.save') ?></button>
        </form>
    </div>

    <!-- Congés -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div class="card-header" style="margin: 0; padding: 0;"><?= __('profile.absences') ?></div>
            <button class="btn btn-primary btn-sm" id="btn-add-absence"><?= __('profile.add') ?></button>
        </div>
        <p class="text-muted mb-2">
            <?= __('profile.absences_hint') ?>
        </p>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <th style="text-align: left; padding: 8px; font-weight: 600;"><?= __('profile.start') ?></th>
                        <th style="text-align: left; padding: 8px; font-weight: 600;"><?= __('profile.end') ?></th>
                        <th style="text-align: left; padding: 8px; font-weight: 600;"><?= __('profile.state') ?></th>
                        <th style="text-align: right; padding: 8px; font-weight: 600;"><?= __('profile.actions') ?></th>
                    </tr>
                </thead>
                <tbody id="absences-list">
                    <?php foreach ($absences as $absence): ?>
                        <tr style="border-bottom: 1px solid #f5f5f5;">
                            <td style="padding: 12px 8px;">
                                <?= date('d/m/Y', strtotime($absence['start_date'])) ?>
                            </td>
                            <td style="padding: 12px 8px;">
                                <?= date('d/m/Y', strtotime($absence['end_date'])) ?>
                            </td>
                            <td style="padding: 12px 8px;">
                                <span class="badge <?= $absence['enabled'] ? 'badge-green' : 'badge-grey' ?>">
                                    <?= $absence['enabled'] ? __('profile.active') : __('profile.inactive') ?>
                                </span>
                            </td>
                            <td style="padding: 12px 8px; text-align: right;">
                                <button class="btn btn-sm btn-outline btn-edit"
                                        data-id="<?= $absence['id'] ?>"
                                        data-start="<?= $absence['start_date'] ?>"
                                        data-end="<?= $absence['end_date'] ?>"
                                        data-enabled="<?= $absence['enabled'] ?>">
                                    ✏️
                                </button>
                                <button class="btn btn-sm btn-danger btn-delete"
                                        data-id="<?= $absence['id'] ?>">
                                    🗑️
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (empty($absences)): ?>
            <p class="text-muted mt-2"><?= __('profile.no_absence') ?></p>
        <?php endif; ?>
    </div>

    <!-- Modal absence -->
    <div id="absence-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="card" style="width: 90%; max-width: 500px; margin: 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 id="absence-modal-title" style="margin: 0;"><?= __('profile.modal_add') ?></h3>
                <button type="button" id="absence-modal-close" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            <form id="absence-form">
                <input type="hidden" name="office_id" value="<?= $fixedOffice['id'] ?>">
                <input type="hidden" id="absence-id" name="absence_id" value="">

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 16px;">
                    <div>
                        <label><?= __('profile.start') ?> <span style="color: #d32f2f;">*</span></label>
                        <input type="date" id="absence-start" name="start_date" required class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; margin-top: 4px;">
                    </div>
                    <div>
                        <label><?= __('profile.end') ?> <span style="color: #d32f2f;">*</span></label>
                        <input type="date" id="absence-end" name="end_date" required class="form-control" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 6px; margin-top: 4px;">
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 6px; cursor: pointer; margin-bottom: 16px;">
                    <input type="checkbox" id="absence-enabled" name="enabled" value="1" checked>
                    <span><?= __('profile.enable_period') ?></span>
                </label>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-secondary" id="absence-modal-cancel"><?= __('profile.cancel') ?></button>
                    <button type="submit" class="btn btn-primary"><?= __('profile.save') ?></button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Télétravail
        document.getElementById('remote-work-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const resp = await fetch('/api/profile/remote-work-days', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.success) {
                alert(flexT('profile.remote_saved'));
            } else {
                alert(data.error || flexT('profile.error'));
            }
        });

        // Congés
        document.getElementById('btn-add-absence').addEventListener('click', () => {
            document.getElementById('absence-modal-title').textContent = flexT('profile.modal_add_long');
            document.getElementById('absence-form').reset();
            document.getElementById('absence-id').value = '';
            document.getElementById('absence-enabled').checked = true;
            document.getElementById('absence-modal').style.display = 'flex';
        });

        document.getElementById('absence-modal-cancel').addEventListener('click', () => {
            document.getElementById('absence-modal').style.display = 'none';
        });

        document.getElementById('absence-modal-close').addEventListener('click', () => {
            document.getElementById('absence-modal').style.display = 'none';
        });

        document.getElementById('absence-modal').addEventListener('click', e => {
            if (e.target === document.getElementById('absence-modal')) {
                document.getElementById('absence-modal').style.display = 'none';
            }
        });

        document.getElementById('absence-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const resp = await fetch('/api/profile/absence', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.success) {
                document.getElementById('absence-modal').style.display = 'none';
                location.reload();
            } else {
                alert(data.error || flexT('profile.error'));
            }
        });

        document.querySelectorAll('#absences-list .btn-edit').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('absence-modal-title').textContent = flexT('profile.modal_edit');
                document.getElementById('absence-id').value = this.dataset.id;
                document.getElementById('absence-start').value = this.dataset.start;
                document.getElementById('absence-end').value = this.dataset.end;
                document.getElementById('absence-enabled').checked = this.dataset.enabled == 1;
                document.getElementById('absence-modal').style.display = 'flex';
            });
        });

        document.querySelectorAll('#absences-list .btn-delete').forEach(btn => {
            btn.addEventListener('click', function() {
                if (!confirm(flexT('profile.delete_confirm'))) return;
                fetch('/api/profile/absence', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `absence_id=${this.dataset.id}&_method=DELETE`
                }).then(r => r.json()).then(d => {
                    if (d.success) location.reload();
                    else alert(d.error || flexT('profile.error'));
                });
            });
        });
    </script>
<?php endif; ?>

<script>
    document.getElementById('locale-form').addEventListener('submit', async function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        const resp = await fetch('/api/profile/locale', { method: 'POST', body: formData });
        const data = await resp.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.error || flexT('profile.error'));
        }
    });
</script>
