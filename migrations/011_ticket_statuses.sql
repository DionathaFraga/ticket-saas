CREATE TABLE IF NOT EXISTS `ticket_statuses` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tenant_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `color` VARCHAR(20) DEFAULT '#055ff0',
    `is_active` TINYINT(1) DEFAULT 1,
    `allow_client_close` TINYINT(1) DEFAULT 0,
    `ignore_inactivity_close` TINYINT(1) DEFAULT 0,
    `pause_deadline` TINYINT(1) DEFAULT 0,
    `email_instructions` TEXT DEFAULT NULL,
    `dept_ids` JSON DEFAULT NULL,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tenant (`tenant_id`),
    FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Adicionar coluna custom_status_id na tabela tickets (ignorar erro se não existir)
ALTER TABLE `tickets` ADD COLUMN `custom_status_id` INT UNSIGNED DEFAULT NULL AFTER `status`;
