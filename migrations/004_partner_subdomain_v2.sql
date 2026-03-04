-- =====================================================
-- MIGRAÇÃO 004: Subdomínio de Parceiro e Limite de Licenças
-- Versão compatível com phpMyAdmin
-- Execute cada bloco separadamente se der erro
-- =====================================================

-- 1. Adicionar max_licenses (ignorar erro se já existir)
ALTER TABLE `tenants` ADD COLUMN `max_licenses` INT UNSIGNED DEFAULT 0 AFTER `plan_id`;

-- 2. Adicionar used_licenses (ignorar erro se já existir)
ALTER TABLE `tenants` ADD COLUMN `used_licenses` INT UNSIGNED DEFAULT 0 AFTER `max_licenses`;

-- 3. Adicionar domain se não existir (ignorar erro se já existir)
-- ALTER TABLE `tenants` ADD COLUMN `domain` VARCHAR(255) DEFAULT NULL AFTER `slug`;

-- 4. Índice no domain (ignorar erro se já existir)
ALTER TABLE `tenants` ADD INDEX `idx_tenant_domain` (`domain`);
