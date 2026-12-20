-- =====================================================================
-- Car Rental System - Required Reports and Core Queries
-- MariaDB 10.4 / MySQL 8 syntax, ready to paste into phpMyAdmin.
-- In the application, @variables are replaced with PDO placeholders
-- (e.g. :start_date) and bound from the UI.
--
-- The four reports required by the project PDF:
--   R1. All reservations within a specified period, including all car
--       and customer information.
--   R2. The status of all cars on a specific day.
--   R3. All reservations of a specific customer, including customer
--       information, car model and plate ID.
--   R4. Daily payments within a specified period.
-- =====================================================================

USE car_rental;

-- ---------------------------------------------------------------------
-- R1. Reservations within a period (all car + customer information)
-- Period is [start, end): end_exclusive is the day AFTER the last day.
-- ---------------------------------------------------------------------
SET @start_date     = '2026-11-01';
SET @end_exclusive  = '2026-12-01';

SELECT r.ReservationID,
       r.PickupDateTime,
       r.ReturnDateTime,
       rs.StatusName        AS ReservationStatus,
       c.CustomerID,
       c.FirstName,
       c.LastName,
       c.Email,
       c.Phone,
       c.AddressLine,
       c.City,
       c.Country,
       c.LicenseNumber,
       car.PlateID,
       car.ProductionYear,
       car.Color,
       car.CurrentOdometer,
       m.Manufacturer,
       m.ModelName,
       m.Category,
       m.Transmission,
       m.FuelType,
       m.Seats,
       po.OfficeName        AS PickupOffice,
       ro.OfficeName        AS ReturnOffice,
       r.DailyRateCharged,
       r.TotalAmount
FROM Reservation r
JOIN Customer          c  ON c.CustomerID      = r.CustomerID
JOIN Car               car ON car.CarID         = r.CarID
JOIN CarModel          m   ON m.ModelID         = car.ModelID
JOIN ReservationStatus rs  ON rs.StatusCode     = r.StatusCode
JOIN Office            po  ON po.OfficeID       = r.PickupOfficeID
JOIN Office            ro  ON ro.OfficeID       = r.ReturnOfficeID
WHERE r.PickupDateTime >= @start_date
  AND r.PickupDateTime <  @end_exclusive
ORDER BY r.PickupDateTime, r.ReservationID;

-- ---------------------------------------------------------------------
-- R2. Status of all cars on a specific day
-- Uses the latest CarStatusLog row at or before the end of that day.
-- A car must have an initial ACTIVE log row inserted when registered.
-- ---------------------------------------------------------------------
SET @day       = '2026-12-11';
SET @next_day  = DATE_ADD(@day, INTERVAL 1 DAY);

SELECT car.PlateID,
       m.Manufacturer,
       m.ModelName,
       car.ProductionYear,
       cs.StatusName   AS StatusOnDay,
       log.ChangedAt,
       log.Reason
FROM Car car
JOIN CarModel     m   ON m.ModelID    = car.ModelID
JOIN CarStatusLog log ON log.CarID    = car.CarID
JOIN CarStatus    cs  ON cs.StatusCode = log.StatusCode
WHERE log.ChangedAt = (
  SELECT MAX(l2.ChangedAt)
  FROM CarStatusLog l2
  WHERE l2.CarID = car.CarID
    AND l2.ChangedAt < @next_day
)
ORDER BY car.PlateID;

-- ---------------------------------------------------------------------
-- R3. All reservations of a specific customer
-- ---------------------------------------------------------------------
SET @customer_id = 1;

SELECT c.CustomerID,
       c.FirstName,
       c.LastName,
       c.Email,
       c.Phone,
       c.AddressLine,
       c.City,
       c.Country,
       r.ReservationID,
       r.PickupDateTime,
       r.ReturnDateTime,
       rs.StatusName AS ReservationStatus,
       m.Manufacturer,
       m.ModelName,
       car.PlateID,
       r.TotalAmount
FROM Customer c
JOIN Reservation       r   ON r.CustomerID  = c.CustomerID
JOIN Car               car ON car.CarID     = r.CarID
JOIN CarModel          m   ON m.ModelID     = car.ModelID
JOIN ReservationStatus rs  ON rs.StatusCode = r.StatusCode
WHERE c.CustomerID = @customer_id
ORDER BY r.PickupDateTime DESC;

-- ---------------------------------------------------------------------
-- R4. Daily payments within a specific period
-- ---------------------------------------------------------------------
SET @pay_start     = '2026-11-01';
SET @pay_end_excl  = '2026-12-01';

SELECT p.PaymentDate                 AS PaymentDay,
       COUNT(*)                      AS NumberOfPayments,
       SUM(p.Amount)                 AS TotalCollected
FROM Payment p
WHERE p.PaymentDate >= @pay_start
  AND p.PaymentDate <  @pay_end_excl
GROUP BY p.PaymentDate
ORDER BY p.PaymentDate;

-- ---------------------------------------------------------------------
-- Search available cars by office, dates and optional specs.
-- Overlap rule: [pickup, return) overlaps an existing reservation when
--   existing.PickupDateTime < requested_return
--   AND existing.ReturnDateTime > requested_pickup
-- Reserved and Picked Up reservations block availability.
-- ---------------------------------------------------------------------
SET @pickup    = '2026-12-15 10:00:00';
SET @return    = '2026-12-18 10:00:00';
SET @office_id = 1;
SET @category  = NULL;   -- e.g. 'SUV'
SET @fuel      = NULL;   -- e.g. 'Hybrid'
SET @trans     = NULL;   -- e.g. 'Automatic'
SET @min_seats = NULL;
SET @max_price = NULL;

SELECT car.CarID,
       car.PlateID,
       car.ProductionYear,
       car.Color,
       m.Manufacturer,
       m.ModelName,
       m.Category,
       m.Transmission,
       m.FuelType,
       m.Seats,
       m.DailyRate,
       o.OfficeName,
       o.City
FROM Car car
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office   o ON o.OfficeID = car.HomeOfficeID
WHERE car.StatusCode = 'ACTIVE'
  AND car.HomeOfficeID = @office_id
  AND NOT EXISTS (
        SELECT 1
        FROM Reservation r
        WHERE r.CarID = car.CarID
          AND r.StatusCode IN ('RESERVED', 'PICKED_UP')
          AND r.PickupDateTime < @return
          AND r.ReturnDateTime > @pickup
      )
  AND (@category  IS NULL OR m.Category     = @category)
  AND (@fuel      IS NULL OR m.FuelType     = @fuel)
  AND (@trans     IS NULL OR m.Transmission = @trans)
  AND (@min_seats IS NULL OR m.Seats       >= @min_seats)
  AND (@max_price IS NULL OR m.DailyRate   <= @max_price)
ORDER BY m.DailyRate, car.PlateID;

-- ---------------------------------------------------------------------
-- Transaction template: reserve a car safely.
-- The re-check must run inside the same transaction as the INSERT.
-- SELECT ... FOR UPDATE locks the car row (MySQL / InnoDB); this is a
-- practical concurrency measure, not a lecture topic.
-- ---------------------------------------------------------------------
-- START TRANSACTION;
-- SELECT car.StatusCode
-- FROM Car car
-- WHERE car.CarID = @car_id
-- FOR UPDATE;
--
-- -- repeat the NOT EXISTS overlap check here; if a conflicting row exists:
-- -- ROLLBACK; and return "car no longer available".
--
-- INSERT INTO Reservation
--   (CustomerID, CarID, PickupOfficeID, ReturnOfficeID,
--    PickupDateTime, ReturnDateTime, StatusCode,
--    DailyRateCharged, TotalAmount)
-- VALUES
--   (@customer_id, @car_id, @pickup_office, @return_office,
--    @pickup, @return, 'RESERVED',
--    @daily_rate, @total_amount);
-- COMMIT;

-- ---------------------------------------------------------------------
-- Transaction template: return a car + record the final payment.
-- Either all statements commit or none do (ACID atomicity).
-- ---------------------------------------------------------------------
-- START TRANSACTION;
-- INSERT INTO Payment
--   (ReservationID, PaymentDate, Amount, PaymentMethod, PaymentType, Notes)
-- VALUES
--   (@reservation_id, CURRENT_DATE, @amount, @method, 'Rental', 'Final payment');
--
-- UPDATE Reservation
-- SET StatusCode = 'RETURNED'
-- WHERE ReservationID = @reservation_id;
--
-- UPDATE Car
-- SET StatusCode = 'ACTIVE'
-- WHERE CarID = (SELECT CarID FROM Reservation WHERE ReservationID = @reservation_id);
--
-- INSERT INTO CarStatusLog (CarID, StatusCode, ChangedAt, ChangedBy, Reason)
-- SELECT CarID, 'ACTIVE', CURRENT_TIMESTAMP, @staff_name, 'Vehicle returned'
-- FROM Reservation
-- WHERE ReservationID = @reservation_id;
-- COMMIT;
