-- ============================================================================
-- HomeCare - Home Maintenance Management Platform
-- Database Schema (MySQL 8 / MariaDB, InnoDB, UTF-8)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS homecare
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE homecare;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS maintenance_plans;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS intervention_reports;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS requests;
DROP TABLE IF EXISTS technician_services;
DROP TABLE IF EXISTS technicians;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS properties;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users (Customers, Technicians, Administrators)
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    role ENUM('customer', 'technician', 'admin') NOT NULL DEFAULT 'customer',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_active (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Properties (Owned or managed by customers)
-- ----------------------------------------------------------------------------
CREATE TABLE properties (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    label VARCHAR(100) NOT NULL,
    property_type ENUM('apartment', 'house', 'villa', 'office', 'other') NOT NULL DEFAULT 'apartment',
    address VARCHAR(255) NOT NULL,
    city VARCHAR(80) NOT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_properties_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    INDEX idx_properties_user (user_id),
    INDEX idx_properties_city (city)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Service Categories
-- ----------------------------------------------------------------------------
CREATE TABLE service_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    slug VARCHAR(80) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    icon_name VARCHAR(50) NOT NULL DEFAULT 'wrench',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Services Catalog
-- ----------------------------------------------------------------------------
CREATE TABLE services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    base_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    estimated_duration_min INT UNSIGNED NOT NULL DEFAULT 60,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_services_category
        FOREIGN KEY (category_id) REFERENCES service_categories(id)
        ON DELETE RESTRICT,
    INDEX idx_services_category_avail (category_id, is_available)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Technicians (Extended profile linked 1-to-1 to a user with role=technician)
-- ----------------------------------------------------------------------------
CREATE TABLE technicians (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    specialty VARCHAR(120) NOT NULL,
    bio TEXT NULL,
    primary_city VARCHAR(80) NOT NULL,
    service_cities VARCHAR(255) NOT NULL,
    availability_status ENUM('available', 'busy', 'unavailable') NOT NULL DEFAULT 'available',
    available_days VARCHAR(60) NOT NULL DEFAULT 'Mon,Tue,Wed,Thu,Fri,Sat',
    available_periods ENUM('morning', 'afternoon', 'both') NOT NULL DEFAULT 'both',
    max_daily_jobs TINYINT UNSIGNED NOT NULL DEFAULT 4,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_technicians_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    INDEX idx_technicians_city_status (primary_city, availability_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Technician Services (Many-to-many skill mapping for Matching Engine)
-- ----------------------------------------------------------------------------
CREATE TABLE technician_services (
    technician_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    skill_level ENUM('primary', 'secondary') NOT NULL DEFAULT 'primary',
    PRIMARY KEY (technician_id, service_id),
    CONSTRAINT fk_tech_services_technician
        FOREIGN KEY (technician_id) REFERENCES technicians(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_tech_services_service
        FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Maintenance Requests
-- ----------------------------------------------------------------------------
CREATE TABLE requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_code VARCHAR(24) NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    property_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    assigned_technician_id INT UNSIGNED NULL,
    description TEXT NOT NULL,
    additional_notes TEXT NULL,
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    preferred_date DATE NOT NULL,
    preferred_period ENUM('morning', 'afternoon') NOT NULL DEFAULT 'morning',
    status ENUM(
        'pending',
        'under_review',
        'assigned',
        'confirmed',
        'in_progress',
        'completed',
        'rejected',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',
    estimated_cost DECIMAL(10, 2) NULL,
    final_cost DECIMAL(10, 2) NULL,
    admin_notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_requests_customer
        FOREIGN KEY (customer_id) REFERENCES users(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_requests_property
        FOREIGN KEY (property_id) REFERENCES properties(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_requests_service
        FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_requests_technician
        FOREIGN KEY (assigned_technician_id) REFERENCES technicians(id)
        ON DELETE SET NULL,
    INDEX idx_requests_customer_status (customer_id, status),
    INDEX idx_requests_tech_status (assigned_technician_id, status),
    INDEX idx_requests_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Appointments (Scheduled slots with conflict-detection indexing)
-- ----------------------------------------------------------------------------
CREATE TABLE appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    technician_id INT UNSIGNED NOT NULL,
    scheduled_date DATE NOT NULL,
    time_period ENUM('morning', 'afternoon') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('proposed', 'confirmed', 'reschedule_requested', 'completed', 'cancelled') NOT NULL DEFAULT 'proposed',
    customer_confirmed TINYINT(1) NOT NULL DEFAULT 0,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_appointments_request
        FOREIGN KEY (request_id) REFERENCES requests(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_appointments_technician
        FOREIGN KEY (technician_id) REFERENCES technicians(id)
        ON DELETE RESTRICT,
    INDEX idx_appointments_conflict (technician_id, scheduled_date, status),
    INDEX idx_appointments_date (scheduled_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Intervention Reports (Submitted by technician after completion)
-- ----------------------------------------------------------------------------
CREATE TABLE intervention_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL UNIQUE,
    technician_id INT UNSIGNED NOT NULL,
    work_performed TEXT NOT NULL,
    materials_used TEXT NULL,
    final_cost DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    completion_date DATE NOT NULL,
    observations TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_request
        FOREIGN KEY (request_id) REFERENCES requests(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reports_technician
        FOREIGN KEY (technician_id) REFERENCES technicians(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Customer Reviews (1 per completed request)
-- ----------------------------------------------------------------------------
CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL,
    technician_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_request
        FOREIGN KEY (request_id) REFERENCES requests(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reviews_customer
        FOREIGN KEY (customer_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_reviews_technician
        FOREIGN KEY (technician_id) REFERENCES technicians(id)
        ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Preventive Maintenance Plans (Optional mechanism)
-- ----------------------------------------------------------------------------
CREATE TABLE maintenance_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    property_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    interval_months INT UNSIGNED NOT NULL DEFAULT 6,
    last_done_date DATE NOT NULL,
    next_due_date DATE NOT NULL,
    status ENUM('active', 'paused', 'completed') NOT NULL DEFAULT 'active',
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_plans_customer
        FOREIGN KEY (customer_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_plans_property
        FOREIGN KEY (property_id) REFERENCES properties(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_plans_service
        FOREIGN KEY (service_id) REFERENCES services(id)
        ON DELETE RESTRICT,
    INDEX idx_plans_customer_due (customer_id, next_due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
