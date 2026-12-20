-- =====================================================================
-- Car Rental System - Schema (MySQL 8 / MariaDB 10.4 for XAMPP)
-- Course: 00200N Introduction to Database Systems - Final Project
--
-- WARNING: This script DROPS the database named car_rental.
-- Run it only on a development machine.
--
-- Notes:
--  * MariaDB 10.2+ and MySQL 8.0.16+ enforce CHECK constraints.
--  * All business entities use ON DELETE RESTRICT. Do not cascade-delete
--    customers, cars, reservations or payments: cancel/flag instead.
--  * CarStatusLog is an append-only audit trail used by the
--    "status of all cars on a specific day" report.
-- =====================================================================

DROP DATABASE IF EXISTS car_rental;
CREATE DATABASE car_rental
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE car_rental;

-- ---------------------------------------------------------------------
-- 1. Lookup tables
-- ---------------------------------------------------------------------
CREATE TABLE CarStatus (
  StatusCode VARCHAR(20)  NOT NULL,
  StatusName VARCHAR(40)  NOT NULL,
  PRIMARY KEY (StatusCode),
  UNIQUE (StatusName)
) ENGINE=InnoDB;

INSERT INTO CarStatus (StatusCode, StatusName) VALUES
  ('ACTIVE',         'Active'),
  ('RENTED',         'Rented'),
  ('OUT_OF_SERVICE', 'Out of Service');

CREATE TABLE ReservationStatus (
  StatusCode VARCHAR(20)  NOT NULL,
  StatusName VARCHAR(40)  NOT NULL,
  PRIMARY KEY (StatusCode),
  UNIQUE (StatusName)
) ENGINE=InnoDB;

INSERT INTO ReservationStatus (StatusCode, StatusName) VALUES
  ('RESERVED',  'Reserved'),
  ('PICKED_UP', 'Picked Up'),
  ('RETURNED',  'Returned'),
  ('CANCELLED', 'Cancelled'),
  ('NO_SHOW',   'No Show');

-- ---------------------------------------------------------------------
-- 2. Independent entities
-- ---------------------------------------------------------------------
CREATE TABLE Office (
  OfficeID    INT           NOT NULL AUTO_INCREMENT,
  OfficeName  VARCHAR(100)  NOT NULL,
  AddressLine VARCHAR(150)  NOT NULL,
  City        VARCHAR(60)   NOT NULL,
  Country     VARCHAR(60)   NOT NULL,
  Phone       VARCHAR(20)   NOT NULL,
  PRIMARY KEY (OfficeID),
  UNIQUE (OfficeName, City)
) ENGINE=InnoDB;

CREATE TABLE CarModel (
  ModelID      INT           NOT NULL AUTO_INCREMENT,
  Manufacturer VARCHAR(60)   NOT NULL,
  ModelName    VARCHAR(60)   NOT NULL,
  Category     VARCHAR(30)   NOT NULL,
  Transmission VARCHAR(20)   NOT NULL,
  FuelType     VARCHAR(20)   NOT NULL,
  Seats        INT           NOT NULL,
  DailyRate    DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (ModelID),
  UNIQUE (Manufacturer, ModelName),
  CHECK (Seats > 0),
  CHECK (DailyRate > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2b. Staff accounts (application sign-in, scoped to an office)
-- ---------------------------------------------------------------------
CREATE TABLE Staff (
  StaffID      INT           NOT NULL AUTO_INCREMENT,
  FullName     VARCHAR(100)  NOT NULL,
  Email        VARCHAR(120)  NOT NULL,
  PasswordHash VARCHAR(255)  NOT NULL,
  Role         VARCHAR(20)   NOT NULL,
  OfficeID     INT           NOT NULL,
  PRIMARY KEY (StaffID),
  UNIQUE (Email),
  CONSTRAINT fk_staff_office
    FOREIGN KEY (OfficeID) REFERENCES Office (OfficeID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (Role IN ('ADMIN', 'AGENT'))
) ENGINE=InnoDB;

CREATE TABLE Customer (
  CustomerID    INT           NOT NULL AUTO_INCREMENT,
  FirstName     VARCHAR(50)   NOT NULL,
  LastName      VARCHAR(50)   NOT NULL,
  Email         VARCHAR(120)  NOT NULL,
  Phone         VARCHAR(20)   NOT NULL,
  AddressLine   VARCHAR(150)  NOT NULL,
  City          VARCHAR(60)   NOT NULL,
  Country       VARCHAR(60)   NOT NULL,
  LicenseNumber VARCHAR(30)   NOT NULL,
  LicenseExpiry DATE          NOT NULL,
  PasswordHash  VARCHAR(255)  NOT NULL,  -- never store plaintext
  CreatedAt     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (CustomerID),
  UNIQUE (Email),
  UNIQUE (LicenseNumber)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Car (depends on CarModel, Office, CarStatus)
-- ---------------------------------------------------------------------
CREATE TABLE Car (
  CarID           INT          NOT NULL AUTO_INCREMENT,
  PlateID         VARCHAR(20)  NOT NULL,
  ModelID         INT          NOT NULL,
  ProductionYear  INT          NOT NULL,
  Color           VARCHAR(30)  NOT NULL,
  CurrentOdometer INT          NOT NULL DEFAULT 0,
  HomeOfficeID    INT          NOT NULL,
  StatusCode      VARCHAR(20)  NOT NULL DEFAULT 'ACTIVE',
  ImagePath       VARCHAR(180) NULL,
  PRIMARY KEY (CarID),
  UNIQUE (PlateID),
  CONSTRAINT fk_car_model
    FOREIGN KEY (ModelID) REFERENCES CarModel (ModelID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_car_office
    FOREIGN KEY (HomeOfficeID) REFERENCES Office (OfficeID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_car_status
    FOREIGN KEY (StatusCode) REFERENCES CarStatus (StatusCode)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (ProductionYear BETWEEN 1950 AND 2100),
  CHECK (CurrentOdometer >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. Reservation (depends on Customer, Car, Office, ReservationStatus)
-- ---------------------------------------------------------------------
CREATE TABLE Reservation (
  ReservationID     INT           NOT NULL AUTO_INCREMENT,
  CustomerID        INT           NOT NULL,
  CarID             INT           NOT NULL,
  PickupOfficeID    INT           NOT NULL,
  ReturnOfficeID    INT           NOT NULL,
  PickupDateTime    DATETIME      NOT NULL,
  ReturnDateTime    DATETIME      NOT NULL,
  StatusCode        VARCHAR(20)   NOT NULL DEFAULT 'RESERVED',
  DailyRateCharged  DECIMAL(10,2) NOT NULL,
  TotalAmount       DECIMAL(10,2) NOT NULL,
  CreatedAt         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ReservationID),
  CONSTRAINT fk_res_customer
    FOREIGN KEY (CustomerID) REFERENCES Customer (CustomerID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_res_car
    FOREIGN KEY (CarID) REFERENCES Car (CarID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_res_pickup_office
    FOREIGN KEY (PickupOfficeID) REFERENCES Office (OfficeID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_res_return_office
    FOREIGN KEY (ReturnOfficeID) REFERENCES Office (OfficeID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_res_status
    FOREIGN KEY (StatusCode) REFERENCES ReservationStatus (StatusCode)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (ReturnDateTime > PickupDateTime),
  CHECK (DailyRateCharged >= 0),
  CHECK (TotalAmount >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. Payment (depends on Reservation)
-- ---------------------------------------------------------------------
CREATE TABLE Payment (
  PaymentID     INT           NOT NULL AUTO_INCREMENT,
  ReservationID INT           NOT NULL,
  PaymentDate   DATE          NOT NULL,
  Amount        DECIMAL(10,2) NOT NULL,
  PaymentMethod VARCHAR(30)   NOT NULL,  -- Cash / Card / Online
  PaymentType   VARCHAR(30)   NOT NULL,  -- Rental / Deposit / LateFee / Damage
  Notes         VARCHAR(255)  NULL,
  PRIMARY KEY (PaymentID),
  CONSTRAINT fk_payment_reservation
    FOREIGN KEY (ReservationID) REFERENCES Reservation (ReservationID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (Amount > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. Maintenance (out-of-service periods)
-- ---------------------------------------------------------------------
CREATE TABLE Maintenance (
  MaintenanceID INT           NOT NULL AUTO_INCREMENT,
  CarID         INT           NOT NULL,
  OfficeID      INT           NOT NULL,
  StartDate     DATE          NOT NULL,
  EndDate       DATE          NULL,       -- NULL = still in maintenance
  Description   VARCHAR(255)  NOT NULL,
  Cost          DECIMAL(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (MaintenanceID),
  CONSTRAINT fk_maint_car
    FOREIGN KEY (CarID) REFERENCES Car (CarID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_maint_office
    FOREIGN KEY (OfficeID) REFERENCES Office (OfficeID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (EndDate IS NULL OR EndDate >= StartDate),
  CHECK (Cost >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. Car status audit log (supports "status on a specific day")
-- ---------------------------------------------------------------------
CREATE TABLE CarStatusLog (
  LogID      INT          NOT NULL AUTO_INCREMENT,
  CarID      INT          NOT NULL,
  StatusCode VARCHAR(20)  NOT NULL,
  ChangedAt  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ChangedBy  VARCHAR(100) NOT NULL,
  Reason     VARCHAR(255) NULL,
  PRIMARY KEY (LogID),
  CONSTRAINT fk_log_car
    FOREIGN KEY (CarID) REFERENCES Car (CarID)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_log_status
    FOREIGN KEY (StatusCode) REFERENCES CarStatus (StatusCode)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. Indexes for report and search performance
-- ---------------------------------------------------------------------
CREATE INDEX idx_car_model       ON Car (ModelID);
CREATE INDEX idx_car_office      ON Car (HomeOfficeID);
CREATE INDEX idx_res_customer    ON Reservation (CustomerID);
CREATE INDEX idx_res_car_dates   ON Reservation (CarID, PickupDateTime, ReturnDateTime);
CREATE INDEX idx_res_pickup      ON Reservation (PickupDateTime);
CREATE INDEX idx_pay_date        ON Payment (PaymentDate);
CREATE INDEX idx_pay_reservation ON Payment (ReservationID);
CREATE INDEX idx_maint_car_dates ON Maintenance (CarID, StartDate, EndDate);
CREATE INDEX idx_log_car_date    ON CarStatusLog (CarID, ChangedAt);

-- ---------------------------------------------------------------------
-- 9. Helper views
-- ---------------------------------------------------------------------
CREATE VIEW vw_ActiveCar AS
SELECT car.CarID,
       car.PlateID,
       car.ProductionYear,
       car.Color,
       car.ImagePath,
       m.Manufacturer,
       m.ModelName,
       m.Category,
       m.Transmission,
       m.FuelType,
       m.Seats,
       m.DailyRate,
       o.OfficeID,
       o.OfficeName,
       o.City
FROM Car car
JOIN CarModel m ON m.ModelID = car.ModelID
JOIN Office   o ON o.OfficeID = car.HomeOfficeID
WHERE car.StatusCode = 'ACTIVE';

CREATE VIEW vw_CurrentCarStatus AS
SELECT car.CarID,
       car.PlateID,
       cs.StatusName,
       log.ChangedAt
FROM Car car
JOIN CarStatusLog log ON log.CarID = car.CarID
JOIN CarStatus    cs  ON cs.StatusCode = log.StatusCode
WHERE log.ChangedAt = (
  SELECT MAX(l2.ChangedAt)
  FROM CarStatusLog l2
  WHERE l2.CarID = car.CarID
);
