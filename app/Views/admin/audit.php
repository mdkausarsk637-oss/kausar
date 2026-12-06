<?php
/** @var callable $e */
?>
<h1>Activity Logs</h1>
<div class="table-wrap">
    <table>
        <thead><tr><th>When</th><th>Actor</th><th>Action</th><th>Entity</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= $e($r['created_at']) ?></td>
                <td><?= $e($r['actor'] ?? 'system') ?></td>
                <td><?= $e($r['action']) ?></td>
                <td><?= $e($r['entity']) ?> #<?= $e($r['entity_id']) ?></td>
                <td><?= $e($r['details'] ?? '') ?></td>
                <td><?= $e($r['ip_address'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
