<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
$isEdit = $id !== null;
$action = $isEdit ? "/admin/customers/$id/update" : '/admin/customers';
?>
<div class="page-head">
    <h1><?= $isEdit ? 'Edit Customer' : 'Add Customer' ?></h1>
    <a class="btn btn-outline" href="<?= $isEdit ? '/admin/customers/' . $e($id) : '/admin/customers' ?>">&larr; Back</a>
</div>

<?php if ($errors !== []): ?>
    <ul class="alert alert-error">
        <?php foreach ($errors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="<?= $e($action) ?>" class="card-form">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label>Full name <input name="full_name" value="<?= $e($c['full_name'] ?? '') ?>" maxlength="120" required></label>
    <label>Email <input type="email" name="email" value="<?= $e($c['email'] ?? '') ?>" maxlength="190" required></label>
    <label>Phone <input name="phone" value="<?= $e($c['phone'] ?? '') ?>" maxlength="20"></label>
    <label>Country <input name="country" value="<?= $e($c['country'] ?? '') ?>" maxlength="80" required></label>
    <label>Status
        <select name="status">
            <?php foreach ($statuses as $s): ?>
                <option value="<?= $e($s) ?>" <?= ($c['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= $e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php if (!$isEdit): ?>
        <label>Temporary password (min. 10) <input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
    <?php endif; ?>
    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save Changes' : 'Create Customer' ?></button>
</form>
