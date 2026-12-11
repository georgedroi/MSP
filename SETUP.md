# Setting up the MSP website: a hands-on guide

This guide walks you through three jobs, in order:

1. **Part 1:** get the website running on a Windows computer.
2. **Part 2:** set the store up in the admin: payments, shipping, home page, products and staff.
3. **Part 3:** put a code change on the live site.

The site is MSP (ManSecretPleasure), live at `https://mansecretpleasure.com`. The code is on GitHub at `georgedroi/MSP`. Every step below was checked on 12 December 2026.

> **Three rules that protect your data**
> - Never run `docker compose down -v`. It deletes the local database.
> - Never run `bagisto:install`, `migrate:fresh` or `db:wipe` on a store that already has data. They empty the database. Part 1 runs the installer once, and only on a brand-new, empty database.
> - Never share or commit the `.env` file. It holds the passwords and keys.

---

## Part 1: Run the website on your computer

### 1.1 What you need

| Item | Notes |
|---|---|
| Windows 10 or 11 | 16 GB of RAM or more and about 20 GB of free disk |
| Docker Desktop | Use the Linux engine (WSL2). Keep it running while you work. |
| Git for Windows | Used to download the code |
| Access to `georgedroi/MSP` on GitHub | The repository is private |

You do not need PHP, Composer, Node or MySQL on Windows. Docker supplies all of them.

### 1.2 Download the code

Open **PowerShell** and run:

```powershell
git clone https://github.com/georgedroi/MSP.git 'D:\MSP'
Set-Location -LiteralPath 'D:\MSP'
git switch main
```

You can use any folder in place of `D:\MSP`. Run every later command from that folder.

### 1.3 Create the settings file (`.env`)

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\local\Initialize-Environment.ps1
```

This creates two private files that Git ignores:

- `.env`: local settings with random database passwords. It sets the store to Malaysian time, RM, English, port 8088, and writes emails to a log file instead of sending them.
- `.local\admin-credentials.json`: the first admin email and a random password.

If `.env` already exists, the script stops so it cannot overwrite your settings. That is expected.

Then open `.env` in Notepad and add these two lines at the end. They turn on the same admin screens and product form that the live site uses:

```
MSP_ADMIN_THEME=studio
MSP_PRODUCT_FORM=new
```

### 1.4 Start the containers

```powershell
docker compose -f compose.local.yaml up -d --build database app
docker compose -f compose.local.yaml ps
```

The first build takes several minutes. Wait until `database` shows **healthy**.

### 1.5 Install the PHP libraries

```powershell
docker compose -f compose.local.yaml exec -T app composer install --no-interaction --prefer-dist --no-progress
docker compose -f compose.local.yaml exec -T app composer check-platform-reqs
```

The second command must report every requirement as `success`. Do not use `composer update` or `--ignore-platform-reqs`.

The storefront and admin styles and scripts are already built and stored in Git, so you do not need to run npm.

### 1.6 Create the store database (brand-new copy only)

> **Stop and check:** run this section only on a brand-new, empty database. The installer wipes whatever database `.env` names. To work on a copy of the **live** store instead, ask for help: that means downloading a live backup and replacing the local database, which is a separate job.

**Step 1.** Run the installer once. It builds the tables, the store channel in RM, the app key and the image link:

```powershell
docker compose -f compose.local.yaml exec -T app php artisan bagisto:install --no-interaction
```

**Step 2.** Replace the installer's default admin with the one from `.local\admin-credentials.json`:

```powershell
docker compose -f compose.local.yaml exec -T app php scripts/local/configure-local-admin.php
```

**Step 3.** Add the MSP catalog and staff roles. These four commands are safe to run again:

```powershell
docker exec -u www-data -e HOME=/tmp bagisto-local-app-1 php artisan db:seed --class='Database\Seeders\ManPleasureAttributeSeeder' --force
docker exec -u www-data -e HOME=/tmp bagisto-local-app-1 php artisan db:seed --class='Database\Seeders\ManPleasureCategorySeeder' --force
docker exec -u www-data -e HOME=/tmp bagisto-local-app-1 php artisan db:seed --class='Database\Seeders\ManPleasureFamilySeeder' --force
docker exec -u www-data -e HOME=/tmp bagisto-local-app-1 php artisan db:seed --class='MSP\AdminTheme\Database\Seeders\MspStaffRolesSeeder' --force
```

The seeders create:

- 32 categories (8 main categories and their sub-categories);
- 11 product families;
- 4 roles: Administrator, Orders & packing, Manager and Super Admin.

Do **not** run `ManPleasureQaProductSeeder`: it adds test products.

**Step 4.** Start the web server and clear the caches:

```powershell
docker compose -f compose.local.yaml up -d web
docker exec -u www-data -e HOME=/tmp bagisto-local-app-1 php artisan optimize:clear
```

**Step 5.** Switch the storefront to the MSP look. A new install starts on the plain default theme.

1. Sign in to the admin (see 1.7).
2. Go to **Store settings → Themes**.
3. Find **MSP** and click **Activate** for your channel.

The MSP home page sections are already in place and appear as soon as the theme is active.

### 1.7 Check that it works

1. Open `http://localhost:8088`. You should see the MSP storefront with the age check. An empty catalog is normal at this point.
2. Open `http://localhost:8088/admin/login`. Sign in with the email and password from `.local\admin-credentials.json`. Read that file on your own computer and never paste it anywhere.
3. The admin opens on **Today**, with the menu down the left side.

Quick check from PowerShell. Both lines should print `200`:

```powershell
(Invoke-WebRequest -UseBasicParsing 'http://localhost:8088').StatusCode
(Invoke-WebRequest -UseBasicParsing 'http://localhost:8088/admin/login').StatusCode
```

### 1.8 Everyday commands

| To do this | Run this |
|---|---|
| Start the site (after a restart) | `docker compose -f compose.local.yaml up -d` |
| Stop it and keep the data | `docker compose -f compose.local.yaml stop` |
| See what is running | `docker compose -f compose.local.yaml ps` |
| Read recent errors | `docker compose -f compose.local.yaml logs --tail 50 app web` |
| Read the app's own log | open `storage\logs\laravel.log` |
| Clear caches after a settings change | `docker exec -u www-data -e HOME=/tmp bagisto-local-app-1 php artisan optimize:clear` |

Always run artisan as shown, with `-u www-data -e HOME=/tmp`. Running it as root creates files the site cannot read, and every page then shows an error 500.

---

## Part 2: Set up the store in the admin

Do these steps on the live admin (`https://mansecretpleasure.com/admin`) when you are ready to trade. Practise them locally first if you like. The menu names below are the ones on the left side of the admin.

### 2.1 Before anything else: currency and store details

1. **Store settings → Currencies**: there must be exactly one currency, **MYR**. The store sells in RM only.
2. **Store settings → Channels → edit the channel**: check the store name, the website address, and the page title and description shown in Google.
3. **Store settings → Languages**: English is the storefront language.

### 2.2 Payment methods (manual only)

Go to **Store settings → Payment methods**.

- Every method is manual: the customer pays and uploads a slip, then you confirm the payment before you ship.
- For each method you want to offer:
  1. Fill in the **receiving details**: bank name, account holder and account number.
  2. Write the **instructions** in English, Bahasa Malaysia and Chinese.
  3. For DuitNow QR or Touch 'n Go, **upload the QR image**.
  4. Turn the method's switch on.
- Use the ▲▼ arrows to set the order the methods appear in at checkout.
- A **Needs attention** box at the top lists anything missing, such as a missing QR or two methods with the same position.
- If you offer crypto, the wallet addresses are checked when you save, and a mistyped address is refused. Never type a wallet's seed phrase anywhere.
- Do not switch on card payments, FPX, PayPal or any other online gateway. The store takes manual payments only.

### 2.3 Shipping

**Shipping fees: Store settings → Shipping methods.**

- **Zone Rate Shipping** charges by destination and order value. Its settings page shows the format with an example:
  - **Zones**, one per line, as `name: COUNTRY: postcodes or states`. For example: `east: MY: 87000-91999, 93000-98999, Sabah, Sarawak, Labuan` on one line, then `west: MY` on the next.
  - **Rates**, one per line, as `zone, minimum subtotal, maximum subtotal, fee`. Use `*` for "no upper limit".
  - Customers whose address matches no zone cannot check out, so make sure every area you deliver to is covered.
- **Free Shipping** and **Flat Rate Shipping** can be switched on as well.

**Courier (J&T).** The J&T account details and your sender address are kept in the live server's `.env` file (the `MSP_JNT_…` and `MSP_SENDER_…` settings), not in the admin. Ask your developer to enter them on the server, or enter them yourself. Never send them in a chat or email.

**Where the shipping screens are:**

| Menu | What it shows |
|---|---|
| **To ship (J&T)** | Paid orders waiting for an air waybill (AWB) and packing |
| **Shipping** | Every shipment and its tracking number |
| **Shipping fees** | What customers paid for delivery |

### 2.4 The look of the storefront

- **Top bar and announcement**: **Store settings → All configuration → General → Content**. Set the welcome text, the scrolling messages (one per line, up to 10) and the contact icons. An icon whose link is left empty is hidden. The footer copyright line is set here too.
- **Home page**: **Store settings → Themes → MSP → Customize**. Switch each home section on or off, and edit its heading and text. Put `*asterisks*` around a word to show it in the accent style.
- **Menu across the top**: the category menu is built from your main categories. It updates as soon as you add or rename a category.
- **Information pages** (privacy, terms, shipping, returns, help): **Store settings → Pages**.

### 2.5 Catalog: categories, pictures and products

1. **Categories: Store settings → Categories.** The 8 main categories and their sub-categories are already there. If you add, rename or remove one, also update the lists in the external Product Entry Form.
2. **Pictures: Store settings → Media Bank.** Upload JPG, PNG or WEBP pictures and MP4 videos. Other file types are refused, and so is deleting a picture that a product still uses.
3. **Products: Add product** (in the left menu).
   - Everything is on one page. Fill it in any order; fields marked *optional* can wait.
   - Choose the **category** first, then the **Which kind?** sub-category. They decide the product family and the SKU.
   - Enter the price in **RM**, the stock, and a description that is long enough for the page to accept.
   - Choose the pictures from the Media Bank.
   - For products sold in sizes or colours (underwear, costumes), make one variant per size or colour, each with its own SKU and stock.
   - To make a similar product faster, use **Copy** on an existing one at the top of the page.
   - Keep product names neutral. They appear in emails and on shipping labels.
4. **All products** lists everything, with quick edits for price and stock.

### 2.6 Promotions

| Menu | What it does |
|---|---|
| **Vouchers** | Coupon codes, such as 10% off with a code |
| **Sale prices** | Automatic discounts on chosen products or categories |

### 2.7 Your team

Go to **Team**, then **Add a team member**: enter their name and email and pick a role. They get an email to set their own password; you never see or send it.

| Role | For |
|---|---|
| **Orders & packing** | Daily orders: check payments, pack, J&T, returns and sales figures |
| **Manager** | Everything in Orders & packing, plus refunds, creating and cancelling orders, vouchers and sale prices |
| **Super Admin** | Everything |
| **Administrator** | Full access (the owner account) |

**Roles** shows exactly what each role may do.

### 2.8 Test one order from start to finish

Before you announce the store, place one real test order:

1. In a private browser window, sign up as a customer, add a product to the cart and check out with a manual payment method.
2. Upload a payment slip on the order page.
3. In the admin, open **Check payment slips** and approve it.
4. Go to **To ship (J&T)**: print the label, enter or create the AWB, mark the order packed, then shipped.
5. Check that the customer emails read well and do not show product names.
6. Cancel or refund the test order. After that, delete the test customer under **All customers** if you wish.

---

## Part 3: Putting a code change on the live site

Settings, products and staff changes in the admin go live immediately; no release is needed. A **code** change goes through a release. The full checklist with exact commands is in `DEPLOY.md`; in short:

1. Make the change on a branch, test it locally, then merge it into `main`.
2. Raise the release number in `release.json`, for example `msp-2026.12.11.5`.
3. Package it from a clean copy with `scripts/deploy/package-release.sh`.
4. Upload it, stage it with `stage-release.sh`, then activate it as root with `activate-release.sh <release> --data-reviewed`. Activation runs 90 checks, backs up the database and pictures, switches the site over and restarts the services.
5. Check the live site on a phone and a computer, including `/admin` and `/admin/`, not only `/admin/login`.
6. If something is wrong and cannot be fixed within 10 minutes, roll back with `rollback-release.sh <previous release> --schema-compatible`.

After you edit the live server's `.env`, run `php8.3 artisan config:cache` there and restart the queue service. Otherwise the change is not picked up.

---

## Troubleshooting

| What you see | What to do |
|---|---|
| Docker says the Linux engine is not running | Open Docker Desktop, wait until it says *running*, then repeat the start command. Do not reset Docker. |
| Every page shows error 500 | Clear the caches (see 1.8). If artisan was run as root, the cache files belong to root: ask for help fixing the ownership. |
| "Database connection refused" | Check `docker compose -f compose.local.yaml ps`. `database` must be *healthy*, and `.env` must say `DB_HOST=database`, not `localhost`. |
| The storefront looks like a plain shop, not MSP | Activate the MSP theme (1.6, step 5). |
| Pictures are broken locally | `.env` must have `APP_URL=http://localhost:8088`. Then run `php artisan storage:link` in the container. |
| Port 8088 is in use | Change both `APP_PORT` and `APP_URL` in `.env`, clear the caches, then run `docker compose -f compose.local.yaml up -d web`. |
| A change on the live site does not show | Clear the live page cache: `php8.3 artisan responsecache:clear`, run as the deploy user. |
| A payment method is missing at checkout | Open **Payment methods** and read the **Needs attention** box. |
