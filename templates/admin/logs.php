<?php // templates/admin/logs.php ?>
<h1><?= __('admin.logs_title') ?></h1>

<div class="admin-toolbar">
    <p class="text-muted" style="font-size:13px;">
        <?= __('admin.logs_description', ['days' => $appConfig['max_logs_days']]) ?>
    </p>
</div>

<form method="get" action="/admin/logs" class="admin-toolbar" style="gap:12px; flex-wrap:wrap; align-items:flex-end;">
    <div class="form-row">
        <label><?= __('admin.date_from') ?></label>
        <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>">
    </div>
    <div class="form-row">
        <label><?= __('admin.date_to') ?></label>
        <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>">
    </div>
    <div class="form-row">
        <label><?= __('admin.action_type') ?></label>
        <select name="type">
            <option value=""><?= __('admin.all') ?></option>
            <?php
            $typeLabels = [
                'access'       => __('admin.log_type.access'),
                'assignment'   => __('admin.log_type.assignment'),
                'office'       => __('admin.log_type.office'),
                'team'         => __('admin.log_type.team'),
                'floor'        => __('admin.log_type.floor'),
                'user_profile' => __('admin.log_type.user_profile'),
                'booking'      => __('admin.log_type.booking'),
                'room'         => __('admin.log_type.room'),
                'sector'       => __('admin.log_type.sector'),
            ];
            foreach ($types as $t):
            ?>
                <option value="<?= $t ?>" <?= $filters['type'] === $t ? 'selected' : '' ?>>
                    <?= $typeLabels[$t] ?? $t ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-row">
        <label><?= __('admin.cp') ?></label>
        <input type="text" name="user_sam" placeholder="<?= __('admin.cp_example') ?>" value="<?= htmlspecialchars($filters['user_sam']) ?>">
    </div>
    <div class="form-row">
        <button type="submit" class="btn btn-primary"><?= __('admin.filter') ?></button>
        <a href="/admin/logs" class="btn btn-secondary"><?= __('admin.reset') ?></a>
    </div>
</form>

<div style="overflow-x: auto;">
    <table class="admin-table">
        <thead>
            <tr>
                <th><?= __('admin.datetime') ?></th>
                <th><?= __('admin.user_cp') ?></th>
                <th><?= __('admin.type') ?></th>
                <th><?= __('admin.action') ?></th>
                <th><?= __('admin.ip') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="text-muted" style="text-align:center; padding:16px;"><?= __('admin.no_logs') ?></td></tr>
            <?php else: ?>
                <?php foreach ($logs as $log):
                    $typeClass = match ($log['action_type']) {
                        'office'       => 'badge-blue',
                        'room'         => 'badge-green',
                        'user_profile' => 'badge-orange',
                        'booking'      => 'badge-red',
                        default        => 'badge-grey',
                    };
                    $typeLabel = $typeLabels[$log['action_type']] ?? $log['action_type'];
                ?>
                    <tr>
                        <td><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
                        <td><?= htmlspecialchars($log['user_sam']) ?></td>
                        <td><span class="badge <?= $typeClass ?>"><?= htmlspecialchars($typeLabel) ?></span></td>
                        <td><?= htmlspecialchars($log['action_text']) ?></td>
                        <td><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>