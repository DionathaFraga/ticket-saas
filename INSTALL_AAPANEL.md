# ================================================
# GUIA DE INSTALAÇÃO - aaPanel + Nginx + PHP 8.3
# Site: ticket.helpboot.com.br
# ================================================

## PASSO 1: Upload dos Arquivos

No aaPanel, vá em Files > /www/wwwroot/ticket.helpboot.com.br/
- Delete o index.html padrão que o aaPanel criou
- Faça upload do ticket-saas.zip
- Extraia o zip
- Mova TODOS os arquivos de dentro da pasta ticket-saas/ para a raiz:
  /www/wwwroot/ticket.helpboot.com.br/

A estrutura final deve ficar:
```
/www/wwwroot/ticket.helpboot.com.br/
├── config/
├── controllers/
├── core/
├── helpers/
├── migrations/
├── public/          ← Document Root do Nginx
│   ├── index.php
│   ├── install.php
│   ├── css/
│   ├── js/
│   └── uploads/
├── storage/
├── views/
├── .htaccess
└── README.md
```


## PASSO 2: Importar o Banco de Dados

No aaPanel, vá em Databases:
- Encontre o banco: sql_ticket_helpboot_com_br
- Clique em "Import" (ícone de importar)
- Faça upload do arquivo: migrations/001_schema.sql
- Importe

OU via terminal SSH:
```bash
mysql -u sql_ticket_helpboot_com_br -p'9dc0b617d93ba' sql_ticket_helpboot_com_br < /www/wwwroot/ticket.helpboot.com.br/migrations/001_schema.sql
```


## PASSO 3: Configurar Nginx no aaPanel

No aaPanel:
1. Vá em Website > ticket.helpboot.com.br > Settings
2. Clique em "Site directory" (ou "Diretório do site")
3. Mude o "Running directory" para: /public
4. Salve

5. Volte em Settings > URL Rewrite (ou "Reescrita de URL")
6. Cole o conteúdo abaixo e salve:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    try_files $uri =404;
    fastcgi_pass unix:/tmp/php-cgi-83.sock;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}

# Bloqueia acesso a arquivos sensíveis
location ~ /\.(env|git|htaccess) {
    deny all;
}

location ~ /(config|core|controllers|models|helpers|migrations|storage|views)/ {
    deny all;
}
```

IMPORTANTE: Se o site usar PHP-FPM diferente, verifique o socket correto:
- PHP 8.3: /tmp/php-cgi-83.sock
- PHP 8.2: /tmp/php-cgi-82.sock
- PHP 8.1: /tmp/php-cgi-81.sock


## PASSO 4: Permissões

Via terminal SSH (ou no aaPanel Files):
```bash
cd /www/wwwroot/ticket.helpboot.com.br

# Criar diretórios necessários
mkdir -p storage/logs storage/cache storage/sessions
mkdir -p public/uploads/logos public/uploads/attachments public/uploads/favicons

# Ajustar permissões para o user do Nginx (www)
chown -R www:www storage/ public/uploads/
chmod -R 755 storage/ public/uploads/

# Proteger config
chmod 640 config/config.php
chown www:www config/config.php
```


## PASSO 5: Verificar Instalação

Acesse: https://ticket.helpboot.com.br/install.php
- Ele vai verificar tudo automaticamente
- Corrija qualquer item em vermelho
- Quando tudo estiver verde, APAGUE o install.php:
```bash
rm /www/wwwroot/ticket.helpboot.com.br/public/install.php
```


## PASSO 6: Login

Acesse: https://ticket.helpboot.com.br
- Email: admin@hub.com
- Senha: password

⚠️ TROQUE A SENHA IMEDIATAMENTE após o primeiro login!


## PASSO 7: SSL (HTTPS)

No aaPanel:
1. Website > ticket.helpboot.com.br > SSL
2. Clique em "Let's Encrypt"
3. Marque o domínio e clique "Apply"
4. Ative "Force HTTPS"


## TROUBLESHOOTING

### Página em branco / Erro 500
- Ative debug: No config.php mude 'debug' => true
- Verifique logs: aaPanel > Logs > Site Logs
- Verifique: /www/wwwroot/ticket.helpboot.com.br/storage/logs/app.log

### Erro 404 em todas as rotas
- Verifique se o Running Directory está em /public
- Verifique se a URL Rewrite do Nginx está correta

### Upload não funciona
```bash
chown -R www:www /www/wwwroot/ticket.helpboot.com.br/public/uploads/
chmod -R 755 /www/wwwroot/ticket.helpboot.com.br/public/uploads/
```

### Erro de conexão com banco
- Verifique credenciais em config/config.php
- No aaPanel Databases, confirme que o banco existe
- Teste: mysql -u sql_ticket_helpboot_com_br -p'9dc0b617d93ba' sql_ticket_helpboot_com_br -e "SELECT 1"

### Health Check
Acesse: https://ticket.helpboot.com.br/health
- Mostra status de diretórios, banco e PHP em JSON
