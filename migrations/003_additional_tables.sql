-- Migration 003: Additional Tables
-- Run this after the initial schema

SET FOREIGN_KEY_CHECKS = 0;

-- Avisos (Mural de Avisos)
CREATE TABLE IF NOT EXISTS avisos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    summary VARCHAR(500) NOT NULL,
    message TEXT,
    recipients VARCHAR(50) DEFAULT 'all',
    is_active TINYINT(1) DEFAULT 1,
    display_until DATE NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tenant (tenant_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SLA por Cliente
CREATE TABLE IF NOT EXISTS client_sla (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id INT UNSIGNED NOT NULL,
    tenant_id INT UNSIGNED NOT NULL,
    monthly_quota INT DEFAULT 0,
    block_tickets TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    monthly_hours INT DEFAULT 0,
    extra_hour_rate DECIMAL(10,2) DEFAULT 0.00,
    monthly_value DECIMAL(10,2) DEFAULT 0.00,
    init_hours INT DEFAULT 0,
    deadline_hours INT DEFAULT 0,
    default_priority VARCHAR(20) DEFAULT 'normal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE INDEX idx_client (client_id),
    INDEX idx_tenant (tenant_id),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Respostas Padroes (Canned Responses)
CREATE TABLE IF NOT EXISTS canned_responses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    department_id INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tenant (tenant_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Campos Personalizados (Custom Fields)
CREATE TABLE IF NOT EXISTS custom_fields (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    field_type VARCHAR(50) DEFAULT 'text',
    options TEXT NULL COMMENT 'JSON array for select/radio options',
    is_required TINYINT(1) DEFAULT 0,
    applies_to VARCHAR(50) DEFAULT 'ticket' COMMENT 'ticket, client, organization',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tenant (tenant_id),
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
