# Smart City Transit Locker Network — User Manual

---

## Table of Contents

1. [Introduction](#1-introduction)
2. [Getting Started](#2-getting-started)
3. [Dashboard Overview](#3-dashboard-overview)
4. [Records Management](#4-records-management)
5. [Transactions](#5-transactions)
6. [Reports](#6-reports)
7. [Business Rules and Policies](#7-business-rules-and-policies)
8. [Navigation Reference](#8-navigation-reference)

---

## 1. Introduction

The Smart City Transit Locker Network is a web-based administration system designed to manage the rental of storage lockers installed across transit stations within a city. The system is built with PHP and MySQL and provides a complete workflow for booking lockers, processing returns, handling maintenance, and generating analytical reports.

This application is intended for use by **administrative staff only**. All access is protected behind a secure login. Once authenticated, the administrator can manage master data (stations, users, locker categories, locker units, maintenance staff, and contracts), process day-to-day transactions, and generate five types of reports to monitor system performance.

---

## 2. Getting Started

### 2.1 System Requirements

- A web server with **PHP 8.1+** (e.g., XAMPP)
- **MySQL 8.0+** (or MariaDB equivalent)
- A modern web browser (Chrome, Firefox, Edge, Safari)
- The database must be set up by running the provided `setup.sql` script in the `database/` folder before first use

### 2.2 Logging In

1. Open your browser and navigate to the application URL (e.g., `http://localhost/smart-locker/`)
2. You will see the login page with the title **"Smart City Transit Locker"**
3. Enter your **Username** and **Password**
4. Click the **"Sign In"** button
5. If credentials are correct → redirected to Dashboard
6. If incorrect → red error message: *"Invalid username or password."*

### 2.3 Default Credentials

| Field | Value |
|-------|-------|
| **Username** | `admin` |
| **Password** | `admin123` |

> It is recommended to change the password after first login.

### 2.4 Logging Out

Click the **"Logout"** link in the top-right corner of the navigation bar.

### 2.5 Session and Form Security

- All protected pages require a valid admin session.
- If the session is missing or expired, the system redirects back to the login page.
- Form submissions use CSRF protection. If a page is stale and the token is invalid, the system shows an error and asks the user to refresh and try again.

---

## 3. Dashboard Overview

The Dashboard provides a real-time snapshot of the entire system.

**Primary Stat Cards (top row):**
- **Registered Users** — Total commuter accounts
- **Stations** — Total transit stations
- **Total Lockers** — Total locker units across all stations
- **Maintenance Staff** — Total maintenance staff records

**Secondary Stat Cards (second row):**
- **Available** — Lockers with "Available" status
- **Occupied** — Lockers with "Occupied" status
- **Out of Service** — Lockers currently unavailable because of maintenance or cascading status

**Rentals and Maintenance Cards (third row):**
- **Completed Rentals** — Contracts with status "Completed"
- **Total Revenue** — Sum of completed contract amounts plus recorded return penalties
- **Open Tickets** — Maintenance tickets with status "Open" or "In Progress"

**Recent Rentals Table:** Displays the 10 most recent contracts.

**Quick Actions Panel:** Shortcut buttons for Book a Locker, Checkout/Return, Create Ticket, and View Reports.

---

## 4. Records Management

All record pages follow the same pattern: a list view with filters, and individual pages for adding, viewing, editing, and deleting records.

**Access:** Navigation bar → **Records** dropdown.

### 4.1 Stations

**Path:** Records → Stations

| Field | Description |
|-------|------------|
| Station Code* | Short unique identifier (e.g., "STA01") |
| Station Name* | Full name of the station |
| Address* | Physical street address |
| City* | City where the station is located |
| Operating Hours | Daily operating window (default: "05:00-23:00") |
| Status | Active, Inactive, or Under Maintenance |

**Filters:** Station Name (text), City (text), Status (dropdown).

> ⚠️ A station **cannot be deleted** if it has lockers assigned to it.

### 4.2 Users (Commuters)

**Path:** Records → Users

| Field | Description |
|-------|------------|
| Commuter Number | Auto-generated: CMT0001, CMT0002, etc. (not editable) |
| Last Name* | Surname |
| First Name* | Given name |
| Email Address* | Must be unique |
| Phone Number* | Contact number |
| Address | Optional |
| Status | Active, Inactive, or Suspended (default: Active) |

**Filters:** Name (text), Status (dropdown).

> ⚠️ Only **Active** users can book lockers.

### 4.3 Locker Categories

**Path:** Records → Locker Categories

| Field | Description |
|-------|------------|
| Category Code* | Unique identifier (e.g., "SM-STD") |
| Size Name* | Descriptive size label |
| Description | Optional text description |
| Width / Height / Depth* | Physical locker dimensions in centimeters |
| Hourly Rate* | Price for hourly rental |
| Daily Rate* | Price for daily rental |
| Status | Active or Inactive |

> Locker categories are used for pricing and capacity. Inactive categories cannot be used for new valid bookings.

### 4.4 Locker Units

**Path:** Records → Locker Units

| Field | Description |
|-------|------------|
| Locker Code* | Unique code (e.g., "LK-STA01-001") |
| Station* | Select from active stations |
| Category* | Select from active categories (shows hourly rate) |
| Floor Number | Floor where locker is located (default: 1) |
| Locker Number* | Unit number within the station |
| Status | Available, Occupied, or Out of Service |

**Filters:** Station, Category, Status (dropdown).

> There is no separate "Reserved" locker status in the current system.

### 4.5 Maintenance Staff

**Path:** Records → Maintenance Staff

| Field | Description |
|-------|------------|
| Staff Number | Auto-generated: STF0001, etc. (not editable) |
| Last Name* / First Name* | Name |
| Email Address* | Must be unique |
| Phone Number* | Contact number |
| Shift Schedule | Free-text schedule field commonly using Morning, Afternoon, Night, Rotating, or Weekend |
| Assigned Station | Optional — select from active stations |
| Status | Active, Inactive, or On Leave |

> Only **Active** staff appear in the maintenance ticket assignment dropdown.

### 4.6 Contracts

**Path:** Records → Contracts

Contracts are rental agreements linking a user to a locker. Normally created through the **Book Locker** transaction.

| Field | Description |
|-------|------------|
| Contract Number | Auto-generated: CTR0001, etc. |
| User | The commuter renting the locker |
| Locker | The specific locker unit |
| Start/End Date/Time | Rental period |
| Actual Return Date/Time | Filled when returned |
| Rental Type | Hourly or Daily |
| Total Amount | Calculated cost (increases with extensions/late fees) |
| Status | Active, Completed, Cancelled, Overdue, or Extended |

**Contract Status Lifecycle:**
- **Active** → Rental in progress
- **Extended** → End date pushed forward via Extend Rental
- **Completed** → Locker returned via Checkout/Return
- **Cancelled** → Booking cancelled via Cancel Booking
- **Overdue** → Past end date without return

---

## 5. Transactions

Access: Navigation bar → **Transactions** dropdown.

### 5.1 Book a Locker

**Path:** Transactions → Book Locker

1. Select **User** (only Active users listed)
2. Select **Station** (only Active stations)
3. Select **Available Locker** (AJAX-loaded based on station)
4. Choose **Rental Type** (Hourly or Daily)
5. Set **Start/End Date/Time**
6. Optional **Notes**
7. Click **"Book Locker"**

**Cost Calculation:**
- Hourly: hours × hourly rate (partial hours rounded up)
- Daily: days × daily rate (partial days rounded up)

**Validation Rules:**
- Only users with status **Active** can proceed.
- Users with overdue contracts cannot make a new booking.
- Only lockers with status **Available** can be booked.
- The station and locker category must both be active for a valid booking.

### 5.2 Checkout / Return Locker

**Path:** Transactions → Checkout / Return

1. Select the contract to return (only Active contracts listed)
2. Enter locker condition (defaults to "Good condition")
3. Click **"Process Return"**

**Late Return Penalty:**
> `Late Fee = Overdue Period × Standard Rate × 1.5`

If the user was previously suspended, the system may automatically reactivate the account after return processing when there are no remaining overdue contracts and no unsettled cancellation penalties.

### 5.3 Extend Rental

**Path:** Transactions → Extend Rental

1. Select contract (Active or Extended status)
2. Enter hours/days to add (minimum 1)
3. Click **"Extend Rental"**

Extension cost uses same formula as booking.

**Extension Limits:**
- Hourly rentals: maximum 24 additional hours per extension
- Daily rentals: maximum 30 additional days per extension

> Overdue contracts cannot be extended.

### 5.4 Cancel Booking

**Path:** Transactions → Cancel Booking

1. Select booking (Active or Extended status)
2. Enter cancellation reason (required)
3. Click **"Cancel This Booking"** → confirm dialog

**Refund Policy:** 80% refund / 20% cancellation fee.

> ⚠️ Overdue contracts **cannot** be cancelled — must be returned first.

### 5.5 Create Maintenance Ticket

**Path:** Transactions → Create Maintenance Ticket

1. Select **Locker**
2. Optionally assign **Staff** (Active staff only)
3. Select **Issue Type** (Mechanical, Electrical, Cleaning, Damage, Other)
4. Select **Priority** (Low, Medium, High, Urgent)
5. Enter **Description** (required)
6. Click **"Submit Ticket"**

The locker is immediately set to **"Out of Service"**. If staff is assigned, ticket status becomes **"In Progress"**.

If the selected locker currently has an active rental, the system can cancel that rental and create the maintenance ticket as part of the same workflow.

### 5.6 Resolve Maintenance Ticket

**Path:** Transactions → Resolve Maintenance

1. Select ticket (Open or In Progress, sorted by priority)
2. Choose new status: **In Progress** or **Resolved**
3. Enter **Resolution Notes** (required)
4. Click **"Update Ticket"**

If **Resolved** → locker returns to **"Available"**. If **In Progress** → locker stays **"Out of Service"**.

If the related station or locker category is inactive, a resolved ticket does not automatically make the locker available again.

### 5.7 Settle Penalty

**Access Path:** User Details page → unsettled penalty action

This is not a standalone page in the Transactions menu. It is processed when an admin settles an unpaid cancellation penalty for a suspended user.

What happens:

1. Admin opens the user record
2. Admin chooses the unsettled penalty action
3. The system marks the cancellation penalty as settled
4. If the user has no remaining overdue contracts and no other unsettled penalties, the account is reactivated automatically

---

## 6. Reports

Access: Navigation bar → **Reports** dropdown. All reports have date filters for **Year**, optional **Month**, and optional **Day**. Default year is the current year.

Common report features:

- Search box for the grouped record name/code
- Pagination
- CSV download of the filtered result set
- Chart.js visualization

### 6.1 Revenue Report

**Path:** Reports → Revenue Report

Shows total and average rental fees collected **per transit station**.

| Column | Description |
|--------|------------|
| Station Code / Name | The station |
| Total Transactions | Count of contracts (Active, Completed, Extended) |
| Total Revenue | Sum of total_amount |
| Average Revenue | Average total_amount per contract |

### 6.2 User Engagement Report

**Path:** Reports → User Engagement Report

Tracks rental activity **per user**.

| Column | Description |
|--------|------------|
| Commuter Number / Name | The user |
| Total Bookings | Count of contracts |
| Total Spent / Avg Spent | Financial totals |
| Completed / Cancelled | Counts by status |

### 6.3 Staff Performance Report

**Path:** Reports → Staff Performance Report

Measures maintenance staff effectiveness **per staff member**.

| Column | Description |
|--------|------------|
| Staff Number / Name | The staff member |
| Shift Schedule | Their schedule |
| Tickets Resolved | Count of resolved tickets |
| Avg Resolution Hours | Average time to resolve |

### 6.4 Locker Utilization Report

**Path:** Reports → Locker Utilization Report

Shows usage statistics **per locker category**.

| Column | Description |
|--------|------------|
| Category Code / Name | The category |
| Completed Rentals | Count of completed contracts |
| Total Hours Occupied | Sum of rental hours |

### 6.5 Maintenance Incident Report

**Path:** Reports → Maintenance Incident Report

Summarizes locker issues **per station**.

| Column | Description |
|--------|------------|
| Station Code / Name | The station |
| Broken Locker Reports | Count of tickets |
| Avg Resolution Hours | Average time to resolve |

---

## 7. Business Rules and Policies

| Rule | Details |
|------|---------|
| **Rental Cost** | Hourly: hours × hourly rate (rounded up). Daily: days × daily rate (rounded up) |
| **Late Return Penalty** | 1.5× the standard rate for the overdue period |
| **Cancellation Refund** | 80% refund / 20% retained as fee. Only for Active or Extended contracts |
| **Maintenance Workflow** | Create ticket → locker "Out of Service". Assign staff → "In Progress". Resolve → "Available" |
| **Auto-Generated Numbers** | CMT0001 (users), CTR0001 (contracts), STF0001 (staff), TKT0001 (tickets) |
| **Booking Eligibility** | User must be Active and must not have overdue contracts |
| **Extension Eligibility** | Only Active/Extended contracts that are not overdue can be extended |
| **Locker Statuses** | Available, Occupied, Out of Service |

**Status Badge Colors:**

| Color | Statuses |
|-------|----------|
| Green | Active, Available, Resolved, Completed |
| Red | Suspended, Cancelled, Open, Out of Service |
| Yellow / Orange | Occupied, On Leave, Overdue, In Progress |
| Blue | Extended |

---

## 8. Navigation Reference

### Records Dropdown

| Menu Item | File |
|-----------|------|
| Stations | `records/stations.php` |
| Users | `records/users.php` |
| Locker Categories | `records/locker_sizes.php` |
| Maintenance Staff | `records/staff.php` |
| Locker Units | `records/lockers.php` |
| Contracts | `records/contracts.php` |

### Transactions Dropdown

| Menu Item | File |
|-----------|------|
| Book Locker | `transactions/book_locker.php` |
| Checkout / Return | `transactions/return_locker.php` |
| Extend Rental | `transactions/extend_rental.php` |
| Cancel Booking | `transactions/cancel_booking.php` |
| ─── divider ─── | |
| Create Maintenance Ticket | `transactions/create_ticket.php` |
| Resolve Maintenance | `transactions/resolve_ticket.php` |

**Not in Transactions dropdown:**
- `transactions/settle_penalty.php` — backend action used from the user details page when settling cancellation penalties

### Reports Dropdown

| Menu Item | File |
|-----------|------|
| Revenue Report | `reports/revenue_report.php` |
| User Engagement Report | `reports/user_activity_report.php` |
| Staff Performance Report | `reports/staff_performance_report.php` |
| Locker Utilization Report | `reports/occupancy_report.php` |
| Maintenance Incident Report | `reports/maintenance_report.php` |

**Right Side:** Logged-in user's name (display only) + Logout link.