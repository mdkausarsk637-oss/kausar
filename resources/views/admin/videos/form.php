<?php
$isEdit = $video !== null;
$v = fn (string $k, string $default = ''): string => e((string) ($video[$k] ?? $default));
$action = $isEdit ? url('/admin/videos/update') : url('/admin/videos');
$dt = fn ($value): string => $value ? e(date('Y-m-d\TH:i', strtotime((string) $value))) : '';
?>
<div class="glass p-4 text-sm text-slate-300 space-y-1">
    <p>Only official embed sources are accepted. YouTube, Vimeo and Dailymotion need the video ID. Facebook, Instagram and TikTok need the official embed URL from that platform.</p>
    <p>Watching a video never pays a reward by itself. Rewards need a separate, authorized task.</p>
</div>
<form method="post" action="<?= e($action) ?>" class="glass p-6 grid md:grid-cols-2 gap-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $video['id'] ?>"><?php endif; ?>
    <label class="md:col-span-2 space-y-1"><span class="text-sm">Title</span><input class="field" name="title" required minlength="3" maxlength="200" value="<?= $v('title') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Provider</span>
        <select class="field" name="provider">
            <?php foreach ($providers as $p): ?><option value="<?= e($p) ?>" <?= ($video['provider'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
        </select></label>
    <label class="space-y-1"><span class="text-sm">Category</span>
        <select class="field" name="category_id"><option value="">None</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= ((int) ($video['category_id'] ?? 0)) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></label>
    <label class="space-y-1"><span class="text-sm">Provider video ID (YouTube, Vimeo, Dailymotion)</span><input class="field" name="provider_video_id" value="<?= $v('provider_video_id') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Embed URL (Facebook, Instagram, TikTok, self-hosted, other)</span><input class="field" name="embed_url" value="<?= $v('embed_url') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Thumbnail URL (https)</span><input class="field" name="thumbnail_url" value="<?= $v('thumbnail_url') ?>"></label>
    <label class="space-y-1"><span class="text-sm">Duration (seconds)</span><input class="field" name="duration_seconds" type="number" min="0" value="<?= $v('duration_seconds') ?>"></label>
    <label class="md:col-span-2 space-y-1"><span class="text-sm">Description</span><textarea class="field" name="description" rows="3"><?= $v('description') ?></textarea></label>
    <label class="space-y-1"><span class="text-sm">Status</span>
        <select class="field" name="status">
            <?php foreach (['draft', 'scheduled', 'published', 'disabled'] as $s): ?><option value="<?= $s ?>" <?= ($video['status'] ?? 'draft') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
        </select></label>
    <label class="space-y-1"><span class="text-sm">Publish at (for scheduled)</span><input class="field" name="publish_at" type="datetime-local" value="<?= $dt($video['publish_at'] ?? null) ?>"></label>
    <label class="text-sm flex gap-2"><input type="checkbox" name="is_featured" <?= !empty($video['is_featured']) ? 'checked' : '' ?>> Featured</label>
    <label class="text-sm flex gap-2"><input type="checkbox" name="authorization_confirmed"> I have written authorization from the content owner (authorized external only)</label>
    <div class="md:col-span-2"><button class="btn"><?= $isEdit ? 'Save changes' : 'Save video' ?></button>
        <a class="ml-3 text-slate-400" href="<?= e(url('/admin/videos')) ?>">Cancel</a></div>
</form>
