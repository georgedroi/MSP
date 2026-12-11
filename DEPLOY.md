# DEPLOY: MSP release `msp-2026.12.11.1` (December 2026)

What this release adds on top of the live `msp-2026.12.10.5`: the redesigned admin ("studio") with the Today page, Orders, Check payment slips, order page (pack → J&T AWB → label), Products, Add/Edit product, Promotions and voucher templates, Customers, Edit customer, Team and Roles, the new admin sign-in page, and the two staff roles "Orders & packing" and "Manager".

- **No database migrations.** Live and the release have the same schema; only the roles seeder writes rows (two roles, idempotent).
- **No Composer or npm dependency changes.** `composer.json` gains one autoload line (`MSP\AdminTheme\`); `composer.lock` is unchanged.
- **No published assets.** The MSP packages keep their styles inside their Blade views, so there is no `vendor:publish` step. Shop assets are built during staging as usual.
- The old admin stays selectable: `MSP_ADMIN_THEME=classic` (the default) shows the current admin; `studio` turns the redesign on.

Server paths used below: `/var/www/mansecretpleasure` (`current`, `releases/`, `shared/.env`, `backups/`). Users: `mansecret-deploy` (SSH host `msp-update`) and `root` (SSH host `msp-root`).

---

## 0. Before the window (no customer impact)

| # | Who | Step | Time |
|---|---|---|---|
| 0.1 | Claude, local | Packaged from a clean clone whose `main` is the release commit (see section 6) | done |
| 0.2 | deploy user | Upload the archive to `~/incoming/` on the server | 2 min |
| 0.3 | deploy user | `bash scripts/deploy/stage-release.sh ~/incoming/msp-2026.12.11.1.tar.gz msp-2026.12.11.1 <sha256>`: checks the hash, links shared `.env` and storage, runs `composer install --no-dev --prefer-dist --no-scripts --optimize-autoloader` and `composer check-platform-reqs`, builds Shop assets | 5–8 min |
| 0.4 | deploy user | `cd /var/www/mansecretpleasure/releases/msp-2026.12.11.1 && php8.3 artisan migrate:status \| grep -c Pending` must print `0` | 1 min |

Staging does not touch the live site; `current` still points to `msp-2026.12.10.5`.

## 1. Deployment steps (in the window)

| # | Who | Step | Time |
|---|---|---|---|
| 1.1 | root | **Backup, part 1:** note the live release and its commit: `readlink -f /var/www/mansecretpleasure/current` (expected `.../releases/msp-2026.12.10.5`, commit `3815eb601d`, release metadata `bff5c27eb5`). | 1 min |
| 1.2 | owner | **`.env` (values entered by you, never sent to Claude).** In `/var/www/mansecretpleasure/shared/.env` add or check these names: `MSP_ADMIN_THEME` (`studio` to switch the redesign on, `classic` to keep the old admin), `MSP_PRODUCT_FORM` (`new` for the one-page product form, `classic` for the old one), `MSP_PROMO_FORM` (`true` or `false`; default `true`). Unchanged and still required: `MSP_JNT_*`, `MSP_SENDER_*`, `MSP_EASYPARCEL_*`, `MAIL_*`, `DB_*`, `APP_KEY`. Editing `.env` has no effect until the next `config:cache` (done by step 1.4). | 2 min |
| 1.3 | root | **Maintenance with a secret bypass:** `runuser -u mansecret-deploy -- php8.3 /var/www/mansecretpleasure/current/artisan down --retry=60 --secret="<your own secret>"`. Customers see the maintenance page; you open `https://mansecretpleasure.com/<your own secret>` once to get a bypass cookie. | 1 min |
| 1.4 | root | **Backup, part 2, switch and caches:** `bash /var/www/mansecretpleasure/releases/msp-2026.12.11.1/scripts/deploy/activate-release.sh msp-2026.12.11.1 --data-reviewed`. In order this: runs `package:discover`, `config:cache`, `route:cache` and `view:cache` on the new release; runs `check-production.php`; stops the queue and scheduler; takes `mysqldump` + media tar + `.env` copy into `backups/before-msp-2026.12.11.1-<time>/`; switches `current`; reloads php-fpm; runs `artisan up`; starts the queue and scheduler again. If any check fails before the switch, it stops and the live site is untouched. | 2–3 min |
| 1.5 | root | **Back into maintenance for the smoke test:** `runuser -u mansecret-deploy -- php8.3 /var/www/mansecretpleasure/current/artisan down --retry=60 --secret="<your own secret>"` (the activation script ended with `up`). | 0.5 min |
| 1.6 | root | **Migrations: none.** `runuser -u mansecret-deploy -- php8.3 /var/www/mansecretpleasure/current/artisan migrate:status \| grep -c Pending` must print `0`. Do not run `migrate`. | 0.5 min |
| 1.7 | root | **Roles seeder** (creates or updates only "Orders & packing" and "Manager"; leaves Administrator and every user alone): `cd /var/www/mansecretpleasure/current && runuser -u mansecret-deploy -- php8.3 artisan db:seed --class='MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder' --force` | 0.5 min |
| 1.8 | root | **Caches** (only if you changed `.env` after step 1.4): `runuser -u mansecret-deploy -- php8.3 artisan optimize:clear && runuser -u mansecret-deploy -- php8.3 artisan config:cache && runuser -u mansecret-deploy -- php8.3 artisan route:cache && runuser -u mansecret-deploy -- php8.3 artisan view:cache` | 1 min |
| 1.9 | root | **Queue workers:** `systemctl restart mansecretpleasure-queue.service && systemctl is-active mansecretpleasure-queue.service mansecretpleasure-scheduler.timer` (both `active`) | 0.5 min |
| 1.10 | owner | Smoke test through the bypass cookie (section 2). | ≤ 10 min |
| 1.11 | root | **Up:** `runuser -u mansecret-deploy -- php8.3 /var/www/mansecretpleasure/current/artisan up` | 0.5 min |

Total in the window: about **20 minutes**, of which customers see the maintenance page for about 15.

## 2. Smoke test (10 minutes, through the bypass cookie)

Use a phone-width window for the storefront and a desktop window for the admin. Place no real order and transfer no money.

1. **Home** `https://mansecretpleasure.com/`: page loads after the age check, sections show, no sideways scroll.
2. **One product page:** opens with photo, price in RM, "Add to cart".
3. **Add to cart:** the cart shows the item and the RM total.
4. **Coupon:** enter a live coupon code in the cart; the discount line appears within a few seconds. If no coupon is live, create one from a template in admin (Promotions → New voucher), test it, then switch it off.
5. **Checkout loads:** `/checkout/onepage` shows details, delivery (J&T) and the payment methods that are switched on (DuitNow QR, bank transfer, Touch 'n Go). Stop before "Place order".
6. **Admin login, each role:** sign in at `/admin/login` as the owner (Administrator), then as an "Orders & packing" member and a "Manager" member if they exist. Check that the menu shows only allowed items, and that `/admin/products` opened directly as the packer answers "unauthorized" (401). Also open `/admin` and `/admin/` (both must redirect, never 403).
7. **Payment queue:** Orders → Check payment slips opens; an order waiting for a slip shows its slip and "Found it".
8. **J&T page:** Orders → To ship (J&T) opens; an order page in step 3 shows "Generate AWB & ship" or "Type the AWB…". Do not generate an AWB for a test.
9. Check that `storage/logs/laravel.log` has no new `ERROR` line: `grep -c "\.ERROR" /var/www/mansecretpleasure/shared/storage/logs/laravel.log` gives the same number as before the window.

Pass = all nine. Any failure that cannot be fixed within 10 minutes → roll back (section 3).

## 3. Rollback plan

| Situation | Action | Time |
|---|---|---|
| Activation script stops before the switch | Nothing to roll back; live stays on `msp-2026.12.10.5`. Run `artisan up` on the old release if you put it in maintenance (step 1.3). | 1 min |
| Smoke test fails after the switch | `bash /var/www/mansecretpleasure/releases/msp-2026.12.10.5/scripts/deploy/rollback-release.sh msp-2026.12.10.5 --schema-compatible`. This puts `current` back on the old release, rebuilds the caches, reloads php-fpm, runs `up` and starts the queue and scheduler. Safe because this release has no migrations. | 2 min |
| Only the new admin misbehaves, storefront is fine | Faster than a rollback: set `MSP_ADMIN_THEME=classic` in `shared/.env`, then `config:cache` and restart the queue (step 1.8 + 1.9). The old admin is back; everything else stays. | 2 min |
| Data damage (not expected: no migrations) | Database restore from `backups/before-msp-2026.12.11.1-<time>/database.sql` is a separate decision by the owner, after stopping the site. | 10–15 min |

The two roles added by the seeder may stay after a rollback; the old admin lists them like any other role.

## 4. Quietest deploy hour

Live orders by hour (Malaysia time, count only): 04:00 ×2, 07:00 ×1, 13:00 ×1, 16:00 ×1 (5 orders, 29 Nov to 8 Dec 2026). No order has been placed between 17:00 and 03:59. The web server access logs are not readable by the deploy user, so traffic per hour could not be counted.

**Recommended start: 02:00 Malaysia time** (window 02:00–02:30). This is too little data to be certain; re-check once the store has more orders.

## 5. After the deploy

1. `git tag msp-2026-12-live` on the release commit and merge `release/msp-2026-12` into `main` (owner's step, Part E).
2. Remove the older release only when the new one has run for a few days; keep `msp-2026.12.10.5` as the rollback target.
3. Add a row to the progress log in `PROJECT_CONTEXT.md`.

## 6. Release facts

| Item | Value |
|---|---|
| Release id | `msp-2026.12.11.1` |
| Branch | `release/msp-2026-12` |
| Code commit (in `release.json`) | `cdc6460576b435e5a77b62f75e01cc7e8a069726` |
| Release metadata commit (packaged `HEAD`) | `045f6aaa17` |
| Archive | `D:\msp-releases\msp-2026.12.11.1\msp-2026.12.11.1.tar.gz` |
| Size | 58,672,138 bytes, 5,859 entries |
| SHA256 | `ebb89a655aae93f924ed799aa7d5f5ca8e949a19e448431c2599d10b050d080c` |
| Rollback target | `msp-2026.12.10.5` (live now) |

Staging command with these values: `bash scripts/deploy/stage-release.sh ~/incoming/msp-2026.12.11.1.tar.gz msp-2026.12.11.1 ebb89a655aae93f924ed799aa7d5f5ca8e949a19e448431c2599d10b050d080c`
