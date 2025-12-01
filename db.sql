CREATE DATABASE IF NOT EXISTS face_recognition;

USE face_recognition;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    student_id VARCHAR(50) UNIQUE NOT NULL,
    class VARCHAR(100) NOT NULL,
    role ENUM('Student', 'Teacher') NOT NULL,
    face_id VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS scans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scan_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_start_time TIME DEFAULT '09:00:00',
    late_grace_period_end TIME DEFAULT '09:15:00',
    rest_period_start TIME DEFAULT '12:00:00',
    rest_period_end TIME DEFAULT '13:00:00',
    minimum_checkout_hours INT DEFAULT 5
);

INSERT INTO settings (school_start_time, late_grace_period_end, rest_period_start, rest_period_end, minimum_checkout_hours)
VALUES ('09:00:00', '09:15:00', '12:00:00', '13:00:00', 5)
ON DUPLICATE KEY UPDATE id = id;