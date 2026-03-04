-- Migration 005: SLA Rules & Client Departments
-- Run in phpMyAdmin

CREATE TABLE IF NOT EXISTS client_sla_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    tenant_id INT NOT NULL,
    rule_type VARCHAR(20) NOT NULL DEFAULT 'contrato',
    department_id INT NULL,
    category_id INT NULL,
    priority VARCHAR(20) NULL,
    hours INT NOT NULL DEFAULT 0,
    minutes INT NOT NULL DEFAULT 0,
    hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    overtime_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    sla_shift VARCHAR(20) NOT NULL DEFAULT 'default',
    pause_type VARCHAR(20) NOT NULL DEFAULT 'none',
    email_critical TINYINT(1) NOT NULL DEFAULT 0,
    email_urgent TINYINT(1) NOT NULL DEFAULT 0,
    email_expired TINYINT(1) NOT NULL DEFAULT 0,
    notification_emails TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_client_type (client_id, rule_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS client_departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    department_id INT NOT NULL,
    UNIQUE KEY uk_client_dept (client_id, department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Also ensure client_sla table exists
CREATE TABLE IF NOT EXISTS client_sla (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL UNIQUE,
    tenant_id INT NOT NULL,
    monthly_quota INT NOT NULL DEFAULT 0,
    block_tickets TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Add is_escalated to tickets (ignore if exists)
ALTER TABLE `tickets` ADD COLUMN `is_escalated` TINYINT(1) DEFAULT 0 AFTER `is_internal`;
