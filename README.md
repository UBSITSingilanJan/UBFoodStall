# UB Food Stall

A role-based campus food directory built with PHP 8+, MySQL, PDO, Bootstrap 5, and vanilla JavaScript. It uses a simple three-layer web architecture: browser presentation (HTML/CSS/JS), PHP application logic, and a MySQL data layer.

## Setup (XAMPP)

1. Extract the project folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL.
3. Open phpMyAdmin and import `ubfoodstall.sql`. The script creates the database/tables and inserts demo accounts without dropping existing tables.
4. Check `dbconn.php`. Set `DB_PORT` to the MySQL port shown in your XAMPP Control Panel (commonly `3306` or `3308`). You can also set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` as environment variables.
5. Open `http://localhost/UBFoodStall/` (use the actual folder name if you renamed it).

### Existing database upgrade

If you already have an older `ubfoodstall` database, **back it up first**, then run the applicable migrations in order only when upgrading from the previous ZIP: `001_database_improvements.sql`, `002_reduce_indexes_and_vendor_stalls.sql`, then `003_unified_users_table.sql`. Migration 003 consolidates Admin, Customer, and Vendor accounts into one `users` table and remaps the related foreign keys. It checks for duplicate email addresses across the old role tables and orphaned stall/review account references before making changes. If a check fails, the script stops; resolve the reported data issue and rerun only after restoring/confirming the backup. Because MySQL/MariaDB DDL statements auto-commit, do not treat the migration as a rollback-safe transaction. Run each migration once. For a fresh installation, import the revised `ubfoodstall.sql` instead; do not run the migrations.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Customer | janellesambahon@gmail.com | `123` |
| Vendor | cristinaperido@gmail.com | `123` |
| Admin | admin@gmail.com | `admin123` |

These are demonstration accounts and sample menu records for local testing, not verified current UB vendors or menu listings. Change demo passwords before deploying anywhere outside a classroom/local environment.

## Features

- **Customer:** browse open stalls and available products, search by product/stall/location, filter by stall, compare prices against a budget, and submit stall-level ratings/reviews.
- **Vendor:** select among owned stalls, manage each stall's product CRUD and stock, view low-stock alerts and inventory value, view stall-specific customer feedback, open/close each stall, and add another stall under the same vendor account.
- **Admin:** create, read, update, and delete vendor/stall records.
- **Shared:** responsive navigation, form validation, output escaping, prepared statements, session role checks, and CSRF tokens on state-changing forms.

## Database design notes

See `DATABASE_DESIGN.md` for the ERD relationships, physical field/index decisions, OLTP workload, and project-specific discussion of ETL/data warehousing, distributed scaling, and analytics.

## Project structure

- `includes/` – session, escaping, role, and CSRF helpers; shared layout
- `classes/` – PDO data-access classes and menu/inventory analysis
- `customer/`, `vendor/`, `admin/` – role-specific application pages
- `assets/` – shared design system and JavaScript
- `database/migrations/` – upgrade scripts for existing installations


### Multiple stalls per vendor
The vendor workspace supports selecting among stalls owned by the logged-in vendor. Inventory, stall status, and customer reviews are scoped to the selected stall. From **My Stall**, a vendor can add another stall using one of the four configured UB locations. The selected stall is stored in the session, and the server checks ownership before loading it. Customer reviews apply to the whole stall, not an individual product.

## Final assessment preparation
See `RUBRIC_DEMO_CHECKLIST.md` for a video walkthrough aligned with the IMDBSE2 laboratory and lecture rubric, including live database verification and the three technical discussion prompts.


## Vendor menu photos and stall-level reviews
- Vendors can add a photo when creating a menu item and replace it when editing an item. Uploads accept JPG, PNG, and WEBP images up to 3 MB and are stored in `uploads/products/`.
- Customers can search food names and stall names from the discovery pages. Product results show the stall that sells each item.
- Reviews and ratings are attached to the stall. New reviews leave `Product_ID` NULL; the nullable field remains only to preserve compatibility with older records.
- For an existing database, back it up and run `database/migrations/004_product_images_stall_reviews.sql` once before using menu photo uploads. Fresh installs get `image_path` from `ubfoodstall.sql`.

## Coding style and rubric alignment
See `CODING_STYLE_AND_RUBRIC_ALIGNMENT.md` for the conventions used from the two reference projects, the mapping to all laboratory and lecture criteria, and the evidence still required before submission. The application uses procedural page flow with a small reusable PDO data-access layer; prepared statements and security protections are retained.
