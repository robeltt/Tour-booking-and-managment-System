-- ============================================================
--  TourBookingDB — Complete Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS TourBookingDB;
USE TourBookingDB;

-- 1. DESTINATIONS
CREATE TABLE Destinations (
  DestinationID INT AUTO_INCREMENT PRIMARY KEY,
  City          VARCHAR(100) NOT NULL,
  Country       VARCHAR(100) NOT NULL
);

-- 2. HOTELS
CREATE TABLE Hotels (
  HotelID       INT AUTO_INCREMENT PRIMARY KEY,
  HotelName     VARCHAR(150) NOT NULL,
  DestinationID INT NOT NULL,
  Address       VARCHAR(255),
  Stars         TINYINT,
  Description   TEXT,
  FOREIGN KEY (DestinationID) REFERENCES Destinations(DestinationID) ON DELETE RESTRICT
);

-- 3. TOURS
CREATE TABLE Tours (
  TourID         INT AUTO_INCREMENT PRIMARY KEY,
  TourName       VARCHAR(150) NOT NULL,
  Description    TEXT,
  BasePrice      DECIMAL(10,2) NOT NULL,
  StartDate      DATE NOT NULL,
  EndDate        DATE NOT NULL,
  AvailableSeats INT NOT NULL DEFAULT 0,
  DestinationID  INT NOT NULL,
  FOREIGN KEY (DestinationID) REFERENCES Destinations(DestinationID) ON DELETE RESTRICT
);

-- 4. SERVICES
CREATE TABLE Services (
  ServiceID          INT AUTO_INCREMENT PRIMARY KEY,
  ServiceName        VARCHAR(150) NOT NULL,
  ServiceDescription TEXT
);

-- 5. TOUR <-> HOTELS junction
CREATE TABLE TourHotels (
  TourID        INT NOT NULL,
  HotelID       INT NOT NULL,
  PricePerNight DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (TourID, HotelID),
  FOREIGN KEY (TourID)  REFERENCES Tours(TourID)   ON DELETE CASCADE,
  FOREIGN KEY (HotelID) REFERENCES Hotels(HotelID) ON DELETE CASCADE
);

-- 6. TOUR <-> SERVICES junction
CREATE TABLE TourServices (
  TourID       INT NOT NULL,
  ServiceID    INT NOT NULL,
  ServicePrice DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (TourID, ServiceID),
  FOREIGN KEY (TourID)    REFERENCES Tours(TourID)       ON DELETE CASCADE,
  FOREIGN KEY (ServiceID) REFERENCES Services(ServiceID) ON DELETE RESTRICT
);

-- 7. USERS
CREATE TABLE Users (
  UserID       INT AUTO_INCREMENT PRIMARY KEY,
  FirstName    VARCHAR(100) NOT NULL,
  LastName     VARCHAR(100) NOT NULL,
  Email        VARCHAR(150) NOT NULL UNIQUE,
  PhoneNumber  VARCHAR(30),
  PasswordHash VARCHAR(255) NOT NULL,
  Role         ENUM('ADMIN','CUSTOMER') NOT NULL DEFAULT 'CUSTOMER'
);

-- 8. BOOKINGS
CREATE TABLE Bookings (
  BookingID   INT AUTO_INCREMENT PRIMARY KEY,
  UserID      INT NOT NULL,
  TourID      INT NOT NULL,
  HotelID     INT,
  NumPeople   INT NOT NULL DEFAULT 1,
  TotalPrice  DECIMAL(10,2) NOT NULL,
  Status      ENUM('CONFIRMED','CANCELLED','PENDING') NOT NULL DEFAULT 'CONFIRMED',
  BookingDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (UserID)  REFERENCES Users(UserID)   ON DELETE CASCADE,
  FOREIGN KEY (TourID)  REFERENCES Tours(TourID)   ON DELETE CASCADE,
  FOREIGN KEY (HotelID) REFERENCES Hotels(HotelID) ON DELETE SET NULL
);

-- 9. BOOKING <-> SERVICES junction
CREATE TABLE BookingServices (
  BookingID INT NOT NULL,
  ServiceID INT NOT NULL,
  UnitPrice DECIMAL(10,2) NOT NULL,
  Quantity  INT NOT NULL DEFAULT 1,
  PRIMARY KEY (BookingID, ServiceID),
  FOREIGN KEY (BookingID) REFERENCES Bookings(BookingID)  ON DELETE CASCADE,
  FOREIGN KEY (ServiceID) REFERENCES Services(ServiceID)  ON DELETE RESTRICT
);

-- ============================================================
--  Default admin user  (password: 123)
-- ============================================================
INSERT INTO Users (FirstName, LastName, Email, PhoneNumber, PasswordHash, Role)
VALUES (
  'Admin', 'User', 'admin@gmail.com', '0000000',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
  'ADMIN'
);
