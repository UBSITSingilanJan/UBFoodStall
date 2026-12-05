# UB Food Stall — Database Design and IMDBSE2 Alignment

## 1. Application architecture and workload

UB Food Stall is a browser-based, database-driven application. Its responsibilities are separated into three logical layers:

1. **Presentation layer:** PHP-rendered HTML, Bootstrap, CSS, and browser JavaScript display pages and collect input.
2. **Application layer:** PHP pages and classes validate input, enforce role rules, manage sessions, and execute prepared PDO queries.
3. **Data layer:** MySQL stores users, stalls, products, and reviews. Primary keys, foreign keys, unique constraints, and check constraints protect data integrity.

The account model uses one `users` table for Admin, Customer, and Vendor roles. Optional role-specific fields (contact, department, year level, and user type) are nullable and only populated where applicable. `food_stall`, `product`, and `review` remain separate normalized operational tables. The current system is primarily **OLTP**. Its normal workload consists of short, frequent operations: account registration/login, product insertion and editing, stock updates, stall status changes, and review submissions. The customer dashboard also runs small read/aggregation queries for menu prices and budget comparisons. Historical reporting should be moved to a separate analytical workload as the dataset grows rather than slowing the operational workflow.

## 2. Logical relationships

| Parent | Child | Relationship | Purpose |
|---|---|---|---|
| Users (Vendor role) | Food Stall | One-to-many | Vendor accounts are rows in `users`; each stall references `users.User_ID` through `food_stall.Vendor_ID`. |
| Food Stall | Product | One-to-many | A stall can list multiple products; each product belongs to one stall. |
| Users (Customer role) | Review | One-to-many, optional on review | Customer accounts are rows in `users`; `review.Customer_ID` references `users.User_ID` and can be NULL when an account is removed. |
| Food Stall | Review | One-to-many | Reviews are associated with the stall being reviewed. |
| Product | Review | One-to-many, optional for legacy records | New product reviews store a real `Product_ID`; old review rows can retain NULL during migration. |

`review.Vendor_ID` was removed because the vendor is already determined by `review.Stall_ID → food_stall.Vendor_ID`. Storing the same fact in two places could allow the values to disagree. The vendor review page now derives the vendor through the stall relationship.

## 3. Physical database design choices

The design follows the module's physical-design process: translate the logical model into DBMS tables/types/constraints; choose access methods and indexes; estimate future growth; consider transaction and response-time needs; then refine based on measured query performance.

| Field / group | Design choice | Reason |
|---|---|---|
| Primary keys | `INT UNSIGNED AUTO_INCREMENT` | Compact surrogate identifiers suitable for the expected project scale. |
| Names | `VARCHAR(50)` / `VARCHAR(80)` / `VARCHAR(100)` | Variable-length text with realistic limits instead of using `VARCHAR(255)` for every field. |
| Email | `VARCHAR(254)` with UNIQUE index | Supports standard email-length values and enforces one unique email across Admin, Customer, and Vendor accounts. |
| Password | `VARCHAR(255)` | Stores password hashes, not plaintext passwords. |
| Price | `DECIMAL(10,2)` | Exact currency representation; avoids floating-point rounding errors. |
| Stock / year / rating | `INT UNSIGNED` or `TINYINT UNSIGNED` plus CHECK constraints | Numeric values with domain limits; rating must be 1–5 and stock cannot be negative. |
| Status / department / user type | `ENUM` | Values come from a known, repeated set and invalid values should be rejected. |
| Review date | `DATE` | Supports date validation, sorting, and date-based reporting. |
| Review text | `VARCHAR(1000)` | Stores a bounded comment; large media is not stored in the relational tables. |

### Index choices

- Unique indexes on account emails support fast login lookups and enforce uniqueness.
- Foreign-key indexes on `food_stall.Vendor_ID`, `product.Stall_ID`, and review relationships support joins and referential checks. InnoDB may create a supporting index automatically for `review.Customer_ID`; verify it with `SHOW INDEX` before adding another.
- `food_stall(Vendor_ID)` supports vendor-to-stall lookup and the foreign key.
- `product(Stall_ID)` supports product retrieval by stall and the foreign key.
- `review(Stall_ID, reviewDate)` and `review(Product_ID, reviewDate)` support vendor/product review history.

Indexes improve reads but consume storage and add work to INSERT, UPDATE, and DELETE operations. Therefore, the project keeps only the essential relationship and uniqueness indexes rather than indexing every filter or sort column.

## 4. Data integrity and application safeguards

- InnoDB foreign keys maintain parent/child relationships.
- The UNIQUE constraint on `users.email` prevents the same email from being registered under multiple roles.
- CHECK constraints validate year level, product price, and rating ranges on supported MySQL/MariaDB versions.
- Product writes use prepared PDO statements and are scoped to the vendor's own `Stall_ID`.
- Passwords are checked with `password_verify()` and stored using `password_hash()`.
- Output is escaped with the shared `e()` helper to reduce cross-site scripting risk.
- Role guards prevent customers, vendors, and administrators from opening each other's restricted pages.
- CSRF tokens protect state-changing registration, vendor product, and admin vendor forms; customer reviews and stall status use their own CSRF tokens.
- Vendor creation/update/deletion uses database transactions when more than one related record is affected.

## 5. Data warehouse integration (future analytical environment)

The live MySQL database should remain the OLTP source of truth. A separate warehouse can receive scheduled extracts so reporting does not compete with product edits, stock updates, and reviews.

**ETL proposal:**

1. **Extract:** read `users`, `food_stall`, `product`, and `review` rows using a scheduled job and a last-updated/watermark strategy. A future `orders`/`order_items` feature would provide actual sales and quantity measures; the current application does not yet record purchases.
2. **Transform:** standardize stall locations and dates, validate rating values, map product/stall/customer identifiers to warehouse keys, and calculate derived measures such as review count and average rating. Preserve historical snapshots rather than overwriting previous analytical values.
3. **Load:** load dimensions first, then facts, using repeatable batch loads and a load timestamp for traceability.

A **Kimball-style star schema** is a practical starting point for this project because it is easier to query for focused campus reporting:

- `DimDate` — date, month, quarter, year, weekday.
- `DimStall` — stall name, building/location, vendor attributes.
- `DimProduct` — product name and product category (a category field would need to be added to the operational application first).
- `DimCustomer` — non-sensitive, approved demographic groupings such as department and user type; avoid exposing personal identifiers in reports.
- `FactReview` — grain: one row per submitted review; measures include rating and review count (1).
- `FactInventorySnapshot` — grain: one row per product per snapshot date; measures include stock quantity and inventory value.
- A future `FactOrderLine` — grain: one row per purchased product line; measures include quantity and sales amount, once orders are implemented.

This separates operational transaction handling from historical trend analysis. The warehouse is not currently implemented in the application; this is a proposed integration aligned with the assessment prompt.

## 6. Data distribution and scaling strategy

Do not distribute this small classroom database prematurely. Begin with a well-sized MySQL instance, efficient queries, indexes based on observed workload, connection/error monitoring, and tested backups.

If traffic and data volume increase:

1. **Vertical scaling:** add CPU, memory, and faster storage while monitoring query latency and connection usage.
2. **Read replication and allocation:** place read-heavy public menu and reporting queries on a replica while keeping writes on the primary database. Replication introduces lag, so immediately after a stock update the vendor should read from the primary to avoid showing stale stock.
3. **Horizontal fragmentation / sharding:** if the product/review dataset becomes too large for one server, distribute records by a stable key such as `Stall_ID` or a region/building group. Keep all related stall products and reviews allocated together where possible to reduce cross-shard joins.
4. **Backups and recovery:** schedule automated backups, retain point-in-time recovery logs where supported, and periodically test restoring to a separate environment.

Trade-offs include added operational complexity, replication lag, cross-shard queries, and more complicated transactions. A single primary database is the correct current design; replication/fragmentation are future scaling options, not features claimed as already implemented.

## 7. Analytics and Big Data opportunities

Current data can support modest descriptive analytics:

- Review ratings can reveal highly rated stalls/products and identify products with poor feedback.
- Product prices can support price-range comparisons and budget-friendly menu discovery.
- Inventory levels can identify low-stock and out-of-stock products.
- Stall status and location can show which campus areas have active food options.

With sustained use, the system could analyze the Big Data dimensions:

- **Volume:** growing product, review, and future order history.
- **Velocity:** frequent stock changes and review submissions; order events would increase event frequency.
- **Variety:** structured product/customer/stall records plus optional text review comments.

Future predictive use cases include estimating demand by product and time period, forecasting stock replenishment, and identifying rating trends. These models require enough quality historical observations. Since this version has no checkout/order records, it must not claim to calculate actual sales, revenue, or purchasing behavior yet.

## 8. Performance verification checklist

- Use MySQL `EXPLAIN` on menu search, open-stall listing, vendor inventory, and review-history queries.
- Confirm the intended indexes are selected with realistic sample data.
- Test empty tables, high product counts, long names, invalid prices, negative stock, invalid ratings, and duplicate email addresses.
- Verify that vendor A cannot edit or delete vendor B's product by changing a submitted `Product_ID`.
- Perform create/read/update/delete operations in the browser and confirm each change directly in phpMyAdmin.
- Measure response time before adding more indexes; each additional index also increases write cost.


## 9. Vendor stall management scope

The database relationship permits one vendor to own multiple food stalls. The vendor workspace now includes a stall selector on the dashboard, My Stall, and Customer Reviews pages. Inventory, status changes, and review analytics are scoped to the selected stall. A vendor can add another stall from My Stall; the server assigns it to the logged-in vendor and validates the location against the configured UB campus locations. Stall selection is also checked against the logged-in Vendor_ID, preventing a vendor from loading another vendor's stall by changing the URL. Admin edits remain scoped to the specific stall row selected in the admin list.

## 10. Upgrade and migration safety

For an existing database from the previous project ZIP, take a full backup and apply migrations `001`, `002`, and `003` in that order. Migration `003` performs preflight checks before creating the shared `users` table: it stops if an email is duplicated across the old Admin/Customer/Vendor tables or if a stall/review points to a missing legacy account. Resolve those records before retrying. MySQL/MariaDB DDL statements can auto-commit, so this upgrade is not a single rollback-safe transaction; retain the backup until the application has been tested against the upgraded database. For a new installation, import `ubfoodstall.sql` only and do not run the upgrade migrations.

The application archive has been checked for PHP syntax, but the migration and application have not been executed against a live MySQL/XAMPP database as part of this source review. Complete the browser CRUD, role-isolation, and phpMyAdmin verification in `RUBRIC_DEMO_CHECKLIST.md` before submission.


### Menu images and review ownership
The `product.image_path` column stores the relative path to a vendor-uploaded menu image. Uploaded files are validated by MIME type and size before being stored under `uploads/products/`. Reviews belong to `food_stall` through `Stall_ID`; `Product_ID` is retained as a nullable legacy compatibility field, but new customer reviews do not set it.
