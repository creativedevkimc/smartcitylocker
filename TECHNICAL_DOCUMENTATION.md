# Smart City Transit Locker Network — Technical Documentation

**IS226 Web Information Systems — Project Documentation**

*Last Updated: April 9, 2026*

---

## 1.0 Project Overview

| Item | Details |
|------|---------|
| **Project Title** | Smart City Transit Locker Network (Locker Rental System) |
| **Description** | A web-based information system that manages secure luggage storage lockers for commuters at train/transit stations. Administrators can manage users, stations, locker inventory, rental contracts, and generate business reports. |
| **Backend** | PHP 8.1+ (procedural style with mysqli) |
| **Database** | MySQL 8.0 (InnoDB engine, foreign keys, ENUM types) |
| **Frontend** | HTML5, Bootstrap 5.3, Bootstrap Icons |
| **Server** | Apache (XAMPP) |
| **Authentication** | PHP Sessions + bcrypt password hashing |
| **Login URL** | `http://localhost/smart-locker/` |
| **Default Username** | `admin` |
| **Default Password** | `admin123` |

---

## 2.0 Database Schema

The database `smart_locker_db` contains **13 tables** total:

- **6** Core Tables (5 record tables + 1 contract table)
- **6** Transaction/Log Tables (bookings, returns, extensions, cancellations, maintenance_tickets, user_reports)
- **1** Admin Authentication Table

### 2.1 Core Record Tables (CRUD Modules)

#### `users`

| Property | Details |
|----------|---------|
| **Purpose** | Stores commuter/customer information |
| **Assigned To** | Castillo, Jorhene Kim |
| **Primary Key** | `user_id` (AUTO_INCREMENT) |
| **Unique Fields** | `commuter_number` (e.g., CMT0001), `email_address` |
| **Fields** | last_name, first_name, email_address, phone_number, address, status, created_at, updated_at |
| **Status ENUM** | Active, Inactive, Suspended |
| **Sample Records** | 110+ |

#### `stations`

| Property | Details |
|----------|---------|
| **Purpose** | Transit stations where lockers are installed |
| **Assigned To** | Blazhievskii, Artem |
| **Primary Key** | `station_id` |
| **Unique Fields** | `station_code` (e.g., STN001) |
| **Fields** | station_code, station_name, address, city, operating_hours, status, created_at, updated_at |
| **Status ENUM** | Active, Inactive, Under Maintenance |
| **Sample Records** | 100+ |

#### `locker_categories`

| Property | Details |
|----------|---------|
| **Purpose** | Size categories with dimensions and pricing |
| **Assigned To** | Reynalda, Reynalen |
| **Primary Key** | `category_id` |
| **Unique Fields** | `category_code` (e.g., XS-S1, SM-P2) |
| **Fields** | category_code, size_name, description, width_cm, height_cm, depth_cm, hourly_rate, daily_rate, status, created_at, updated_at |
| **Status ENUM** | Active, Inactive |
| **Sample Records** | 100+ (5 sizes × 4 tiers × 5 zones) |

#### `lockers`

| Property | Details |
|----------|---------|
| **Purpose** | Individual locker units installed at stations |
| **Assigned To** | Saltat, Lady Lyne |
| **Primary Key** | `locker_id` |
| **Unique Fields** | `locker_code` |
| **Foreign Keys** | `station_id` → stations, `category_id` → locker_categories |
| **Fields** | locker_code, station_id, category_id, floor_number, locker_number, status, created_at, updated_at |
| **Status ENUM** | **Available, Occupied, Out of Service** |
| **Sample Records** | 120+ |

#### `maintenance_staff`

| Property | Details |
|----------|---------|
| **Purpose** | Maintenance personnel assigned to stations |
| **Assigned To** | Salim, Ben-Rasheed |
| **Primary Key** | `staff_id` |
| **Unique Fields** | `staff_number` (e.g., STF0001), `email_address` |
| **Foreign Keys** | `station_id` → stations (nullable) |
| **Fields** | staff_number, last_name, first_name, email_address, phone_number, shift_schedule, station_id, status, created_at, updated_at |
| **Shift Schedule** | VARCHAR(100) — examples: Morning, Afternoon, Night, Rotating, Weekend |
| **Status ENUM** | Active, Inactive, On Leave |
| **Sample Records** | 100+ |

### 2.2 Supporting Table

#### `contracts`

| Property | Details |
|----------|---------|
| **Purpose** | Rental agreements between users and lockers (created by Book transaction) |
| **Primary Key** | `contract_id` |
| **Unique Fields** | `contract_number` (e.g., CTR0001) |
| **Foreign Keys** | `user_id` → users, `locker_id` → lockers |
| **Fields** | contract_number, user_id, locker_id, start_datetime, end_datetime, actual_return_datetime, rental_type, total_amount, status, notes, created_at, updated_at |
| **Rental Type ENUM** | Hourly, Daily |
| **Status ENUM** | Active, Completed, Cancelled, Overdue, Extended |
| **Sample Records** | 120+ |

### 2.3 Transaction/Audit Log Tables

#### `bookings`
- **Purpose:** Logs every "Book Locker" transaction
- **Fields:** booking_id (PK), contract_id (FK), booking_datetime (DEFAULT CURRENT_TIMESTAMP), booked_by, remarks
- **Use Case:** Audit trail of all booking transactions

#### `returns`
- **Purpose:** Logs every "Checkout/Return Locker" transaction
- **Fields:** return_id (PK), contract_id (FK), return_datetime, condition_notes, penalty_amount, total_paid
- **Use Case:** Track returns, penalties, and payment records

#### `extensions`
- **Purpose:** Logs every "Extend Rental" transaction
- **Fields:** extension_id (PK), contract_id (FK), old_end_datetime, new_end_datetime, extension_amount, extension_datetime
- **Use Case:** History of rental extensions

#### `cancellations`
- **Purpose:** Logs every "Cancel Booking" transaction with refund details
- **Fields:** cancellation_id (PK), contract_id (FK), reason, refund_amount, penalty_amount, settled (TINYINT), settled_datetime, cancelled_datetime
- **Use Case:** Track cancellations and refunds

#### `maintenance_tickets`
- **Purpose:** Logs maintenance issues and their resolution
- **Unique:** `ticket_number` (e.g., TKT0001)
- **Foreign Keys:** `locker_id` → lockers, `staff_id` → maintenance_staff (nullable), `reported_by` → users (nullable)
- **Fields:** ticket_number, locker_id, reported_by, staff_id, issue_type, description, priority, status, reported_datetime, resolved_datetime, resolution_notes, created_at, updated_at
- **Issue Type ENUM:** Mechanical, Electrical, Cleaning, Damage, Other
- **Priority ENUM:** Low, Medium, High, Urgent
- **Status ENUM:** Open, In Progress, Resolved

#### `user_reports`
- **Purpose:** Commuter-submitted issue reports for lockers
- **Foreign Keys:** `user_id` → users, `locker_id` → lockers
- **Fields:** report_id (PK), user_id (FK), locker_id (FK), issue_type, description, status, created_at, updated_at
- **Issue Type ENUM:** Mechanical, Electrical, Cleaning, Damage, Other
- **Status ENUM:** Pending, Reviewed, Ticket Created

### 2.4 Admin Table

#### `admin_users`
- **Purpose:** System administrator login accounts
- **Primary Key:** `admin_id`
- **Unique Field:** `username`
- **Fields:** admin_id (PK), username (UNIQUE), password (bcrypt hash), full_name, created_at
- **Default Admin:** username=`admin`, password=`admin123` (bcrypt hashed)

---

## 3.0 File Structure

```
smart-locker/
├── index.php                         Login page (authentication)
├── dashboard.php                     Main dashboard with stats and quick actions
├── logout.php                        Destroys session, redirects to login
├── check_db.php                      Database connection verification
├── TECHNICAL_DOCUMENTATION.md        This file - system documentation
├── README.md                         Project overview and setup guide
├── USER_MANUAL.md                    User/administrator manual
│
├── config/
│   └── database.php                  DB connection, BASE_URL, session, auth functions
│
├── includes/
│   ├── header.php                    HTML head, navbar, flash message display
│   ├── footer.php                    Footer, Bootstrap JS
│   └── functions.php                 Helper functions (sanitize, redirect, format, etc.)
│
├── css/
│   ├── bootstrap.min.css             Bootstrap CSS framework
│   ├── bootstrap-icons.css           Bootstrap Icons
│   ├── style.css                     Custom styles on top of Bootstrap
│   └── fonts/                        Icon fonts
│
├── js/
│   ├── bootstrap.bundle.min.js       Bootstrap JavaScript
│   └── chart.min.js                  Chart.js for data visualization
│
├── database/
│   └── setup.sql                     Full schema + stored procedures for sample data
│
├── img/                              Images and icons
│
├── records/                          CRUD modules for core data
│   ├── stations.php + CRUD           Manage transit stations
│   │   ├── station_add.php
│   │   ├── station_edit.php
│   │   ├── station_delete.php
│   │   └── station_view.php
│   │
│   ├── users.php + CRUD              Manage commuter users
│   │   ├── user_add.php
│   │   ├── user_edit.php
│   │   ├── user_delete.php
│   │   └── user_view.php
│   │
│   ├── locker_sizes.php + CRUD       Manage locker categories
│   │   ├── locker_size_add.php
│   │   ├── locker_size_edit.php
│   │   ├── locker_size_delete.php
│   │   └── locker_size_view.php
│   │
│   ├── staff.php + CRUD              Manage maintenance staff
│   │   ├── staff_add.php
│   │   ├── staff_edit.php
│   │   ├── staff_delete.php
│   │   └── staff_view.php
│   │
│   ├── lockers.php + CRUD            Manage individual locker units
│   │   ├── locker_add.php
│   │   ├── locker_edit.php
│   │   ├── locker_delete.php
│   │   └── locker_view.php
│   │
│   └── contracts.php + view/edit     View and manage rental contracts
│       ├── contract_view.php
│       └── contract_edit.php
│
├── transactions/                     Multi-table operations (business logic)
│   ├── book_locker.php               Book Locker transaction
│   │   └── get_lockers.php           AJAX: get available lockers by station
│   │
│   ├── return_locker.php             Checkout / Return Locker transaction
│   │
│   ├── extend_rental.php             Extend Rental transaction
│   │   └── get_user_locker.php       AJAX: get user's active locker
│   │
│   ├── cancel_booking.php            Cancel Booking transaction
│   │
│   ├── create_ticket.php             Create Maintenance Ticket
│   │   ├── get_station_staff.php     AJAX: get staff by station
│   │   └── get_user_report.php       AJAX: get pending reports for locker
│   │
│   ├── resolve_ticket.php            Resolve Maintenance Ticket
│   │
│   └── settle_penalty.php            Settle Penalty / Unpaid Balance
│
└── reports/                          Business Intelligence & Reporting
    ├── maintenance_report.php        Maintenance Incident Report
    ├── revenue_report.php            Revenue Report
    ├── user_activity_report.php      User Engagement Report
    ├── staff_performance_report.php  Staff Performance Report
    └── occupancy_report.php          Locker Utilization Report
```

---

## 4.0 Architecture and Request Flow

### 4.1 Three-Tier Architecture

```
[Browser/Client]  ←→  [PHP Application Logic]  ←→  [MySQL Database]
    (HTML/CSS)          (config, includes,            (smart_locker_db)
                         records, transactions,
                         reports)
```

**Every page follows this flow:**
1. Browser sends HTTP request to a PHP file
2. PHP file includes `header.php`, which includes `database.php` and `functions.php`
3. `database.php` opens the MySQL connection and starts the session
4. The PHP file runs queries against the database
5. Results are rendered into HTML using Bootstrap 5
6. `footer.php` closes the HTML and loads Bootstrap JavaScript

### 4.2 Authentication Flow

```
index.php (login form)
  │
  ├→ POST username + password
  ├→ Query admin_users table for matching username
  ├→ password_verify() checks bcrypt hash
  ├→ On success: set $_SESSION['admin_id'], redirect to dashboard.php
  └→ On failure: show error message

Every other page calls requireLogin()
  ├→ Checks if $_SESSION['admin_id'] exists
  ├→ If not, redirect to index.php
  └→ If yes, continue to page logic

Session expiry:
  └→ logout.php destroys session and redirects to index.php
```

### 4.3 CRUD Flow (for each of the 5 record modules)

| Page | Flow |
|------|------|
| **LIST** (e.g., `users.php`) | Reads filter params from `$_GET`, builds SQL `WHERE` dynamically, renders results with action buttons (View, Edit, Delete) |
| **ADD** (e.g., `user_add.php`) | GET: shows empty form with placeholders. POST: sanitizes input, generates auto-number, prepares INSERT, sets flash message, redirects to LIST |
| **EDIT** (e.g., `user_edit.php`) | GET: loads record by ID, pre-fills form with current values. POST: sanitizes input, prepares UPDATE, sets flash message, redirects to LIST |
| **DELETE** (e.g., `user_delete.php`) | Checks for FK dependencies (e.g., user has contracts?). If dependencies exist: shows error message. If safe: executes DELETE + redirects to LIST |
| **VIEW** (e.g., `user_view.php`) | Loads the main record + queries related records (e.g., all contracts for this user). Displays both in a detailed view |

---

## 5.0 Transaction Details (Multi-Table Operations)

Each transaction touches **MULTIPLE tables** in a single operation, demonstrating transactional integrity and business logic enforcement.

### 5.1 Book Locker (`book_locker.php`)

**Tables Involved:** users (READ), lockers (READ + UPDATE), contracts (INSERT), bookings (INSERT)

| Step | Action | Validation |
|------|--------|-----------|
| 1 | Validate user is Active, has no suspended status | Reject if user Inactive or Suspended |
| 2 | Check for overdue contracts (Active/Extended past end_datetime) | Reject if user has overdue contracts |
| 3 | Validate locker is Available and station/category are Active | Reject if locker not Available or station/category Inactive |
| 4 | Calculate cost: `hours × hourly_rate` OR `days × daily_rate` | Based on selected rental_type |
| 5 | Generate contract number (CTR0001) | Uses generateNumber() helper |
| 6 | INSERT into contracts with status='Active' | Create rental agreement |
| 7 | UPDATE locker status → 'Occupied' | Mark locker as in use |
| 8 | INSERT into bookings (audit log) | Track who booked what and when |

### 5.2 Checkout / Return (`return_locker.php`)

**Tables Involved:** contracts (READ + UPDATE), lockers (UPDATE), returns (INSERT), users (UPDATE)

| Step | Action | Details |
|------|--------|---------|
| 1 | Load Active or Extended contract with rate info | Fetch contract and locker category for pricing |
| 2 | Compare current time vs contract end_datetime | Determine if overdue |
| 3 | If overdue: Calculate penalty | `penalty = overdue_hours × hourly_rate × 1.5` |
| 4 | UPDATE contract: set actual_return_datetime, status='Completed' | Record when locker was actually returned |
| 5 | UPDATE locker status → 'Available' | Free up locker (unless Out of Service for maintenance) |
| 6 | INSERT into returns with penalty and total_paid amounts | Log the return transaction |
| 7 | If user was Suspended and payment settled → reactivate to Active | Auto-reactivate on settlement |

### 5.3 Extend Rental (`extend_rental.php`)

**Tables Involved:** contracts (READ + UPDATE), users (READ), extensions (INSERT)

| Step | Action | Validation |
|------|--------|-----------|
| 1 | Load contract and verify user is Active | Reject if user not Active |
| 2 | Verify contract is not Overdue | Reject if contract past end_datetime |
| 3 | Calculate extension cost (same formula as booking) | Based on hours or days extended |
| 4 | UPDATE contract: new end_datetime, add extension_amount to total_amount, status='Extended' | Extend rental period |
| 5 | INSERT into extensions (old end, new end, amount) | Log the extension for auditing |

### 5.4 Cancel Booking (`cancel_booking.php`)

**Tables Involved:** contracts (READ + UPDATE), lockers (UPDATE), cancellations (INSERT)

| Step | Action | Validation |
|------|--------|-----------|
| 1 | Verify contract is Active or Extended (NOT Overdue) | Reject if Overdue, Completed, or Cancelled |
| 2 | Calculate refund: 80% of total_amount | Standard refund policy |
| 3 | UPDATE contract status → 'Cancelled' | Mark contract as cancelled |
| 4 | UPDATE locker → 'Available' (unless Out of Service) | Free up locker |
| 5 | INSERT into cancellations (reason, refund, penalty) | Track cancellation for refund processing |

### 5.5 Create Maintenance Ticket (`create_ticket.php`)

**Tables Involved:** lockers (READ + UPDATE), maintenance_staff (READ), maintenance_tickets (INSERT), contracts (READ + UPDATE), cancellations (INSERT)

| Step | Action | Details |
|------|--------|---------|
| 1 | Admin selects locker and describes maintenance issue | Input locker_id, issue_type, description |
| 2 | If locker has active contract → auto-cancel with 100% refund | Protect customer: full refund for forced cancellation |
| 3 | INSERT into maintenance_tickets (status='Open' or 'In Progress') | Create ticket record |
| 4 | UPDATE locker → 'Out of Service' | Mark locker as unavailable |
| 5 | If staff assigned → auto-set ticket status = 'In Progress' | Indicates staff is assigned |

### 5.6 Resolve Maintenance (`resolve_ticket.php`)

**Tables Involved:** maintenance_tickets (READ + UPDATE), lockers (UPDATE), maintenance_staff (READ)

| Step | Action | Conditions |
|------|--------|-----------|
| 1 | Admin selects open/in-progress ticket | Load ticket details and history |
| 2 | Enter resolution notes, optionally reassign/finalize staff | Update ticket context |
| 3 | UPDATE ticket: status='Resolved', set resolved_datetime | Mark ticket as complete |
| 4 | If Resolved AND station Active AND category Active → locker = 'Available' | Restore locker to service |
| 5 | If station/category Inactive → locker stays 'Out of Service' | Cascading status rule |

### 5.7 Settle Penalty (`settle_penalty.php`)

**Tables Involved:** returns (READ + UPDATE), cancellations (READ + UPDATE), users (UPDATE)

| Step | Action | Details |
|------|--------|---------|
| 1 | Admin selects unpaid penalties from Returns or Cancellations | Display outstanding amounts |
| 2 | Record payment method and amount received | Mark as settled |
| 3 | UPDATE returns/cancellations: set settled=1, settled_datetime | Record settlement |
| 4 | If user was Suspended → check all penalties settled, then reactivate | Auto-reactivation logic |

---

## 6.0 Report Details (Time-Dimension Aggregation)

All 5 reports support filtering by **Year**, **Month**, and/or **Day**. Each report groups data by a specific dimension. All reports include **pagination**, **search filtering**, **CSV download**, and **Chart.js visualization**.

| # | Report | File | Source Tables | Groups By | Metrics |
|---|--------|------|---------------|-----------|---------|
| 1 | Maintenance Incident | `maintenance_report.php` | maintenance_tickets + lockers + stations | Per Station | Total tickets, by status, by priority, resolution time |
| 2 | Revenue | `revenue_report.php` | contracts + lockers + stations + returns | Per Station | Rental income, penalties, refunds, net revenue |
| 3 | User Engagement | `user_activity_report.php` | contracts + users | Per User | Booking count, total spent, frequency, status |
| 4 | Staff Performance | `staff_performance_report.php` | maintenance_tickets + maintenance_staff | Per Staff | Tickets resolved, average resolution time, rating |
| 5 | Locker Utilization | `occupancy_report.php` | contracts + lockers + locker_categories | Per Category | Occupancy rate, availability, revenue per category |

**Report Features:**
- **Time Filtering:** Year, Month, Day dropdowns with multi-select
- **Search:** Keyword search within results
- **Pagination:** Display results with configurable per-page count
- **Export:** Download filtered results as CSV
- **Visualization:** Chart.js graphs (line, bar, pie) based on report type

---

## 7.0 Key Helper Functions (`includes/functions.php`)

| Function | Signature | Description |
|----------|-----------|-------------|
| `sanitize()` | `sanitize($conn, $data)` | Trims whitespace, escapes SQL special chars via `real_escape_string()`. Used on ALL user input before queries. |
| `redirect()` | `redirect($url)` | Sends HTTP Location header and exits. Used after successful form submissions. |
| `setFlashMessage()` | `setFlashMessage($type, $message)` | Stores one-time message in `$_SESSION['flash']` (types: 'success', 'error', 'warning', 'info'). |
| `getFlashMessage()` | `getFlashMessage()` | Retrieves and clears the flash message. Displayed in `header.php` as Bootstrap alert. |
| `generateNumber()` | `generateNumber($prefix, $conn, $table, $column)` | Auto-generates sequential numbers like CMT0001, CTR0001. Finds MAX existing, increments by 1. |
| `formatDateTime()` | `formatDateTime($dt)` | Converts MySQL datetime to "Mar 17, 2026 02:30 PM" format. Returns 'N/A' if empty. |
| `formatCurrency()` | `formatCurrency($amt)` | Formats number as Philippine Peso: ₱1,234.56 |
| `getStatusBadge()` | `getStatusBadge($status)` | Returns Bootstrap badge HTML with color-coded status (Active=green, Cancelled=red, etc.) |
| `renderPagination()` | `renderPagination($currentPage, $totalPages, $baseUrl)` | Renders Bootstrap pagination links with page numbers and next/previous. |
| `isLoggedIn()` | `isLoggedIn()` | Returns true if `$_SESSION['admin_id']` is set. |
| `requireLogin()` | `requireLogin()` | Checks login status, redirects to index.php if not authenticated. |
| `validateCsrfToken()` | `validateCsrfToken($token)` | Validates CSRF token from session to prevent cross-site attacks. |

---

## 8.0 Security Measures

| Measure | Implementation | Notes |
|---------|----------------|-------|
| **Password Hashing** | bcrypt via `password_hash()` / `password_verify()` | Never store plain passwords. Default admin password is pre-hashed. |
| **Input Sanitization** | All user input goes through `sanitize()` function | Prevents SQL injection via `real_escape_string()` |
| **Session Management** | `requireLogin()` called on every protected page | Validates `$_SESSION['admin_id']` exists before page execution |
| **SQL Injection Prevention** | Prepared statements (`$conn->prepare()` + `bind_param()`) for critical operations | Especially for INSERT/UPDATE with sensitive data |
| **XSS Prevention** | HTML entities escaped in `sanitize()` via `htmlspecialchars()` | Prevents malicious JavaScript in form fields |
| **CSRF Protection** | CSRF tokens generated and validated on all form submissions | Token stored in session and hidden form field |
| **FK Constraint Checks** | DELETE operations check dependencies before allowing deletion | Prevents orphaned records (e.g., cannot delete user with active contracts) |
| **Read-Only Protection** | Edit forms lock fields when records have active dependencies | Example: Cannot change locker assigned to occupied unit |
| **Cascading Status** | Station → locker and category → locker status cascading on status changes | When station goes "Inactive", all its lockers become "Out of Service" |
| **Overdue Enforcement** | Overdue contracts blocked from extend, cancel, and new bookings | Forces payment/settlement before new transactions |
| **Auto-Suspension** | Users with overdue contracts auto-suspended (Suspended status) | Reactivated to Active after penalty settlement |

---

## 9.0 Locker Status Lifecycle

```
[Available]  ← user books a locker
     ↓
[Occupied]   ← locker in use by customer
     ↓
[Available]  ← customer returns locker
     ↓
[Out of Service] ← admin creates maintenance ticket
     ↓
[Available]  ← admin resolves ticket (if station/category Active)
     ↓
[Out of Service] ← locked due to inactive station/category
```

**Status Rules:**
- `Available`: Locker ready for booking (station Active, category Active)
- `Occupied`: Locker rented to a user (contract Active or Extended)
- `Out of Service`: Locker unavailable due to maintenance or cascading status (station/category Inactive)

---

## 10.0 Contract Status Lifecycle

```
[Active]  ← created by Book Locker
  ↓
  ├→ [Completed] ← returned before/at end_datetime
  ├→ [Overdue] ← not returned at end_datetime (automatic on time check)
  └→ [Extended] ← rental period extended
      ↓
      ├→ [Completed] ← returned after extension
      └→ [Overdue] ← not returned after extension
  
[Active] or [Extended]
  └→ [Cancelled] ← cancelled before end_datetime (via Cancel Booking)
```

**Status Meanings:**
- `Active`: Current rental in progress, expected to end at end_datetime
- `Extended`: Rental period has been extended via Extend Rental
- `Completed`: Rental returned before or at expected time
- `Overdue`: Not returned by end_datetime (triggered by system during Return check)
- `Cancelled`: Cancelled before end_datetime by admin or via refund process

---

## 11.0 Database Connection Details

**File:** `config/database.php`

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_locker_db');
```

**Session Configuration:**
- Strict session mode enabled
- Cookie-only (no URL-based sessions)
- HttpOnly flag set (JavaScript cannot access)
- SameSite=Lax to prevent CSRF
- Secure flag set if HTTPS is enabled

**Example Connection Check:**
Visit `http://localhost/smart-locker/check_db.php` to verify database is connected.

---

## 12.0 Deployment Notes

### Prerequisites
- PHP 8.1+
- MySQL 8.0+
- Apache with .htaccess support (mod_rewrite)
- XAMPP 8.0+ (includes all above)

### Database Setup
1. Start Apache and MySQL in XAMPP Control Panel
2. Open phpMyAdmin: `http://localhost/phpmyadmin/`
3. Import `database/setup.sql` to create all tables and sample data
4. Verify with `check_db.php`

### File Permissions
- All `.php` files: read-only for web server
- `database/setup.sql`: backup purposes only
- No write permission needed for runtime (stateless app)

### URL Rewriting
- All routes go through index.php for login check
- BASE_URL auto-detects subfolder location via PHP logic
- Works on any port or localhost subfolder

---

## 13.0 Troubleshooting

| Issue | Solution |
|-------|----------|
| "Could not connect to database" | Check MySQL is running, DB_HOST/USER/PASS in database.php |
| "Table doesn't exist" | Run setup.sql to create schema |
| "Login not working" | Clear browser cookies, verify admin_users table has 'admin' record |
| "Pages show blank" | Check PHP error_log, enable display_errors in php.ini |
| "Flash messages not showing" | Verify header.php is included, session_start() is called |
| "Status updates not cascading" | Check FK constraints exist, update triggers are in place |
| "Pagination links broken" | Verify BASE_URL is set correctly, check URL structure |

---

## 14.0 Development Notes

### Code Style
- **Naming:** snake_case for variables/functions, PascalCase for classes
- **Indentation:** 4 spaces (no tabs)
- **Comments:** Explain "why", not "what" — code should be self-documenting
- **File Headers:** Include File, Description, Author, Project comments

### Database Queries
- Use `$conn->prepare()` for INSERT/UPDATE with bind_param
- Use `$conn->query()` for SELECT reads
- Always check `$conn->connect_error` before queries
- Log slow queries in `setup.sql` analysis comments

### Form Submission Pattern
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = sanitize($conn, $_POST['field']);
    // Validation checks
    if ($error) {
        setFlashMessage('error', $error);
    } else {
        // INSERT/UPDATE logic
        setFlashMessage('success', 'Record saved');
        redirect('list_page.php');
    }
}
```

### New Feature Checklist
- [ ] Add database table/fields to schema
- [ ] Create READ query for display
- [ ] Create INSERT/UPDATE prepared statements
- [ ] Add validation and error checking
- [ ] Add flash messages for user feedback
- [ ] Test FK constraint cascading
- [ ] Document in this file
- [ ] Add to file listing (Section 3)
- [ ] Update relevant transaction documentation

---

*Last Updated: April 9, 2026*
*Smart City Transit Locker Network — IS226 Web Information Systems*
*Group 13*
