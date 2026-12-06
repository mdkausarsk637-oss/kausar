# SOCIAL REWARD PRO

A PHP 8.3 / MySQL 8 rewards platform: authorized tasks with manual review, a double-entry wallet, UPI withdrawals, and WhatsApp product orders.

## Status

This is the first working core. It is not production-ready yet. Read "Not yet built" before deploying.

**Working:** registration, login with throttling, password reset, email verification, CSRF protection, task submission with duplicate and rate limits, admin review that credits the wallet through the ledger, withdrawal requests with reserve and release, a signed payout webhook, WhatsApp orders with stock decrement, and a basic admin dashboard.

**Not yet built:** the live payout provider call (`app/Services/PayoutProvider.php` throws until it is implemented, so no payout is ever faked), 2FA/MFA, SMTP (uses PHP `mail()`), the video module, referrals, ad management, AI features, the automation center, the full admin panel, notification center, tests, cron jobs, and the premium UI (Tailwind is loaded from the CDN for now).

## Setup

1. Copy `.env.example` to `.env` and fill in the database values. Keep `APP_DEBUG=false` in production.
2. Install PHP 8.3+ with `pdo_mysql`. Run `composer install` if you add dev tooling.
3. Create the database, then run `php database/migrate.php`.
4. Create the first admin: `ADMIN_EMAIL=... ADMIN_PASSWORD=... php database/seed_admin.php`.
5. Point the web root at `public/`. On cPanel, set the document root to `public` for the domain.

## Security notes

- Passwords use `password_hash`. Sessions are `HttpOnly` and `SameSite=Lax`, and the ID is regenerated on login.
- All POST routes check a CSRF token except the payout webhook, which checks an HMAC-SHA256 signature.
- Wallet balances change only through `WalletService::post`, which locks the wallet row, rejects overdrafts, and is idempotent on `reference`.
- `wallet_transactions` and `ledger_entries` are insert-only by convention. Enforce this at the database level (revoke UPDATE/DELETE for the app user) before go-live.
- Keep `.env`, `config/`, `app/`, `storage/`, and `database/` outside the public web root. The `public/` directory holds the only web-accessible code.

## Withdrawal flow

`pending` (or `under_review` above the high-value threshold) → `approved` (admin) → `processing` (provider accepted) → `completed` or `failed` (signed webhook). Rejection before processing releases the reserved funds. A withdrawal is never marked completed until the provider's signed webhook confirms it.
