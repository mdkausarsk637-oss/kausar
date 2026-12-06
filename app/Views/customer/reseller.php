<?php
/** @var callable $e */
?>
<h1>Reseller Center</h1>
<?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>

<?php if ($profile === null): ?>
    <p>Apply to buy at reseller prices. An admin reviews every application.</p>
    <form method="post" action="/reseller" class="card-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>Business name <input name="business_name" minlength="3" maxlength="150" required></label>
        <button class="btn btn-primary" type="submit">Apply</button>
    </form>
<?php else: ?>
    <p>Business: <strong><?= $e($profile['business_name']) ?></strong></p>
    <p>Status: <span class="badge <?= $e($profile['status']) ?>"><?= $e($profile['status']) ?></span></p>
    <?php if (in_array($profile['status'], ['pending', 'rejected'], true)): ?>
        <form method="post" action="/reseller" class="card-form">
            <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
            <label>Business name <input name="business_name" minlength="3" maxlength="150" value="<?= $e($profile['business_name']) ?>" required></label>
            <button class="btn btn-primary" type="submit"><?= $profile['status'] === 'rejected' ? 'Re-apply' : 'Update application' ?></button>
        </form>
    <?php endif; ?>
<?php endif; ?>
