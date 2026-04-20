-- ============================================================
--  BusGo Database Setup Script
--  Run this once in phpMyAdmin (SQL tab) or MySQL terminal
-- ============================================================

-- 1. Create database
CREATE DATABASE IF NOT EXISTS busgo_db CHARACTER SET utf8 COLLATE utf8_general_ci;
USE busgo_db;

-- 2. Users table (for login & signup)
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(100)  NOT NULL UNIQUE,
    phone      VARCHAR(15),
    password   VARCHAR(255)  NOT NULL,           -- hashed with password_hash()
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Insert a test/demo user
--    Email: demo@busgo.com  |  Password: Demo@1234
INSERT IGNORE INTO users (name, email, phone, password) VALUES
('Demo User', 'demo@busgo.com', '9876543210',
 '$2y$10$e0NRp0c5v8K9q3l7u6xY5OhBVGFk3xP.YFbz5zVdKEI2wGQeLU82m');

-- 4. Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref    VARCHAR(20)  NOT NULL UNIQUE,
    user_email     VARCHAR(100),
    bus_name       VARCHAR(100),
    bus_type       VARCHAR(50),
    from_city      VARCHAR(80),
    to_city        VARCHAR(80),
    journey_date   DATE,
    departure_time VARCHAR(10),
    arrival_time   VARCHAR(10),
    seats          VARCHAR(100),
    total_amount   DECIMAL(10,2),
    payment_method VARCHAR(50)  DEFAULT 'card',
    status         VARCHAR(20)  DEFAULT 'confirmed',
    booked_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Passengers table
CREATE TABLE IF NOT EXISTS passengers (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref    VARCHAR(20)  NOT NULL,
    passenger_name VARCHAR(100),
    age            INT,
    gender         VARCHAR(10),
    seat_number    VARCHAR(10),
    phone          VARCHAR(15),
    email          VARCHAR(100)
);
