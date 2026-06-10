# Smart City Transit Locker Network — Complete Demo Script & Video Guide

**IS226 Web Information Systems | Group 13 | AY 2025-2026, 2nd Semester**

---

## IMPORTANT NOTES — Read Before Recording

### What is a CTA?
**CTA = Call to Action.** In the professor's guidelines, this means every feature you demonstrate must start with a stakeholder outcome — what the feature *achieves* — not a technical explanation of *how* it works. Instead of saying "This page uses PHP and MySQL to insert records," say "This lets us book a locker in under thirty seconds and immediately lock the inventory." The script below uses CTAs in **bold italics** at the start of every part.

### Local Setup vs. Live Production — Which Should I Use?
**Use your LOCAL XAMPP setup for the demo video.** The professor requires you to present the underlying backend data sources (phpMyAdmin SQL queries), which is only possible on your local machine. The live URL at `https://transit-locker-network.gt.tc/` proves deployment capability and should be mentioned in your closing, but the actual screen recording should show `http://localhost/smart-locker/` so you can switch between the application and phpMyAdmin tabs to prove database integrity.

---

## GRADE PROOF CHECKLIST — Why This Demo Script Earns 100%

| Professor Requirement | Script Evidence |
|---|---|
| **20–30 minute duration** | 7 parts totaling **28 minutes** with buffer time built in |
| **Google playable or private YouTube** | Final video uploaded as unlisted YouTube; link inserted in Project Plan Section 3.6 |
| **Targeted CTAs, not narratives** | Every part opens with a stakeholder outcome: *"This lets us..."* / *"You can now..."* |
| **Investor/stakeholder pitch tone** | No academic theory; focus on revenue, efficiency, and risk reduction |
| **Backend data sources permitted** | Explicit phpMyAdmin switches with live SQL proof after every transaction |
| **Complete feature showcase** | All 5 CRUD modules + 6 transactions + 5 reports + ERD + security are scripted |

---

## PRE-DEMO SETUP (Complete Before Hitting Record)

### System State Checklist
1. Start XAMPP Apache and MySQL.
2. Run `database/setup_prod.sql` (or `setup.sql`) to ensure fresh sample data.
3. Open browser tabs in this order:
   - Tab 1: `http://localhost/smart-locker/` (login)
   - Tab 2: `http://localhost/phpmyadmin/` → database `smart_locker_db`
   - Tab 3: `http://localhost/smart-locker/img/erd_diagram.png` (ERD image)
4. Verify test data exists:
   - At least 2 **Active** contracts
   - At least 1 **Overdue** contract
   - At least 1 locker with status **Out of Service**
   - At least 1 open maintenance ticket
5. Start screen recorder. Hide desktop clutter. Use full-screen browser.

### What You Need Visible
- Browser: fullscreen
- phpMyAdmin: ready on `smart_locker_db`
- ERD image tab: ready
- VS Code: closed or minimized (do not show code unless proving backend)

---

## PART 1 — OPENING HOOK & DASHBOARD (3 minutes)

**CTA:** *"In the next 28 minutes, I will show you how this system turns every transit station into a revenue-generating, self-managing locker network."*

### Navigation
- Open `http://localhost/smart-locker/`
- Login: **admin** / **admin123**
- You land on `dashboard.php`

### Script — Exact Words
> "Good morning. I am [Your Name], group representative for the Smart City Transit Locker Network. Metro Manila moves fifteen million people daily, yet not a single MRT or LRT station offers secure luggage storage. That is lost revenue and frustrated commuters. Our Web Information System fixes both.
>
> Let me show you the executive dashboard. In one screen, an station manager sees: registered users, total stations, locker inventory, and maintenance staff count. Second row: real-time locker status — Available, Occupied, Out of Service. Third row: completed rentals, total revenue, and open maintenance tickets.
>
> Right now we have **[say the live number]** completed rentals and **[say the live number]** in revenue. Every number you see is live — pulled from MySQL InnoDB tables with foreign-key integrity. I will prove that in a moment."

### Backend Proof
- Switch to phpMyAdmin tab.
- Run: `SELECT COUNT(*) AS completed_rentals FROM contracts WHERE status = 'Completed';`
- Run: `SELECT CONCAT('₱', FORMAT(SUM(total_amount), 2)) AS total_revenue FROM contracts WHERE status = 'Completed';`
- Say: *"These SQL results match the dashboard exactly. No cached data. No Excel sheets."*

### Navigation Back
- Return to Dashboard tab.

---

## PART 2 — CORE RECORDS CRUD (5 minutes)

**CTA:** *"Before money moves, master data must be flawless. Watch how we manage the five core entities that power every transaction."*

### 2.1 Stations — Blazhievskii, Artem

**Navigation:** Records → Stations (`records/stations.php`)

**Script:**
> "First, transit stations. Every locker belongs to a station. If the station goes inactive, all its lockers automatically go Out of Service — cascade protection built into the application logic.
>
> Let me add a new station. [Click **Add New Station**] Station code STN101, name 'Makati CBD Terminal', city Makati. Save. The system enforces unique station codes and active-status cascading. [Show new station in list.]
>
> Now view station STN001. [Click **View**] You see every locker installed at North Avenue MRT. That is relational integrity in action — one station, many lockers."

**Backend Proof (phpMyAdmin):**
- `SELECT station_id, station_code, station_name, status FROM stations WHERE station_code = 'STN101';`
- `SELECT locker_code, status FROM lockers WHERE station_id = 1;`

### 2.2 Users — Castillo, Jorhene Kim

**Navigation:** Records → Users (`records/users.php`)

**Script:**
> "Second, commuter users. Auto-generated commuter number: CMT prefix with zero-padding. Unique email enforcement. Status: Active, Inactive, or Suspended. A suspended user cannot book. That is fraud prevention.
>
> [Click **View** on an active user.] Here are all rental contracts for this commuter. One user, many contracts over time. Full audit trail."

**Backend Proof:**
- `SELECT commuter_number, status FROM users ORDER BY user_id DESC LIMIT 1;`
- `SELECT contract_number, status FROM contracts WHERE user_id = [ID from view];`

### 2.3 Locker Categories — Reynalda, Reynalen

**Navigation:** Records → Locker Sizes (`records/locker_sizes.php`)

**Script:**
> "Third, locker categories — we call them Locker Sizes in the UI. Five base sizes from Extra Small to Extra Large, each with hourly rate and daily rate. Dynamic pricing: a Premium tier locker costs more than Standard.
>
> [Show filter by size name.] Responsive search, pagination, and delete guards. You cannot delete a category if lockers still reference it — referential integrity at the UI layer."

**Backend Proof:**
- `SELECT category_code, size_name, hourly_rate, daily_rate FROM locker_categories LIMIT 5;`

### 2.4 Maintenance Staff — Salim, Ben-Rasheed

**Navigation:** Records → Maintenance Staff (`records/staff.php`)

**Script:**
> "Fourth, maintenance staff. Shift schedule tracking, station assignment, Active or On Leave status. Only active staff appear in ticket assignment dropdowns. That prevents dispatching a staff member who is not working today."

**Backend Proof:**
- `SELECT staff_number, shift_schedule, status FROM maintenance_staff LIMIT 3;`

### 2.5 Locker Units — Saltat, Lady Lyne

**Navigation:** Records → Locker Units (`records/lockers.php`)

**Script:**
> "Fifth and final core record: locker units. Each locker has a unique code, belongs to one station and one category, and carries one of three statuses: Available, Occupied, or Out of Service.
>
> [Filter by status 'Available'.] These are the lockers ready for booking right now. [Filter by 'Out of Service'.] These are under maintenance. Real-time inventory without a spreadsheet."

**Backend Proof:**
- `SELECT locker_code, status, station_id, category_id FROM lockers WHERE status = 'Available' LIMIT 5;`
- `SELECT COUNT(*) AS available_count FROM lockers WHERE status = 'Available';`

---

## PART 3 — TRANSACTIONS: THE MONEY MOVES (7 minutes)

**CTA:** *"Records are clean. Now watch revenue happen — booking, extending, returning, and maintaining lockers across multiple tables in single operations."*

### 3.1 Book Locker — Castillo

**Navigation:** Transactions → Book Locker (`transactions/book_locker.php`)

**Script:**
> "A commuter walks in. We book them a locker. [Select an Active user.] System blocks inactive users. [Select a station.] AJAX fetches only available lockers at that station. [Select a locker.] Hourly or Daily rate auto-populates. [Set start/end time.] Cost calculates in real time: hours multiplied by rate.
>
> [Click **Confirm Booking**.] Done. Contract CTR##### created. Locker status flipped to Occupied. Booking logged in audit table. Three tables touched in one transaction."

**Backend Proof (critical):**
- `SELECT contract_number, user_id, locker_id, total_amount, status FROM contracts ORDER BY contract_id DESC LIMIT 1;`
- `SELECT status FROM lockers WHERE locker_id = [same locker_id];`
- `SELECT * FROM bookings ORDER BY booking_id DESC LIMIT 1;`
- Say: *"Contract exists. Locker is Occupied. Booking audit record exists. Data consistency guaranteed."*

### 3.2 Extend Rental — Blazhievskii

**Navigation:** Transactions → Extend Rental (`transactions/extend_rental.php`)

**Script:**
> "Commuter wants more time. We select their active contract. New end datetime. Extension cost added to total. Contract status becomes 'Extended'. Extension logged in extensions table. One contract can have multiple extensions — full history preserved for audits."

**Backend Proof:**
- `SELECT contract_number, end_datetime, total_amount, status FROM contracts WHERE status = 'Extended' ORDER BY contract_id DESC LIMIT 1;`
- `SELECT old_end_datetime, new_end_datetime, extension_amount FROM extensions ORDER BY extension_id DESC LIMIT 1;`

### 3.3 Checkout / Return — Saltat

**Navigation:** Transactions → Checkout / Return (`transactions/return_locker.php`)

**Script:**
> "Commuter returns. We select the contract. System checks against end time. If overdue, penalty auto-calculates at one-point-five times the standard rate. [Show live preview panel with penalty math.] Contract marked Completed. Locker freed back to Available — unless it is under maintenance. Return recorded with condition notes."

**Backend Proof:**
- `SELECT contract_number, status, actual_return_datetime FROM contracts WHERE status = 'Completed' ORDER BY contract_id DESC LIMIT 1;`
- `SELECT penalty_amount, total_paid FROM returns ORDER BY return_id DESC LIMIT 1;`
- `SELECT status FROM lockers WHERE locker_id = [same locker_id];`

### 3.4 Cancel Booking — Castillo

**Navigation:** Transactions → Cancel Booking (`transactions/cancel_booking.php`)

**Script:**
> "Sometimes plans change. We cancel an active contract. Eighty percent refund to the commuter, twenty percent retained as a cancellation fee. Contract status becomes Cancelled. Locker freed. Cancellation logged with reason and refund amount. Transparent financial policy, no disputes."

**Backend Proof:**
- `SELECT contract_number, status FROM contracts WHERE status = 'Cancelled' ORDER BY contract_id DESC LIMIT 1;`
- `SELECT refund_amount, penalty_amount, reason FROM cancellations ORDER BY cancellation_id DESC LIMIT 1;`
- `SELECT status FROM lockers WHERE locker_id = [same locker_id];`

### 3.5 Create Maintenance Ticket — Reynalda

**Navigation:** Transactions → Create Maintenance Ticket (`transactions/create_ticket.php`)

**Script:**
> "A commuter reports a broken lock. We create a maintenance ticket. [Select locker.] System auto-detects if the locker has an active contract — if yes, it can auto-cancel with full refund to protect the customer. [Assign staff.] Issue type: Mechanical. Priority: High. Description: lock jammed.
>
> [Submit.] Ticket created. Locker immediately set to Out of Service. No new bookings can touch it. Customer safety first."

**Backend Proof:**
- `SELECT ticket_number, locker_id, staff_id, issue_type, priority, status FROM maintenance_tickets ORDER BY ticket_id DESC LIMIT 1;`
- `SELECT status FROM lockers WHERE locker_id = [same locker_id];`

### 3.6 Resolve Maintenance Ticket — Salim

**Navigation:** Transactions → Resolve Maintenance (`transactions/resolve_ticket.php`)

**Script:**
> "Our staff fixed the lock. We open the ticket, add resolution notes: 'Lock mechanism replaced and tested.' Mark as Resolved. System checks: is the station still active? Is the category still active? If both yes, locker returns to Available. If either is inactive, locker stays Out of Service — cascading status logic prevents offering a locker at a closed station."

**Backend Proof:**
- `SELECT ticket_number, status, resolved_datetime, resolution_notes FROM maintenance_tickets WHERE status = 'Resolved' ORDER BY ticket_id DESC LIMIT 1;`
- `SELECT status FROM lockers WHERE locker_id = [same locker_id];`

---

## PART 4 — REPORTS: BUSINESS INTELLIGENCE (5 minutes)

**CTA:** *"Data without insight is just noise. These five reports turn raw transactions into management decisions."*

### 4.1 Revenue Report — Castillo

**Navigation:** Reports → Revenue Report (`reports/revenue_report.php`)

**Script:**
> "Revenue Report. Grouped by station. Total transactions, total revenue, average revenue per contract. Filter by year, month, or day. [Select current year.] Here is North Avenue MRT leading with [say number] in revenue. [Click Download CSV.] Exported for accounting. [Show Chart.js bar chart.] Visual comparison of top ten stations."

**Backend Proof:**
- `SELECT s.station_name, COUNT(c.contract_id) AS txs, SUM(c.total_amount) AS rev FROM contracts c JOIN lockers l ON c.locker_id = l.locker_id JOIN stations s ON l.station_id = s.station_id WHERE YEAR(c.start_datetime) = YEAR(CURDATE()) GROUP BY s.station_id ORDER BY rev DESC LIMIT 3;`

### 4.2 User Engagement Report — Reynalda

**Navigation:** Reports → User Engagement Report (`reports/user_activity_report.php`)

**Script:**
> "User Engagement. Who are our best customers? Grouped by commuter. Total bookings, total spent, completed versus cancelled ratio. Identify frequent travelers for loyalty programs."

**Backend Proof:**
- `SELECT u.commuter_number, COUNT(c.contract_id) AS bookings, SUM(c.total_amount) AS spent FROM contracts c JOIN users u ON c.user_id = u.user_id GROUP BY u.user_id ORDER BY spent DESC LIMIT 3;`

### 4.3 Staff Performance Report — Salim

**Navigation:** Reports → Staff Performance Report (`reports/staff_performance_report.php`)

**Script:**
> "Staff Performance. Tickets resolved per staff member, average resolution hours. Identify top performers and training needs. Filter by time period for quarterly reviews."

**Backend Proof:**
- `SELECT ms.staff_number, COUNT(mt.ticket_id) AS resolved, AVG(TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime)) AS avg_hours FROM maintenance_tickets mt JOIN maintenance_staff ms ON mt.staff_id = ms.staff_id WHERE mt.status = 'Resolved' GROUP BY ms.staff_id ORDER BY resolved DESC LIMIT 3;`

### 4.4 Locker Utilization Report — Saltat

**Navigation:** Reports → Locker Utilization Report (`reports/occupancy_report.php`)

**Script:**
> "Locker Utilization. Completed rentals and total hours occupied per category. Which sizes are in highest demand? Should we install more Large lockers at Cubao? This report answers that."

**Backend Proof:**
- `SELECT lc.category_code, lc.size_name, COUNT(c.contract_id) AS completed, SUM(TIMESTAMPDIFF(HOUR, c.start_datetime, c.actual_return_datetime)) AS hours FROM contracts c JOIN lockers l ON c.locker_id = l.locker_id JOIN locker_categories lc ON l.category_id = lc.category_id WHERE c.status = 'Completed' GROUP BY lc.category_id ORDER BY completed DESC LIMIT 3;`

### 4.5 Maintenance Incident Report — Blazhievskii

**Navigation:** Reports → Maintenance Incident Report (`reports/maintenance_report.php`)

**Script:**
> "Maintenance Incidents. Broken locker reports and average resolution time per station. Which stations have recurring mechanical issues? Proactive maintenance scheduling starts here."

**Backend Proof:**
- `SELECT s.station_name, COUNT(mt.ticket_id) AS tickets, AVG(TIMESTAMPDIFF(HOUR, mt.reported_datetime, mt.resolved_datetime)) AS avg_resolution FROM maintenance_tickets mt JOIN lockers l ON mt.locker_id = l.locker_id JOIN stations s ON l.station_id = s.station_id WHERE mt.status = 'Resolved' GROUP BY s.station_id ORDER BY tickets DESC LIMIT 3;`

---

## PART 5 — SECURITY & DATA INTEGRITY (5 minutes)

**CTA:** *"Investors do not bet on features alone. They bet on trust. Here is how we protect data."*

### Navigation
- Return to Dashboard.
- Open `includes/functions.php` in VS Code (briefly, for proof).

### Script
> "Security is not an afterthought. Every form submission carries a CSRF token — remove it, and the system rejects the request. [Show `csrfField()` in login form.] Passwords are never stored plain text. Bcrypt hashing with `password_hash()` and `password_verify()`. [Show `config/database.php` login logic briefly.]
>
> All user input is sanitized with `real_escape_string()` and `htmlspecialchars()` before touching the database. Critical writes use prepared statements with bound parameters. [Show `$conn->prepare()` + `bind_param()` in `book_locker.php` briefly.]
>
> Session cookies are HttpOnly, SameSite=Lax, and secure-flag enabled for HTTPS. Session regeneration on login prevents fixation attacks. This is enterprise-grade security on a shared-hosting budget."

### Backend Proof
- `SHOW CREATE TABLE users;` — show InnoDB engine, foreign keys, ENUM constraints.
- `SHOW CREATE TABLE contracts;` — show FK to users and lockers.

---

## PART 6 — ENTITY-RELATIONSHIP DIAGRAM (3 minutes)

**CTA:** *"This is the blueprint. Thirteen tables, thirteen relationships, zero redundancy."*

### Navigation
- Switch to ERD image tab (`img/erd_diagram.png`).

### Script
> "Here is our Entity-Relationship Diagram. Six core record tables: users, stations, locker categories, lockers, maintenance staff, and contracts. Six transaction audit tables: bookings, returns, extensions, cancellations, maintenance tickets, and user reports. One authentication table: admin users.
>
> Crow's Foot notation shows every cardinality. One station has many lockers. One user has many contracts. One contract generates one booking log, one return log, and potentially many extension logs. Every foreign key is enforced by InnoDB. Delete a station with lockers? The system blocks it. That is referential integrity protecting your data from accidental corruption."

### Backend Proof
- In phpMyAdmin: Designer view or `INFORMATION_SCHEMA.KEY_COLUMN_USAGE` query to list all FK constraints.

---

## PART 7 — CLOSING & CALL TO ACTION (2 minutes)

**CTA:** *"This is not a prototype. This is production-ready."*

### Navigation
- Return to Dashboard.

### Script
> "In twenty-eight minutes, I have shown you a live, deployed Web Information System managing five core records, six multi-table transactions, and five business intelligence reports — all secured with CSRF protection, bcrypt authentication, and InnoDB foreign-key integrity.
>
> The system is live right now at transit-locker-network.gt.tc. It runs on PHP eight-point-one, MySQL eight-point-zero, Bootstrap five-point-three, and Chart.js — all industry-standard, zero licensing cost.
>
> We are Group Thirteen, IS226 Web Information Systems, and we are ready for your questions."

**Stop recording.**

---

## VIDEO PRODUCTION GUIDE — Subtitles, CTAs, and Title Cards

### Do I Need Subtitles for the Final Video?
**Closed Captions (CC) are optional but strongly recommended.** They improve accessibility for hearing-impaired viewers and help the professor understand your speech if audio quality is low. YouTube can auto-generate captions, but you should review and correct them before submitting the link.

### What About the CTAs? Are Those Subtitles Too?
**No — CTAs are not captions. They are lower-third title cards (graphic overlays).** Here is the difference:

| Element | Purpose | When It Appears | Example |
|---|---|---|---|
| **Lower-Third Title Card** | Shows the current section name and CTA | At the start of each Part (1–7) | "Part 3: Transactions — The Money Moves" |
| **Closed Captions (CC)** | Transcribes every spoken word | Throughout the entire video | "Good morning. I am the group representative..." |
| **On-Screen Text / Bullet** | Highlights a key metric or rule | During a specific feature demo | "Late Penalty = 1.5× Standard Rate" |

### How to Add Lower-Third Title Cards
Use any video editor (CapCut, DaVinci Resolve, iMovie, Premiere Pro, or YouTube Studio):

1. **At the start of Part 1** (0:00): Display for 5 seconds:
   ```
   Part 1: Dashboard Overview
   "Real-Time Revenue at a Glance"
   ```

2. **At the start of Part 2** (3:00): Display for 5 seconds:
   ```
   Part 2: Core Records CRUD
   "Master Data Before Money Moves"
   ```

3. **Continue for Parts 3–7** using the CTA text from each part's heading.

### Recommended Visual Style for Title Cards
- **Position:** Bottom 15% of screen (traditional lower-third)
- **Background:** Semi-transparent dark bar (rgba(0,0,0,0.7))
- **Font:** White, bold, sans-serif (Arial or Montserrat)
- **Animation:** Simple fade-in / fade-out (0.5 seconds)

### Do I Need to Subtitle the SQL Queries?
**No.** The SQL queries are shown on screen in phpMyAdmin — the professor can read them directly. However, you should **zoom in** (Ctrl + scroll or Cmd + +) so the text is readable at 1080p.

### Final Checklist Before Upload
- [ ] Lower-third title cards added at each Part boundary
- [ ] Captions reviewed and corrected (YouTube auto-captions or manual)
- [ ] SQL result text is large enough to read
- [ ] No password or sensitive data visible on screen
- [ ] Video exports at 1080p, H.264 MP4

---

## POST-PRODUCTION CHECKLIST

- [ ] Trim dead air at start and end.
- [ ] Add lower-third title cards: "Part 1: Dashboard", "Part 2: Core Records", etc.
- [ ] Ensure phpMyAdmin SQL results are readable (zoom in if needed).
- [ ] Export as MP4, 1080p, H.264.
- [ ] Upload to YouTube as **Unlisted**.
- [ ] Copy link into Project Plan Section 3.6.
- [ ] Submit Project Plan + video link before May 5, 2026 deadline.

---

*Script compiled by Group 13 — IS226 Web Information Systems*
*April 2026*
