-- Renewal Tracker Database Schema
CREATE DATABASE IF NOT EXISTS renewal_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE renewal_tracker;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') DEFAULT 'user',
    phone VARCHAR(20),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    assigned_to INT NOT NULL,
    renewal_date DATE NOT NULL,
    cost DECIMAL(12,2) DEFAULT 0.00,
    status ENUM('active','expired','cancelled','pending') DEFAULT 'active',
    reminder_days INT DEFAULT 30,
    notes TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE renewal_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    old_renewal_date DATE,
    new_renewal_date DATE NOT NULL,
    renewed_by INT NOT NULL,
    cost DECIMAL(12,2) DEFAULT 0.00,
    notes TEXT,
    renewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (renewed_by) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE reminder_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    sent_to INT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    days_before INT,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (sent_to) REFERENCES users(id) ON DELETE CASCADE
);

-- Default admin account (password: admin123)
INSERT INTO users (name, email, password, role) VALUES 
('Administrator', 'admin@renewal.com', '$2y$10$e0NnGtRQ3e4FWhCH4RJZYO3N7JeGTJh0PxJMqzxVJADPTJBi6sCxW', 'admin');
-- Password: admin123
-- If login still fails, run reset_password.php in your browser once, then delete it.
