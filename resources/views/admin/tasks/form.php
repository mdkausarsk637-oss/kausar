<?php
$isEdit = $task !== null;
$v = fn (string $k, string $default = ''): string => e((string) ($task[$k] ?? $default));
$action = $isEdit ? url('/admin/tasks/update') : url('/admin/tasks');
$money = fn ($minor): string => $minor === null ? '' : number_format(((int) $minor) / 100, 2, '.', '');
$dt = fn ($value): string => $value ? e(date('Y-m-d\TH:i', strtotime((string) $value))) : '';
?>
<form method="post" action="<?= e($action) ?>" class="glass p-6 grid md:grid-cols-2 gap-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $task['id'] ?>"><?php endif; ?>
    <label class="md:col-span-2 space-y-1"><span class="text-sm">Title</span><input class="field" name="title" required minlength="3" maxlength="200" value="<?= $v('title') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Category</span>
        <select class="field" name="category_id"><option value="">None</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= ((int) ($task['category_id'] ?? 0)) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></label>
    <label class="space-y-1"><span class="text-sm">Campaign owner</span><input class="field" name="campaign_owner" required maxlength="160" value="<?= $v('campaign_owner') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Reward ₹</span><input class="field" name="reward" required inputmode="decimal" value="<?= e($money($task['reward_minor'] ?? null)) ?>"></label>
    <label class="space-y-1"><span class="text-sm">Campaign budget ₹ (blank = no cap)</span><input class="field" name="budget" inputmode="decimal" value="<?= e($money($task['budget_minor'] ?? null)) ?>"></label>
    <label class="space-y-1"><span class="text-sm">Max participants</span><input class="field" name="max_participants" type="number" min="1" required value="<?= $v('max_participants', '100') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Starts</span><input class="field" name="starts_at" type="datetime-local" value="<?= $dt($task['starts_at'] ?? null) ?>"></label>
    <label class="space-y-1"><span class="text-sm">Expires</span><input class="field" name="expires_at" type="datetime-local" value="<?= $dt($task['expires_at'] ?? null) ?>"></label>
    <label class="md:col-span-2 space-y-1"><span class="text-sm">Description</span><textarea class="field" name="description" rows="3"><?= $v('description') ?></textarea></label>
    <label class="md:col-span-2 space-y-1"><span class="text-sm">Instructions</span><textarea class="field" name="instructions" rows="4"><?= $v('instructions') ?></textarea></label>
    <label class="md:col-span-2 space-y-1"><span class="text-sm">Terms and conditions (min 20 chars)</span><textarea class="field" name="terms" rows="4" required minlength="20"><?= $v('terms') ?></textarea></label>
    <div class="md:col-span-2"><button class="btn"><?= $isEdit ? 'Save changes' : 'Create draft' ?></button>
        <a class="ml-3 text-slate-400" href="<?= e(url('/admin/tasks')) ?>">Cancel</a></div>
</form>
