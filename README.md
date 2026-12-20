# Drively — Car Rental System

**Showcase:** <https://baghdadsniper.github.io/drively/> · **Social kit:** [`SOCIAL.md`](SOCIAL.md)

The static GitHub Pages showcase (screenshots, report and social cards) is published from `docs/`. GitHub Pages hosts only this showcase; run the PHP 8 + MySQL application locally on XAMPP as described below.

**00200N · Introduction to Database Systems · Fall 2026**
Alexandria National University — Faculty of Computer and Data Sciences
**Anas Ahmed Hassan · 2505024**

Drively is a working car-rental platform for four Egyptian offices (Alexandria, Cairo, Giza and New Cairo), backed by a normalized relational database. It covers the complete rental cycle — search, reserve, deposit, pickup, return, late fee and payment — plus fleet management and the four reports required by the project brief.

The application runs on **XAMPP**: **PHP 8 + Apache** for the web application and **MySQL/MariaDB** for the database. It connects through PDO and ships with `schema.sql`, `sample_data.sql`, `reports.sql` and `app_queries.sql`, so the whole demo can be rebuilt from phpMyAdmin or the command line.

---

## Quick start

### 1. Start XAMPP

Start **Apache** and **MySQL** in the XAMPP control panel. On Linux the command is:

```bash
sudo /opt/lampp/lampp start
```

### 2. Put the application in `htdocs`

Copy the `drively/` folder from this package into the XAMPP web root:

```
Windows:  C:\xampp\htdocs\drively
Linux:    /opt/lampp/htdocs/drively
macOS:    /Applications/XAMPP/htdocs/drively
```

Keep the folder name `drively`. If you rename it, change `RewriteBase` in `drively/.htaccess` to match.

### 3. Create and populate the database

Open `http://localhost/phpmyadmin`, choose **Import**, and run:

1. `schema.sql` — drops and recreates the `car_rental` database with 11 tables and 2 views.
2. `sample_data.sql` — loads the demo rows.

Or use the command line from this folder:

```bash
# Linux XAMPP
/opt/lampp/bin/mysql -u root < schema.sql
/opt/lampp/bin/mysql -u root car_rental < sample_data.sql

# Windows XAMPP
C:\xampp\mysql\bin\mysql.exe -u root < schema.sql
C:\xampp\mysql\bin\mysql.exe -u root car_rental < sample_data.sql
```

The default XAMPP database account is `root` with an empty password. `drively/config.php` uses those defaults; it can be overridden with the `DRIVELY_DB_HOST`, `DRIVELY_DB_NAME`, `DRIVELY_DB_USER` and `DRIVELY_DB_PASS` environment variables.

### 4. Open the application

```
http://localhost/drively/
```

`mod_rewrite` must be enabled and `AllowOverride All` must be set for `htdocs`; both are XAMPP defaults. The included `.htaccess` sends clean URLs to `index.php`. If Apache returns 404 for `/drively/fleet`, check those two settings before changing the application.

Car photos are written to `drively/assets/img/cars/uploads/`. The folder ships with an `.htaccess` that denies script execution; it must be writable by the Apache user. On Linux:

```bash
sudo chmod -R 777 /opt/lampp/htdocs/drively/assets/img/cars/uploads
```

On Windows, the XAMPP `htdocs` folder is writable by Apache by default. If uploads fail, check that the folder exists and that PHP's `upload_max_filesize` and `post_max_size` are at least 5 MB (the XAMPP defaults are larger).

### Demo accounts

| Audience | Email | Password |
|---|---|---|
| Customer | `ahmed.ali@example.com` | `Customer@123` |
| Admin staff | `admin@drively.com` | `Admin@123` |
| Agent staff | `agent@drively.com` | `Agent@123` |

---

## What the application does

### Public
- Editorial home page with live fleet counters, featured cars and a stylized map of the four offices.
- Fleet search by office, pickup/return dates, category, transmission, fuel, minimum seats, maximum daily rate and plate/model text.
- Car detail pages with specifications, live availability, rental estimate and similar cars.
- Customer registration and sign-in.

### Customer
- Reserve an available car for a chosen interval, with an automatic 30% deposit payment.
- Choose a different return office for a one-way rental.
- View all reservations, paid totals, balances and payment history.
- Pay part or all of an outstanding balance.
- Cancel a reservation before pickup (the deposit is retained by policy).

### Staff
- Operational dashboard: cars on rent, available cars, monthly revenue, open reservations, returns due, recent bookings, out-of-service cars and a seven-day payments chart.
- Fleet register and filters; register a car with an optional JPG/PNG photo and write its first status-log entry.
- Replace a car's photo from its detail page; uploads are resized and stored under `assets/img/cars/uploads/`.
- Change a car between `ACTIVE`, `RENTED` and `OUT_OF_SERVICE`, with a mandatory reason and audit row.
- Reservation desk: pickup, return, late-fee calculation, cancellation.
- Manual payments against any open balance.
- Customer directory with reservation counts and lifetime spend.
- Four reports, each printable and exportable to CSV.

### The four required reports

| Code | Report | Demo parameters | Demo result |
|---|---|---|---|
| R1 | Reservations in a period, with customer and car details | 1–11 Dec 2026 | 6 reservations, EGP 81,200 |
| R2 | Status of every car on a specific day | 11 Dec 2026 | 16 Active, 6 Rented, 2 Out of Service |
| R3 | One customer's reservations with model and plate | Ahmed Ali | 3 reservations, EGP 42,800 |
| R4 | Daily payments in a period | 1–11 Dec 2026 | 6 payment days, 24 payments, EGP 79,696 |

Routes: `/staff/reports?report=r1…r4` and `/staff/reports/export?report=r1…r4`.

---

## Database design

Eleven tables in third normal form:

| Table | Purpose |
|---|---|
| `Office` | Four rental branches |
| `Staff` | Staff sign-in, role and home office |
| `CarModel` | Manufacturer, category, transmission, fuel, seats and daily rate |
| `CarStatus` | Lookup: Active, Rented, Out of Service |
| `Car` | Physical vehicle, plate, odometer, office and current status |
| `Customer` | Renter identity, licence and password hash |
| `ReservationStatus` | Lookup: Reserved, Picked Up, Returned, Cancelled, No Show |
| `Reservation` | Rental contract with frozen rate and total |
| `Payment` | Append-only money ledger |
| `Maintenance` | Workshop periods that block availability |
| `CarStatusLog` | Append-only status history for the “status on a day” report |

Key design rules:

- Availability is an interval check, not a boolean: `existing_start < requested_end AND existing_end > requested_start`, with half-open intervals for same-day handovers.
- Payments are rows, never a `Paid` flag; balance is `max(0, total − sum(payments))`.
- `Reservation.DailyRateCharged` and `TotalAmount` are snapshots so price changes never rewrite history.
- `Car.StatusCode` is the fast current value; `CarStatusLog` is the audit source. Both are written in one transaction.
- Foreign keys use `ON DELETE RESTRICT`; multi-table writes run inside `START TRANSACTION` and roll back on failure.
- Reservation creation locks the car row with `SELECT … FOR UPDATE` before re-checking availability.
- Status lookups replace `ENUM` columns for referential integrity and portable DDL.
- Passwords are stored with PHP `password_hash()` (bcrypt) and checked with `password_verify()`.

The catalogue contains 16 models: Toyota Camry and Corolla, Hyundai Verna and H1, Nissan Pulsar and Qashqai, Kia Sportage, Mercedes B-Class, V-Class and E-Class, BMW 3 Series and X5, Fiat Tipo, Renault Megane, Tesla Model 3 and Peugeot 3008. `Car.ImagePath` stores an optional uploaded photo path; when it is empty, the interface falls back to model or category artwork. The demo import contains 4 offices, 16 models, 24 cars, 12 customers, 3 staff, 79 reservations, 108 payments, 3 maintenance jobs and 106 status-log entries. The schema also defines two helper views, `vw_ActiveCar` and `vw_CurrentCarStatus`, which document common reads; the application itself uses explicit PDO queries.

### SQL scripts

- `schema.sql` — 11 tables, lookup rows, checks, indexes and two views.
- `sample_data.sql` — demo rows, including bcrypt password hashes for the demo accounts.
- `reports.sql` — the four required reports plus supporting integrity checks.
- `app_queries.sql` — D01–D64: every SQL statement the PHP application runs, collected with demo values; write templates are wrapped in `START TRANSACTION; … ROLLBACK;` so the file is safe to run twice.

```bash
/opt/lampp/bin/mysql -u root < schema.sql
/opt/lampp/bin/mysql -u root car_rental < sample_data.sql
/opt/lampp/bin/mysql -u root car_rental < reports.sql
/opt/lampp/bin/mysql -u root car_rental < app_queries.sql
```

`app_queries.sql` has no `USE` statement — the target database is always named on the command line, so the same file can be checked against a separate review database without touching `car_rental`.

---

## Project structure

```
drively/                   PHP application — copy this folder into htdocs
  index.php                Front controller: routes, validation, transactions, reports, CSV
  config.php               PDO connection, sessions, auth, rendering and domain helpers
  .htaccess                Clean-URL rewrite for /drively/
  views/                   Layouts, public pages, customer pages and staff console
  assets/                  CSS, JavaScript, fonts, icons, logo, car photography and uploaded photos
schema.sql                 MariaDB/MySQL schema, lookup data and views
sample_data.sql            Demo rows imported after schema.sql
reports.sql                Four required reports and integrity checks
app_queries.sql            D01–D64 application query catalogue (write templates roll back)
report/
  Drively_Report.pdf       Final report (colour figures, black-and-white typography)
  report.html              Report source
  report.css               A4 report stylesheet
  screens/                 Colour screenshots and the two Chen ERD panels
  assets/                  Report fonts and ANU logo
  make_chen_erd.py         Chen ERD generator
README.md                  This file
```

---

## Rebuilding the report

The submitted PDF is already in `report/Drively_Report.pdf`. To rebuild it:

```bash
pip install weasyprint
python3 -m weasyprint report/report.html report/Drively_Report.pdf
```

The report uses local fonts in `report/assets/fonts`, the colour ANU logo in `report/assets/anu_logo.png`, and the screenshots in `report/screens`. Report typography is black and white; figures and screenshots are in colour. The two Chen ERD panels are generated with:

```bash
python3 report/make_chen_erd.py
```

---

## Verification checklist

Public, customer and staff routes return 200 (or the expected redirect) on the imported demo database. The following checks return zero rows:

```sql
-- Orphan or impossible business rows
SELECT r.ReservationID FROM Reservation r
LEFT JOIN Customer c ON c.CustomerID = r.CustomerID
WHERE c.CustomerID IS NULL;

SELECT ReservationID FROM Reservation WHERE ReturnDateTime <= PickupDateTime;

SELECT PaymentID FROM Payment WHERE Amount <= 0;

-- Every car has a status-history row
SELECT c.CarID FROM Car c
LEFT JOIN CarStatusLog l ON l.CarID = c.CarID
WHERE l.LogID IS NULL;
```

Checks that pass on the demo data:

- 0 orphan reservations, 0 invalid date intervals, 0 overlapping active reservations.
- 0 payments above the reservation total, 0 non-positive payments.
- Every car has at least one status-log row.
- All public, customer and staff routes return 200 or the expected redirect.
- Pickup moves the car to `RENTED`; return restores `ACTIVE` and records any late fee.
- A car with an active pickup cannot be set to `OUT_OF_SERVICE`.
- A JPG/PNG car photo is resized, saved under `uploads/`, shown on cards and replaced cleanly without leaving the old file behind.
- Report totals match the figures in §7 of the report.
- CSV exports match the rows shown on screen.

Suggested demo flow: open the home page → search Cairo for 11–14 Dec 2026 → open a car → register or sign in as the demo customer → reserve it → sign in as staff → process pickup → process return → open **Reports** and show R1–R4 with their CSV exports.

---

## Scope and known limits

- This is a course-scale demo. The XAMPP/MariaDB deployment is sized for a presentation, not a national fleet, and has not been load-tested at production concurrency.
- Payment is recorded in a ledger; no real card gateway is integrated and no card data is stored.
- There is no CSRF token or login rate limiting. A production deployment would add a per-session form token and throttling.
- `ADMIN` and `AGENT` are both trusted staff roles; the role is recorded for accountability, not used to restrict screens.
- Dates are naive local datetimes; a multi-timezone deployment would store UTC.
- The office map is an illustration, not a routing service.

---

## Credits

- **University identity:** Alexandria National University logo from [anu.edu.eg](https://anu.edu.eg), used for this course report.
- **Studio car cutouts:** [pngimg.com](https://pngimg.com), used for a non-commercial course demo. Model names and colours in the demo data match the photographs.
- **Fonts:** Sora, Manrope, DM Mono and Source Serif 4, distributed under the SIL Open Font License via Google Fonts; local copies are in `drively/assets/fonts` and `report/assets/fonts`.
- **Application and report:** built for 00200N Introduction to Database Systems, Fall 2026.
