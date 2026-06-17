-- ============================================================
--  Garbage Collection Scheduling System - Database Schema
--  ITM 2133 - Database Management Systems
--  Normalized to Third Normal Form (3NF)
-- ============================================================

CREATE DATABASE IF NOT EXISTS garbage_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE garbage_system;

-- ------------------------------------------------------------
-- Table: areas
-- Stores collection zones/areas independently (avoids redundancy in residents)
-- ------------------------------------------------------------
CREATE TABLE areas (
    area_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    area_name   VARCHAR(100) NOT NULL,
    area_code   VARCHAR(20)  NOT NULL UNIQUE,
    INDEX idx_area_code (area_code)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: waste_types
-- Lookup table for categories of waste
-- ------------------------------------------------------------
CREATE TABLE waste_types (
    waste_type_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_name     VARCHAR(80) NOT NULL UNIQUE,
    description   VARCHAR(255)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: residents
-- Stores registered citizen accounts
-- area_id FK removes area name redundancy (1NF→3NF)
-- ------------------------------------------------------------
CREATE TABLE residents (
    resident_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(150) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(20)  NOT NULL,
    address       VARCHAR(255) NOT NULL,
    area_id       INT UNSIGNED NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_resident_area FOREIGN KEY (area_id) REFERENCES areas(area_id) ON UPDATE CASCADE,
    INDEX idx_resident_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: collection_schedules
-- Defines recurring collection slots per area
-- Separating schedule from requests avoids update anomalies
-- ------------------------------------------------------------
CREATE TABLE collection_schedules (
    schedule_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    area_id          INT UNSIGNED NOT NULL,
    collection_day   ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    collection_time  TIME NOT NULL,
    frequency        ENUM('Weekly','Bi-Weekly','Monthly') NOT NULL DEFAULT 'Weekly',
    CONSTRAINT fk_schedule_area FOREIGN KEY (area_id) REFERENCES areas(area_id) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_schedule_area (area_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Table: pickup_requests
-- Records each resident's pickup booking
-- waste_type_id and schedule_id are FKs → no transitive deps → 3NF
-- ------------------------------------------------------------
CREATE TABLE pickup_requests (
    request_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resident_id    INT UNSIGNED NOT NULL,
    waste_type_id  INT UNSIGNED NOT NULL,
    schedule_id    INT UNSIGNED NOT NULL,
    requested_date DATE         NOT NULL,
    status         ENUM('Pending','Confirmed','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    notes          TEXT,
    created_at     DATETIME     DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_req_resident  FOREIGN KEY (resident_id)   REFERENCES residents(resident_id)             ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_req_waste     FOREIGN KEY (waste_type_id) REFERENCES waste_types(waste_type_id)         ON UPDATE CASCADE,
    CONSTRAINT fk_req_schedule  FOREIGN KEY (schedule_id)   REFERENCES collection_schedules(schedule_id)  ON UPDATE CASCADE,
    INDEX idx_req_resident  (resident_id),
    INDEX idx_req_date      (requested_date),
    INDEX idx_req_status    (status)
) ENGINE=InnoDB;

-- ============================================================
-- Seed Data
-- ============================================================

INSERT INTO areas (area_name, area_code) VALUES
('Colombo North',   'COL-N'),
('Colombo South',   'COL-S'),
('Kandy Central',   'KAN-C'),
('Gampaha East',    'GAM-E'),
('Matara West',     'MAT-W');

INSERT INTO waste_types (type_name, description) VALUES
('General Waste',    'Everyday household waste and non-recyclables'),
('Organic Waste',    'Food scraps, garden clippings, biodegradable items'),
('Recyclable Waste', 'Paper, plastic, glass, and metal items'),
('Hazardous Waste',  'Batteries, chemicals, paint, and electronic waste'),
('Bulky Waste',      'Large items such as furniture and appliances');

INSERT INTO collection_schedules (area_id, collection_day, collection_time, frequency) VALUES
(1, 'Monday',    '08:00:00', 'Weekly'),
(1, 'Thursday',  '08:00:00', 'Weekly'),
(2, 'Tuesday',   '07:30:00', 'Weekly'),
(2, 'Friday',    '07:30:00', 'Weekly'),
(3, 'Wednesday', '09:00:00', 'Weekly'),
(3, 'Saturday',  '09:00:00', 'Weekly'),
(4, 'Monday',    '10:00:00', 'Bi-Weekly'),
(5, 'Friday',    '08:00:00', 'Bi-Weekly');

-- Default admin account (password: Admin@1234)
INSERT INTO residents (full_name, email, phone, address, area_id, password_hash) VALUES
('System Admin', 'admin@garbagesystem.lk', '0112345678', 'Municipal Council, Colombo', 1,
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uHxTX.ISe');
