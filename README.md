# Smart City Transit Locker Network

> IS226 Web Information Systems project for managing transit-station luggage lockers through a PHP and MySQL admin panel.

---

## System Overview

Smart City Transit Locker Network is a web-based administration system for managing commuter locker rentals across transit stations. The application lets administrators maintain master records, process rental transactions, handle maintenance issues, and generate operational reports.

The current implementation includes:

- 5 full CRUD record modules: stations, users, locker categories, maintenance staff, and locker units
- 1 contract records module used to view and manage rental agreements
- 6 transaction and audit tables supporting booking, returns, extensions, cancellations, maintenance tickets, and user issue reports
- 5 built-in reports with time-based filtering and CSV export

---

## Technology Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, Bootstrap 5.3, Bootstrap Icons, Chart.js |
| Backend | PHP 8.1+ using procedural mysqli |
| Database | MySQL 8.0 with InnoDB, foreign keys, and ENUM fields |
| Server | Apache via XAMPP |
| Authentication | PHP sessions with bcrypt password hashing |

---

## Key Behaviors

- Locker statuses in the actual system are `Available`, `Occupied`, and `Out of Service`
- Contract statuses are `Active`, `Completed`, `Cancelled`, `Overdue`, and `Extended`
- Only active users can book lockers
- Users with overdue contracts cannot create new bookings
- Overdue contracts cannot be extended or cancelled
- Late returns apply a 1.5x penalty based on the overdue period
- Cancellation penalties can be settled from the user details flow, not from a standalone Transactions menu page

---

## Setup Instructions

### Prerequisites

1. Install XAMPP or an equivalent Apache, PHP, and MySQL stack.
2. Start Apache and MySQL.
3. Place the project in your web root.

Recommended path on Windows:

`C:\xampp\htdocs\smart-locker\`

### Step 1: Import the Database

Using phpMyAdmin:

1. Open `http://localhost/phpmyadmin`
2. Choose Import
3. Select `database/setup.sql`
4. Run the import

This creates the `smart_locker_db` database, all required tables, the default admin account, and sample data.

Using the MySQL command line:

```bash
mysql -u root -p < database/setup.sql
```

### Step 2: Verify Database Configuration

The default database settings are in `config/database.php`:

| Constant | Default Value |
|----------|---------------|
| `DB_HOST` | `localhost` |
| `DB_USER` | `root` |
| `DB_PASS` | empty |
| `DB_NAME` | `smart_locker_db` |

Update these values only if your local MySQL setup is different.

### Step 3: Launch the Application

Open:

`http://localhost/smart-locker/`

Default login:

| Field | Value |
|-------|-------|
| Username | `admin` |
| Password | `admin123` |

### Step 4: Verify Installation

You can check database readiness using:

`http://localhost/smart-locker/check_db.php`

This script verifies that all expected tables exist.

---

## Project Structure

```text
smart-locker/
├── index.php
├── dashboard.php
├── logout.php
├── check_db.php
├── README.md
├── USER_MANUAL.md
├── TECHNICAL_DOCUMENTATION.md
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   └── functions.php
├── css/
│   ├── bootstrap.min.css
│   ├── bootstrap-icons.css
│   ├── style.css
│   └── fonts/
├── js/
│   ├── bootstrap.bundle.min.js
│   └── chart.min.js
├── img/
├── database/
│   └── setup.sql
├── records/
│   ├── stations.php
│   ├── station_add.php
│   ├── station_edit.php
│   ├── station_delete.php
│   ├── station_view.php
│   ├── users.php
│   ├── user_add.php
│   ├── user_edit.php
│   ├── user_delete.php
│   ├── user_view.php
│   ├── locker_sizes.php
│   ├── locker_size_add.php
│   ├── locker_size_edit.php
│   ├── locker_size_delete.php
│   ├── locker_size_view.php
│   ├── staff.php
│   ├── staff_add.php
│   ├── staff_edit.php
│   ├── staff_delete.php
│   ├── staff_view.php
│   ├── lockers.php
│   ├── locker_add.php
│   ├── locker_edit.php
│   ├── locker_delete.php
│   ├── locker_view.php
│   ├── contracts.php
│   ├── contract_edit.php
│   └── contract_view.php
├── transactions/
│   ├── book_locker.php
│   ├── return_locker.php
│   ├── extend_rental.php
│   ├── cancel_booking.php
│   ├── create_ticket.php
│   ├── resolve_ticket.php
│   ├── settle_penalty.php
│   ├── get_lockers.php
│   ├── get_station_staff.php
│   ├── get_user_locker.php
│   └── get_user_report.php
└── reports/
    ├── maintenance_report.php
    ├── occupancy_report.php
    ├── revenue_report.php
    ├── staff_performance_report.php
    └── user_activity_report.php
```

---

## Modules

### Records

| Module | Purpose |
|--------|---------|
| Stations | Manage transit station records and operating status |
| Users | Manage commuter accounts and user status |
| Locker Categories | Manage locker dimensions and hourly or daily pricing |
| Maintenance Staff | Manage staff assignments and availability |
| Locker Units | Manage individual locker inventory |
| Contracts | View rental agreements created through booking transactions |

### Transactions

| Transaction | Description |
|-------------|-------------|
| Book Locker | Creates a contract, updates locker status, and logs the booking |
| Checkout / Return Locker | Completes the contract, calculates late fees, and logs the return |
| Extend Locker Rental | Extends the end date, updates total amount, and logs the extension |
| Cancel Booking | Cancels a valid active rental, frees the locker, and logs refund data |
| Create Maintenance Ticket | Creates a maintenance ticket and marks the locker out of service |
| Resolve Maintenance | Updates ticket status and restores locker availability when allowed |

Note: `settle_penalty.php` exists in the codebase, but it is a backend action used from the user details page rather than a normal Transactions dropdown page.

### Reports

| Report | Grouping |
|--------|----------|
| Revenue Report | Per station |
| User Engagement Report | Per user |
| Staff Performance Report | Per staff member |
| Locker Utilization Report | Per locker category |
| Maintenance Incident Report | Per station |

All report pages support year filtering, optional month and day filters, search, pagination, CSV export, and Chart.js visualizations.

---

## Database Summary

The current schema contains 13 tables.

### Core and Record Tables

- `users`
- `stations`
- `locker_categories`
- `lockers`
- `contracts`
- `maintenance_staff`

### Transaction and Audit Tables

- `bookings`
- `returns`
- `extensions`
- `cancellations`
- `maintenance_tickets`
- `user_reports`

### Authentication Table

- `admin_users`

---

## Security and Validation

- Session-based authentication is required on protected pages
- Password verification uses `password_verify()` against bcrypt hashes
- CSRF tokens are used on form submissions
- User input is sanitized before query use
- Critical writes use prepared statements
- Session cookies are configured with `HttpOnly`, `SameSite=Lax`, and strict session settings

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| Database connection error | Make sure MySQL is running and the credentials in `config/database.php` are correct |
| Missing tables | Re-import `database/setup.sql` |
| Login fails for default admin | Confirm the `admin_users` table was imported and contains the default admin record |
| Styles or scripts do not load | Open the app through `http://localhost/smart-locker/` instead of opening files directly |
| Protected page redirects to login | Session may have expired; log in again |
| Blank page or server error | Check Apache and PHP error logs in your XAMPP environment |

---

## Notes

- Local bundled assets are used for Bootstrap, Bootstrap Icons, and Chart.js
- The setup script inserts a default admin account and sample data
- `check_db.php` is available as a quick installation verification tool
- Additional detailed references are available in `USER_MANUAL.md` and `TECHNICAL_DOCUMENTATION.md`
# Smart City Transit Locker Network

> **IS226 Web Information Systems** — Web-based locker rental management system for transit stations.

---

## System Overview

A web-based locker rental management system for transit stations. Commuters can rent lockers at train/LRT/MRT stations to securely store luggage. The system manages users, stations, locker sizes, individual lockers, maintenance staff, and rental contracts.

## Technology Stack

| Layer | Technology |
|-------|-----------|
| **Frontend** | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons |
| **Backend** | PHP 8.1+ (procedural style with mysqli) |
| **Database** | MySQL 8.0 (InnoDB, foreign keys, ENUM types) |
| **Server** | Apache (via XAMPP) |
| **Auth** | PHP Sessions + bcrypt password hashing |

---

## Setup Instructions

### Prerequisites

1. Download and install [XAMPP](https://www.apachefriends.org/).
2. Make sure **Apache** and **MySQL** services are running in XAMPP Control Panel.

### Step 1: Copy Project Files

Copy the entire project folder to your XAMPP `htdocs` directory:

- **Windows:** `C:\xampp\htdocs\smart-locker\`
- **Mac:** `/Applications/XAMPP/htdocs/smart-locker/`
- **Linux:** `/opt/lampp/htdocs/smart-locker/`

### Step 2: Create the Database

**Option A — Using phpMyAdmin (Recommended):**

1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click the **Import** tab at the top.
3. Click **Choose File** and select: `database/setup.sql`
4. Click **Go** to execute.
5. The database `smart_locker_db` will be created with all tables and 100+ sample records per core table.

**Option B — Using MySQL Command Line:**

```bash
mysql -u root -p < database/setup.sql
```

### Step 3: Configure Database Connection

Open `config/database.php` and update the following constants if your MySQL credentials differ:

| Constant | Default Value | Description |
|----------|--------------|-------------|
| `DB_HOST` | `localhost` | MySQL host |
| `DB_USER` | `root` | MySQL username |
| `DB_PASS` | *(empty)* | MySQL password |
| `DB_NAME` | `smart_locker_db` | Database name |

### Step 4: Run the Application

1. Make sure Apache and MySQL are running in XAMPP Control Panel.
2. Open your web browser.
3. Navigate to: `http://localhost/smart-locker/`

### Step 5: Login

| Field | Value |
|-------|-------|
| **Username** | `admin` |
| **Password** | `admin123` |

---

## Project Structure

```
smart-locker/
├── index.php                          Login page
├── dashboard.php                      Dashboard with stats & quick actions
├── logout.php                         Session destroy & redirect
├── config/
│   └── database.php                   DB connection, BASE_URL, session, auth
├── includes/
│   ├── header.php                     HTML head, navbar, flash messages
│   ├── footer.php                     Footer, Bootstrap JS
│   └── functions.php                  Helper functions (sanitize, format, etc.)
├── css/
│   └── style.css                      Custom styles on top of Bootstrap
├── database/
│   └── setup.sql                      Full schema + stored procedures + sample data
├── records/                           CRUD pages (5 files per module)
│   ├── stations.php ... station_view.php        Stations
│   ├── users.php ... user_view.php              Users
│   ├── locker_sizes.php ... locker_size_view.php Locker Categories
│   ├── staff.php ... staff_view.php             Maintenance Staff
│   ├── lockers.php ... locker_view.php          Locker Units
│   └── contracts.php, contract_view/edit.php
├── transactions/                      Transaction pages
│   ├── book_locker.php                Book Locker
│   ├── return_locker.php              Checkout / Return
│   ├── extend_rental.php              Extend Rental
│   ├── cancel_booking.php             Cancel Booking
│   ├── create_ticket.php              Create Maintenance Ticket
│   ├── resolve_ticket.php             Resolve Maintenance
│   ├── settle_penalty.php             Settle Penalty
│   ├── get_lockers.php                AJAX: available lockers by station
│   ├── get_station_staff.php          AJAX: staff by station
│   ├── get_user_locker.php            AJAX: lockers rented by user
│   └── get_user_report.php            AJAX: pending reports for locker
└── reports/                           Report pages (time-dimension filtering)
    ├── maintenance_report.php         Maintenance Incident Report
    ├── revenue_report.php             Revenue Report
    ├── user_activity_report.php       User Engagement Report
    ├── staff_performance_report.php   Staff Performance Report
    └── occupancy_report.php           Locker Utilization Report
```

---

## System Features

### Core Records Management (5 Tables — Full CRUD)

| # | Module | Assigned To | View With Related Records |
|---|--------|-------------|--------------------------|
| 1 | **Transit Stations** | Blazhievskii | Locker units at the station |
| 2 | **Users (Commuters)** | Castillo | Rental contracts they booked |
| 3 | **Locker Categories** | Reynalda | Locker units under that category |
| 4 | **Maintenance Staff** | Salim | Maintenance tickets they resolved |
| 5 | **Locker Units** | Saltat | Rental history (users who rented it) |

### Transactions (6 Multi-Table Operations)

| # | Transaction | Description | Assigned To |
|---|------------|-------------|-------------|
| 1 | **Book Locker** | Validates user → calculates cost → creates contract → updates locker → logs booking | Castillo |
| 2 | **Checkout / Return** | Checks late fee (1.5× penalty) → completes contract → frees locker → logs return | Saltat |
| 3 | **Extend Rental** | Calculates extension cost → pushes end date → updates total → logs extension | Blazhievskii |
| 4 | **Cancel Booking** | 80% refund / 20% fee → cancels contract → frees locker → logs cancellation | Castillo |
| 5 | **Create Maintenance Ticket** | Assigns staff → inserts ticket → sets locker Out of Service | Reynalda |
| 6 | **Resolve Maintenance** | Updates ticket → resolution notes → sets locker back to Available | Salim |

### Reports (5 Reports with Time-Dimension Filtering)

All reports support filtering by **Year**, **Month**, and/or **Day**.

| # | Report | Groups By | Assigned To |
|---|--------|-----------|-------------|
| 1 | **Maintenance Incident Report** | Per station — broken locker reports & avg resolution time | Blazhievskii |
| 2 | **Revenue Report** | Per station — total & average rental fees | Castillo |
| 3 | **User Engagement Report** | Per user — rental transactions & total spent | Reynalda |
| 4 | **Staff Performance Report** | Per staff — tickets resolved & avg resolution hours | Salim |
| 5 | **Locker Utilization Report** | Per category — completed rentals & hours occupied | Saltat |

---

## Database Tables

### Core Tables

| Table | Key Fields |
|-------|-----------|
| `users` | user_id, commuter_number, last_name, first_name, email_address, phone_number, address, status |
| `stations` | station_id, station_code, station_name, address, city, operating_hours, status |
| `locker_categories` | category_id, category_code, size_name, width/height/depth_cm, hourly_rate, daily_rate, status |
| `maintenance_staff` | staff_id, staff_number, last_name, first_name, email, shift_schedule, station_id, status |
| `lockers` | locker_id, locker_code, station_id, category_id, floor_number, locker_number, status |

### Supporting & Transaction Tables

| Table | Purpose |
|-------|---------|
| `contracts` | Rental agreements (user ↔ locker) — created by Book Locker transaction |
| `bookings` | Audit log for Book Locker transactions |
| `returns` | Audit log for Checkout/Return transactions (includes penalty info) |
| `extensions` | Audit log for Extend Rental transactions |
| `cancellations` | Audit log for Cancel Booking transactions (includes refund info) |
| `maintenance_tickets` | Maintenance issues, assignments, and resolution tracking |
| `user_reports` | Commuter-submitted issue reports |
| `admin_users` | Administrator login accounts (bcrypt hashed passwords) |

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| "Connection failed" error | Make sure MySQL is running in XAMPP and credentials in `config/database.php` are correct |
| "Table doesn't exist" error | Re-import `database/setup.sql` via phpMyAdmin |
| Blank page or 500 error | Check Apache error log; ensure PHP is enabled and project is in `htdocs` |
| CSS/styles not loading | Access via `http://localhost/smart-locker/` — not as a local file |
| Login not working | Re-import `setup.sql` or manually insert a new admin via phpMyAdmin |

---

## Notes

- Bootstrap 5.3 and Chart.js are bundled locally — **no internet connection required**.
- Sample data is generated using MySQL stored procedures during setup.
- Each core table has **100+ sample records** for demonstration.
- Architecture: **Presentation (PHP/HTML) → Logic (PHP) → Data (MySQL)**
- The system includes WCAG accessibility features (focus indicators, aria labels, skip links, `prefers-reduced-motion`).
