-- ============================================================
-- CLASS FUND TRACKER - DATABASE SETUP
-- Run this in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS classfundtracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE classfundtracker;

-- -------------------------
-- TABLE: users
-- -------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','member') NOT NULL DEFAULT 'member',
    avatar VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------
-- TABLE: students
-- -------------------------
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    gender ENUM('Male','Female','Other') DEFAULT 'Male',
    contact_number VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------
-- TABLE: payments
-- -------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    payment_type ENUM('Class Fund','Event Contribution','Project Payment','ID Lace','Others') DEFAULT 'Class Fund',
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    notes TEXT DEFAULT NULL,
    recorded_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON SET NULL
) ENGINE=InnoDB;

-- -------------------------
-- TABLE: expenses
-- -------------------------
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    description VARCHAR(200) NOT NULL,
    category ENUM('Venue Reservation','Food and Drinks','Decorations','Tarpaulin','Supplies','Others') DEFAULT 'Others',
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    notes TEXT DEFAULT NULL,
    recorded_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON SET NULL
) ENGINE=InnoDB;

-- -------------------------
-- TABLE: activity_log
-- -------------------------
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default Admin (password: Admin@1234)
INSERT INTO users (username, full_name, email, password, role) VALUES
('admin', 'Admin User', 'admin@classfund.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
-- NOTE: The password above is a bcrypt hash of 'password' — change on first login!
-- To generate your own: use PHP password_hash('Admin@1234', PASSWORD_DEFAULT)

-- Sample Students
INSERT INTO students (student_id, full_name, gender, contact_number) VALUES
('2026-001', 'Juan Dela Cruz', 'Male', '0912-345-6789'),
('2026-002', 'Maria Santos', 'Female', '0912-987-6543'),
('2026-003', 'Mark Rivera', 'Male', '0912-111-2222'),
('2026-004', 'Angelica Reyes', 'Female', '0912-333-4444'),
('2026-005', 'Patrick Ramos', 'Male', '0912-555-6666'),
('2026-006', 'Kim De Leon', 'Female', '0912-777-8888'),
('2026-007', 'Lorenz Cruz', 'Male', '0912-999-0000'),
('2026-008', 'Ana Gonzales', 'Female', '0913-111-2222'),
('2026-009', 'Carlo Mendoza', 'Male', '0913-333-4444'),
('2026-010', 'Rhea Villanueva', 'Female', '0913-555-6666');

-- Sample Payments
INSERT INTO payments (student_id, payment_type, amount, payment_date, notes) VALUES
(1, 'Class Fund', 500.00, '2025-05-25', 'May contributions'),
(2, 'Class Fund', 300.00, '2025-05-25', NULL),
(3, 'Event Contribution', 400.00, '2025-05-24', 'JS Prom'),
(4, 'Class Fund', 250.00, '2025-05-24', NULL),
(5, 'Project Payment', 200.00, '2025-05-23', 'Science project'),
(6, 'Class Fund', 150.00, '2025-05-22', NULL),
(7, 'ID Lace', 100.00, '2025-05-20', NULL),
(1, 'Class Fund', 300.00, '2025-05-10', NULL),
(2, 'Event Contribution', 200.00, '2025-05-08', NULL),
(3, 'Class Fund', 150.00, '2025-05-05', NULL);

-- Sample Expenses
INSERT INTO expenses (description, category, amount, expense_date, notes) VALUES
('Venue Reservation', 'Venue Reservation', 3000.00, '2025-05-25', 'JS Prom venue'),
('Food and Drinks', 'Food and Drinks', 2450.00, '2025-05-24', 'Refreshments'),
('Decorations', 'Decorations', 1200.00, '2025-05-24', 'Balloons and streamers'),
('Tarpaulin', 'Tarpaulin', 800.00, '2025-05-23', 'Event tarpaulin'),
('Others', 'Others', 600.00, '2025-05-23', 'Miscellaneous');
