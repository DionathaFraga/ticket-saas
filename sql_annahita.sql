-- =====================================================
-- SQL: Inserir Cliente ANNAHITA BIQUINIS + Chamado
-- Chamado: #7718 - TROCA DE SISTEMA DO VELO PARA ERP HUB SERVER (LOJA)
-- Data: 27/02/2026
-- =====================================================

-- =============================================
-- 1. CRIAR/VERIFICAR ORGANIZAÇÃO: ERP HUB SERVER
-- =============================================
-- (Primeiro verificamos se já existe, senão criamos)
INSERT INTO `organizations` (`tenant_id`, `name`, `email`, `phone`, `cnpj`, `address`, `notes`, `is_active`)
SELECT 1, 'ERP HUB SERVER', 'contato@annahita.com.br', '51992092895', '30.680.335/0001-69',
       'RUA RINCÃO, 1264 LOJA 3 / 1270 LOJA 4 PETRÓPOLIS NOVO HAMBURGO 93346-340',
       'Organização para sistema ERP HUB SERVER', 1
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `organizations` WHERE `tenant_id` = 1 AND `cnpj` = '30.680.335/0001-69'
);

-- Pegar o ID da organização (usar em variável)
SET @org_id = (SELECT `id` FROM `organizations` WHERE `tenant_id` = 1 AND `cnpj` = '30.680.335/0001-69' LIMIT 1);

-- =============================================
-- 2. CRIAR CLIENTE: ANNAHITA BIQUINIS
-- =============================================
INSERT INTO `clients` (
    `tenant_id`,
    `organization_id`,
    `name`,
    `email`,
    `phone`,
    `cnpj`,
    `fantasy_name`,
    `address`,
    `identificador_interno`,
    `inscricao_estadual`,
    `nome_contato`,
    `vendedor`,
    `filial`,
    `fone2`,
    `fone3`,
    `fone4`,
    `observacoes`,
    `nome_gerente`,
    `is_active`,
    `is_validated`
) SELECT
    1,
    @org_id,
    'RODRIGUES VARELLA IND E COM DE CONFECÇÕES LTDA',
    'contato@annahita.com.br',
    '51992092895',
    '30.680.335/0001-69',
    'ANNAHITA BIQUINIS',
    'RUA RINCÃO, 1264 LOJA 3 / 1270 LOJA 4 PETRÓPOLIS NOVO HAMBURGO 93346-340',
    NULL,
    '086/0516709',
    'CLAUDIA',
    'CLEVERSON',
    'CLEVERSON',
    '51 996092895 CLAUDIA',
    '51 993525829 JANETE',
    '-',
    'Endereço admin: https://moderniza.me/annahita/wp-admin\nEndereço do site: https://moderniza.me/annahita/\nUsuário administrador: nnahita\nUsuário-email administrado: contato@annahita.com.br\nSenha: kerhQP^bDPIU4vzV8@vw$Q$B',
    'HUB VERSÃO COMPLETA (1 ADM + 2 PDV/FATUR HUB TEF HUB HOSPEDAGEM WEB HUB E-COMMERCE',
    1,
    0
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `clients` WHERE `tenant_id` = 1 AND `cnpj` = '30.680.335/0001-69'
);

-- Pegar o ID do cliente
SET @client_id = (SELECT `id` FROM `clients` WHERE `tenant_id` = 1 AND `cnpj` = '30.680.335/0001-69' LIMIT 1);

-- =============================================
-- 3. ASSOCIAR MÓDULOS CONTRATADOS
-- =============================================
-- Criar módulos se não existirem
INSERT IGNORE INTO `software_modules` (`tenant_id`, `name`, `is_active`, `sort_order`) VALUES
(1, 'HUB VERSÃO COMPLETA', 1, 1),
(1, 'HUB TEF', 1, 2),
(1, 'HUB HOSPEDAGEM WEB', 1, 3),
(1, 'HUB E-COMMERCE', 1, 4);

-- Associar módulos ao cliente
INSERT IGNORE INTO `client_modules` (`client_id`, `module_id`)
SELECT @client_id, `id` FROM `software_modules`
WHERE `tenant_id` = 1 AND `name` IN ('HUB VERSÃO COMPLETA', 'HUB TEF', 'HUB HOSPEDAGEM WEB', 'HUB E-COMMERCE');

-- =============================================
-- 4. PEGAR ID DO DEPARTAMENTO IMPLANTAÇÃO
-- =============================================
SET @dept_implantacao = (SELECT `id` FROM `departments` WHERE `tenant_id` = 1 AND `name` = 'Implantação' LIMIT 1);

-- Pegar ID do atendente Rogerio Lippert (se existir)
SET @rogerio_id = (SELECT `id` FROM `users` WHERE `tenant_id` = 1 AND `name` LIKE '%Rogerio%Lippert%' LIMIT 1);

-- =============================================
-- 5. CRIAR CHAMADO: ABERTO COM INICIALIZAÇÃO VENCIDA
-- =============================================
-- O filtro "init_overdue" requer:
--   scheduled_at IS NOT NULL AND scheduled_at < NOW()
--   AND status NOT IN ('closed','cancelled','resolved')

INSERT INTO `tickets` (
    `tenant_id`,
    `ticket_number`,
    `subject`,
    `description`,
    `department_id`,
    `client_id`,
    `organization_id`,
    `assigned_to`,
    `created_by`,
    `status`,
    `priority`,
    `source`,
    `deadline`,
    `scheduled_at`,
    `created_at`
) VALUES (
    1,
    '7718',
    'TROCA DE SISTEMA - DO VELO PARA O ERP HUB SERVER (LOJA)',
    'MUDAR O SISTEMA VELO PARA O SISTEMA E MÓDULOS ABAIXO:\n\nERP HUB SERVER (LOJA MODERNIZA)\n2 USUÁRIOS ERP SERVER NUVEM (NUBIWAY)\n2 PDV OFF-LINE\n1 TEF PRIMÁRIO ERP HUB\n1 TEF ADICIONAL\n1 INTEGRAÇÃO COM TERCEIROS - BAGI\n\nOBSERVAÇÕES PARA INSTALAÇÃO:\n- Sistema: Nibiway\n- Nome sistema atual: Velo\n- Importar clientes e fornecedores: Sim\n- Manter mesmo código de clientes e fornecedores: Sim\n- Importar produtos: Sim\n- Manter mesmo código do produto: Sim\n- Importar a quantidade de estoque: Ver com Claudia\n- Cliente imprime etiquetas: Sim\n- Tipo de etiqueta: Adesiva\n- Marca impressora de etiquetas: Elgin L42 Pro\n- Enquadramento: Geral\n- Certificado digital: A1\n- Sistema: ERP HUB SERVER\n- Quantos PDVs: 2\n- Treinamento: Ver com Kelvin\n- Pessoa responsável: Claudia\n- TEF Contratado: Sim, já está instalado.\n\nCLIENTE JÁ TEM TEF DA MODERNIZA INSTALADO NO VELO, PARA TROCAR PARA O SISTEMA ERP HUB SERVER (LOJA) PEGAR OS DADOS NO PORTAL DOS TICKETS MODERNIZA.',
    @dept_implantacao,
    @client_id,
    @org_id,
    @rogerio_id,
    @rogerio_id,
    'open',
    'normal',
    'web',
    NULL,
    '2026-02-13 15:52:00',  -- scheduled_at no passado = inicialização vencida
    '2026-02-13 15:52:00'
);

SET @ticket_id = LAST_INSERT_ID();

-- =============================================
-- 6. INSERIR RESPOSTAS/INTERAÇÕES DO CHAMADO
-- =============================================

-- Resposta 1: Marina (13/02/2026 15:52) - Abertura
-- Já está na description do ticket

-- Resposta 2: Cleverson Moreira (19/02/2026 09:34) - IMPLANTAÇÃO INICIADO
SET @cleverson_id = (SELECT `id` FROM `users` WHERE `tenant_id` = 1 AND `name` LIKE '%Cleverson%' LIMIT 1);
INSERT INTO `ticket_replies` (`ticket_id`, `user_id`, `message`, `is_internal`, `is_system`, `created_at`) VALUES
(@ticket_id, @cleverson_id, 'IMPLANTAÇÃO - INICIADO', 0, 0, '2026-02-19 09:34:00');

-- Resposta 3: Kelvin (19/02/2026 11:07) - Migração feita
SET @kelvin_id = (SELECT `id` FROM `users` WHERE `tenant_id` = 1 AND `name` LIKE '%Kelvin%' LIMIT 1);
INSERT INTO `ticket_replies` (`ticket_id`, `user_id`, `message`, `is_internal`, `is_system`, `created_at`) VALUES
(@ticket_id, @kelvin_id, 'Feita a migração dos produtos e clientes, faltando somente ajustar as categorias nos produtos.\nCliente comentou que seria melhor iniciar sem estoque, pediu um acesso para ir fazendo ajustes necessários.\nCom relação as imagens dos produtos, foi importado somente as imagens que estavam dentro de pastas com o ID do produto, demais imagens não foram importadas por não terem vínculo.', 0, 0, '2026-02-19 11:07:00');

-- Resposta 4: Rogerio Lippert (23/02/2026 13:34) - Falta Bagy
INSERT INTO `ticket_replies` (`ticket_id`, `user_id`, `message`, `is_internal`, `is_system`, `created_at`) VALUES
(@ticket_id, @rogerio_id, 'Falta bagy realizar a implementação do site', 0, 0, '2026-02-23 13:34:00');

-- Resposta 5: Rogerio Lippert (26/02/2026 13:47) - Ajustes categorias
INSERT INTO `ticket_replies` (`ticket_id`, `user_id`, `message`, `is_internal`, `is_system`, `created_at`) VALUES
(@ticket_id, @rogerio_id, 'Ajustado as categorias, NCM e Preço Venda para a metade do preço assim como a Claudia havia mencionado ao telefone. Também foi revisado a questão das imagens. Ela estão presente porem o parâmetro exibir_imagens_produto não esta ativo.', 0, 0, '2026-02-26 13:47:00');

-- Resposta 6: Rogerio Lippert (26/02/2026 17:49) - Ver Bagy
INSERT INTO `ticket_replies` (`ticket_id`, `user_id`, `message`, `is_internal`, `is_system`, `created_at`) VALUES
(@ticket_id, @rogerio_id, 'Ver com A bagy informações e liberação do Site', 0, 0, '2026-02-26 17:49:00');


-- =============================================
-- VERIFICAÇÃO: Confirmar que o chamado aparece
-- no filtro "Abertos com Inicialização Vencida"
-- =============================================
-- Este é o filtro usado pelo sistema:
-- SELECT * FROM tickets t
-- WHERE t.tenant_id = 1
--   AND t.scheduled_at IS NOT NULL
--   AND t.scheduled_at < NOW()
--   AND t.status NOT IN ('closed','cancelled','resolved');
