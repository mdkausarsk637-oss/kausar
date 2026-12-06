<?php if (!\App\Core\Auth::hasRole(['super_admin'])): ?>
    <div class="glass p-6">Only a Super Admin can change settings.</div>
<?php else: ?>
<form method="post" action="<?= e(url('/admin/settings')) ?>" class="glass p-6 grid md:grid-cols-2 gap-4">
    <?= csrf_field() ?>
    <label class="space-y-1"><span class="text-sm">Site name</span><input class="field" name="site_name" value="<?= e($current['site_name'] ?? 'SOCIAL REWARD PRO') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Currency code</span><input class="field" name="default_currency" value="<?= e($current['default_currency'] ?? 'INR') ?>" pattern="[A-Z]{3}"></label>
    <label class="md:col-span-2 space-y-1"><span class="text-sm">Description</span><input class="field" name="site_description" value="<?= e($current['site_description'] ?? '') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Contact email</span><input class="field" name="contact_email" value="<?= e($current['contact_email'] ?? '') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Contact WhatsApp (digits, country code)</span><input class="field" name="contact_whatsapp" value="<?= e($current['contact_whatsapp'] ?? '') ?>"></label>
    <label class="text-sm flex gap-2"><input type="checkbox" name="registration_open" value="1" <?= ($current['registration_open'] ?? '1') === '1' ? 'checked' : '' ?>> Registration open</label>
    <label class="text-sm flex gap-2"><input type="checkbox" name="maintenance_mode" value="1" <?= ($current['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>> Maintenance mode</label>
    <div class="md:col-span-2"><button class="btn">Save settings</button></div>
</form>
<div class="glass p-4 text-sm text-slate-400">Payment keys, SMTP, and webhook secrets are set in .env and are never shown or stored here.</div>
<?php endif; ?>
