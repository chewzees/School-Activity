-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS kokurikulum;
USE kokurikulum;

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    full_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default principal user
INSERT INTO users (username, password, role, full_name, status) 
VALUES ('principal', 'principal123', 'principal', 'Principal', 'active')
ON DUPLICATE KEY UPDATE password = 'principal123';
-- Default admin user
INSERT INTO users (username, password, role, full_name, status) 
VALUES ('admin', 'admin123', 'admin', 'Administrator', 'active')
ON DUPLICATE KEY UPDATE password = 'admin123';
-- Default teacher user
INSERT INTO users (username, password, role, full_name, status) 
VALUES ('teacher', 'teacher123', 'teacher', 'Teacher Demo', 'active')
ON DUPLICATE KEY UPDATE password = 'teacher123';

-- Create classes table
CREATE TABLE IF NOT EXISTS classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    class_name VARCHAR(100) NOT NULL,
    grade VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create students table
CREATE TABLE IF NOT EXISTS students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_number VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    gender ENUM('Male','Female') DEFAULT 'Male',
    race VARCHAR(50) DEFAULT 'Malay',
    religion VARCHAR(50) DEFAULT 'Islam',
    class_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
);

-- Create kokurikulum table
CREATE TABLE IF NOT EXISTS kokurikulum (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    level VARCHAR(50) NOT NULL DEFAULT 'School',
    location VARCHAR(255),
    teacher_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Create activity reports table
CREATE TABLE IF NOT EXISTS reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    event_type VARCHAR(100) NOT NULL,
    activity_date DATE NOT NULL,
    end_date DATE NOT NULL,
    location VARCHAR(255) NOT NULL,
    organization VARCHAR(100) NOT NULL,
    other_organizer VARCHAR(255) NULL,
    level VARCHAR(50) NOT NULL,
    achievement VARCHAR(100) NULL,
    other_achievement VARCHAR(255) NULL,
    teacher VARCHAR(150) NOT NULL,
    primary_objective TEXT NULL,
    secondary_objective TEXT NULL,
    main_activities TEXT NULL,
    additional_activities TEXT NULL,
    special_highlights TEXT NULL,
    improvement_needed TEXT NULL,
    next_steps TEXT NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    created_by ENUM('admin','teacher') NOT NULL,
    approved_by VARCHAR(150) NULL,
    approved_at DATETIME NULL,
    rejection_reason TEXT NULL,
    author_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Columns referenced by PHP code
    objective TEXT NULL,
    activities_conducted TEXT NULL,
    improvement_followup TEXT NULL
);

-- Demographics per report
CREATE TABLE IF NOT EXISTS report_demographics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_id INT NOT NULL,
    total_participants INT DEFAULT 0,
    malay_m INT DEFAULT 0,
    malay_f INT DEFAULT 0,
    chinese_m INT DEFAULT 0,
    chinese_f INT DEFAULT 0,
    indian_m INT DEFAULT 0,
    indian_f INT DEFAULT 0,
    other_m INT DEFAULT 0,
    other_f INT DEFAULT 0,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE
);

-- Student participants per report
CREATE TABLE IF NOT EXISTS student_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_id INT NOT NULL,
    student_name VARCHAR(150) NOT NULL,
    chinese_name VARCHAR(150) NULL,
    class VARCHAR(100) NULL,
    student_id VARCHAR(50) NULL,
    gender ENUM('Male','Female') NULL,
    race VARCHAR(50) NULL,
    religion VARCHAR(50) NULL,
    achievement VARCHAR(255) NULL,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE
);

-- Files associated with reports
CREATE TABLE IF NOT EXISTS report_files (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_id INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('achievement','photo') NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE
);