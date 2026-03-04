-- =====================================================
-- MIGRAÇÃO 004: Subdomínio de Parceiro e Limite de Licenças
-- Execute: mysql -u sql_ticket_helpboot_com_br -p sql_ticket_helpboot_com_br < migrations/004_partner_subdomain.sql
-- =====================================================

SET @dbname = DATABASE();

-- max_licenses: quantas licenças o parceiro pode gerar
SELECT COUNT(*) INTO @exists FROM information_schema.columns WHERE table_schema=@dbname AND table_name='tenants' AND column_name='max_licenses';
SET @query = IF(@exists=0, 'ALTER TABLE `tenants` ADD COLUMN `max_licenses` INT UNSIGNED DEFAULT 0 AFTER `plan_id`', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- used_licenses: quantas licenças já foram usadas (cache para performance)
SELECT COUNT(*) INTO @exists FROM information_schema.columns WHERE table_schema=@dbname AND table_name='tenants' AND column_name='used_licenses';
SET @query = IF(@exists=0, 'ALTER TABLE `tenants` ADD COLUMN `used_licenses` INT UNSIGNED DEFAULT 0 AFTER `max_licenses`', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Garantir que domain existe (já deve existir da migration 001)
SELECT COUNT(*) INTO @exists FROM information_schema.columns WHERE table_schema=@dbname AND table_name='tenants' AND column_name='domain';
SET @query = IF(@exists=0, 'ALTER TABLE `tenants` ADD COLUMN `domain` VARCHAR(255) DEFAULT NULL AFTER `slug`', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Índice no domain para lookup rápido por subdomínio
SELECT COUNT(*) INTO @exists FROM information_schema.statistics WHERE table_schema=@dbname AND table_name='tenants' AND index_name='idx_tenant_domain';
SET @query = IF(@exists=0, 'ALTER TABLE `tenants` ADD INDEX `idx_tenant_domain` (`domain`)', 'SELECT 1');
PREPARE stmt FROM @query; EXECUTE stmt; DEALLOCATE PREPARE stmt;
