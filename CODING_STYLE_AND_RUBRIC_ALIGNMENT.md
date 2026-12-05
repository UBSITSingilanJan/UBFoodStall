# UBFoodStall — Coding Style and Rubric Alignment

## Coding conventions used

This project follows the practical style demonstrated in `websys.zip` and `FINALS_Lab2_Sambahon.zip`:

- PHP page scripts use a straightforward top-to-bottom flow: includes, session/role checks, initialized variables, POST handling, database work, then HTML output.
- PDO is used for MySQL access, with prepared statements and bound parameters. This follows the safer database approach in the Sambahon reference rather than copying unsafe raw SQL patterns.
- Form handling uses `$_SERVER['REQUEST_METHOD'] === 'POST'` and explicit `isset($_POST['action'])` checks where appropriate.
- Variables are initialized before use; validation uses readable conditional branches.
- Shared functions are kept in `includes/helpers.php`; shared database operations remain grouped in the data-access files to avoid duplicating SQL across pages.
- Output is escaped with `e()`, passwords use `password_hash()` / `password_verify()`, and state-changing forms use CSRF validation.
- The current data-access layer still uses small PHP classes for reusable database operations and the menu/inventory analysis modules. The page controllers remain procedural. This hybrid retains modularity for the rubric's Code Quality criterion while keeping page logic straightforward.

## Laboratory rubric mapping (150 points)

| Criterion | Current implementation | Evidence required for an Excellent rating |
|---|---|---|
| Database Design & Implementation (25) | Unified users table; separate stalls, products, and reviews; primary/foreign keys; unique email; data types, constraints, and indexes. | Show ERD, `SHOW CREATE TABLE`, `SHOW INDEX`, explain indexes against actual search/join predicates, and provide query-plan or timing evidence. |
| CRUD Functionality (25) | Customer registration; admin vendor/stall management; vendor stall/product management; customer stall reviews. | Demonstrate every Create, Read, Update, Delete path and verify each change in phpMyAdmin. Include invalid input and failed-operation handling. |
| Additional Features (25) | Search by food/stall/location, budget filter, product images, multi-stall vendors, stock alerts, inventory summaries, stall-level reviews. | Demonstrate each feature with seeded/local data and show edge cases (empty search, no stock, no reviews, invalid image). |
| UI/UX (25) | Shared crimson/neutral theme, responsive layouts, common controls, cards, forms, tables, and navigation. | Test customer/vendor/admin screens at desktop and mobile widths; capture consistent alignment, keyboard focus, validation, and navigation evidence. |
| Code Quality & Completeness (25) | Shared helpers, PDO prepared statements, role checks, escaping, CSRF, role-specific folders, page-level procedural flow, reusable data-access modules. | Provide real Git commits or Drive version history that matches weekly narrative and individual contribution reports. Explain the project structure. |
| Database Integration, Stability & Error Handling (25) | PDO/MySQL connection, server-side validation, upload validation, ownership checks, database constraints, exception logging. | Run the full app in the team's XAMPP/MySQL setup; test duplicate accounts, invalid inputs, role boundaries, cross-vendor IDs, bad uploads, DB failure, and live CRUD persistence. |

## Lecture rubric mapping (100 points)

| Criterion | Project-specific explanation to present | Required distinction |
|---|---|---|
| Data Warehousing (30) | MySQL operational tables are the OLTP source. Propose ETL to clean and load historical records into a Star Schema with dimensions such as Date, Stall, Product, and privacy-safe Customer, plus a FactReview table. | The warehouse is a proposal, not a currently implemented subsystem. Do not claim otherwise. |
| Distributed Databases / Data Distribution (30) | Start with one MySQL primary; scale vertically first, then add read replicas for read-heavy browsing/reporting. If data grows substantially, consider horizontal partitioning by building/stall region. | Discuss replication lag, consistency, and cross-partition query complexity; do not claim replicas or sharding are deployed. |
| Analysis & Big Data (40) | Analyze price, stock, availability, stall ratings, and review text for descriptive/diagnostic insights. Future data could support demand forecasting and recommendation models. | There is no checkout/order dataset in the current app, so do not claim sales/revenue analytics. Connect volume, velocity, and variety to plausible future growth. |

## Submission evidence checklist

- [ ] Import the SQL into a clean test database and record the database engine/version.
- [ ] Test registration/login, duplicate email, and role restrictions.
- [ ] Perform admin vendor/stall CRUD and verify each result in phpMyAdmin.
- [ ] Perform vendor stall/product CRUD, image replacement, stock updates, and deletion; verify database rows.
- [ ] Submit a customer stall review and verify `Stall_ID` and nullable `Product_ID` behavior.
- [ ] Test invalid values, invalid/oversized image files, and cross-vendor ID tampering.
- [ ] Capture desktop and phone-width UI evidence for customer, vendor, and admin.
- [ ] Show schema, indexes, and query-plan/performance evidence; do not infer optimization from index existence alone.
- [ ] Include authentic GitHub/Drive history, weekly narratives, individual contribution reports, and an accessible project folder.
- [ ] Record a presentation of at least 10 minutes covering the project introduction, purpose, end-to-end demo, error/security cases, live database verification, ETL/warehouse, distribution/scaling, and analytics/Big Data.

## Verification status

This document is a rubric alignment and test plan, not proof that all tests passed. PHP syntax and ZIP integrity can be checked separately, but the team must complete browser and live MySQL testing in its own XAMPP environment. Do not fabricate test results, version history, weekly reports, or a grade.
