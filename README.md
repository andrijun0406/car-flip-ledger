# Car Flip Ledger

A mobile-friendly PHP and MySQL ledger for the Andri–Ovan used-car partnership. Ovan can add purchases, expenses, sales, and capital movements; Andri can also edit or delete historical transactions, change vehicle profit splits, and review or export financial reports.

## Requirements

- PHP 8.0+ with PDO MySQL, `mbstring`, and `fileinfo`
- MySQL 8+
- A web server that serves PHP from this directory
- Internet access in the browser for Chart.js

## Installation

1. Copy `config.example.php` to `config.php`, then set the MySQL host, database name, username, and password.
2. Import `database.sql` into MySQL. The script creates and selects `car_flip_db`, then creates the tables and seeds the ledger. **It drops existing `users`, `vehicles`, and `transactions` tables in that database**, so import it only into a fresh database or after backing up existing data.
3. If you use a database name other than `car_flip_db`, update `DB_NAME` in `config.php` to match.
4. Serve the project root using PHP’s development server:

   ```sh
   php -S localhost:8000
   ```

5. Open <http://localhost:8000>.

For an existing installation, do not re-import `database.sql` because it recreates the tables and seed data. Back up the database, then apply only the schema updates that are not already present:

```sql
ALTER TABLE vehicles ADD COLUMN photo_path VARCHAR(255) NULL DEFAULT NULL AFTER ovan_split;
ALTER TABLE transactions ADD COLUMN cost_category VARCHAR(32) NOT NULL DEFAULT 'other' AFTER tx_type;
UPDATE transactions SET cost_category = 'purchase' WHERE tx_type = 'car_purchase';
ALTER TABLE users
    ADD COLUMN avatar_path VARCHAR(255) NULL DEFAULT NULL AFTER display_name,
    ADD COLUMN bank_name VARCHAR(100) NOT NULL DEFAULT '' AFTER avatar_path,
    ADD COLUMN bank_account_number VARCHAR(100) NOT NULL DEFAULT '' AFTER bank_name,
    ADD COLUMN bank_account_holder VARCHAR(120) NOT NULL DEFAULT '' AFTER bank_account_number;
```

Ensure PHP can write to `uploads/vehicles/` and `uploads/avatars/`. Optional local showcase photos can be placed at `assets/images/showcase/granmax`, `agya`, `sigra`, and `avanza` with `.jpg`, `.webp`, or `.png` extensions; styled local SVG cards appear automatically when those photos are absent. The ledger uses `assets/images/placeholder-car.svg` until a vehicle photo is uploaded. English / Bahasa Indonesia preference is stored in the browser as `cfl_lang`.

## Temporary seed accounts

Both seeded accounts currently use the temporary password **`password`**:

| Username | Role |
| --- | --- |
| `andri` | Administrator |
| `ovan` | Partner |

Change both passwords before deploying this application or entering live data. The seed stores a bcrypt hash, not the plaintext password. To generate a replacement hash with PHP, run `php -r "echo password_hash('your-new-password', PASSWORD_BCRYPT), PHP_EOL;"` and update the matching `users.password_hash` value in MySQL.

## Roles and accounting

- Both roles can record new transactions. Only administrators can edit/delete transaction history or change vehicle profit splits. Each user can manage their own profile photo, bank details, and password.
- A purchase creates its vehicle and purchase transaction together. Expenses and sales are limited to unsold vehicles. Recording a sale marks its vehicle sold; deleting the sale restores it to unsold.
- Vehicle cost includes purchase and categorized expense transactions; categories do not change the accounting totals. Net profit is sale proceeds less cost. Shares use the vehicle’s Andri/Ovan percentages.
- Capital movements are recorded against Andri. The report shows Andri’s net capital plus realized profit share as equity, and unsold vehicle funding grouped by Andri, Ovan, and the business pool.
- The seed follows the `Sep - Oct 2026` workbook sheet. That sheet leaves the Sigra 2016 sale date blank, so its prior estimated date (`2025-05-18`) is retained.

## Security notes

The application uses PHP sessions, CSRF tokens for state-changing API requests, prepared PDO statements, and role checks on protected endpoints. Keep `config.php` private and configure HTTPS in production so session cookies are secure. Back up the database regularly. Vehicle and profile photos are limited to JPEG, PNG, or WebP images up to 5 MB and are stored under `uploads/vehicles/` and `uploads/avatars/`; `uploads/.htaccess` blocks script execution on Apache-compatible hosts.
