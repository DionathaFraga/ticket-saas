-- Novos campos para users (espelhando sistema de referência)
ALTER TABLE `users` ADD COLUMN `is_admin` TINYINT(1) DEFAULT 0 AFTER `is_active`;
ALTER TABLE `users` ADD COLUMN `financial_access` TINYINT(1) DEFAULT 0 AFTER `is_admin`;
ALTER TABLE `users` ADD COLUMN `is_trainee` TINYINT(1) DEFAULT 0 AFTER `financial_access`;
ALTER TABLE `users` ADD COLUMN `chat_nickname` VARCHAR(100) DEFAULT NULL AFTER `is_trainee`;
ALTER TABLE `users` ADD COLUMN `chat_status` ENUM('online','offline','away') DEFAULT 'online' AFTER `chat_nickname`;
ALTER TABLE `users` ADD COLUMN `email_signature` TEXT DEFAULT NULL AFTER `chat_status`;
ALTER TABLE `users` ADD COLUMN `permission_group_id` INT UNSIGNED DEFAULT NULL AFTER `email_signature`;
ALTER TABLE `users` ADD COLUMN `language` VARCHAR(10) DEFAULT NULL AFTER `permission_group_id`;
ALTER TABLE `users` ADD COLUMN `send_validation_email` TINYINT(1) DEFAULT 1 AFTER `language`;
ALTER TABLE `users` ADD COLUMN `allow_set_password` TINYINT(1) DEFAULT 1 AFTER `send_validation_email`;

-- Tabela de grupos de permissões
CREATE TABLE IF NOT EXISTS `permission_groups` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tenant_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `permissions` JSON DEFAULT NULL,
    `is_default` TINYINT(1) DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
