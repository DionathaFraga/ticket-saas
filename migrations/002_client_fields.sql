-- =====================================================
-- MIGRAÇÃO 002: Campos extras de Cliente, Gerentes, Módulos
-- Execute: mysql -u sql_ticket_helpboot_com_br -p sql_ticket_helpboot_com_br < migrations/002_client_fields.sql
-- =====================================================

-- Campos de perfil do usuario (safe: ignore if already exists)
SET @dbname = DATABASE();

-- avatar_url
SELECT COUNT(*) INTO @exists FROM information_schema.columns WHERE table_schema=@dbname AND table_name='users' AND column_name='avatar_url';
SET @query = IF(@exists=0, 'ALTER TABLE `users` ADD COLUMN `avatar_url` VARCHAR(255) DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- custom_fields
SELECT COUNT(*) INTO @exists FROM information_schema.columns WHERE table_schema=@dbname AND table_name='users' AND column_name='custom_fields';
SET @query = IF(@exists=0, 'ALTER TABLE `users` ADD COLUMN `custom_fields` JSON DEFAULT NULL', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Novos campos na tabela clients (safe: ignore if already exists)
SELECT COUNT(*) INTO @exists FROM information_schema.columns WHERE table_schema=@dbname AND table_name='clients' AND column_name='identificador_interno';
SET @query = IF(@exists=0, 'ALTER TABLE `clients` ADD COLUMN `identificador_interno` VARCHAR(100) DEFAULT NULL AFTER `address`, ADD COLUMN `inscricao_estadual` VARCHAR(50) DEFAULT NULL AFTER `identificador_interno`, ADD COLUMN `nome_contato` VARCHAR(200) DEFAULT NULL AFTER `inscricao_estadual`, ADD COLUMN `vendedor` VARCHAR(200) DEFAULT NULL AFTER `nome_contato`, ADD COLUMN `filial` VARCHAR(100) DEFAULT NULL AFTER `vendedor`, ADD COLUMN `fone2` VARCHAR(30) DEFAULT NULL AFTER `filial`, ADD COLUMN `fone3` VARCHAR(30) DEFAULT NULL AFTER `fone2`, ADD COLUMN `fone4` VARCHAR(30) DEFAULT NULL AFTER `fone3`, ADD COLUMN `observacoes` TEXT DEFAULT NULL AFTER `fone4`, ADD COLUMN `nome_gerente` VARCHAR(200) DEFAULT NULL AFTER `observacoes`, ADD COLUMN `is_validated` TINYINT(1) DEFAULT 0 AFTER `nome_gerente`', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Tabela de módulos/softwares contratados
CREATE TABLE IF NOT EXISTS `software_modules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tenant_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(200) NOT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `sort_order` INT DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`tenant_id`) REFERENCES `tenants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela pivot: cliente <-> módulos contratados
CREATE TABLE IF NOT EXISTS `client_modules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `client_id` INT UNSIGNED NOT NULL,
    `module_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`module_id`) REFERENCES `software_modules`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_client_module` (`client_id`, `module_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabela de gerentes de organização
CREATE TABLE IF NOT EXISTS `organization_managers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `organization_id` INT UNSIGNED NOT NULL,
    `client_id` INT UNSIGNED NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`organization_id`) REFERENCES `organizations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`client_id`) REFERENCES `clients`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_org_manager` (`organization_id`, `client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
