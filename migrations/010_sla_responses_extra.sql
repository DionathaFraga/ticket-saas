-- Criar tabela canned_responses completa
CREATE TABLE IF NOT EXISTS `canned_responses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tenant_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `use_chat` TINYINT(1) DEFAULT 1,
    `use_tickets` TINYINT(1) DEFAULT 1,
    `dept_ids` JSON DEFAULT NULL,
    `department_id` INT UNSIGNED NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tenant (`tenant_id`),
    FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Criar tabela sla_rules completa
CREATE TABLE IF NOT EXISTS `sla_rules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tenant_id` INT UNSIGNED NOT NULL,
    `tab_type` ENUM('hours','values','init','deadline','priority') NOT NULL,
    `department_id` INT UNSIGNED DEFAULT NULL,
    `category_id` INT UNSIGNED DEFAULT NULL,
    `priority` VARCHAR(20) DEFAULT NULL,
    `ticket_types` JSON DEFAULT NULL,
    `hours` INT DEFAULT NULL,
    `minutes` INT DEFAULT NULL,
    `hourly_rate` DECIMAL(10,2) DEFAULT NULL,
    `overtime_rate` DECIMAL(10,2) DEFAULT NULL,
    `sla_shift` VARCHAR(50) DEFAULT 'default',
    `pause_mode` VARCHAR(50) DEFAULT NULL,
    `email_critical` TINYINT(1) DEFAULT 0,
    `email_urgent` TINYINT(1) DEFAULT 0,
    `email_expired` TINYINT(1) DEFAULT 0,
    `notification_emails` TEXT DEFAULT NULL,
    `apply_priority` VARCHAR(20) DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tenant (`tenant_id`),
    FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
