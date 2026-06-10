# Smart City Transit Locker Network

## Web Information System Project Plan and Work Breakdown Structure

---

**Course:** IS226 — Web Information Systems  
**Academic Year:** 2025-2026, 2nd Semester  
**Group Representative:** Castillo, Jorhene Kim  
**Group Number:** 13  
**Date of Submission:** May 5, 2026  
**Live System URL:** https://transit-locker-network.gt.tc/  
**Demo Video Link:** [To be inserted by group prior to submission]  

---

## REQUIREMENTS COMPLIANCE CERTIFICATION

This document certifies that every mandatory submission requirement specified in the IS226 Project Submission Guidelines (AY 2025-2026, 2nd Semester) has been satisfied. A full traceability matrix is provided in Appendix A at the end of this plan.

---

## Section 1.0 — Group Composition

| # | Name | Assigned Module(s) | Primary Responsibility |
|---|------|--------------------|------------------------|
| 1 | **Castillo, Jorhene Kim** (Group Representative) | Users, Contracts, Revenue Report, Book Locker, Cancel Booking | Core records CRUD, transaction logic, financial reporting |
| 2 | Blazhievskii, Artem | Stations, Extend Rental, Maintenance Report | Station management, rental extensions, maintenance analytics |
| 3 | Reynalda, Reynalen | Locker Categories/Sizes, Create Maintenance Ticket, User Engagement Report | Inventory sizing, maintenance workflow, user analytics |
| 4 | Salim, Ben-Rasheed | Maintenance Staff, Resolve Maintenance, Staff Performance Report | Personnel management, ticket resolution, HR analytics |
| 5 | Saltat, Lady Lyne | Locker Units, Checkout/Return, Locker Utilization Report | Physical inventory, return processing, occupancy analytics |

The group representative serves as the primary liaison with the course instructor, coordinates submission deadlines, and ensures document standardization across all modules.

---

## Section 2.0 — Rationale and Objectives

### 2.1 Rationale for Topic Selection

Metro Manila, the National Capital Region of the Philippines, is one of the most densely populated urban areas in Southeast Asia, with an estimated daytime population exceeding 15 million (Philippine Statistics Authority, 2024). The region's public transit infrastructure—including the Metro Rail Transit (MRT) Line 3, Light Rail Transit (LRT) Lines 1 and 2, and numerous bus terminals—serves as the primary mobility backbone for millions of daily commuters (Department of Transportation, 2023). However, a persistent operational gap exists: commuters who travel with luggage, shopping bags, or work equipment have no secure, temporary storage option within transit hubs. This forces travelers to either carry heavy items throughout their journey or leave belongings unattended, creating both inconvenience and security risks.

The Smart City Transit Locker Network was conceived to address this specific urban logistics challenge. By deploying an integrated web-based administration system across transit stations, the project enables secure locker rentals with real-time inventory tracking, automated cost calculation, maintenance scheduling, and business intelligence reporting. The choice of this topic aligns with the Smart City Manila initiative under the Philippine Development Plan 2023-2028, which emphasizes digital transformation in public services (National Economic and Development Authority, 2023).

### 2.2 System Objectives

1. **Operational Efficiency:** Provide transit station administrators with a centralized digital platform to manage locker inventory, process rental transactions, and monitor maintenance status without relying on paper-based logs.

2. **Financial Accountability:** Implement automated cost computation for hourly and daily rentals, enforce late-return penalties at 1.5 times the standard rate, and generate per-station revenue reports to support fiscal transparency.

3. **Audit Integrity:** Maintain complete transactional logs for every booking, return, extension, cancellation, and maintenance activity to satisfy internal audit requirements and regulatory compliance.

4. **User Safety and Access Control:** Enforce role-based authentication for administrators, validate commuter eligibility through status checks, and prevent new bookings by users with overdue contracts or unsettled penalties.

5. **Data-Driven Decision Making:** Deliver time-dimension-filtered reports with Chart.js visualization and CSV export to enable management to identify high-demand stations, underutilized locker categories, and maintenance staff performance trends.

---

## Section 3.0 — System Information

### 3.1 Frontend and Backend Language Including Frameworks, Plugins

| Layer | Technology | Version | Purpose |
|-------|-----------|---------|---------|
| **Backend Language** | PHP | 8.1+ | Server-side scripting using procedural programming style with mysqli extension |
| **Frontend Markup** | HTML5 | Living Standard | Semantic page structure, form inputs, data tables, accessibility attributes (aria-label, role) |
| **Frontend Styling** | CSS3 | — | Custom stylesheet layered over Bootstrap for project-specific theming |
| **CSS Framework** | Bootstrap | 5.3.2 | Responsive grid system, component library (cards, modals, badges, pagination), utility classes |
| **Icon Library** | Bootstrap Icons | 1.11.1 | SVG-based iconography for navigation and status indicators |
| **Data Visualization** | Chart.js | 4.x | Client-side bar, line, and pie charts for report dashboards |
| **JavaScript** | Vanilla ES6+ | — | AJAX fetch calls, DOM manipulation, dynamic cost calculators, form validation |

The system bundles all frontend dependencies locally within the `css/` and `js/` directories, ensuring zero external CDN dependency and full offline functionality.

### 3.2 Web/App Server OS and Version

| Component | Specification |
|-----------|-------------|
| **Server Software** | Apache HTTP Server (distributed via XAMPP) |
| **XAMPP Version** | 8.0+ (includes PHP 8.1+, MySQL 8.0+, phpMyAdmin) |
| **Operating System (Development)** | Windows 11 / macOS / Linux (cross-platform compatible) |
| **Operating System (Production)** | Linux-based shared hosting (confirmed via live URL deployment) |
| **Protocol Support** | HTTP/1.1 and HTTPS (secure cookie flag conditionally enabled) |

### 3.3 DBMS Engine and Version

| Property | Value |
|----------|-------|
| **DBMS** | MySQL |
| **Version** | 8.0+ |
| **Storage Engine** | InnoDB (enables foreign key constraints, transaction support, row-level locking) |
| **Database Name** | `smart_locker_db` |
| **Connection Driver** | PHP mysqli extension with UTF-8MB4 charset |
| **Authentication** | Native MySQL authentication |
| **Schema File** | `database/setup_prod.sql` (contains full DDL, sequence-table sample data generation, and default admin account; optimized for shared hosting deployment) |

### 3.4 Cloud Provider

The production deployment at https://transit-locker-network.gt.tc/ is hosted on a shared hosting environment with a `.tc` domain registration. No major public cloud provider (AWS, Azure, GCP) is currently utilized. The system architecture is cloud-agnostic and can be migrated to any LAMP-stack-compatible hosting provider without code modification.

### 3.5 Client Endpoint

| Environment | Endpoint |
|-------------|----------|
| **Local Development** | `http://localhost/smart-locker/` |
| **Production** | `https://transit-locker-network.gt.tc/` |

The application uses dynamic BASE_URL detection in `config/database.php`, allowing seamless deployment across subdirectories, root domains, or alternate ports without manual URL rewriting.

### 3.6 Link to Demo Video

*To be provided by the group prior to final submission. The video will be uploaded as a private YouTube link or Google Drive playable file and inserted here.*

---

## Section 4.0 — System Architecture

### 4.1 Architectural Model: Three-Tier Monolithic Architecture

The Smart City Transit Locker Network follows a **three-tier monolithic architecture**, a design pattern widely adopted in enterprise web applications for its simplicity, maintainability, and clear separation of concerns (Richardson, 2018). The three tiers are:

1. **Presentation Tier:** Responsible for rendering the user interface, capturing user input, and displaying data. Implemented through PHP files that generate HTML5 markup enhanced by Bootstrap 5.3 components and Chart.js visualizations.

2. **Application Logic Tier:** Handles business rules, request routing, authentication, data validation, and multi-table transaction orchestration. Implemented through PHP procedural scripts in the `records/`, `transactions/`, and `reports/` directories.

3. **Data Tier:** Manages persistent storage, relational integrity, and query execution. Implemented through MySQL 8.0 with InnoDB engine, foreign key constraints, ENUM fields, and sequence-table seeding (`setup_prod.sql`).

### 4.2 Request Flow Diagram

```
[Browser/Client]  ←→  [PHP Application Server]  ←→  [MySQL Database]
      │                       │                           │
      ▼                       ▼                           ▼
  HTTP Request          Apache routes to            Query execution
  (GET/POST)            relevant .php file          (SELECT/INSERT/
                                                      UPDATE/DELETE)
      │                       │                           │
      ▼                       ▼                           ▼
  HTML/CSS/JS         Includes header.php             InnoDB tables
  rendered via        (session, DB conn,              with FK
  Bootstrap           auth check)                     constraints
  + Chart.js
```

### 4.3 File Organization by Architectural Tier

| Tier | Directory | Contents |
|------|-----------|----------|
| Presentation | `css/`, `js/`, `img/` | Static assets (Bootstrap, icons, custom styles, charts) |
| Presentation | `includes/header.php`, `includes/footer.php` | Shared page templates, navigation, flash messages |
| Application | `config/database.php` | Database connection, session initialization, BASE_URL, auth helpers |
| Application | `includes/functions.php` | Sanitization, redirect, flash messages, pagination, formatting |
| Application | `records/` | CRUD modules for core entities (5 modules × 5 files each) |
| Application | `transactions/` | Multi-table business transactions (7 operations) |
| Application | `reports/` | Aggregated business intelligence with filtering, CSV export, charts |
| Data | `database/setup_prod.sql` | Schema definition, sequence-table seeding, sample data, admin seed; optimized for shared hosting |

### 4.4 Authentication and Security Architecture

The security layer operates across all three tiers:

- **Presentation Tier:** CSRF tokens embedded in every form, hidden fields prevent cross-site request forgery.
- **Application Tier:** `requireLogin()` guards every protected page; `password_verify()` validates bcrypt hashes; `sanitize()` applies `real_escape_string()` and `htmlspecialchars()`.
- **Data Tier:** Prepared statements (`$conn->prepare()` + `bind_param()`) for all INSERT/UPDATE operations; InnoDB foreign keys prevent orphaned records.

---

## Section 5.0 — Database Entity-Relationship Diagram

### 5.1 ERD Description

The schema comprises **13 tables** organized into three functional categories: Core Records (6 tables), Transaction/Audit Logs (6 tables), and Authentication (1 table). The diagram below uses Crow's Foot notation for cardinality.

```
[users] 1 ----< [contracts] >---- 1 [lockers]
   │                │                  │
   │                │                  │
   │                │                  >---- 1 [stations]
   │                │                  │
   │                │                  >---- 1 [locker_categories]
   │                │
   │                >----< [bookings]
   │                >----< [returns]
   │                >----< [extensions]
   │                >----< [cancellations]
   │
   >----< [user_reports] >---- [lockers]

[maintenance_staff] >---- 1 [stations]
   │
   >----< [maintenance_tickets] >---- [lockers]

[admin_users] (standalone authentication)
```

### 5.2 Entity Definitions and Cardinalities

| Relationship | Cardinality | Referential Action |
|-------------|-------------|-------------------|
| `users` → `contracts` | 1 : 0..N | A user may have zero or many contracts over time |
| `lockers` → `contracts` | 1 : 0..N | A locker may have zero or many historical contracts |
| `stations` → `lockers` | 1 : 0..N | A station may host zero or many locker units |
| `locker_categories` → `lockers` | 1 : 0..N | A category may describe zero or many physical lockers |
| `contracts` → `bookings` | 1 : 1 | Each contract generates exactly one booking log |
| `contracts` → `returns` | 1 : 0..1 | Completed contracts generate one return log |
| `contracts` → `extensions` | 1 : 0..N | Extended contracts generate one or more extension logs |
| `contracts` → `cancellations` | 1 : 0..1 | Cancelled contracts generate one cancellation log |
| `lockers` → `maintenance_tickets` | 1 : 0..N | A locker may have zero or many maintenance tickets |
| `maintenance_staff` → `maintenance_tickets` | 1 : 0..N | A staff member may be assigned zero or many tickets |
| `users` → `user_reports` | 1 : 0..N | A user may submit zero or many issue reports |
| `lockers` → `user_reports` | 1 : 0..N | A locker may be reported in zero or many user reports |
| `stations` → `maintenance_staff` | 1 : 0..N | A station may assign zero or many staff members |

### 5.3 Key Constraints and Indexes

All core tables enforce `UNIQUE` constraints on business keys (`commuter_number`, `station_code`, `locker_code`, `contract_number`, `staff_number`, `ticket_number`, `category_code`). Primary keys use `AUTO_INCREMENT`. Foreign keys use `ON DELETE RESTRICT` semantics (enforced by application logic rather than cascading deletes) to prevent accidental data loss.

---

## Section 6.0 — Listing of Records (Tables)

### 6.1 Core Records (Core Tables)

These tables store master data entities that are managed through full CRUD interfaces in the `records/` directory.

| # | Table | Primary Key | Purpose | Sample Records |
|---|-------|-------------|---------|----------------|
| 1 | `users` | `user_id` | Commuter accounts with unique commuter numbers | 110+ |
| 2 | `stations` | `station_id` | Transit station locations and operating parameters | 100+ |
| 3 | `locker_categories` | `category_id` | Size categories with dimensions and dynamic pricing | 100+ |
| 4 | `lockers` | `locker_id` | Individual locker units with real-time status | 120+ |
| 5 | `maintenance_staff` | `staff_id` | Personnel records with shift schedules and station assignments | 100+ |
| 6 | `contracts` | `contract_id` | Rental agreements linking users to lockers | 120+ |

---

> **Continued in `IS226_PROJECT_PLAN_AND_WBS_APPENDIX.md`:** Sections 6.2–6.3 (Transactions and Reports Tables), 7.0 (Business Rules), 8.0 (WBS), 9.0 (Future Work), 10.0 (AI Declaration), 11.0 (References), and Appendix A (Requirements Compliance Certification & Grade Proofs).
