# Car Flip Ledger

A mobile-friendly PHP and MySQL ledger for the Andri–Ovan used-car partnership. Ovan can add purchases, expenses, sales, and capital movements; Andri can also edit or delete historical transactions, change vehicle profit splits, and review or export financial reports.

## Requirements

- PHP 8.0+ with PDO MySQL
- MySQL 8+
- A web server that serves PHP from this directory
- Internet access in the browser for Chart.js and the optional Google Fonts stylesheet

## Installation

1. Copy `config.example.php` to `config.php`, then set the MySQL host, database name, username, and password.
2. Import `database.sql` into MySQL. The script creates and selects `car_flip_db`, then creates the tables and seeds the ledger. **It drops existing `users`, `vehicles`, and `transactions` tables in that database**, so import it only into a fresh database or after backing up existing data.
3. If you use a database name other than `car_flip_db`, update `DB_NAME` in `config.php` to match.
4. Serve the project root using PHP’s development server:

   ```sh
   php -S localhost:8000
   ```

5. Open <http://localhost:8000>.

## Temporary seed accounts

Both seeded accounts currently use the temporary password **`password`**:

| Username | Role |
| --- | --- |
| `andri` | Administrator |
| `ovan` | Partner |

Change both passwords before deploying this application or entering live data. The seed stores a bcrypt hash, not the plaintext password. To generate a replacement hash with PHP, run `php -r "echo password_hash('your-new-password', PASSWORD_BCRYPT), PHP_EOL;"` and update the matching `users.password_hash` value in MySQL.

## Roles and accounting

- Both roles can record new transactions. Only administrators can edit/delete transaction history or change vehicle profit splits.
- A purchase creates its vehicle and purchase transaction together. Expenses and sales are limited to unsold vehicles. Recording a sale marks its vehicle sold; deleting the sale restores it to unsold.
- Vehicle cost includes purchase and repair transactions; net profit is sale proceeds less cost. Shares use the vehicle’s Andri/Ovan percentages.
- Capital movements are recorded against Andri. The report shows Andri’s net capital plus realized profit share as equity, and unsold vehicle funding grouped by Andri, Ovan, and the business pool.
- The supplied ledger includes all requested amounts. For historical entries whose exact date was not provided, the seed uses estimated dates to preserve a usable chronological ledger; replace those dates with the source ledger’s exact dates when available.

## Security notes

The application uses PHP sessions, CSRF tokens for state-changing API requests, prepared PDO statements, and role checks on protected endpoints. Keep `config.php` private and configure HTTPS in production so session cookies are secure. Back up the database regularly.
