# Uzima Borehole Drilling System

A PHP 8+ / MariaDB application designed for XAMPP. It supports a borehole drilling company and its branches through client and service registration, billing computation, payment recording and consolidated reporting.

## Documentation module names

The application uses the six module names exactly as stated in Chapter One of the project documentation:

1. **User Management and Login Module** — administrator account creation, account updates and deletion, login, roles, branch assignment and branch administration.
2. **Client Registration Module** — client details, client category, telephone number, borehole location and branch records.
3. **Service Registration Module** — drilling, pump, tank and plumbing service specifications and service requests.
4. **Billing and Computation Module** — survey and local authority fees, drilling, pump, tank and plumbing charges, VAT computation and invoice generation. Rate management is a supporting function within this module.
5. **Payment Recording Module** — payment entry, outstanding balances and printable receipts.
6. **Reporting Module** — consolidated reports for payable amounts, tax, balances and revenue by service and branch.

The dashboard is the system's landing page, not an additional module. Branch management is a supporting function under the **User Management and Login Module**. Rate management is a supporting function under the **Billing and Computation Module**.

## User roles

The system has exactly three roles:
- **Administrator** — manages accounts, branches, rates and system records; has full access.
- **Branch Staff** — works within the assigned branch, registers clients and service requests, generates bills, records payments and prints receipts.
- **Management** — views consolidated reports across branches without changing operational records.

There is no separate Billing Staff role. Branch Staff perform billing and payment recording.

## Requirements
- XAMPP with Apache, PHP 8+ and MariaDB/MySQL
- A modern web browser
- phpMyAdmin (included with XAMPP)

## Installation for a new database
1. Extract the `uzima_borehole_system` folder into `C:\xampp\htdocs\`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin`.
4. Select **Import**, choose `schema.sql` from this folder, and run the import. This creates the `uzima_borehole` database and starter records.
5. If your database username/password differs from the XAMPP defaults, update `DB_USER` and `DB_PASS` in `config.php`.
6. Visit `http://localhost/uzima_borehole_system/`.
7. Sign in with:
   - Username: `admin`
   - Password: `ChangeMe123!`
8. Immediately create another Administrator account with a strong password, verify that it can sign in, then deactivate or delete the starter account.
9. Open **Billing and Computation Module** and use **Manage rates** to replace every KES 0.00 placeholder with the company's approved charges before creating invoices.

## Updating an existing database safely
If you already imported an earlier version of the database, **do not import `schema.sql` again**. That file recreates the tables and will erase existing data. Instead:
1. Open phpMyAdmin and select the `uzima_borehole` database.
2. Open the **Import** tab.
3. Import `upgrade_existing_database.sql` from this folder. It safely updates the payment-user relationship so an account can be deleted without deleting historical payment records.
4. Replace the old application files with the updated files from this ZIP. Keep a backup of your existing project folder first.

## Account administration
The Administrator can edit each account's username, role and branch assignment. To change a password, enter a new password in the account's **New password** field; leave it blank to keep the existing password. Passwords must contain at least 10 characters. The Administrator can also activate, deactivate or delete accounts. The system prevents deletion/deactivation of the last active Administrator and prevents an Administrator from deleting or demoting the account currently in use. When an account is deleted, historical payment records remain and show that the account was deleted.

## Important configuration and assumptions
- VAT is set to 16% because the supplied project requirements specify 16%. Confirm the applicable tax treatment with the company/accountant before live use. Change `VAT_RATE` in `config.php` if the approved rate changes.
- Seed rates are all zero and marked as placeholders. The application does not invent drilling, pump, tank or plumbing prices.
- Depth bands are configured as `0-50`, `51-100`, `101-150`, and `151+`. The stored rate is interpreted as a **per-metre** charge multiplied by the measured depth.
- Tank installation is calculated as rate per metre of tank height. Plumbing is calculated using rate per metre of pipe plus rate per outlet.
- `bill_items` and the monetary columns in `bills` preserve the rate snapshot at bill creation. Existing invoices are not recalculated when rates change.
- Payments are manual records for cash, bank transfer or mobile money. No payment gateway is connected.
- Branch Staff can access records for their assigned branch. Administrator and Management have consolidated access where their role permits it.
- Management can view reports but cannot create or alter operational records.
- HTTPS must be configured at the Apache/server level for deployment beyond localhost. Local XAMPP HTTP is suitable for development only, not public production hosting.

## Security notes
- PDO prepared statements are used for database operations.
- Passwords are stored using PHP's `password_hash` and verified with `password_verify`.
- HTML output is escaped with `htmlspecialchars`.
- Forms use session CSRF tokens; sessions regenerate after login and expire after 15 minutes of inactivity.
- Restrict access to the local machine/network during development. Before public deployment, configure HTTPS, secure database credentials, backups, server hardening and an audit log.

## Main files
- `schema.sql` — database and initial seed records
- `upgrade_existing_database.sql` — safe migration for an already imported earlier database
- `config.php` — database connection and settings
- `auth.php` — session, CSRF, role and navigation helpers
- `login.php`, `logout.php` — authentication
- `users.php`, `branches.php` — User Management and Login Module and supporting branch administration
- `clients.php` — Client Registration Module
- `services.php` — Service Registration Module
- `billing.php`, `admin_rates.php` — Billing and Computation Module and supporting rate management
- `payments.php` — Payment Recording Module
- `reports.php` — Reporting Module
- `index.php` — dashboard landing page

## Navigation update

The authenticated interface now uses a responsive collapsible sidebar. Navigation is shown according to the signed-in role, highlights the current page, and displays the signed-in username, role and assigned branch (where applicable).

- **Administrator:** User Management and Login (including Branch Management), Client Registration, Service Registration, Billing and Computation (including Admin Rates Maintenance), Payment Recording and Reporting.
- **Branch Staff:** Client Registration, Service Registration, Billing and Computation, Payment Recording and Client Balance Statements. Branch-scoped records are used for the balance statement.
- **Management:** Consolidated Reports.

The interface labels omit the word “Module” while the six documented module names remain unchanged in the project documentation. System Logs and Settings are not linked in this version because those functions have not yet been implemented; this avoids presenting non-working menu links.


## Updated database and navigation

The supplied `schema.sql` now creates all 16 tables from the phpMyAdmin export: `branches`, `users`, `roles`, `clients`, `client_fees`, `service_requests`, `drilling_types`, `pump_types`, `depth_bands`, `rates`, `tank_rates`, `plumbing_rates`, `bills`, `bill_items`, `payments`, and `settings`. It preserves the seed values supplied in the export. The setup SQL drops and recreates these 16 tables, so export/backup any existing records before importing it.

The sidebar toggle is available on desktop and mobile. On desktop it collapses to an icon rail; on mobile it opens as an off-canvas overlay. The desktop expanded/collapsed preference is saved in browser local storage and reused on subsequent pages.

## Lookup-table integration update (December 2026)
The 16-table schema is retained. Service Registration now loads active drilling choices from `drilling_types`, active pump choices from `pump_types`, and available pipe types from `plumbing_rates`; the form maps those display names to the enum values stored in `service_requests`. Billing now reads category fees from `client_fees`, drilling deposits from `drilling_types`, pump costs from `pump_types`, per-metre depth charges from `depth_bands`, tank charges by capacity from `tank_rates`, plumbing charges by pipe type/diameter from `plumbing_rates`, outlet charges from `settings.outlet_rate`, and the tax percentage from `settings.tax_rate`. Admin Rates Maintenance edits these active pricing tables and settings.

The `rates` table remains in the database to preserve the supplied 16-table export and prior data, but the updated billing calculation uses the dedicated lookup tables above. Do not assume changing `rates` changes invoices. Initial pricing values are examples/placeholders where marked; verify them with the company before relying on them. The `roles` table is retained as a reference list; the current login authorization continues to use `users.role` as defined by the supplied schema.

## Interface upgrade (December 2026)

A visual and interactivity layer was added without changing any business logic or database structure.

- `assets/ui.css` and `assets/ui.js` are loaded after the original files (see `page_header()` / `page_footer()` in `auth.php`, and `login.php`). Delete those two links to revert to the previous look.
- Dashboard: time-aware greeting with live clock, animated stat cards, collection-progress ring (collected vs billed), quick-action buttons.
- Tables: live filter box (press `/`), click-to-sort columns, colour status badges (Paid, Partial, Unpaid, Pending, Billed, Active).
- Reports: Revenue by service is also drawn as animated bars.
- Feedback: success/warning messages appear as toasts; custom confirmation dialog for destructive buttons; loading state on submit; password show/hide; back-to-top button.
- Dark mode toggle in the top bar (remembered in the browser). Reduced-motion and print styles are respected.
