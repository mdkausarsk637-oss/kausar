<?php
/** @var callable $e */
?>
<h1>Access denied</h1>
<p class="alert alert-error">Your role does not include the <code><?= $e($permission) ?></code> permission.</p>
<p><a href="/dashboard">Back to your dashboard</a></p>
