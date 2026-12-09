# CDM — Cultivation & Data Management for Mushrooms

A full-featured PHP MVC inventory and operations system for a mushroom farm/business:
Production, Harvest, Processing, Inventory, Sales, Delivery, Expenses, Employees, and
a Reports dashboard with date-range filtering — all behind a login screen.

## Tech stack
- PHP 8+ (plain PHP, no framework — custom lightweight MVC)
- MySQL / MariaDB (PDO, prepared statements throughout)
- Bootstrap 5 + Bootstrap Icons (via CDN)
- Chart.js (via CDN, used on the Dashboard)

## Folder structure
```
mushroom-system/
├── app/
│   ├── controllers/     # One controller per module
│   ├── models/          # One model per table (extends core/Model.php)
│   ├── core/             # App.php (router), Controller.php, Model.php (base classes)
│   ├── views/            # layouts/ (header, sidebar, footer) + one folder per module
│   └── helpers.php       # e(), peso(), niceDate(), csrf, statusBadge(), etc.
├── config/
│   └── database.php      # PDO connection settings — EDIT THIS
├── public/                # Web root — point your server here
│   ├── index.php          # Front controller / router entry point
│   ├── .htaccess          # Pretty URL rewriting (Apache + mod_rewrite)
│   ├── images/             # Farm photos and transparent CDM logo
│   ├── css/style.css
│   └── js/app.js
└── database/
    └── mushroom_db.sql    # Full schema + seed data
```

## Setup (XAMPP / Apache + MySQL)

1. **Copy the project.** Place the whole `mushroom-system` folder inside your
   `htdocs` (XAMPP) or `www` folder.

2. **Create the database.** For a fresh installation, open phpMyAdmin (or the
   `mysql` CLI) and import `database/mushroom_db.sql`. This creates the
   `mushroom_db` database, tables, and fictional sample records across the farm,
   inventory, sales, delivery, expense, quality, and employee modules. Dashboards
   and reports calculate from those records. This seed script is for a fresh
   installation only; back up an existing database before schema changes and do
   not re-import it over a database containing records.

3. **Configure the connection.** Edit `config/database.php` if your MySQL
   username/password differ from the defaults (`root` / empty password).

For an existing database, back it up before applying schema changes. The updated
application creates one fulfillment for each new sale and no longer offers
manual fulfillment creation. To enforce that one-to-one relationship in an
existing database, first check for duplicate fulfillment rows:

```sql
SELECT sale_id, COUNT(*) AS record_count
FROM delivery
GROUP BY sale_id
HAVING COUNT(*) > 1;
```

Resolve any duplicates by keeping the correct fulfillment for each sale, then
add the unique key:

```sql
ALTER TABLE delivery ADD UNIQUE KEY uq_delivery_sale_id (sale_id);
```

Existing `sales` tables may still have the older fulfillment columns. They are
no longer used or updated; the `delivery` table is authoritative.

4. **Set the web root to `public/`.**
   - Easiest: in XAMPP, either move/symlink so Apache's `DocumentRoot` points
     at `mushroom-system/public`, **or**
   - Just browse to `http://localhost/mushroom-system/public/` — routing
     works either way because `BASE_URL` is auto-detected.
   - Make sure Apache's `mod_rewrite` is enabled (it is by default in XAMPP)
     so the `.htaccess` pretty-URL rewriting works.

5. **Log in.** Go to `.../public/auth/login`.
   - Choose **Owner** and use `admin` / `password123`.
   - Choose **Employee** and use `mstaff` or `preyes` / `password123`.
   - The selected account type must match the role assigned to that username.
   - **Change these passwords** (via the Employees module) before using this
     in a real/production setting.

## Account access
- `admin` accounts are **Owners**. Owners can view business and operations
  dashboards and can access farm operations, sales, delivery, expenses, quality
  and losses, reports, employees, and settings.
- `manager` and `staff` accounts are **Employees**. Employees can access the
  Sales and Delivery modules, a read-only overall inventory view, and their
  account settings. Their dashboard includes total sales for Fruiting Bags and
  Oyster Mushroom plus sales and fulfillment activity; farm operations,
  inventory changes, expenses, reports, and employee administration are not
  available to them.
- The Owner/Employee choice on the sign-in form is checked against the
  authenticated account; it does not grant access by itself. Owner-only routes
  are also enforced by the server, not just hidden from the navigation.
- The sign-in page uses a responsive split layout, the local mushroom farm photo
  at `public/images/mushroom-farm.jpg`, and a softly illuminated transparent logo.
- The dashboard welcome banner automatically cycles through real mushroom
  cultivation and harvest photos; the carousel can be paused or moved manually.
  “9z - Mushrooms” by Leslie Seaton ([photo](https://commons.wikimedia.org/wiki/File:9z_-_Mushrooms_(9791582604).jpg),
  [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/)) and “Harvesting
  mushrooms from manure” by NIOSH ([photo](https://commons.wikimedia.org/wiki/File:Harvesting_mushrooms_from_manure.jpg),
  public domain) are from Wikimedia Commons.
- The transparent farm logo is stored at `public/images/cmd-logo.png` and is
  used in the sign-in page and application navigation. The logo artwork reads CDM;
  the legacy filename is retained so existing installations keep working.
- Printable receipts include a faint “Brought to you by Error 404: Brain Not
  Found” watermark.

## Modules included
| Module | Functionality |
|--------|---------------|
| Dashboard | Owners see farm operations, harvest, inventory, delivery, employee, and sales metrics, including sales and harvest charts. Employees see overall Fruiting Bags and Oyster Mushroom sales, sales payment totals, and recent business activity. |
| Production | Creates and updates growing batches with batch code, mushroom variety, substrate, bag quantity, inoculation and expected harvest dates, growing location, responsible employee, status, and notes. Status options include Incubation, Fruiting, Harvesting, Completed, and Failed. |
| Harvest | Records product name, weight, date, grade (A, B, C, or Reject), production batch, harvester, and notes. The batch selector lists all production batches and shows each batch's status. Accepted harvests add stock to Finished Products; rejected harvests are recorded as rejected products. |
| Processing | Records processing output (Fresh Pack, Dried, Powdered, Marinated, or Other), input and output weights, output unit, process date, employee, status, and notes. |
| Inventory | Owners manage Raw Products / Materials and Finished Products, while employees have read-only access. The overview shows raw and finished item counts, low- and out-of-stock counts broken down by type, and current finished stock; Sales and Delivery have their own pages. Adjustment History records signed quantity changes, reasons, timestamps, and the employee when known. Stock status is calculated automatically: Out of Stock at zero, Low Stock at or below the reorder level, and In Stock otherwise. Low- and out-of-stock records are prioritized in the lists. |
| Sales | Creates invoice transactions with customer details, finished product, quantity, price, sale date, seller, and payment status. Pending and Partial sales show the next payment due one month after the sale date on the sales list and receipt. Installment amounts and payment history are not tracked. Totals are calculated from quantity multiplied by unit price; receipts are printable and invoice numbers are generated automatically. A sale deducts finished-product stock and creates one pending fulfillment record, which is completed in Delivery. |
| Delivery | One fulfillment record is created automatically for each sale. Manage its method, schedule, address, notes, and status here: **Pick up by the customer** (pick-up date; Pending status) or **Delivered by the owner** (address, delivery date; Pending, For Delivery, or Delivered status). Deleting a sale also deletes its fulfillment. |
| Expenses | Records categorized expenses with amount, date, description, and recorder. Tabs are provided for Substrate, Utilities, Labor, Equipment, Transport, Packaging, Rent, Other, and any additional category already present in the records. |
| Quality & Losses | Owners can review rejected products, customer returns, and farm losses. Harvest records graded Reject are added automatically; manual rejection entry is for rejects not already recorded against a harvest. Returns have an inspection status and action; only an Approved return marked Restock is added back to finished inventory. Recorded losses deduct from the selected raw or finished inventory. |
| Employees | Manages staff accounts and employee details, including username, position, role (admin/manager/staff), salary, hire date, and active/inactive status. |
| Reports | For owners only, provides a date-range summary of sales, expenses, net profit, rejected quantities, farm losses, harvested weight, sales by product, expenses by category, and production/harvest totals. Reports can be printed. |
| Settings | Lets the signed-in account review its details and change its password. |

## Interface features
- The application has a collapsible navigation sidebar, case-insensitive,
  partial and multi-word page/current-list search, and a responsive layout
  shared across modules.
- Translucent green glass-style surfaces are used throughout the dashboards and
  application panels.
- Light and dark themes apply across the application and are saved in the current
  browser. Owner dashboard charts have a subtle neon glow in dark mode; light-mode
  chart colors remain unchanged.
- Delivery, inventory, quality, and expense screens use tabs to organize related
  records. Sales distinguishes paid invoices from pending or partial invoices.
- The notification menu surfaces current low/out-of-stock inventory, harvests due in
  the next seven days, and pending or for-delivery transactions. Read status and notification
  history are stored per account in that browser; alerts are based on current database
  conditions rather than fabricated sample activity.
- The Owner dashboard includes a live weather forecast and farm advisory for the
  configured farm location. It refreshes periodically, indicates when cached data is
  being shown, and reminds users to check actual growing-room readings.

## Weather location configuration

The Owner dashboard weather card uses the Open-Meteo geocoding and forecast APIs;
no API key is required. The default location is Valladolid, Negros Occidental,
Philippines. Configure the PHP/Apache process environment to override it:

| Environment variable | Purpose | Default |
|----------------------|---------|---------|
| `FARM_LOCATION_NAME` | Location label shown on the dashboard | `Valladolid, Negros Occidental, Philippines` |
| `FARM_LOCATION_QUERY` | Town/city used for geocoding | `Valladolid` |
| `FARM_LOCATION_COUNTRY_CODE` | Two-letter country code used to limit geocoding | `PH` |
| `FARM_LOCATION_ADMIN2` | Optional region/district used to disambiguate geocoding | `Negros Occidental` for the default location |
| `FARM_LATITUDE` and `FARM_LONGITUDE` | Optional coordinates; set both to skip geocoding | Geocoded from the location above |

After changing environment variables, restart Apache so PHP can read the new
values. Weather responses are cached for ten minutes; the dashboard attempts a
refresh every fifteen minutes and can use the last successful response when the
provider or network is temporarily unavailable. The weather endpoint is Owner-only.
Outdoor conditions are advisory only and must not replace actual growing-room
temperature and humidity measurements.

## Data relationships and update effects

Changes made in one module are reflected in related screens and calculations:

- **Recording a sale** recalculates `total_amount` as `quantity × unit_price`, deducts
  the sold quantity from Finished Products, records an inventory adjustment, and creates
  one pending fulfillment record. The Delivery module is the single place to manage
  fulfillment details and status; editing a sale does not overwrite them. Editing a sale
  reverses the prior stock change before applying the updated sale; deleting a sale
  restores its stock and removes its linked fulfillment.
- **Editing an inventory quantity or reorder level** recalculates the item's stock status
  and updates low-stock counts and low-stock alerts on the Dashboard.
- **Recording a harvest** adds accepted product quantity to Finished Products and records
  an inventory adjustment. A Reject grade is recorded in Rejected Products instead. Harvest
  dates and quantities update Dashboard and Reports totals.
- **Recording a customer return** does not increase stock by default. Only returns that
  have an Approved inspection and the Restock action are added to Finished Products.
- **Recording a farm loss** deducts the quantity from the selected Raw or Finished
  inventory item and records an inventory adjustment.
- **Adding or editing a processing record** updates recent processing activity on the
  Dashboard and production details linked through the harvest record.
- **Changing a production batch** updates batch status counts, active-batch counts,
  upcoming harvest lists, and the production summary in Reports.
- **Updating a delivery status** changes pending-delivery counts on the Dashboard.
  Owner deliveries can be Pending, For Delivery, or Delivered; customer pick-ups have
  Pending status.
- **Editing or deleting an expense** updates the Dashboard's current-month expense
  amount, expense category totals, and net profit in Reports.
- **Changing an employee** updates employee names shown beside linked production,
  harvest, processing, and expense records. Deactivated employees remain in existing
  records but are excluded from active-employee counts and new-record dropdown lists.
  If an employee is deleted, related linked fields are set to null; production, harvest,
  processing, sales, and expenses are not deleted.

## Notes on the architecture
- **Routing:** `public/index.php?url=controller/action/param` (rewritten by
  `.htaccess` to clean URLs like `/production/store`). See `app/core/App.php`.
- **Auth:** session-based; `Controller::requireAuth()` guards every
  controller except `AuthController`. Owner-only farm operations, expenses,
  reports, quality and losses, and employee administration are enforced
  server-side as well as hidden from employee navigation.
- **Database:** MySQL/MariaDB accessed through PDO. Database connection settings
  are in `config/database.php`; the schema is in `database/mushroom_db.sql`.
- **Rendering:** HTML output is escaped with the `e()` helper. Modules follow
  the existing MVC conventions in `app/core/`, `app/controllers/`,
  `app/models/`, and `app/views/`.

## Extending it
To add a new module (say, "Customers"):
1. Add the table to `database/mushroom_db.sql`.
2. Create `app/models/Customer.php` extending `Model`.
3. Create `app/controllers/CustomerController.php` extending `Controller`
   with `index()`, `store()`, `update($id)`, `delete($id)`.
4. Create `app/views/customers/index.php` following the pattern used in
   `app/views/inventory/index.php`.
5. Add a sidebar link in `app/views/layouts/sidebar.php`.
