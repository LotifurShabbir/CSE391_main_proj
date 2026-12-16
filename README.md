# Multi-Store Inventory & Asset Management System

A Laravel app for tracking equipment across several store branches. Each asset gets a permanent, branch-specific tag (`DHK-0001`, `CTG-0001` …). Access is role-based, and every change is written to an audit log.

**Stack:** Laravel 13 · PHP 8.3+ · MySQL 8 · Blade · Bootstrap 5.3 (CDN) · `public/css/app.css` · vanilla JavaScript.

---

## 1. Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Set the database in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory_db
DB_USERNAME=root
DB_PASSWORD=
```

Create the database once, then build the tables and load the demo data:

```bash
mysql -u root -e "CREATE DATABASE inventory_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate:fresh --seed
php artisan serve            # http://127.0.0.1:8000
```

No migrations at hand? `database/inventory_db.sql` is the same result as a fresh `migrate:fresh --seed`, ready to import:

```bash
mysql -u root inventory_db < database/inventory_db.sql
```

### Demo accounts

Every account uses the password `password123`.

| Email | Role | Store | Notes |
|---|---|---|---|
| `hq@inventory.test` | HQ Admin | all stores | sees and does everything |
| `manager.dhk@inventory.test` | Store Manager | Dhaka (DHK) | |
| `manager.ctg@inventory.test` | Store Manager | Chattogram (CTG) | |
| `staff.dhk@inventory.test` | Store Staff | Dhaka (DHK) | has 2 assets on loan |
| `staff.ctg@inventory.test` | Store Staff | Chattogram (CTG) | has 1 asset on loan |
| `pending.staff@inventory.test` | Store Staff | Dhaka (DHK) | not approved yet, so sign-in is refused |

The login page has a "Demo accounts" panel that fills these in for you. It only appears when `APP_ENV=local`.

### Who can do what

| | HQ Admin | Store Manager | Store Staff |
|---|---|---|---|
| See assets | all stores | own store | only assets loaned to them |
| Add / edit assets | ✔ | own store | — |
| Delete assets | ✔ | — | — |
| Manage users | everyone | staff in own store | — |
| Approve registrations | ✔ | own store | — |
| Loans, transfers, audit log, import & export | all stores | own store | own loans only |
| Stores, departments | ✔ | — | — |

---

## 2. The database

### Tables

| Table | What it stores | Filled by seeder | Written by the app |
|---|---|---|---|
| `roles` | the three access levels | RoleSeeder | — (read-only) |
| `stores` | branches; `store_code` is the tag prefix | StoreSeeder | Stores → Add / Edit / Activate |
| `users` | accounts (role + store) | UserSeeder | Register page, Users → Add / Edit / Approve, bulk import |
| `departments` | the "Department in charge" list | DepartmentSeeder | Departments → Add / Rename / Activate |
| `asset_tag_sequences` | one counter per store | StoreSeeder, AssetSeeder | Stores → Add, Assets → Add |
| `assets` | the inventory (soft-deleted, never erased) | AssetSeeder | Assets → Add / Edit / Delete / Decommission, bulk import |
| `asset_loans` | loans to staff and returns | AssetLoanSeeder | Loans → New loan / Return |
| `asset_transfers` | 2-step transfers between stores | — | Transfers → New / Accept / Reject |
| `audit_logs` | who did what, with old → new values | AssetSeeder, AssetLoanSeeder | every create / edit / approve / delete / loan / transfer / import |

Laravel also creates its own tables (`sessions`, `cache`, `jobs`, `migrations`, …). The app's features don't use them.

### Seed data

`php artisan migrate:fresh --seed` drops every table, runs the migrations, then runs these seeders in order:

1. **RoleSeeder** fills `roles` (3 rows).
2. **StoreSeeder** fills `stores` (DHK, CTG, SYL) and adds one `asset_tag_sequences` row per store.
3. **UserSeeder** fills `users` with the 6 demo accounts above.
4. **DepartmentSeeder** fills `departments` (5 rows).
5. **AssetSeeder** adds 29 fixed assets (DHK 12, CTG 9, SYL 8) and one `asset.created` audit entry for each. SYL-0008 is decommissioned.
6. **AssetLoanSeeder** adds 4 loans: 3 still active (the asset is marked `on_loan`) and 1 returned. Each loan is logged.

The seeded rows are fixed, so tags, names and loans come out the same every time. Only the timestamps change. Assets are created through the same code as the **Add asset** screen. `AssetTagGenerator` hands out the tags and `AuditLogger` writes the history, so the seeded data looks exactly like data entered by hand.

When seeding finishes, the terminal prints a table of row counts.

### What each action writes

| Action in the app | Database writes |
|---|---|
| Register (public page) | `users` INSERT with `is_active = 0`; `audit_logs` INSERT `user.registered` |
| Approve an account | `users` UPDATE `is_active = 1`; `audit_logs` INSERT `user.activated` |
| Add a store | `stores` INSERT; `asset_tag_sequences` INSERT (`last_number = 0`); `audit_logs` INSERT |
| Add an asset | `asset_tag_sequences` UPDATE `last_number + 1` (the row is locked); `assets` INSERT; `audit_logs` INSERT |
| Edit an asset | `assets` UPDATE of the changed fields; `audit_logs` INSERT with old → new values |
| Delete an asset (HQ) | `assets` UPDATE `deleted_at` (soft delete); `audit_logs` INSERT |

---

## 3. Inspecting the data

### a) Sequel Ace (macOS, free)

1. Make sure MySQL is running: `brew services start mysql`.
2. Open Sequel Ace and choose the **Standard** tab.
3. Fill in:

   | Field | Value |
   |---|---|
   | Host | `127.0.0.1` |
   | Port | `3306` |
   | Username | `root` |
   | Password | *(leave blank)* |
   | Database | `inventory_db` |

4. Click **Connect**. Pick a table on the left, then switch between **Content** (rows) and **Structure** (columns, keys and indexes).

**Demo tip:** keep Sequel Ace open next to the browser. Add an asset or approve the pending account, then press **⌘R** in Sequel Ace. New rows appear in `assets`, `asset_tag_sequences` and `audit_logs`.

TablePlus works the same way: new **MySQL** connection, same values.

### b) MySQL command line

```bash
mysql -u root inventory_db
```

```sql
SHOW TABLES;
DESCRIBE assets;

-- row count per table
SELECT table_name, table_rows
  FROM information_schema.tables
 WHERE table_schema = 'inventory_db';

-- every asset with its store and department
SELECT a.asset_tag, a.equipment_name, s.store_code, d.name AS department, a.status
  FROM assets a
  JOIN stores s ON s.id = a.store_id
  JOIN departments d ON d.id = a.department_id
 ORDER BY a.asset_tag;

-- the tag counters
SELECT s.store_code, t.last_number
  FROM asset_tag_sequences t JOIN stores s ON s.id = t.store_id;

-- the latest audit entries
SELECT id, action_type, user_id, asset_id, remarks, created_at
  FROM audit_logs ORDER BY id DESC LIMIT 10;
```

`information_schema.table_rows` is an estimate for InnoDB tables. Use `SELECT COUNT(*) FROM assets;` for an exact count.

---

## 4. Deploying on cPanel / shared hosting

### Step 1 — Create the database and user

1. In cPanel, open **MySQL® Database Wizard**.
2. Create a database, e.g. `inventory`. cPanel adds your account prefix, so the real name becomes something like `cpuser_inventory`.
3. Create a user, e.g. `invapp`, which becomes `cpuser_invapp`. Give it a strong password.
4. Grant the user **ALL PRIVILEGES** on the database.
5. Write down the full prefixed names. You need them in `.env`.

### Step 2 — Upload the code

1. Upload the project, but leave out `vendor/` and `.env`. Use Git™ Version Control, File Manager, or a zip.
2. Run `composer install --no-dev --optimize-autoloader` in the cPanel **Terminal** or over SSH.
3. Point the domain's document root at the project's **`public/`** folder. Do this in **Domains** or **Subdomains**.
4. If the document root can't be changed, put the contents of `public/` in `public_html/` and fix the two paths in `public_html/index.php`.

### Step 3 — Configure `.env`

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=localhost          # cPanel MySQL runs on the same server
DB_PORT=3306
DB_DATABASE=cpuser_inventory
DB_USERNAME=cpuser_invapp
DB_PASSWORD=the-password-from-step-1
```

Then run:

```bash
php artisan key:generate
php artisan config:cache
```

### Step 4 — Create the tables

**Option A, with SSH or Terminal (recommended):**

```bash
php artisan migrate --force          # tables only
php artisan db:seed --force          # add the demo data (optional)
```

**Option B, without SSH (phpMyAdmin import):**

1. Use `database/inventory_db.sql` from the project (tables + demo data). To ship your current local data instead, export it:

   ```bash
   mysqldump -u root --no-tablespaces inventory_db > inventory_db.sql
   ```

2. In cPanel, open **phpMyAdmin** and select the prefixed database on the left.
3. Open the **Import** tab, choose the `.sql` file, and click **Go**.

### Step 5 — Check it

- In phpMyAdmin, the database should list the 9 application tables plus Laravel's own tables. Browse `assets` and `audit_logs` to see rows.
- Open the site and sign in as `hq@inventory.test`. The overview figures should match the row counts in phpMyAdmin.
- If the site shows a 500 error, read `storage/logs/laravel.log`. Make sure `storage/` and `bootstrap/cache/` are writable (permissions 775).

---

## 5. Tests

```bash
php artisan test
```

Feature tests cover sign-in and registration, role-based access, user management, stores and departments, asset CRUD and tag generation, loans, transfers, decommissioning, the audit log, CSV exports and bulk imports. They run against an in-memory SQLite database (see `phpunit.xml`), so your MySQL data is never touched.
