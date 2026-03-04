#!/bin/bash
# ================================================
# TICKET SAAS - Setup Automático para aaPanel
# Execute: bash setup.sh
# ================================================

set -e

SITE_PATH="/www/wwwroot/ticket.helpboot.com.br"
DB_NAME="sql_ticket_helpboot_com_br"
DB_USER="sql_ticket_helpboot_com_br"
DB_PASS="9dc0b617d93ba"

echo "============================================"
echo "  TicketSaaS - Setup para aaPanel"
echo "============================================"
echo ""

# Verifica se está no diretório certo
if [ ! -f "$SITE_PATH/migrations/001_schema.sql" ]; then
    echo "❌ ERRO: Arquivos não encontrados em $SITE_PATH"
    echo "   Faça upload do projeto primeiro!"
    exit 1
fi

cd "$SITE_PATH"

echo "1/5 Criando diretórios..."
mkdir -p storage/logs storage/cache storage/sessions
mkdir -p public/uploads/logos public/uploads/attachments public/uploads/favicons public/uploads/avatars
echo "   ✅ Diretórios criados"

echo ""
echo "2/5 Ajustando permissões..."
chown -R www:www storage/ public/uploads/
chmod -R 755 storage/ public/uploads/
chmod 640 config/config.php
chown www:www config/config.php
echo "   ✅ Permissões ajustadas"

echo ""
echo "3/5 Importando banco de dados..."
if mysql -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" -e "SELECT 1 FROM plans LIMIT 1" 2>/dev/null; then
    echo "   ⚠️  Banco já tem dados. Pulando importação."
    echo "   Para reimportar: mysql -u $DB_USER -p'$DB_PASS' $DB_NAME < migrations/001_schema.sql"
else
    mysql -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < migrations/001_schema.sql
    echo "   ✅ Schema importado com sucesso"
fi

echo ""
echo "4/5 Verificando PHP..."
PHP_VERSION=$(php -v 2>/dev/null | head -1 | grep -oP '\d+\.\d+' | head -1)
echo "   PHP: $PHP_VERSION"
php -m 2>/dev/null | grep -q "pdo_mysql" && echo "   ✅ pdo_mysql OK" || echo "   ❌ pdo_mysql FALTANDO"
php -m 2>/dev/null | grep -q "mbstring" && echo "   ✅ mbstring OK" || echo "   ❌ mbstring FALTANDO"
php -m 2>/dev/null | grep -q "fileinfo" && echo "   ✅ fileinfo OK" || echo "   ❌ fileinfo FALTANDO"

echo ""
echo "5/5 Testando conexão com banco..."
if mysql -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" -e "SELECT COUNT(*) as total FROM plans" 2>/dev/null; then
    echo "   ✅ Banco conectado e tabelas OK"
else
    echo "   ❌ Erro de conexão com o banco"
fi

echo ""
echo "============================================"
echo "  SETUP CONCLUÍDO!"
echo "============================================"
echo ""
echo "📌 PRÓXIMOS PASSOS MANUAIS NO aaPanel:"
echo ""
echo "1. Website > ticket.helpboot.com.br > Settings"
echo "   → Site Directory → Running directory = /public"
echo ""
echo "2. URL Rewrite → Cole:"
echo '   location / {'
echo '       try_files $uri $uri/ /index.php?$query_string;'
echo '   }'
echo ""
echo "3. SSL → Let's Encrypt → Apply → Force HTTPS"
echo ""
echo "4. Acesse: https://ticket.helpboot.com.br/install.php"
echo "   para verificar tudo"
echo ""
echo "5. Login: admin@hub.com / password"
echo "   ⚠️  TROQUE A SENHA!"
echo ""
echo "6. Após tudo OK:"
echo "   rm $SITE_PATH/public/install.php"
echo "   rm $SITE_PATH/setup.sh"
echo ""
