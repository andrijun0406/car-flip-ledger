# Car Flip Ledger

A mobile-friendly PHP and MySQL ledger for managing a two-partner used-car dealership and flipping operation. Dealer-partners manage vehicles and their purchase, expense, and sale history; investors additionally manage capital movements, profit splits, and investor reporting and exports.

## Requirements

- PHP 8.0+ with PDO MySQL, `mbstring`, and `fileinfo`
- MySQL 8+ (or MariaDB 10.4+)
- A web server that serves PHP from this directory (Apache, Nginx, LiteSpeed, or PHP's built-in server)
- Internet access in the browser for Chart.js

## Installation

1. Copy `config.example.php` to `config.php`, then set your MySQL host, database name, username, and password.
2. Import `db-migration/database.sql` into MySQL. The script creates and selects `car_flip_db` and creates the empty `users`, `vehicles`, and `transactions` tables. **It drops existing `users`, `vehicles`, and `transactions` tables in that database**, so import it only into a fresh database or after backing up existing data.
3. If you use a database name other than `car_flip_db`, update `DB_NAME` in `config.php` to match.
4. Create your initial **Investor (`admin`)** and **Dealer-Partner (`partner`)** user accounts in the `users` table. Generate a bcrypt password hash using PHP:

   ```sh
   php -r "echo password_hash('your-new-password', PASSWORD_BCRYPT), PHP_EOL;"
5. Then insert the accounts in MySQL:
```sql
    INSERT INTO users (username, password_hash, role, display_name) VALUES
    ('admin', '<PASTE_BCRYPT_HASH_HERE>', 'admin', 'Investor'),
    ('partner', '<PASTE_BCRYPT_HASH_HERE>', 'partner', 'Dealer Partner');
6. Serve the project root using PHP’s development server (or configure your web server document root):
    ```sh
    php -S localhost:8000
7. Open http://localhost:8000.
Ensure PHP can write to uploads/vehicles/ and uploads/avatars/. The ledger uses assets/images/placeholder-car.svg until a vehicle photo is uploaded. English / Bahasa Indonesia preference is stored in the browser as cfl_lang.

## Roles and accounting
Dealer-partners (partner): Can create, edit, and delete vehicles and vehicle transactions, including backdated dates and expense categories.

Investors (admin): Have all dealer-partner capabilities plus capital-in/out management, per-vehicle profit-split editing, investor reporting, and CSV exports.

Profiles: Each user can manage their own profile photo, bank details, and password.

Ledger synchronization: A purchase creates its vehicle and purchase transaction together. Recording a sale marks its vehicle sold; changing or deleting sale history re-synchronizes its status and dates from the ledger.

Profit & equity: Vehicle cost includes purchase and categorized expense transactions. Net profit is sale proceeds less cost, split according to each vehicle's configured profit-share percentages. Investor equity reflects net capital injections/withdrawals plus realized investor profit share.

## Security notes
The application uses PHP sessions, CSRF tokens for state-changing API requests, prepared PDO statements, and role checks on protected endpoints. Keep config.php private (it is excluded via .gitignore) and configure HTTPS in production so session cookies are secure. Back up the database regularly. Vehicle and profile photos are limited to JPEG, PNG, or WebP images up to 5 MB and are stored under uploads/vehicles/ and uploads/avatars/; uploads/.htaccess blocks script execution on Apache-compatible hosts.

## License
This project is licensed under the MIT License.
