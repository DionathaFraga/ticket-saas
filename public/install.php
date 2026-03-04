<?php
/**
 * TICKET SAAS - Verificação de Instalação & Setup
 * 
 * Acesse: http://seu-dominio.com/install.php
 * REMOVA ESTE ARQUIVO APÓS A INSTALAÇÃO!
 */

$basePath = dirname(__DIR__);
$checks = [];
$allOk = true;

// =====================================================
// 1. VERIFICAÇÃO DE PHP
// =====================================================
$phpVersion = PHP_VERSION;
$phpOk = version_compare($phpVersion, '8.1.0', '>=');
$checks[] = ['PHP ' . $phpVersion, $phpOk, $phpOk ? 'OK' : 'Requer PHP 8.1+'];
if (!$phpOk) $allOk = false;

// Extensões obrigatórias
$extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json', 'fileinfo', 'session', 'openssl'];
foreach ($extensions as $ext) {
    $loaded = extension_loaded($ext);
    $checks[] = ["Extensão: {$ext}", $loaded, $loaded ? 'Carregada' : 'FALTANDO - instale com: sudo apt install php-' . $ext];
    if (!$loaded) $allOk = false;
}

// =====================================================
// 2. VERIFICAÇÃO DE DIRETÓRIOS
// =====================================================
$dirs = [
    'public/uploads' => 'Upload de arquivos gerais',
    'public/uploads/logos' => 'Upload de logos',
    'public/uploads/attachments' => 'Upload de anexos',
    'public/uploads/favicons' => 'Upload de favicons',
    'storage' => 'Armazenamento interno',
    'storage/logs' => 'Logs de erro',
    'storage/cache' => 'Cache do sistema',
    'storage/sessions' => 'Sessões PHP',
];

foreach ($dirs as $dir => $desc) {
    $fullPath = $basePath . '/' . $dir;
    $exists = is_dir($fullPath);
    $writable = $exists && is_writable($fullPath);

    if (!$exists) {
        // Tenta criar
        $created = @mkdir($fullPath, 0755, true);
        $exists = is_dir($fullPath);
        $writable = $exists && is_writable($fullPath);
    }

    $status = $exists && $writable;
    $msg = $status ? 'OK - Gravável' : ($exists ? 'SEM PERMISSÃO - Execute: chmod -R 755 ' . $dir : 'NÃO EXISTE - Execute: mkdir -p ' . $dir);
    $checks[] = ["Dir: {$dir} ({$desc})", $status, $msg];
    if (!$status) $allOk = false;
}

// =====================================================
// 3. VERIFICAÇÃO DE BANCO DE DADOS
// =====================================================
$dbOk = false;
$dbMsg = 'Não testado';
$tablesOk = false;

try {
    $config = require $basePath . '/config/config.php';
    $db = $config['database'];
    $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset={$db['charset']}";
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $dbOk = true;
    $dbMsg = "Conectado em {$db['host']}:{$db['port']} / {$db['name']}";

    // Verifica se as tabelas existem
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $requiredTables = ['plans','tenants','licenses','users','tickets','departments','clients','organizations'];
    $missing = array_diff($requiredTables, $tables);

    if (empty($missing)) {
        $tablesOk = true;
        $checks[] = ['Tabelas do banco', true, count($tables) . ' tabelas encontradas'];
    } else {
        $checks[] = ['Tabelas do banco', false, 'FALTANDO: ' . implode(', ', $missing) . ' - Execute: mysql -u root -p ' . $db['name'] . ' < migrations/001_schema.sql'];
        $allOk = false;
    }

    // Verifica se tem dados iniciais
    $stmt = $pdo->query("SELECT COUNT(*) FROM plans");
    $planCount = $stmt->fetchColumn();
    $checks[] = ['Dados iniciais (plans)', $planCount > 0, $planCount > 0 ? "{$planCount} planos encontrados" : 'VAZIO - Execute o schema SQL'];
    if ($planCount == 0) $allOk = false;

    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();
    $checks[] = ['Usuário admin', $userCount > 0, $userCount > 0 ? "{$userCount} usuários" : 'NENHUM USUÁRIO - Execute o schema SQL'];
    if ($userCount == 0) $allOk = false;

} catch (PDOException $e) {
    $dbMsg = 'ERRO: ' . $e->getMessage();
    $allOk = false;
}
$checks[] = ['Conexão MySQL', $dbOk, $dbMsg];

// =====================================================
// 4. VERIFICAÇÃO DE CONFIGURAÇÃO
// =====================================================
$configFile = $basePath . '/config/config.php';
$checks[] = ['Arquivo config.php', file_exists($configFile), file_exists($configFile) ? 'Encontrado' : 'FALTANDO'];

$htaccess = $basePath . '/public/.htaccess';
$checks[] = ['Arquivo .htaccess', file_exists($htaccess), file_exists($htaccess) ? 'Encontrado' : 'FALTANDO - Copie do projeto'];

// mod_rewrite
if (function_exists('apache_get_modules')) {
    $rewrite = in_array('mod_rewrite', apache_get_modules());
    $checks[] = ['Apache mod_rewrite', $rewrite, $rewrite ? 'Ativo' : 'DESATIVADO - Execute: a2enmod rewrite && systemctl restart apache2'];
    if (!$rewrite) $allOk = false;
} else {
    // Provavelmente Nginx (aaPanel)
    $isNginx = (strpos($_SERVER['SERVER_SOFTWARE'] ?? '', 'nginx') !== false) || file_exists('/www/server/nginx/');
    if ($isNginx) {
        $checks[] = ['Servidor Web', true, 'Nginx detectado (aaPanel). Configure URL Rewrite no painel.'];
    } else {
        $checks[] = ['Servidor Web', true, 'PHP-FPM / Outro - Verifique rewrite rules'];
    }
}

// aaPanel detection
$isAaPanel = is_dir('/www/server/') || is_dir('/www/wwwroot/');
if ($isAaPanel) {
    $checks[] = ['aaPanel', true, 'aaPanel detectado. Certifique-se que Running Directory está em /public'];
    // Verifica se o site está configurado com /public como root
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $endsWithPublic = str_ends_with(rtrim($docRoot, '/'), '/public');
    $checks[] = ['Document Root', $endsWithPublic, $endsWithPublic
        ? 'OK - Apontando para /public (' . $docRoot . ')'
        : 'ATENÇÃO - Document Root deve apontar para /public. Atual: ' . $docRoot . '. No aaPanel: Site > Settings > Site Directory > Running Directory = /public'
    ];
    if (!$endsWithPublic) $allOk = false;
}

// PHP configs
$uploadMax = ini_get('upload_max_filesize');
$postMax = ini_get('post_max_size');
$checks[] = ['PHP upload_max_filesize', true, $uploadMax . ' (recomendado: 10M+)'];
$checks[] = ['PHP post_max_size', true, $postMax . ' (recomendado: 12M+)'];

// Espaço em disco
$freeSpace = @disk_free_space($basePath);
$freeGB = $freeSpace ? round($freeSpace / 1073741824, 2) : 0;
$diskOk = $freeGB > 1;
$checks[] = ['Espaço em disco', $diskOk, $freeGB . ' GB livres' . ($diskOk ? '' : ' - POUCO ESPAÇO!')];
if (!$diskOk) $allOk = false;

// =====================================================
// EXIBIÇÃO
// =====================================================
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TicketSaaS - Verificação de Instalação</title>
<style>
body{font-family:'Inter',sans-serif;margin:0;padding:20px;background:#f5f5f5;}
.container{max-width:900px;margin:0 auto;}
h1{color:#DC3545;text-align:center;}
.status{display:inline-block;width:24px;height:24px;border-radius:50%;text-align:center;line-height:24px;color:white;font-size:12px;font-weight:700;}
.ok{background:#10B981;} .fail{background:#EF4444;}
table{width:100%;border-collapse:collapse;background:white;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.05);margin:20px 0;}
th{background:#DC3545;color:white;text-align:left;padding:12px 16px;font-size:13px;}
td{padding:10px 16px;border-bottom:1px solid #f0f0f0;font-size:13px;}
tr:hover{background:#fafafa;}
.result-box{text-align:center;padding:30px;background:white;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin:20px 0;}
.result-box h2{margin:0 0 10px;}
.result-ok{color:#10B981;} .result-fail{color:#EF4444;}
.btn{display:inline-block;padding:12px 30px;background:#DC3545;color:white;text-decoration:none;border-radius:8px;font-weight:600;margin-top:15px;}
code{background:#f5f5f5;padding:2px 8px;border-radius:4px;font-size:12px;}
.warn{color:#F59E0B;font-weight:600;}
</style>
</head>
<body>
<div class="container">
<h1>🔧 TicketSaaS - Verificação de Instalação</h1>

<div class="result-box">
    <?php if ($allOk): ?>
    <h2 class="result-ok">✅ Tudo certo! Sistema pronto para uso.</h2>
    <p>Todos os requisitos foram atendidos.</p>
    <a href="/" class="btn">Acessar o Sistema</a>
    <p style="margin-top:20px;color:#EF4444;font-weight:600;">⚠️ REMOVA este arquivo (install.php) do servidor por segurança!</p>
    <?php else: ?>
    <h2 class="result-fail">❌ Há problemas que precisam ser corrigidos</h2>
    <p>Corrija os itens marcados em vermelho abaixo.</p>
    <?php endif; ?>
</div>

<table>
<thead><tr><th>Status</th><th>Verificação</th><th>Detalhes</th></tr></thead>
<tbody>
<?php foreach ($checks as [$label, $ok, $detail]): ?>
<tr>
    <td><span class="status <?= $ok ? 'ok' : 'fail' ?>"><?= $ok ? '✓' : '✗' ?></span></td>
    <td><strong><?= htmlspecialchars($label) ?></strong></td>
    <td><?= htmlspecialchars($detail) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<div class="result-box" style="text-align:left;">
<h3>📋 Comandos Rápidos de Correção</h3>
<p>Execute no terminal SSH do servidor:</p>
<pre style="background:#1e1e1e;color:#ccc;padding:15px;border-radius:8px;overflow-x:auto;font-size:12px;">
# =============================================
# INSTALAÇÃO PARA aaPanel + Nginx + PHP 8.3
# =============================================

# 1. Importar banco de dados
mysql -u sql_ticket_helpboot_com_br -p'9dc0b617d93ba' sql_ticket_helpboot_com_br < /www/wwwroot/ticket.helpboot.com.br/migrations/001_schema.sql

# 2. Criar diretórios e dar permissão
cd /www/wwwroot/ticket.helpboot.com.br
mkdir -p storage/logs storage/cache storage/sessions
mkdir -p public/uploads/logos public/uploads/attachments public/uploads/favicons
chown -R www:www storage/ public/uploads/
chmod -R 755 storage/ public/uploads/
chmod 640 config/config.php
chown www:www config/config.php

# 3. No aaPanel:
#    Website > ticket.helpboot.com.br > Settings:
#    - Site Directory > Running directory = /public
#    - URL Rewrite: colar regras do Nginx (ver INSTALL_AAPANEL.md)

# 4. Login: admin@hub.com / password

# 5. APÓS TUDO OK, remova este arquivo:
# rm /www/wwwroot/ticket.helpboot.com.br/public/install.php
</pre>
</div>

</div>
</body>
</html>
