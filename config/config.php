<?php
/**
 * TICKET SAAS - Configuração Principal
 * Ambiente: aaPanel + Nginx + PHP 8.3
 * Site: ticket.helpboot.com.br
 */

return [
    'app' => [
        'name' => 'HelpBoot Ticket',
        'url' => 'https://ticket.helpboot.com.br',
        'debug' => false, // Mude para true se precisar debugar
        'timezone' => 'America/Sao_Paulo',
        'locale' => 'pt_BR',
        'version' => '1.0.0',
    ],

    'database' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'sql_ticket_helpboot_com_br',
        'user' => 'sql_ticket_helpboot_com_br',
        'pass' => '9dc0b617d93ba',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name' => 'helpboot_ticket_session',
        'lifetime' => 7200, // 2 horas
    ],

    'upload' => [
        'max_size' => 10 * 1024 * 1024, // 10MB
        'allowed_types' => ['jpg','jpeg','png','gif','pdf','doc','docx','xls','xlsx','txt','zip','rar','csv'],
        'path' => __DIR__ . '/../public/uploads/',
    ],

    'mail' => [
        'driver' => 'smtp',
        'host' => getenv('MAIL_HOST') ?: 'smtp.mailtrap.io',
        'port' => getenv('MAIL_PORT') ?: 587,
        'user' => getenv('MAIL_USER') ?: '',
        'pass' => getenv('MAIL_PASS') ?: '',
        'from_email' => getenv('MAIL_FROM') ?: 'noreply@helpboot.com.br',
        'from_name' => getenv('MAIL_NAME') ?: 'HelpBoot Ticket',
    ],

    'pagination' => [
        'per_page' => 20,
    ],
];
