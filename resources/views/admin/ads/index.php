<div class="glass p-4 text-sm text-slate-300">Ads are configured here and shown only on enabled placements. The platform never generates clicks, impressions, or rewards, and does not auto-click ads.</div>
<div class="grid md:grid-cols-2 gap-4">
    <div class="glass p-5 space-y-3">
        <h2 class="font-semibold">Networks</h2>
        <table><thead><tr><th>Name</th><th>Type</th><th>Publisher ID</th></tr></thead><tbody>
        <?php foreach ($networks as $n): ?><tr><td><?= e($n['name']) ?></td><td><?= e($n['provider']) ?></td><td><?= e($n['publisher_id'] ?? '—') ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <form method="post" action="<?= e(url('/admin/ads/networks')) ?>" class="grid grid-cols-3 gap-2">
            <?= csrf_field() ?>
            <input class="field" name="name" placeholder="Name" required>
            <select class="field" name="provider"><option value="adsense">AdSense</option><option value="ad_manager">Ad Manager</option><option value="third_party">Third party</option><option value="direct">Direct</option></select>
            <input class="field" name="publisher_id" placeholder="Publisher ID">
            <button class="btn col-span-3">Add network</button>
        </form>
    </div>
    <div class="glass p-5 space-y-3">
        <h2 class="font-semibold">Placements</h2>
        <table><thead><tr><th>Slot</th><th>Label</th><th>Device</th><th>Enabled</th><th></th></tr></thead><tbody>
        <?php foreach ($placements as $p): ?>
            <tr><td><?= e($p['slot_key']) ?></td><td><?= e($p['label']) ?></td><td><?= e($p['device']) ?></td><td><?= $p['is_enabled'] ? 'yes' : 'no' ?></td>
                <td><form method="post" action="<?= e(url('/admin/ads/placements/toggle')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="text-cyan-300">Toggle</button></form></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <form method="post" action="<?= e(url('/admin/ads/placements')) ?>" class="grid grid-cols-2 gap-2">
            <?= csrf_field() ?>
            <input class="field" name="slot_key" placeholder="slot_key (e.g. header_top)" required>
            <input class="field" name="label" placeholder="Label" required>
            <select class="field" name="device"><option value="all">All devices</option><option value="mobile">Mobile</option><option value="desktop">Desktop</option></select>
            <button class="btn">Add placement</button>
        </form>
    </div>
</div>
<div class="glass p-5 space-y-3">
    <h2 class="font-semibold">Campaigns</h2>
    <table><thead><tr><th>Name</th><th>Network</th><th>Placement</th><th>Window</th><th>Status</th><th>Set</th></tr></thead><tbody>
    <?php foreach ($campaigns as $c): $id = (int) $c['id']; ?>
        <tr><td><?= e($c['name']) ?></td><td><?= e($c['network'] ?? '—') ?></td><td><?= e($c['slot_key'] ?? '—') ?></td>
            <td><?= e(($c['starts_at'] ?? '—') . ' → ' . ($c['ends_at'] ?? '—')) ?></td><td><?= e($c['status']) ?></td>
            <td class="space-x-1">
                <?php foreach (['active', 'paused', 'ended'] as $s): ?>
                    <form method="post" action="<?= e(url('/admin/ads/campaigns/status')) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="status" value="<?= $s ?>"><button class="text-cyan-300"><?= $s ?></button></form>
                <?php endforeach; ?>
            </td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <form method="post" action="<?= e(url('/admin/ads/campaigns')) ?>" class="grid md:grid-cols-3 gap-2">
        <?= csrf_field() ?>
        <input class="field" name="name" placeholder="Campaign name" required minlength="3">
        <select class="field" name="network_id"><option value="">No network</option><?php foreach ($networks as $n): ?><option value="<?= (int) $n['id'] ?>"><?= e($n['name']) ?></option><?php endforeach; ?></select>
        <select class="field" name="placement_id"><option value="">No placement</option><?php foreach ($placements as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['slot_key']) ?></option><?php endforeach; ?></select>
        <input class="field" name="starts_at" type="datetime-local">
        <input class="field" name="ends_at" type="datetime-local">
        <textarea class="field md:col-span-3" name="creative_html" rows="2" placeholder="Creative HTML (reviewed for policy compliance before activating)"></textarea>
        <button class="btn md:col-span-3">Save campaign as draft</button>
    </form>
</div>
