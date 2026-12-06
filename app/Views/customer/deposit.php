<?php
/** @var callable $e */
$money = static fn($v): string => '₹' . number_format((float) $v, 2);
?>
<h1>Wallet top-up</h1>
<p>Balance: <strong><?= $e($money($balance)) ?></strong></p>
<?php if (!empty($flash)): ?><p class="alert alert-success"><?= $e($flash) ?></p><?php endif; ?>

<?php if ($gateway): ?>
    <h2>Pay with Razorpay</h2>
    <form id="gateway-form" class="card-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
        <label>Amount (₹, 50 to 500000) <input type="number" name="amount" min="50" max="500000" step="0.01" required></label>
        <button class="btn btn-primary" type="submit">Pay now</button>
    </form>
    <p id="gateway-msg" class="muted"></p>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
    (function () {
        var form = document.getElementById('gateway-form');
        var msg = document.getElementById('gateway-msg');
        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            msg.textContent = 'Creating payment…';
            fetch('/wallet/deposit/gateway', { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
                .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
                .then(function (res) {
                    if (!res.ok) { msg.textContent = res.body.error || 'Could not start payment.'; return; }
                    // The wallet is credited only by the server-side webhook, never by this callback.
                    new Razorpay({
                        key: res.body.key,
                        amount: res.body.amount,
                        currency: 'INR',
                        order_id: res.body.order_id,
                        name: res.body.name,
                        description: res.body.description,
                        handler: function () { msg.textContent = 'Payment received. Your wallet updates once the bank confirms it.'; },
                        modal: { ondismiss: function () { msg.textContent = 'Payment cancelled.'; } }
                    }).open();
                })
                .catch(function () { msg.textContent = 'Network error. Try again.'; });
        });
    })();
    </script>
<?php else: ?>
    <p class="muted">Online payment is not configured yet. Use bank transfer below.</p>
<?php endif; ?>

<h2>Add funds by bank transfer</h2>
<form method="post" action="/wallet/deposit" class="card-form">
    <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
    <label>Amount (₹, min 50) <input type="number" name="amount" min="50" max="500000" step="0.01" required></label>
    <label>UTR / transaction reference <input name="utr" minlength="6" maxlength="30" required></label>
    <button class="btn btn-outline" type="submit">Submit deposit request</button>
</form>

<h2>Recent deposits</h2>
<?php if ($rows === []): ?>
    <p class="empty-state">No deposits yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th>Note</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $d): ?>
                <tr>
                    <td><?= $e($d['created_at']) ?></td>
                    <td><?= $e($d['method']) ?></td>
                    <td><?= $e($d['reference']) ?></td>
                    <td><?= $e($money($d['amount'])) ?></td>
                    <td><span class="badge <?= $e($d['status']) ?>"><?= $e($d['status']) ?></span></td>
                    <td><?= $e($d['rejection_reason'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
