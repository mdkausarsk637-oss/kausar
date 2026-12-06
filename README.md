# GSM Service Hub

PHP 8.3 + MySQL 8 GSM digital service marketplace with a customer area and an admin panel.

## Status
**Not yet executed.** PHP, MySQL and git were not available in the environment where this code was written. Nothing has been run against a database or in a browser. Test on a staging copy before using the live database.

## Layout
- `public/index.php` — front controller and all route registration.
- `config/app.php` — settings, read from `.env` (git-ignored) or real environment variables.
- `app/Core/` — `Database` (PDO), `Router` (supports `{param}`), `Session` (hardened sessions, CSRF), `View`, `Env`.
- `app/Services/` — `AuthService` (registration, login with rate limiting), `Rbac`, `AuditLog`, `WalletService` (the only path that changes a balance), `OrderService` (status state machine).
- `app/Controllers/` — `AuthController`, `DashboardController` (customer), `AdminController`, `AdminProductController`, `AdminCustomerController`, and the `AdminGuard` trait.
- `app/Views/` — templates; `admin/` has its own layout.
- `public/assets/css/` — `app.css` (storefront), `admin.css` (admin).
- `database/schema.sql` then `database/migrations/002_*.sql` and `003_*.sql`, in that order.
- `bin/create-admin.php` — creates the first staff account from the server shell.

## Setup
```powershell
composer install
mysql -h <host> -P <port> -u <user> -p <database> < database/schema.sql
mysql -h <host> -P <port> -u <user> -p <database> < database/migrations/002_customer_orders_wallet.sql
mysql -h <host> -P <port> -u <user> -p <database> < database/migrations/003_rbac_audit.sql
mysql -h <host> -P <port> -u <user> -p <database> < database/migrations/004_commerce_resellers_payments.sql
mysql -h <host> -P <port> -u <user> -p <database> < database/migrations/005_gateway_resellers_coupons.sql
php bin/create-admin.php admin@yourdomain.com "Your Name" "Super Admin"
```
`schema.sql` contains `CREATE DATABASE` and `USE`. On shared hosting where you can't create databases, remove those two lines and import into the existing database.

Point the web server's document root at `public/`. `.env` must sit one level above `public/`.

## Routes
- Public: `/`, `/register`, `/login`, `/logout` (POST).
- Customer: `/dashboard`, `/products/{slug}`, `/cart`, `/checkout` (pays from wallet, one order per line), `/wallet/deposit` (manual bank transfer with UTR), `/reseller` (application).
- Admin: `/admin/deposits` (approve or reject, each approval credits the wallet once), `/admin/resellers` (approve, reject, suspend, reactivate).
- Webhook: `/webhooks/razorpay` (HMAC-SHA256 signature check over the raw body, deduplicated by event id, needs `RAZORPAY_WEBHOOK_SECRET` in `.env`).
- Other storefront links (`/imei`, `/server`, `/tools`, category pages) are not built and return 404.
- Admin (permission-checked in each controller): `/admin`, `/admin/orders`, `/admin/orders/{id}`, `/admin/wallets`, `/admin/wallets/{id}`, `/admin/products` (list, create, edit, duplicate, delete, toggle, images, CSV export), `/admin/customers` (list, create, show, edit, status, password reset, notes), `/admin/audit`.

## Security notes
- Passwords: `password_hash` / `password_verify`, rehashed on login when needed.
- Login: 5 failures per 15 minutes per email or IP.
- All state-changing forms use CSRF tokens. All SQL uses prepared statements.
- Every admin change is written to `audit_logs`.
- Wallet changes lock the row, write an immutable ledger entry and require a reason and a unique reference.
- A disabled customer loses access on the next request.
- The admin password reset displays the new password once in the flash message. Send it through a secure channel.
- Product image uploads are type-checked (MIME and `getimagesize`) and size-limited to 2 MB.

## Payments
- **Razorpay:** `/wallet/deposit/gateway` creates a Razorpay order for the amount entered, then the customer pays in Razorpay Checkout. The wallet is credited only by the webhook `/webhooks/razorpay`, which checks the HMAC signature and the captured amount.
- Set in `.env`: `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`. In the Razorpay dashboard, point a `payment.captured` webhook at `https://<your-domain>/webhooks/razorpay` using the same webhook secret.
- Manual bank transfer with UTR is still available and is approved by an admin.
- Webhook processing that fails returns 500 and removes the delivery record, so Razorpay's retry runs.

## Coupons and reseller prices
- Admin: `/admin/coupons` creates percent or fixed coupons with minimum order, optional single-product scope, max uses, and start/end dates. Coupons can be enabled or disabled.
- Customers enter a code at checkout. Each customer can use a coupon once. Redemption happens in the same transaction as the wallet debit, so a failed payment does not use up the coupon.
- Admin: `/admin/resellers/{id}/prices` sets a per-product price for one reseller. Leave a field empty to use the standard reseller price.

## Not yet built
- Website content (CMS), settings screens, support tickets, reports, supplier API, and cron automation are not built. The sidebar does not link to them.
- Customer features: invoices, transactions page, profile edit, change password, self-service password reset, email verification.
- Coupons are not applied to the product page or cart totals, only at checkout.

## Status
**Not run.** Nothing in this repository has been executed against MySQL or in a browser. Before going live, run migrations 001 to 005 on a staging copy, then test: registration and login, a manual deposit approval, a Razorpay test-mode payment via the webhook, a checkout with a coupon, and an admin reseller price change.

- Payments: creating Razorpay orders is not implemented. The webhook receiver and crediting logic exist, but nothing creates the gateway deposits they credit, so only manual bank-transfer deposits work today.
- Admin screens: coupons, website content, payment and gateway settings, system settings, staff and role management UI, supplier/API management, support tickets, reports, notifications. Reseller pricing is stored but there is no product-wise or wholesale price editor yet.
- Customer features: invoices, transactions page, profile edit, change password. Coupons are not applied at checkout.
- Auth: email verification, self-service password reset.
- Services: payment gateways and webhooks, tool rental, supplier API, cron automation, PHPMailer email sending, backups.
