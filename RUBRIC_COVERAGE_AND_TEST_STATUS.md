# UBFoodStall — Rubric Coverage and Verification Status

This document maps the current source code and project materials to the IMDBSE2 final assessment rubric. It is a preparation guide, not a promised grade. A feature is not marked fully verified until it has been tested in the group's own XAMPP/MySQL environment and shown in the required video.

## Laboratory rubric — 150 points

| Criterion | Current project coverage | Evidence to show | Status |
|---|---|---|---|
| Database Design & Implementation (25) | Unified `users` table; separate `food_stall`, `product`, and `review` tables; primary/foreign keys; unique email; decimal prices; validation constraints and indexes. | ERD/schema, `SHOW CREATE TABLE`, `SHOW INDEX`, and explanation of key/index choices. | Implemented in schema; verify on local DB |
| CRUD Functionality (25) | Customer registration; admin vendor/stall management; vendor stall and product management; stall reviews. | Perform create, read, update, and delete in the UI and confirm each changed row in phpMyAdmin. | Implemented in source; live CRUD test required |
| Additional Features (25) | Search by food/stall/location; budget filtering; product images; multi-stall vendor account; inventory and low-stock summaries; stall-level review summaries. | Demonstrate each feature using actual seeded/local data. | Implemented in source; browser test required |
| UI/UX (25) | Consistent UB-red accent, white/neutral surfaces, readable forms/cards, responsive grid and navigation. | Show customer, vendor, and admin views at desktop and phone widths. | Implemented in CSS; device/browser check required |
| Code Quality & Completeness (25) | Shared helpers, PDO data-access classes, role checks, prepared statements, output escaping, CSRF checks, and organized role folders. Source-code comments and unused prototype-only files have been removed. | Explain project structure; show real GitHub commits or Drive version history beside weekly reports. | Source cleanup completed; history must be supplied by team |
| Database Integration, Stability & Error Handling (25) | PDO/MySQL integration, server-side validation, upload validation, ownership checks, and database constraints. | Test invalid inputs, duplicate email, role restrictions, cross-vendor access attempts, image upload errors, and live DB changes. | Implemented in source; runtime testing required |

## Lecture rubric — 100 points

| Criterion | Project-specific discussion to present | Status |
|---|---|---|
| Data Warehousing (30) | Explain MySQL OLTP source tables, scheduled extract/transform/load, a Star Schema with `DimDate`, `DimStall`, `DimProduct`, privacy-safe `DimCustomer`, and `FactReview`. Clearly state the warehouse is proposed, not implemented. | Documented in `DATABASE_DESIGN.md`; explain in video |
| Distributed Databases / Data Distribution (30) | Explain why one MySQL primary is suitable now; propose vertical scaling, read replicas for read-heavy queries, and later horizontal fragmentation by stall/building. Discuss replication lag and cross-shard complexity. | Documented in `DATABASE_DESIGN.md`; explain in video |
| Analysis & Big Data (40) | Use menu prices, stock levels, stall availability, ratings, and review text for descriptive/diagnostic analysis. Discuss volume, velocity, variety and future demand forecasting. Do not claim sales analytics because checkout/orders are not implemented. | Documented in `DATABASE_DESIGN.md`; explain in video |

## Required verification before submission

- [ ] Import the fresh-install SQL into a clean test database, or back up and apply only the applicable migrations to an existing database.
- [ ] Run the app using the same XAMPP/PHP/MySQL versions planned for the presentation.
- [ ] Complete customer registration/login and duplicate-email validation.
- [ ] Complete admin vendor/stall create, read, update, and delete tests.
- [ ] Complete vendor stall create/switch/status and product create/read/update/delete tests.
- [ ] Upload valid JPG, PNG, and WEBP menu photos; reject invalid type and oversized files.
- [ ] Confirm a customer can search by food and stall and see which stall sells the food.
- [ ] Submit a review and confirm it is attached to `Stall_ID` with `Product_ID` NULL.
- [ ] Confirm a vendor cannot view or modify another vendor's stall or products by changing request IDs.
- [ ] Test on a phone-sized viewport and a desktop browser.
- [ ] Show the resulting database rows live in phpMyAdmin.
- [ ] Include the actual 10-minute-or-longer video, accessible repository/folder, weekly narratives, individual contribution reports, and authentic commit/version history.

## Limits of this source review

PHP syntax and archive integrity can be checked locally, but this environment does not run the team's XAMPP/MySQL installation. Do not describe the application as fully runtime-tested until the checklist above has been completed by the team. Do not fabricate commit history, weekly reports, test results, or a grade.
