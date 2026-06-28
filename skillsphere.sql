-- ============================================================
-- SkillSphere Academy Database Schema
-- "Learn. Connect. Grow."
-- Digital Seminar, Training & Professional Development Platform
-- ============================================================

CREATE DATABASE IF NOT EXISTS skillsphere_academy
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE skillsphere_academy;

-- ------------------------------------------------------------
-- USERS (Admin, Instructor/Facilitator, Participant)
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','instructor','participant') NOT NULL DEFAULT 'participant',
    organization VARCHAR(150) DEFAULT NULL,
    profile_photo VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    status ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
    membership_plan ENUM('none','monthly','annual') NOT NULL DEFAULT 'none',
    membership_expires DATE DEFAULT NULL,
    email_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CATEGORIES (IT, Entrepreneurship, Leadership, Public Admin, Business Mgmt, Career Dev)
-- ------------------------------------------------------------
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- SEMINARS / WORKSHOPS / TRAINING PROGRAMS
-- ------------------------------------------------------------
CREATE TABLE seminars (
    seminar_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    category_id INT DEFAULT NULL,
    type ENUM('seminar','workshop','corporate_training','certification') NOT NULL DEFAULT 'seminar',
    instructor_id INT NOT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    venue_type ENUM('virtual','physical','hybrid') NOT NULL DEFAULT 'virtual',
    virtual_link VARCHAR(255) DEFAULT NULL,
    physical_address VARCHAR(255) DEFAULT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    capacity INT NOT NULL DEFAULT 50,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    currency VARCHAR(10) NOT NULL DEFAULT 'LRD',
    certificate_enabled TINYINT(1) NOT NULL DEFAULT 1,
    status ENUM('draft','published','ongoing','completed','cancelled') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL,
    FOREIGN KEY (instructor_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- BOOKINGS / REGISTRATIONS
-- ------------------------------------------------------------
CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(30) NOT NULL UNIQUE,
    seminar_id INT NOT NULL,
    participant_id INT NOT NULL,
    status ENUM('pending_payment','confirmed','attended','no_show','cancelled') NOT NULL DEFAULT 'pending_payment',
    quoted_price DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Amount owed at booking time, after any membership discount',
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    booked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_seminar_participant (seminar_id, participant_id),
    FOREIGN KEY (seminar_id) REFERENCES seminars(seminar_id) ON DELETE CASCADE,
    FOREIGN KEY (participant_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- PAYMENTS (simulated gateway: MTN MoMo, Orange Money, Bank Transfer, Card)
-- ------------------------------------------------------------
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_ref VARCHAR(40) NOT NULL UNIQUE,
    booking_id INT DEFAULT NULL,
    user_id INT NOT NULL,
    purpose ENUM('seminar_booking','membership','corporate_training','sponsorship') NOT NULL DEFAULT 'seminar_booking',
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'LRD',
    method ENUM('mtn_momo','orange_money','bank_transfer','card') NOT NULL,
    payer_phone VARCHAR(30) DEFAULT NULL,
    status ENUM('pending','successful','failed','refunded') NOT NULL DEFAULT 'pending',
    simulated_note VARCHAR(255) DEFAULT 'Simulated transaction for demo purposes',
    paid_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ATTENDANCE TRACKING
-- ------------------------------------------------------------
CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL UNIQUE,
    seminar_id INT NOT NULL,
    participant_id INT NOT NULL,
    check_in_time DATETIME DEFAULT NULL,
    marked_by INT DEFAULT NULL COMMENT 'user_id of admin/instructor who marked it, NULL if self check-in',
    attendance_percentage DECIMAL(5,2) DEFAULT 0.00,
    eligible_for_certificate TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (seminar_id) REFERENCES seminars(seminar_id) ON DELETE CASCADE,
    FOREIGN KEY (participant_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CERTIFICATES
-- ------------------------------------------------------------
CREATE TABLE certificates (
    certificate_id INT AUTO_INCREMENT PRIMARY KEY,
    certificate_code VARCHAR(40) NOT NULL UNIQUE,
    seminar_id INT NOT NULL,
    participant_id INT NOT NULL,
    issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    file_path VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (seminar_id) REFERENCES seminars(seminar_id) ON DELETE CASCADE,
    FOREIGN KEY (participant_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY uniq_cert_per_seminar (seminar_id, participant_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- RESOURCE LIBRARY (materials, presentations, e-books, recordings)
-- ------------------------------------------------------------
CREATE TABLE resources (
    resource_id INT AUTO_INCREMENT PRIMARY KEY,
    seminar_id INT NOT NULL,
    uploaded_by INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    resource_type ENUM('document','presentation','ebook','recording','link') NOT NULL DEFAULT 'document',
    file_path VARCHAR(255) DEFAULT NULL,
    external_url VARCHAR(255) DEFAULT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seminar_id) REFERENCES seminars(seminar_id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- MEMBERSHIP PLANS (catalog) & SUBSCRIPTIONS (history)
-- ------------------------------------------------------------
CREATE TABLE membership_plans (
    plan_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    duration_months INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    perks TEXT DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE membership_subscriptions (
    subscription_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    payment_id INT DEFAULT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active','expired','cancelled') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES membership_plans(plan_id) ON DELETE CASCADE,
    FOREIGN KEY (payment_id) REFERENCES payments(payment_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- CORPORATE TRAINING REQUESTS (organizations -> contracts)
-- ------------------------------------------------------------
CREATE TABLE corporate_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    organization_name VARCHAR(150) NOT NULL,
    contact_person VARCHAR(150) NOT NULL,
    contact_email VARCHAR(150) NOT NULL,
    contact_phone VARCHAR(30) DEFAULT NULL,
    training_topic VARCHAR(200) NOT NULL,
    number_of_staff INT DEFAULT NULL,
    preferred_dates VARCHAR(150) DEFAULT NULL,
    message TEXT DEFAULT NULL,
    status ENUM('new','contacted','contracted','closed') NOT NULL DEFAULT 'new',
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- SPONSORSHIPS
-- ------------------------------------------------------------
CREATE TABLE sponsorships (
    sponsorship_id INT AUTO_INCREMENT PRIMARY KEY,
    seminar_id INT DEFAULT NULL,
    sponsor_name VARCHAR(150) NOT NULL,
    contact_email VARCHAR(150) DEFAULT NULL,
    amount DECIMAL(10,2) DEFAULT NULL,
    status ENUM('proposed','confirmed','paid') NOT NULL DEFAULT 'proposed',
    notes TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seminar_id) REFERENCES seminars(seminar_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ACTIVITY LOG (system-wide audit trail)
-- ------------------------------------------------------------
CREATE TABLE activity_log (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- NOTIFICATIONS (in-app + email-marketing log)
-- ------------------------------------------------------------
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

INSERT INTO categories (name, description) VALUES
('Information Technology', 'IT, software, networking, and digital skills'),
('Entrepreneurship', 'Business startup, innovation, and growth'),
('Leadership', 'Leadership and management development'),
('Public Administration', 'Governance and public sector skills'),
('Business Management', 'Operations, strategy, and management'),
('Career Development', 'CV writing, interviews, career planning, workplace ethics');

INSERT INTO membership_plans (name, duration_months, price, perks) VALUES
('Monthly', 1, 500.00, '15% off every seminar and workshop, full resource library access, monthly newsletter'),
('Annual', 12, 5000.00, 'All monthly perks plus 2 free seminars per year and priority booking on high-demand sessions');

-- Default admin account (password: Admin@123 -- CHANGE AFTER FIRST LOGIN)
INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified) VALUES
('System Administrator', 'admin@skillsphereacademy.com', '0770000000', '$2b$10$SEUQvoYc/jKYFE1vITOm.eNYwiXmQdYjCjB3DM.aXlWcsMjhADqLa', 'admin', 'active', 1);

-- Sample instructor (password: Instructor@123)
INSERT INTO users (full_name, email, phone, password_hash, role, organization, status, email_verified) VALUES
('Patricia Konneh', 'p.konneh@skillsphereacademy.com', '0775551234', '$2b$10$EljUudUrRj9C13l6ib.Fs.3oYCcC0J7hJdTMFi9/uAyjaI0Tpq10W', 'instructor', 'SkillSphere Academy', 'active', 1);

-- Sample participant (password: Participant@123)
INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified) VALUES
('Edwin Test User', 'edwin@example.com', '0776667777', '$2b$10$50nzJm1/VuXkzwkT62.5iOIO5enxhtYS1Zchxp1u5Q/al3YxZVvRG', 'participant', 'active', 1);

-- Sample seminar
INSERT INTO seminars (title, slug, description, category_id, type, instructor_id, venue_type, virtual_link, start_datetime, end_datetime, capacity, price, certificate_enabled, status) VALUES
('Introduction to Web Development', 'introduction-to-web-development', 'A hands-on workshop covering HTML, CSS, and JavaScript fundamentals for beginners.', 1, 'workshop', 2, 'virtual', 'https://meet.google.com/skillsphere-webdev', '2026-07-10 09:00:00', '2026-07-10 13:00:00', 40, 750.00, 1, 'published'),
('Entrepreneurship Bootcamp', 'entrepreneurship-bootcamp', 'Learn how to start and scale a business in Liberia with practical case studies.', 2, 'seminar', 2, 'hybrid', 'https://meet.google.com/skillsphere-biz', '2026-07-20 10:00:00', '2026-07-20 15:00:00', 60, 1000.00, 1, 'published');
