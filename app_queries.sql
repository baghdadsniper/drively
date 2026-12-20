-- =====================================================================
-- Drively — Car Rental System · application query catalogue (D01–D64)
-- Course 00200N Introduction to Database Systems — SQL defense reference
-- MariaDB 10.4 / MySQL 8; run against the demo data in sample_data.sql:
--   mysql -u root car_rental < app_queries.sql
--
-- What this file is
--   Every SQL statement the PHP application runs (index.php + config.php),
--   with the PDO placeholders replaced by demo values from sample_data.sql
--   (office 1, customer 1 / 3, car 1 / 2, reservation 1 / 73 / 74, dates in
--   December 2026). The PHP source remains the live authority; the map in
--   docs/DRIVELY_QUERY_MAP.md lists each D-ID with its function and route.
--
-- Conventions
--   * No USE statement: the database is chosen on the command line. That lets
--     the same file be verified against a review database without touching
--     the live `car_rental` schema.
--   * Read queries are SELECTs; write templates are wrapped in
--     START TRANSACTION; ... ROLLBACK; and labelled `-- write template`.
--     Running the whole file twice leaves every table row count unchanged.
--     (InnoDB does not roll back AUTO_INCREMENT counters, so a rolled-back
--     INSERT may leave a gap in an id sequence — harmless for a demo.)
--   * Shared projections: car_rows() (D02, D10, D13) and reservation_rows()
--     (D23, D24, D36, D44, D50, D60) are materialised at each call site.
--   * The four required reports R1–R4 are not duplicated here; they live in
--     reports.sql and are run by run_report() with bound parameters.
-- =====================================================================

-- ============================================================================
-- HOME · page_home() · GET /  (D01–D06)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D01 · Offices list — page_home(), page_fleet(), page_car_detail(),
--       page_staff_cars(), page_staff_car_new() · GET /, /fleet, /cars/{id},
--       /staff/cars, /staff/cars/new
--       Ordered by primary key; the first office is the default branch.
-- ----------------------------------------------------------------------------
SELECT * FROM Office ORDER BY OfficeID;

-- ----------------------------------------------------------------------------
-- D02 · Featured active cars — page_home() · GET /
--       Built by car_rows("WHERE c.StatusCode = 'ACTIVE'", [], 'm.DailyRate DESC')
--       and sliced to the first six rows in PHP (array_slice), so there is no
--       SQL LIMIT here.
-- ----------------------------------------------------------------------------
SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.Transmission,
       m.FuelType, m.Seats, m.DailyRate, o.OfficeName, o.City
FROM Car c
JOIN CarModel m ON m.ModelID = c.ModelID
JOIN Office o ON o.OfficeID = c.HomeOfficeID
WHERE c.StatusCode = 'ACTIVE'
ORDER BY m.DailyRate DESC;

-- ----------------------------------------------------------------------------
-- D03 · Distinct model categories — page_home(), page_fleet() · GET /, /fleet
--       Populates the home-page category shortcuts and the fleet filter.
-- ----------------------------------------------------------------------------
SELECT DISTINCT Category FROM CarModel ORDER BY Category;

-- ----------------------------------------------------------------------------
-- D04 · Headline count: cars — page_home(); also dashboard_data() · GET /, /staff
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n FROM Car;

-- ----------------------------------------------------------------------------
-- D05 · Headline count: customers — page_home() · GET /
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n FROM Customer;

-- ----------------------------------------------------------------------------
-- D06 · Headline count: reservations — page_home() · GET /
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n FROM Reservation;

-- ============================================================================
-- FLEET · page_fleet() · GET /fleet  (D07–D09)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D07 · Fleet availability search — page_fleet() · GET /fleet
--       Example supplies every optional filter: office 1, pickup 8 Dec 2026
--       10:00, return 11 Dec 2026 10:00, category SUV, transmission Automatic,
--       fuel Petrol, seats >= 5, max price 3000, q = 'ALX'. In PHP each
--       optional clause is appended only when its parameter is supplied, and
--       every value is still bound through ?. ORDER BY comes from the
--       $sortOptions whitelist, never from user input.
--
--       Half-open overlap rule: a booking blocks the car when
--         existing.PickupDateTime < requested return
--         AND existing.ReturnDateTime > requested pickup.
--       Maintenance blocks the car when it starts before the return date and
--       either has no EndDate (still open) or ends on/after the pickup date.
--       Both blocking predicates are NOT EXISTS anti-joins, so each car
--       appears once (no duplicate rows from reservations or maintenance).
--       Demo result: ALX-104 (Kia Sportage, office 1, EGP 2,800/day).
-- ----------------------------------------------------------------------------
SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.Transmission,
       m.FuelType, m.Seats, m.DailyRate, o.OfficeName, o.City
FROM Car c
JOIN CarModel m ON m.ModelID = c.ModelID
JOIN Office o ON o.OfficeID = c.HomeOfficeID
WHERE c.StatusCode = 'ACTIVE'
  AND c.HomeOfficeID = 1
  AND NOT EXISTS (
        SELECT 1 FROM Reservation r
        WHERE r.CarID = c.CarID
          AND r.StatusCode IN ('RESERVED', 'PICKED_UP')
          AND r.PickupDateTime < '2026-12-11 10:00:00'
          AND r.ReturnDateTime > '2026-12-08 10:00:00'
      )
  AND NOT EXISTS (
        SELECT 1 FROM Maintenance mt
        WHERE mt.CarID = c.CarID
          AND mt.StartDate < '2026-12-11'
          AND (mt.EndDate IS NULL OR mt.EndDate >= '2026-12-08')
      )
  AND m.Category = 'SUV'
  AND m.Transmission = 'Automatic'
  AND m.FuelType = 'Petrol'
  AND m.Seats >= 5
  AND m.DailyRate <= 3000
  AND (m.Manufacturer LIKE '%ALX%' OR m.ModelName LIKE '%ALX%' OR c.PlateID LIKE '%ALX%')
ORDER BY m.DailyRate ASC, c.PlateID;

-- ----------------------------------------------------------------------------
-- D08 · Distinct transmissions — page_fleet() · GET /fleet
-- ----------------------------------------------------------------------------
SELECT DISTINCT Transmission FROM CarModel ORDER BY Transmission;

-- ----------------------------------------------------------------------------
-- D09 · Distinct fuel types — page_fleet() · GET /fleet
-- ----------------------------------------------------------------------------
SELECT DISTINCT FuelType FROM CarModel ORDER BY FuelType;

-- ============================================================================
-- CAR DETAIL · page_car_detail() · GET /cars/{id}  (D10–D13)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D10 · Car by primary key with model and home office — page_car_detail(),
--       action_reserve(), page_staff_car_detail(), action_staff_car_photo(),
--       action_staff_car_status() · GET /cars/{id}, POST /reserve/{id},
--       GET /staff/cars/{id}, POST /staff/cars/{id}/photo, /status
--       Built by car_rows('WHERE c.CarID = ?', [$carId]); demo car 1.
-- ----------------------------------------------------------------------------
SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.Transmission,
       m.FuelType, m.Seats, m.DailyRate, o.OfficeName, o.City
FROM Car c
JOIN CarModel m ON m.ModelID = c.ModelID
JOIN Office o ON o.OfficeID = c.HomeOfficeID
WHERE c.CarID = 1
ORDER BY m.DailyRate;

-- ----------------------------------------------------------------------------
-- D11 · Availability check 1/2 — overlapping reservation — is_available(),
--       called by page_car_detail() and action_reserve() · GET /cars/{id},
--       POST /reserve/{id}
--       Requested pickup 30 Dec 2026 10:00, return 2 Jan 2027 10:00 for car 1:
--       reservation 3 (pickup 29 Dec 14:00, return 4 Jan 14:00, RESERVED)
--       overlaps the interval, so the query returns one row (car is blocked).
--       LIMIT 1 stops at the first blocking row. The helper can also append
--       "AND ReservationID <> ?" when an edit must ignore one booking.
-- ----------------------------------------------------------------------------
SELECT 1
FROM Reservation
WHERE CarID = 1
  AND StatusCode IN ('RESERVED', 'PICKED_UP')
  AND PickupDateTime < '2027-01-02 10:00:00'
  AND ReturnDateTime > '2026-12-30 10:00:00'
LIMIT 1;

-- ----------------------------------------------------------------------------
-- D12 · Availability check 2/2 — maintenance window — is_available(),
--       called by page_car_detail() and action_reserve()
--       Car 6 is in maintenance 29 Nov – 19 Dec 2026 (row 1); a request for
--       8–11 Dec 2026 overlaps it, so the query returns one row (blocked).
--       An open job (EndDate IS NULL) blocks every later date.
-- ----------------------------------------------------------------------------
SELECT 1
FROM Maintenance
WHERE CarID = 6
  AND StartDate < '2026-12-11'
  AND (EndDate IS NULL OR EndDate >= '2026-12-08')
LIMIT 1;

-- ----------------------------------------------------------------------------
-- D13 · Similar cars — page_car_detail() · GET /cars/{id}
--       Up to three other ACTIVE cars in the same category (car 1 → Sedan);
--       PHP slices the first three rows (array_slice). Built by
--       car_rows("WHERE c.StatusCode = 'ACTIVE' AND c.CarID <> ? AND m.Category = ?",
--                [$carId, $car['Category']]).
-- ----------------------------------------------------------------------------
SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.Transmission,
       m.FuelType, m.Seats, m.DailyRate, o.OfficeName, o.City
FROM Car c
JOIN CarModel m ON m.ModelID = c.ModelID
JOIN Office o ON o.OfficeID = c.HomeOfficeID
WHERE c.StatusCode = 'ACTIVE'
  AND c.CarID <> 1
  AND m.Category = 'Sedan'
ORDER BY m.DailyRate;

-- ============================================================================
-- AUTH & SESSION · /login, /register, current_user(), nav_count()  (D14–D19)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D14 · Signed-in customer profile — current_user() in config.php; every
--       request that carries a customer session (called by render()).
--       The session stores only user_type + user_id; the row is reloaded by PK.
-- ----------------------------------------------------------------------------
SELECT * FROM Customer WHERE CustomerID = 1;

-- ----------------------------------------------------------------------------
-- D15 · Signed-in staff profile + office — current_user() in config.php;
--       every request that carries a staff session (called by render()).
-- ----------------------------------------------------------------------------
SELECT s.*, o.OfficeName
FROM Staff s
JOIN Office o ON o.OfficeID = s.OfficeID
WHERE s.StaffID = 1;

-- ----------------------------------------------------------------------------
-- D16 · Customer navigation badge — nav_count() in config.php; layout on every
--       customer page · active bookings that still need attention
--       Demo customer 3 (John Smith) has six PICKED_UP + one RESERVED booking.
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n
FROM Reservation
WHERE CustomerID = 3
  AND StatusCode IN ('RESERVED', 'PICKED_UP');

-- ----------------------------------------------------------------------------
-- D17 · Login: customer lookup — page_login() · POST /login
--       Email is lowercased and trimmed in PHP; lower(Email) keeps the match
--       case-insensitive. The password is checked in PHP with password_verify()
--       against the stored bcrypt hash (never in SQL).
-- ----------------------------------------------------------------------------
SELECT * FROM Customer WHERE lower(Email) = 'ahmed.ali@example.com';

-- ----------------------------------------------------------------------------
-- D18 · Login: staff lookup — page_login() · POST /login
--       Same idea as D17 for the Staff table; a matching staff row signs the
--       session in as staff and redirects to /staff.
-- ----------------------------------------------------------------------------
SELECT * FROM Staff WHERE lower(Email) = 'admin@drively.com';

-- ----------------------------------------------------------------------------
-- D19 · Registration: insert customer — page_register() · POST /register
--       (write template; UNIQUE(Email) and UNIQUE(LicenseNumber) failures are
--       caught as SQLSTATE 23000 and shown as a form error; CreatedAt defaults
--       to CURRENT_TIMESTAMP; PasswordHash comes from password_hash() in PHP —
--       the value below is a static demo bcrypt hash)
-- ----------------------------------------------------------------------------
START TRANSACTION;
INSERT INTO Customer
  (FirstName, LastName, Email, Phone, AddressLine, City, Country,
   LicenseNumber, LicenseExpiry, PasswordHash)
VALUES
  ('New', 'Rider', 'new.rider@example.com', '0100-000-9999', '1 Test St.',
   'Alexandria', 'Egypt', 'LIC-9999', '2030-01-01',
   '$2y$10$nF/SRoLmPVhzlwSDfOwibuGc7noMCkj.NGiRkv06.TqNb.ve31oqi');
ROLLBACK;

-- ============================================================================
-- RESERVATION · action_reserve() · POST /reserve/{id}  (D20–D22)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D20 · Reserve 1/3 — lock the car row before re-checking availability
--       action_reserve() · POST /reserve/{id}
--       InnoDB row lock serialises two concurrent bookings for the same car;
--       the availability checks D11 and D12 then run again inside this
--       transaction before the INSERT. Transaction shared with D21 and D22
--       (write template: the whole demo transaction rolls back).
-- ----------------------------------------------------------------------------
START TRANSACTION;
SELECT CarID FROM Car WHERE CarID = 2 FOR UPDATE;

-- ----------------------------------------------------------------------------
-- D21 · Reserve 2/3 — insert the reservation — action_reserve()
--       Status is fixed to RESERVED; rate and total are frozen at booking time
--       (car 2: EGP 1,600/day × 3 days = EGP 4,800). Customer 1, offices 1 → 1.
-- ----------------------------------------------------------------------------
INSERT INTO Reservation
  (CustomerID, CarID, PickupOfficeID, ReturnOfficeID, PickupDateTime,
   ReturnDateTime, StatusCode, DailyRateCharged, TotalAmount)
VALUES
  (1, 2, 1, 1, '2026-12-08 10:00:00', '2026-12-11 10:00:00', 'RESERVED',
   1600.00, 4800.00);

-- ----------------------------------------------------------------------------
-- D22 · Reserve 3/3 — insert the 30% booking deposit — action_reserve()
--       30% of EGP 4,800 = EGP 1,440, paid by Card on the booking date.
--       ReservationID comes from lastInsertId() in PHP (LAST_INSERT_ID() here);
--       the reservation and its deposit commit or roll back together.
-- ----------------------------------------------------------------------------
INSERT INTO Payment
  (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
VALUES
  (LAST_INSERT_ID(), '2026-12-08', 1440.00, 'Card', 'Deposit',
   '30% deposit at booking');

ROLLBACK;

-- ============================================================================
-- ACCOUNT · /account/reservations… and shared payment helpers  (D23–D28)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D23 · Reservation detail projection by primary key — find_reservation() in
--       config.php; used by page_reservation_detail(), action_pay_reservation(),
--       action_cancel_reservation(), page_staff_reservation_detail(),
--       action_staff_pickup(), action_staff_return(), action_staff_cancel()
--       and page_staff_payments() (POST validation).
--       Built by reservation_rows('WHERE r.ReservationID = ?', [$id]); demo 1.
-- ----------------------------------------------------------------------------
SELECT r.*, rs.StatusName AS StatusName,
       c.FirstName, c.LastName, c.Email, c.Phone, c.LicenseNumber,
       car.PlateID, car.ProductionYear, car.Color, car.ImagePath AS CarImagePath,
       m.Manufacturer, m.ModelName, m.Category, m.Transmission, m.FuelType, m.Seats,
       po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice
FROM Reservation r
JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
JOIN Customer c ON c.CustomerID = r.CustomerID
JOIN Car car ON car.CarID = r.CarID
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office po ON po.OfficeID = r.PickupOfficeID
JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
WHERE r.ReservationID = 1
ORDER BY r.PickupDateTime DESC;

-- ----------------------------------------------------------------------------
-- D24 · My reservations — page_my_reservations() · GET /account/reservations
--       Built by reservation_rows('WHERE r.CustomerID = ?', [...], CASE ...).
--       Demo customer 3 has all three sort tiers: PICKED_UP (0), RESERVED (1),
--       then history such as RETURNED (2); newest pickup first within a tier.
-- ----------------------------------------------------------------------------
SELECT r.*, rs.StatusName AS StatusName,
       c.FirstName, c.LastName, c.Email, c.Phone, c.LicenseNumber,
       car.PlateID, car.ProductionYear, car.Color, car.ImagePath AS CarImagePath,
       m.Manufacturer, m.ModelName, m.Category, m.Transmission, m.FuelType, m.Seats,
       po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice
FROM Reservation r
JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
JOIN Customer c ON c.CustomerID = r.CustomerID
JOIN Car car ON car.CarID = r.CarID
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office po ON po.OfficeID = r.PickupOfficeID
JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
WHERE r.CustomerID = 3
ORDER BY CASE r.StatusCode WHEN 'PICKED_UP' THEN 0 WHEN 'RESERVED' THEN 1 ELSE 2 END,
         r.PickupDateTime DESC;

-- ----------------------------------------------------------------------------
-- D25 · Paid total for a reservation — paid_amount() in config.php
--       Payments are rows, never a flag: balance = max(0, TotalAmount - SUM).
--       Used by page_my_reservations(), action_pay_reservation(),
--       dashboard_data() (recent bookings), page_staff_reservations(),
--       action_staff_return(), and page_staff_payments() (POST + open list).
--       Demo reservation 1: 5,880 + 13,720 = EGP 19,600.
-- ----------------------------------------------------------------------------
SELECT COALESCE(SUM(Amount), 0) AS total
FROM Payment
WHERE ReservationID = 1;

-- ----------------------------------------------------------------------------
-- D26 · Payment ledger for a reservation — page_reservation_detail() and
--       page_staff_reservation_detail() · GET /account/reservations/{id},
--       GET /staff/reservations/{id}
--       Oldest payment first; PaymentID breaks same-date ties. Demo: two rows.
-- ----------------------------------------------------------------------------
SELECT * FROM Payment
WHERE ReservationID = 1
ORDER BY PaymentDate, PaymentID;

-- ----------------------------------------------------------------------------
-- D27 · Record a customer payment — action_pay_reservation() ·
--       POST /account/reservations/{id}/pay
--       (write template; PHP checks amount > 0 and amount <= remaining balance,
--       restricts Method to Card/Cash/Online, and sets PaymentType to Deposit
--       when nothing has been paid yet — reservation 74 already has a deposit,
--       so the demo type is Rental)
-- ----------------------------------------------------------------------------
START TRANSACTION;
INSERT INTO Payment
  (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
VALUES
  (74, '2026-12-11', 1500.00, 'Card', 'Rental', 'Customer payment');
ROLLBACK;

-- ----------------------------------------------------------------------------
-- D28 · Cancel a reservation — action_cancel_reservation() ·
--       POST /account/reservations/{id}/cancel, and action_staff_cancel() ·
--       POST /staff/reservations/{id}/cancel
--       (write template; only a RESERVED booking passes the PHP status check;
--       any paid deposit stays in the Payment ledger — no DELETE)
--       Demo reservation 73 (customer 1) is RESERVED.
-- ----------------------------------------------------------------------------
START TRANSACTION;
UPDATE Reservation
SET StatusCode = 'CANCELLED'
WHERE ReservationID = 73;
ROLLBACK;

-- ============================================================================
-- STAFF DASHBOARD · dashboard_data() · GET /staff  (D29–D38)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D29 · KPI: active cars — dashboard_data() · GET /staff
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n FROM Car WHERE StatusCode = 'ACTIVE';

-- ----------------------------------------------------------------------------
-- D30 · KPI: rented cars — dashboard_data() · GET /staff
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n FROM Car WHERE StatusCode = 'RENTED';

-- ----------------------------------------------------------------------------
-- D31 · KPI: out-of-service cars — dashboard_data() · GET /staff
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n FROM Car WHERE StatusCode = 'OUT_OF_SERVICE';

-- ----------------------------------------------------------------------------
-- D32 · KPI: rentals currently picked up — dashboard_data() · GET /staff
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n FROM Reservation WHERE StatusCode = 'PICKED_UP';

-- ----------------------------------------------------------------------------
-- D33 · KPI: returns due today — dashboard_data() · GET /staff
--       PHP binds $today = date('Y-m-d'); demo day 11 Dec 2026 matches
--       reservation 78 (PICKED_UP, returns 11 Dec 2026 11:00).
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n
FROM Reservation
WHERE StatusCode = 'PICKED_UP'
  AND substr(ReturnDateTime, 1, 10) = '2026-12-11';

-- ----------------------------------------------------------------------------
-- D34 · KPI: month-to-date revenue — dashboard_data() · GET /staff
--       Sum of all payments on or after the first day of the current month
--       (demo month start 1 Dec 2026, as of 11 Dec 2026: EGP 79,696).
-- ----------------------------------------------------------------------------
SELECT COALESCE(SUM(Amount), 0) AS s
FROM Payment
WHERE PaymentDate >= '2026-12-01';

-- ----------------------------------------------------------------------------
-- D35 · KPI: open reservations — dashboard_data() · GET /staff
-- ----------------------------------------------------------------------------
SELECT COUNT(*) AS n
FROM Reservation
WHERE StatusCode IN ('RESERVED', 'PICKED_UP');

-- ----------------------------------------------------------------------------
-- D36 · Recent bookings — dashboard_data() · GET /staff
--       Built by reservation_rows('', [], 'r.CreatedAt DESC, r.ReservationID DESC')
--       and sliced to eight rows in PHP; paid/balance come from D25 per row.
-- ----------------------------------------------------------------------------
SELECT r.*, rs.StatusName AS StatusName,
       c.FirstName, c.LastName, c.Email, c.Phone, c.LicenseNumber,
       car.PlateID, car.ProductionYear, car.Color, car.ImagePath AS CarImagePath,
       m.Manufacturer, m.ModelName, m.Category, m.Transmission, m.FuelType, m.Seats,
       po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice
FROM Reservation r
JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
JOIN Customer c ON c.CustomerID = r.CustomerID
JOIN Car car ON car.CarID = r.CarID
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office po ON po.OfficeID = r.PickupOfficeID
JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
ORDER BY r.CreatedAt DESC, r.ReservationID DESC;

-- ----------------------------------------------------------------------------
-- D37 · Workshop panel: cars out of service — dashboard_data() · GET /staff
-- ----------------------------------------------------------------------------
SELECT c.*, m.Manufacturer, m.ModelName, o.OfficeName
FROM Car c
JOIN CarModel m ON m.ModelID = c.ModelID
JOIN Office o ON o.OfficeID = c.HomeOfficeID
WHERE c.StatusCode = 'OUT_OF_SERVICE'
ORDER BY c.PlateID;

-- ----------------------------------------------------------------------------
-- D38 · Seven-day payments chart — dashboard_data() · GET /staff
--       One grouped query for the half-open window [today-6 days, today]
--       (demo today 11 Dec 2026 → 5–11 Dec). PHP keys rows by day with
--       array_column() and zero-fills dates that have no payment before
--       computing bar heights.
-- ----------------------------------------------------------------------------
SELECT PaymentDate AS day, COALESCE(SUM(Amount), 0) AS total
FROM Payment
WHERE PaymentDate BETWEEN '2026-12-05' AND '2026-12-11'
GROUP BY PaymentDate;

-- ============================================================================
-- STAFF FLEET · /staff/cars…  (D39–D49)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D39 · Staff fleet list with optional filters — page_staff_cars() ·
--       GET /staff/cars
--       Demo supplies all three filters: status = ACTIVE, office 1, q = 'ALX'
--       (returns ALX-102, ALX-103, ALX-104). WHERE 1=1 lets every filter be
--       appended as AND …; all values are bound. ORDER BY c.PlateID is fixed.
-- ----------------------------------------------------------------------------
SELECT c.*, m.Manufacturer, m.ModelName, m.Category, m.DailyRate,
       o.OfficeName, o.City
FROM Car c
JOIN CarModel m ON m.ModelID = c.ModelID
JOIN Office o ON o.OfficeID = c.HomeOfficeID
WHERE 1=1
  AND c.StatusCode = 'ACTIVE'
  AND c.HomeOfficeID = 1
  AND (c.PlateID LIKE '%ALX%' OR m.Manufacturer LIKE '%ALX%' OR m.ModelName LIKE '%ALX%')
ORDER BY c.PlateID;

-- ----------------------------------------------------------------------------
-- D40 · Model choices for the registration form — page_staff_car_new() ·
--       GET /staff/cars/new
-- ----------------------------------------------------------------------------
SELECT * FROM CarModel ORDER BY Manufacturer, ModelName;

-- ----------------------------------------------------------------------------
-- D41 · Register car 1/2 — insert the car — page_staff_car_new() ·
--       POST /staff/cars/new
--       (write template, transaction shared with D42; UNIQUE(PlateID) failure
--       is caught as SQLSTATE 23000; ImagePath is the uploaded file name or
--       NULL when no photo was sent)
-- ----------------------------------------------------------------------------
START TRANSACTION;
INSERT INTO Car
  (PlateID, ModelID, ProductionYear, Color, CurrentOdometer, HomeOfficeID,
   StatusCode, ImagePath)
VALUES
  ('TST-901', 1, 2025, 'Pearl White', 0, 1, 'ACTIVE', NULL);

-- ----------------------------------------------------------------------------
-- D42 · Register car 2/2 — initial status-log entry — page_staff_car_new()
--       CarID comes from lastInsertId() in PHP (LAST_INSERT_ID() here), so the
--       car and its first audit row commit or roll back together.
-- ----------------------------------------------------------------------------
INSERT INTO CarStatusLog
  (CarID, StatusCode, ChangedAt, ChangedBy, Reason)
VALUES
  (LAST_INSERT_ID(), 'ACTIVE', '2026-12-11 09:00:00', 'Nadia Fahmy',
   'Initial registration');
ROLLBACK;

-- ----------------------------------------------------------------------------
-- D43 · Full status history for a car — page_staff_car_detail() ·
--       GET /staff/cars/{id}
--       Joins the CarStatus lookup for the human-readable name; newest first,
--       LogID breaks same-timestamp ties. Demo car 1.
-- ----------------------------------------------------------------------------
SELECT l.*, cs.StatusName
FROM CarStatusLog l
JOIN CarStatus cs ON cs.StatusCode = l.StatusCode
WHERE l.CarID = 1
ORDER BY l.ChangedAt DESC, l.LogID DESC;

-- ----------------------------------------------------------------------------
-- D44 · Reservations for one car — page_staff_car_detail() ·
--       GET /staff/cars/{id}
--       Built by reservation_rows('WHERE r.CarID = ?', [$carId]) with the
--       default order r.PickupDateTime DESC. The template's "active rental"
--       flag is derived in PHP by scanning this list for PICKED_UP.
-- ----------------------------------------------------------------------------
SELECT r.*, rs.StatusName AS StatusName,
       c.FirstName, c.LastName, c.Email, c.Phone, c.LicenseNumber,
       car.PlateID, car.ProductionYear, car.Color, car.ImagePath AS CarImagePath,
       m.Manufacturer, m.ModelName, m.Category, m.Transmission, m.FuelType, m.Seats,
       po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice
FROM Reservation r
JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
JOIN Customer c ON c.CustomerID = r.CustomerID
JOIN Car car ON car.CarID = r.CarID
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office po ON po.OfficeID = r.PickupOfficeID
JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
WHERE r.CarID = 1
ORDER BY r.PickupDateTime DESC;

-- ----------------------------------------------------------------------------
-- D45 · Maintenance periods for a car — page_staff_car_detail() ·
--       GET /staff/cars/{id}
--       Demo car 6 (engine repair 29 Nov – 19 Dec 2026 at office 1).
-- ----------------------------------------------------------------------------
SELECT mt.*, o.OfficeName
FROM Maintenance mt
JOIN Office o ON o.OfficeID = mt.OfficeID
WHERE mt.CarID = 6
ORDER BY mt.StartDate DESC;

-- ----------------------------------------------------------------------------
-- D46 · Active-rental guard — action_staff_car_status() ·
--       POST /staff/cars/{id}/status
--       Returns a row while the car has a PICKED_UP rental, refusing a manual
--       change to ACTIVE or OUT_OF_SERVICE until the return is processed.
--       Demo car 1 has reservation 74 PICKED_UP.
-- ----------------------------------------------------------------------------
SELECT 1
FROM Reservation
WHERE CarID = 1
  AND StatusCode = 'PICKED_UP'
LIMIT 1;

-- ----------------------------------------------------------------------------
-- D47 · Manual status change 1/2 — update Car.StatusCode —
--       action_staff_car_status() · POST /staff/cars/{id}/status
--       (write template, transaction shared with D48; PHP restricts status to
--       ACTIVE / RENTED / OUT_OF_SERVICE and the D46 guard runs first)
-- ----------------------------------------------------------------------------
START TRANSACTION;
UPDATE Car
SET StatusCode = 'OUT_OF_SERVICE'
WHERE CarID = 2;

-- ----------------------------------------------------------------------------
-- D48 · Manual status change 2/2 — append CarStatusLog —
--       action_staff_car_status(); staff name from current_user(), reason from
--       the form (default 'Status updated by staff'), same timestamp as D47.
-- ----------------------------------------------------------------------------
INSERT INTO CarStatusLog
  (CarID, StatusCode, ChangedAt, ChangedBy, Reason)
VALUES
  (2, 'OUT_OF_SERVICE', '2026-12-11 09:30:00', 'Nadia Fahmy', 'Brake inspection');
ROLLBACK;

-- ----------------------------------------------------------------------------
-- D49 · Replace a car photo — action_staff_car_photo() ·
--       POST /staff/cars/{id}/photo
--       (write template; path is generated by save_car_image() and the old
--       upload is unlinked in PHP after this UPDATE succeeds)
-- ----------------------------------------------------------------------------
START TRANSACTION;
UPDATE Car
SET ImagePath = 'uploads/demo-car.png'
WHERE CarID = 2;
ROLLBACK;

-- ============================================================================
-- STAFF RESERVATIONS · /staff/reservations…  (D50–D58)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D50 · Staff reservation list with optional filters — page_staff_reservations()
--       · GET /staff/reservations
--       Built by reservation_rows($where, $args, default order). Demo supplies
--       status = RESERVED and q = '73'; the search text is bound four times:
--       three LIKE patterns plus the exact CAST of ReservationID to CHAR
--       (returns reservation 73 for customer 1).
-- ----------------------------------------------------------------------------
SELECT r.*, rs.StatusName AS StatusName,
       c.FirstName, c.LastName, c.Email, c.Phone, c.LicenseNumber,
       car.PlateID, car.ProductionYear, car.Color, car.ImagePath AS CarImagePath,
       m.Manufacturer, m.ModelName, m.Category, m.Transmission, m.FuelType, m.Seats,
       po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice
FROM Reservation r
JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
JOIN Customer c ON c.CustomerID = r.CustomerID
JOIN Car car ON car.CarID = r.CarID
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office po ON po.OfficeID = r.PickupOfficeID
JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
WHERE 1=1
  AND r.StatusCode = 'RESERVED'
  AND (c.FirstName LIKE '%73%' OR c.LastName LIKE '%73%'
       OR car.PlateID LIKE '%73%' OR CAST(r.ReservationID AS CHAR) = '73')
ORDER BY r.PickupDateTime DESC;

-- ----------------------------------------------------------------------------
-- D51 · Pre-pickup out-of-service guard — action_staff_pickup() ·
--       POST /staff/reservations/{id}/pickup
--       Demo car 6 is OUT_OF_SERVICE, so the pickup is refused before the
--       transaction starts.
-- ----------------------------------------------------------------------------
SELECT 1
FROM Car
WHERE CarID = 6
  AND StatusCode = 'OUT_OF_SERVICE';

-- ----------------------------------------------------------------------------
-- D52 · Pickup 1/3 — mark the reservation PICKED_UP — action_staff_pickup() ·
--       POST /staff/reservations/{id}/pickup
--       (write template, transaction shared with D53 and D54; PHP requires
--       status RESERVED first; demo reservation 3 → car 1)
-- ----------------------------------------------------------------------------
START TRANSACTION;
UPDATE Reservation
SET StatusCode = 'PICKED_UP'
WHERE ReservationID = 3;

-- ----------------------------------------------------------------------------
-- D53 · Pickup 2/3 — mark the car RENTED — action_staff_pickup()
-- ----------------------------------------------------------------------------
UPDATE Car
SET StatusCode = 'RENTED'
WHERE CarID = 1;

-- ----------------------------------------------------------------------------
-- D54 · Pickup 3/3 — audit log entry — action_staff_pickup()
--       CarStatusLog keeps the history that report R2 reconstructs.
-- ----------------------------------------------------------------------------
INSERT INTO CarStatusLog
  (CarID, StatusCode, ChangedAt, ChangedBy, Reason)
VALUES
  (1, 'RENTED', '2026-12-11 10:00:00', 'Nadia Fahmy', 'Picked up — reservation #3');
ROLLBACK;

-- ----------------------------------------------------------------------------
-- D55 · Return 1/4 — close the reservation — action_staff_return() ·
--       POST /staff/reservations/{id}/return
--       (write template, transaction shared with D56–D58; PHP requires status
--       PICKED_UP, adds any late fee to TotalAmount, and passes the new total
--       as the bound parameter; demo reservation 74, on time, total 8,400)
-- ----------------------------------------------------------------------------
START TRANSACTION;
UPDATE Reservation
SET StatusCode = 'RETURNED', TotalAmount = 8400.00
WHERE ReservationID = 74;

-- ----------------------------------------------------------------------------
-- D56 · Return 2/4 — make the car ACTIVE again — action_staff_return()
-- ----------------------------------------------------------------------------
UPDATE Car
SET StatusCode = 'ACTIVE'
WHERE CarID = 1;

-- ----------------------------------------------------------------------------
-- D57 · Return 3/4 — audit log entry — action_staff_return()
-- ----------------------------------------------------------------------------
INSERT INTO CarStatusLog
  (CarID, StatusCode, ChangedAt, ChangedBy, Reason)
VALUES
  (1, 'ACTIVE', '2026-12-11 11:00:00', 'Nadia Fahmy', 'Returned — reservation #74');

-- ----------------------------------------------------------------------------
-- D58 · Return 4/4 — final payment for the remaining balance —
--       action_staff_return(); runs only when $balance > 0 (demo: 8,400 total
--       − 3,192 already paid = 5,208), PaymentType is always Rental, and the
--       note records late days when a late fee was added (here: 'Final payment').
-- ----------------------------------------------------------------------------
INSERT INTO Payment
  (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
VALUES
  (74, '2026-12-11', 5208.00, 'Cash', 'Rental', 'Final payment');
ROLLBACK;

-- ============================================================================
-- STAFF PAYMENTS, CUSTOMERS & REPORTS · /staff/payments, /staff/customers,
-- /staff/reports  (D59–D64)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- D59 · Recent payments list — page_staff_payments() · GET /staff/payments
--       Joins each receipt to its reservation, customer and car; newest first,
--       capped at 100 rows (a hard-coded LIMIT, not user input).
-- ----------------------------------------------------------------------------
SELECT p.*, r.TotalAmount, c.FirstName, c.LastName, car.PlateID
FROM Payment p
JOIN Reservation r ON r.ReservationID = p.ReservationID
JOIN Customer c ON c.CustomerID = r.CustomerID
JOIN Car car ON car.CarID = r.CarID
ORDER BY p.PaymentDate DESC, p.PaymentID DESC
LIMIT 100;

-- ----------------------------------------------------------------------------
-- D60 · Reservations with a possible balance — page_staff_payments()
--       Built by reservation_rows("WHERE r.StatusCode IN ('RESERVED','PICKED_UP','RETURNED')",
--       [], 'r.PickupDateTime DESC'); PHP then keeps only rows whose balance
--       (TotalAmount − D25) is greater than 0.01 for the payment selector.
-- ----------------------------------------------------------------------------
SELECT r.*, rs.StatusName AS StatusName,
       c.FirstName, c.LastName, c.Email, c.Phone, c.LicenseNumber,
       car.PlateID, car.ProductionYear, car.Color, car.ImagePath AS CarImagePath,
       m.Manufacturer, m.ModelName, m.Category, m.Transmission, m.FuelType, m.Seats,
       po.OfficeName AS PickupOffice, ro.OfficeName AS ReturnOffice
FROM Reservation r
JOIN ReservationStatus rs ON rs.StatusCode = r.StatusCode
JOIN Customer c ON c.CustomerID = r.CustomerID
JOIN Car car ON car.CarID = r.CarID
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office po ON po.OfficeID = r.PickupOfficeID
JOIN Office ro ON ro.OfficeID = r.ReturnOfficeID
WHERE r.StatusCode IN ('RESERVED', 'PICKED_UP', 'RETURNED')
ORDER BY r.PickupDateTime DESC;

-- ----------------------------------------------------------------------------
-- D61 · Record a staff payment — page_staff_payments() · POST /staff/payments
--       (write template; PHP validates the reservation exists, amount > 0 and
--       amount <= remaining balance, checks Method and PaymentType against
--       whitelists, defaults the date to today and blank notes to 'Staff payment')
-- ----------------------------------------------------------------------------
START TRANSACTION;
INSERT INTO Payment
  (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
VALUES
  (74, '2026-12-11', 1000.00, 'Cash', 'Rental', 'Staff payment');
ROLLBACK;

-- ----------------------------------------------------------------------------
-- D62 · Customer directory with booking count and lifetime spend —
--       page_staff_customers() · GET /staff/customers
--       Two correlated scalar subqueries per customer; SUM over Payment is
--       joined through Reservation because Payment links to the booking, not
--       directly to Customer.
-- ----------------------------------------------------------------------------
SELECT c.*,
       (SELECT COUNT(*) FROM Reservation r WHERE r.CustomerID = c.CustomerID) AS reservations,
       (SELECT COALESCE(SUM(p.Amount), 0) FROM Payment p
          JOIN Reservation r ON r.ReservationID = p.ReservationID
          WHERE r.CustomerID = c.CustomerID) AS spent
FROM Customer c
ORDER BY c.LastName, c.FirstName;

-- ----------------------------------------------------------------------------
-- D63 · Report customer selector — report_parameters() · GET /staff/reports
--       Options for the R3 customer dropdown; the first row becomes the
--       default selection when no customer_id is supplied.
-- ----------------------------------------------------------------------------
SELECT CustomerID, FirstName, LastName, Email
FROM Customer
ORDER BY FirstName, LastName;

-- ----------------------------------------------------------------------------
-- D64 · R3 customer header — page_staff_reports() ·
--       GET /staff/reports?report=r3
--       Contact card above the R3 table; demo customer 1 (Ahmed Ali).
-- ----------------------------------------------------------------------------
SELECT * FROM Customer WHERE CustomerID = 1;

-- =====================================================================
-- Reports R1–R4 are not duplicated here.
--   R1 reservations in a period · R2 car status on a day
--   R3 reservations of a customer · R4 daily payments in a period
-- See reports.sql for the full statements with @variables. run_report()
-- in index.php runs the same four query shapes with bound PDO parameters
-- (for example, R1 binds [$startDt, $endExcl] and R4 binds [$start, end+1 day]).
-- =====================================================================
