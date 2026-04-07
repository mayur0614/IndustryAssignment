-- Smart Student Internship Portal - Database Schema v2
-- Run in phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS internship_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE internship_portal;

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    skills TEXT NOT NULL,
    photo VARCHAR(500) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    college VARCHAR(200) DEFAULT NULL,
    graduation YEAR DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recruiters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    company VARCHAR(200) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    listing_id INT DEFAULT NULL,
    company_name VARCHAR(200) NOT NULL,
    role VARCHAR(200) NOT NULL,
    resume_path VARCHAR(500) NOT NULL,
    skills TEXT NOT NULL,
    experience TEXT NOT NULL,
    status ENUM('Pending','Selected','Rejected') DEFAULT 'Pending',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS internship_listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recruiter_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    company VARCHAR(200) NOT NULL,
    location VARCHAR(200) DEFAULT 'Remote',
    description TEXT NOT NULL,
    skills_req TEXT NOT NULL,
    stipend VARCHAR(100) DEFAULT 'Unpaid',
    duration VARCHAR(100) DEFAULT '3 months',
    deadline DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recruiter_listing FOREIGN KEY (recruiter_id) REFERENCES recruiters(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('student','recruiter','admin') NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(500) DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recruiter_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    recruiter_id INT NOT NULL,
    notes TEXT NOT NULL,
    interview_date DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_app_notes FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NOT NULL,
    actor_type ENUM('student','recruiter','admin') NOT NULL,
    action VARCHAR(300) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS resume_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL UNIQUE,
    objective TEXT DEFAULT NULL,
    education JSON DEFAULT NULL,
    work_exp JSON DEFAULT NULL,
    projects JSON DEFAULT NULL,
    certifications JSON DEFAULT NULL,
    languages VARCHAR(500) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_resume_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rater_id INT NOT NULL,
    rater_type ENUM('student','recruiter') NOT NULL,
    target_id INT NOT NULL,
    target_type ENUM('student','company') NOT NULL,
    company_name VARCHAR(200) DEFAULT NULL,
    rating TINYINT NOT NULL,
    review TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_rating (rater_id, rater_type, target_id, target_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Data (passwords = "password123" hashed)
INSERT INTO students (name, email, password, phone, skills, bio, college, graduation) VALUES
('Aarav Sharma',  'aarav@example.com',  '$2y$10$OS0JoUCz7rbzCe7yz25E8.3RWwk8pncQMiM3AerKBTR8RNLYFO4EK', '9876543210', 'PHP, MySQL, JavaScript', 'Passionate web developer', 'MIT College of Engineering', 2025),
('Priya Mehta',   'priya@example.com',  '$2y$10$eqzlQXKh8aA4O2eDZMSrVOQGZWAVVGN4VHFq8pCrXC7PNq1aXVbZi', '9123456789', 'Python, Django, React', 'ML enthusiast', 'IIT Bombay', 2025),
('Rohan Verma',   'rohan@example.com',  '$2y$10$eqzlQXKh8aA4O2eDZMSrVOQGZWAVVGN4VHFq8pCrXC7PNq1aXVbZi', '9988776655', 'Java, Spring Boot, SQL', 'Backend specialist', 'VJTI Mumbai', 2026);

INSERT INTO recruiters (name, email, password, company) VALUES
('Admin Recruiter', 'admin@portal.com', '$2y$10$OS0JoUCz7rbzCe7yz25E8.3RWwk8pncQMiM3AerKBTR8RNLYFO4EK', 'InternHub Corp');

INSERT INTO admins (name, email, password) VALUES
('Super Admin', 'superadmin@portal.com', '$2y$10$OS0JoUCz7rbzCe7yz25E8.3RWwk8pncQMiM3AerKBTR8RNLYFO4EK');

INSERT INTO internship_listings (recruiter_id, title, company, location, description, skills_req, stipend, duration, deadline) VALUES
(1, 'PHP Backend Developer Intern', 'InternHub Corp', 'Mumbai', 'Work on building scalable PHP APIs and backend services.', 'PHP, MySQL, REST APIs', '10000/month', '3 months', DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
(1, 'React Frontend Intern', 'InternHub Corp', 'Remote', 'Build modern UI components using React.', 'React, JavaScript, HTML, CSS', '12000/month', '2 months', DATE_ADD(CURDATE(), INTERVAL 45 DAY)),
(1, 'Data Science Intern', 'TechData Solutions', 'Pune', 'Analyze datasets and build predictive models.', 'Python, Pandas, NumPy, ML', '15000/month', '4 months', DATE_ADD(CURDATE(), INTERVAL 60 DAY));
