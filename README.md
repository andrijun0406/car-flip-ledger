# Car Flip Ledger

A lightweight, mobile-friendly ledger for a two-partner used-car business. Track inventory from purchase to sale, record each car's costs, and review partner-specific reporting in one place.

The interface supports **English and Bahasa Indonesia**. The PHP and MySQL application is designed to run locally with Laragon or on a PHP-compatible host such as Hostinger.

## Features

- **Vehicle inventory:** manage cars, photos, paperwork details, and unsold stock.
- **Per-car history:** record purchases, categorized expenses, and sales; edit entries and backdate transactions.
- **Partner roles:** dealer-partners manage vehicles and vehicle transactions; investors can also manage capital movements and profit splits.
- **Reports:** review stock, invested costs, sale performance, profit shares, and export CSV files.
- **Profile settings:** update a profile photo, password, and bank details.
- **Bilingual interface:** switch between English and Bahasa Indonesia; the preference is saved in the browser.
- **Photo fallbacks:** local showcase illustrations and a vehicle placeholder are used when photos are unavailable.

## Requirements

- PHP 8.0+ with PDO MySQL, `mbstring`, and `fileinfo`
- MySQL 8+ or MariaDB 10.4+
- Apache, Nginx, LiteSpeed, or another web server configured to run PHP
- Browser access to the internet for the Chart.js reporting library

## Quick start

1. **Get the project.**

   ```sh
   git clone https://github.com/andrijun0406/car-flip-ledger.git
   cd car-flip-ledger
   ```

2. **Configure the database connection.** Copy `config.example.php` to `config.php`, then set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` for your MySQL server. The default database name is `car_flip_db`.

3. **Import the fresh-install database.** From the project root, run:

   ```sh
   mysql -u root -p < db-migration/database.sql
   ```

   This script creates the database, tables, demo accounts, and sample ledger data. **It drops and recreates the `users`, `vehicles`, and `transactions` tables. Only run it on a new database or after backing up data you are willing to replace.** If you use another database name, update the `CREATE DATABASE` and `USE` statements in the SQL file as well as `DB_NAME` in `config.php`.

4. **Start the local PHP server** from the project root:

   ```sh
   php -S 127.0.0.1:8000
   ```

   Then open <http://127.0.0.1:8000>.

5. **Replace the demo passwords before entering live data or exposing the site to the internet.** The fresh-install SQL seeds `andri` (investor/admin) and `ovan` (dealer-partner) with a shared temporary password. Sign in and change each password in Profile, or remove/reset the demo accounts before deployment.

PHP must be able to write to `uploads/vehicles/` and `uploads/avatars/`. The folders are included in the repository. Uploaded images must be JPEG, PNG, or WebP and no larger than 5 MB.

## Existing databases

Do not import either full-install SQL file into a database containing data you need: both scripts drop and recreate the ledger tables. Back up the database first, then apply only the schema migrations you still need. The migration statements are documented as comments at the top of [`db-migration/database.sql`](db-migration/database.sql). Do not run a migration twice; several statements add columns that already exist in newer installations.

## Hosting deployment

For Hostinger, create a MySQL database and user in the hosting control panel, set those credentials in `config.php`, then import [`db-migration/database-hostinger.sql`](db-migration/database-hostinger.sql) into the selected database using phpMyAdmin. This is also a destructive full-install script: it drops the ledger tables before recreating them. Do not use it as an upgrade script.

Before going live:

- Change or remove the seeded demo accounts and use unique, strong passwords.
- Serve the application over HTTPS and keep `config.php` and database credentials private.
- Ensure PHP can write to both upload directories.
- Keep uploaded scripts from executing. `uploads/.htaccess` provides this protection on Apache-compatible hosts; configure equivalent restrictions if your host does not honor `.htaccess`.
- Back up the database and uploaded files regularly.

The built-in PHP server is for local development only, not production hosting.

## Roles and accounting

| Role | Capabilities |
| --- | --- |
| Dealer-partner (`partner`) | Manage vehicles, vehicle details, and purchase, expense, and sale transactions, including backdated entries. View dealer-partner reports. |
| Investor (`admin`) | All dealer-partner capabilities, plus capital-in/out management, profit-split editing, investor reports, and CSV exports. |

Each car's cost is its purchase amount plus its expense transactions. Expense categories describe costs but do not change the accounting calculation. Profit is sale proceeds minus total cost, then split using that vehicle's configured percentages. Capital movements are recorded against the investor; investor equity reflects net capital movements plus realized investor profit share.

A purchase creates its vehicle and purchase transaction together. Vehicle sold status and dates are synchronized from the transaction history, so correcting or deleting sale history updates the vehicle accordingly.

## Security

The application uses PHP sessions, CSRF checks for state-changing requests, prepared database statements, and role checks in its APIs. Uploaded photos are validated server-side and stored with randomized names.

## License

This project is released under the [MIT License](LICENSE).
