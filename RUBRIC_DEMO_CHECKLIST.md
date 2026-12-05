# UBFoodStall — IMDBSE2 Final Rubric Demonstration Checklist

Use this checklist while preparing the required video (minimum 10 minutes). The checklist supports the rubric; it does not replace actual browser/database testing, weekly reports, or repository history.

## Laboratory rubric — 150 points

### 1. Database design and implementation (25)
- [ ] Show the `users` table and explain that `role` distinguishes Admin, Customer, and Vendor.
- [ ] Show `food_stall`, `product`, and `review` as separate related tables.
- [ ] Explain primary keys, foreign keys, the unique email constraint, `DECIMAL(10,2)` prices, and the small set of indexes.
- [ ] In phpMyAdmin, show the relationships and run `SHOW INDEX FROM users;`, `SHOW INDEX FROM food_stall;`, `SHOW INDEX FROM product;`, and `SHOW INDEX FROM review;`.

### 2. CRUD functionality (25)
- [ ] Create: register a customer; add a vendor/stall; add a product; submit a review.
- [ ] Read: browse stalls/products; view vendor inventory; view customer reviews.
- [ ] Update: edit a vendor/stall; edit product details/stock; change stall Open/Closed status.
- [ ] Delete: remove a product and demonstrate vendor/stall deletion only after confirming the effect on related records.
- [ ] After each operation, refresh phpMyAdmin and show the matching row change.

### 3. Additional features (25)
- [ ] Demonstrate product search, stall/location filtering, budget filtering, menu comparison, inventory/low-stock information, stall switching, and review summaries.
- [ ] Demonstrate that a vendor can add and switch between multiple stalls.

### 4. UI/UX (25)
- [ ] Show the customer, vendor, and admin views and the navigation between their main workflows.
- [ ] Demonstrate the responsive layout at desktop and mobile widths if available.

### 5. Code quality and completeness (25)
- [ ] Show the project folder structure and explain the shared helper/data-access classes.
- [ ] Show GitHub commits or Google Drive version history alongside weekly narrative and individual contribution reports. These must be the group's real records; do not fabricate history.

### 6. Database integration, stability, and error handling (25)
- [ ] Submit invalid registration data and a duplicate email; show a clear rejection.
- [ ] Submit invalid price/stock/rating values and show validation.
- [ ] Attempt to open another role's restricted page while logged in; show role-based denial/redirect.
- [ ] Attempt a vendor action using a stall/product belonging to another vendor; verify it is rejected.
- [ ] Show the live DB rows changing after CRUD actions. A screenshot of static sample data is not live verification.

## Lecture rubric — 100 points

### Data warehousing (30)
Explain the current MySQL tables as the OLTP source. Propose an ETL flow: extract users/stalls/products/reviews on a schedule, transform and validate fields, then load dimensions and facts. A suitable first mart is a review mart with `DimDate`, `DimStall`, `DimProduct`, privacy-safe `DimCustomer`, and `FactReview` at one row per review. A future inventory snapshot fact can track stock by product/date. State clearly that the warehouse is proposed, not currently implemented.

### Distributed databases / data distribution (30)
Explain that one MySQL primary is appropriate at the current project scale. As usage grows: vertically scale first; add a read replica for read-heavy public menu/reporting queries while writes remain on the primary; later consider horizontal fragmentation by stall/building for larger datasets. Discuss replication lag, cross-shard joins, transaction complexity, and operational overhead. Do not claim distribution is already implemented.

### Analysis and Big Data (40)
Use actual app data examples: menu prices and budget filters, available stock and low-stock products, open/closed stalls, and rating/review patterns. Discuss descriptive analysis now, diagnostic analysis to investigate low ratings or stock-outs, and future predictive demand/stock forecasting only after enough time-series observations exist. Mention volume (growing reviews/products), velocity (stock updates/reviews), and variety (structured records plus review text). The current system does not record orders, so do not claim real sales/revenue analytics.

## Suggested 10–12 minute video flow
1. Project/team/purpose — 1 minute.
2. Architecture and unified database design — 1.5 minutes.
3. Customer workflow — 1.5 minutes.
4. Vendor workflow including multiple stalls and product CRUD — 2 minutes.
5. Admin vendor/stall CRUD — 1 minute.
6. Validation, security, error handling, and live phpMyAdmin verification — 2 minutes.
7. ETL/warehouse, distribution/scaling, analytics — 2–3 minutes.

## Final checks before recording
- [ ] Back up the database.
- [ ] Run the correct fresh-install SQL or the one-time upgrade migrations (not both).
- [ ] Test the workflows in the same XAMPP setup that will be recorded.
- [ ] Keep demo account credentials private outside the classroom and change defaults before any public deployment.
- [ ] Confirm that the repository/folder is accessible and weekly documentation is complete.
