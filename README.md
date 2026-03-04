# TicketSaaS - Sistema de Tickets Multi-Tenant com White-Label

Sistema completo de gestão de tickets/chamados em PHP puro, projetado como SaaS multi-tenant com suporte a white-label, gestão de licenças e revenda por parceiros.

## 🏗️ Arquitetura

```
┌─────────────────────────────────────────────────┐
│              MASTER (Você - Desenvolvedor)       │
│  - Controla todos os tenants                    │
│  - Emite licenças para parceiros e clientes     │
│  - Define planos e preços                       │
├─────────────────────────────────────────────────┤
│           PARCEIROS (Revendedores)              │
│  - Personalizam marca (logo, cor, nome, layout) │
│  - Controlam sua base de clientes               │
│  - Emitem licenças para seus clientes            │
│  - Cada parceiro tem seu próprio branding        │
├─────────────────────────────────────────────────┤
│          CLIENTES FINAIS                        │
│  - Usam o sistema com a marca do parceiro       │
│  - Gerenciam seus próprios tickets              │
│  - Isolamento total de dados (multi-tenant)     │
└─────────────────────────────────────────────────┘
```

## ✨ Funcionalidades

### Gestão de Tickets
- Criar, editar, responder chamados
- Status: Novo, Aberto, Pendente, Aguardando Cliente/Atendente, Resolvido, Finalizado, Cancelado
- Prioridades: Baixa, Normal, Alta, Urgente
- Atribuição de atendentes
- Notas internas
- Upload de anexos
- Deadline e agendamento
- SLA com controle de vencimento
- Histórico de atividades

### Multi-Tenant
- Isolamento total de dados entre tenants
- Hierarquia: Master → Parceiro → Cliente Final
- Cada tenant tem seus próprios usuários, departamentos, clientes, tickets

### White-Label
- Logo personalizado
- Favicon personalizado
- Cores totalmente customizáveis (10+ variáveis)
- Família de fontes
- Border radius
- CSS personalizado
- Preview em tempo real

### Gestão de Licenças
- Geração de chaves de licença únicas
- Controle de ativação/suspensão
- Atribuição a tenants
- Data de expiração
- Emissão por parceiros para seus clientes

### Parceiros Revendedores
- Painel próprio com branding personalizado
- Gestão de sub-tenants (clientes)
- Emissão de licenças
- Controle da base de clientes

### Relatórios
- Chamados por período, status, prioridade, departamento, atendente
- Estatísticas por cliente
- SLA cumprido vs vencido
- Gráficos interativos (Chart.js)
- Exportação de dados

### Planos
- Gratuito, Starter, Professional, Enterprise, Partner
- Limites configuráveis: usuários, tickets/mês, clientes, departamentos
- Recursos por plano: SLA, relatórios, API, white-label

## 📋 Requisitos

- **PHP 8.1+** (com PDO, mbstring, json)
- **MySQL 8.0+** ou MariaDB 10.5+
- **Apache** com mod_rewrite OU **Nginx**
- Composer (opcional - projeto sem dependências externas)

## 🚀 Instalação

### 1. Clone/Extraia o projeto
```bash
# Extraia o zip
unzip ticket-saas.zip -d /var/www/ticket-saas
cd /var/www/ticket-saas
```

### 2. Configure o banco de dados
```bash
# Crie o banco
mysql -u root -p -e "CREATE DATABASE ticket_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Execute a migração
mysql -u root -p ticket_saas < migrations/001_schema.sql
```

### 3. Configure o .env / config
Edite `config/config.php` com suas credenciais:
```php
'database' => [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'ticket_saas',
    'user' => 'seu_usuario',
    'pass' => 'sua_senha',
],
```

### 4. Configure permissões
```bash
chmod -R 755 public/uploads/
mkdir -p public/uploads/logos
chmod -R 777 public/uploads/
```

### 5. Configure o Apache
```apache
<VirtualHost *:80>
    ServerName ticketsaas.local
    DocumentRoot /var/www/ticket-saas/public
    
    <Directory /var/www/ticket-saas/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Ou para **Nginx**:
```nginx
server {
    listen 80;
    server_name ticketsaas.local;
    root /var/www/ticket-saas/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

### 6. Acesse o sistema
```
URL: http://ticketsaas.local
Email: admin@hub.com
Senha: password
```

## 📁 Estrutura do Projeto

```
ticket-saas/
├── config/
│   └── config.php              # Configurações gerais
├── core/
│   ├── Auth.php                # Autenticação e permissões
│   ├── Controller.php          # Base controller
│   ├── Database.php            # PDO wrapper
│   ├── Router.php              # Roteamento
│   └── Tenant.php              # Multi-tenancy e branding
├── controllers/
│   ├── AuthController.php      # Login/Registro
│   ├── DashboardController.php # Painel
│   ├── TicketController.php    # Chamados
│   ├── ClientController.php    # Clientes
│   ├── OrganizationController.php
│   ├── ReportController.php    # Relatórios
│   ├── SettingsController.php  # Configurações
│   ├── NotificationController.php
│   └── Admin/
│       ├── BrandingController.php  # White-label
│       ├── LicenseController.php   # Licenças
│       └── PartnerController.php   # Parceiros
├── helpers/
│   └── functions.php           # Funções helper
├── migrations/
│   └── 001_schema.sql          # Schema do banco
├── public/
│   ├── index.php               # Entry point
│   ├── .htaccess               # URL rewriting
│   ├── css/app.css             # Estilos
│   ├── js/app.js               # JavaScript
│   └── uploads/                # Uploads
├── views/
│   ├── layouts/main.php        # Layout principal
│   ├── auth/                   # Login, registro
│   ├── dashboard/              # Painel
│   ├── tickets/                # Chamados
│   ├── clients/                # Clientes
│   ├── organizations/          # Organizações
│   ├── reports/                # Relatórios
│   ├── settings/               # Configurações
│   ├── admin/
│   │   ├── branding/           # White-label
│   │   ├── licenses/           # Licenças
│   │   └── partners/           # Parceiros
│   └── errors/                 # Páginas de erro
└── README.md
```

## 👤 Perfis de Usuário

| Perfil | Acesso |
|--------|--------|
| **superadmin** | Acesso total, gestão de tenants, parceiros e licenças |
| **admin** | Gestão completa do tenant (tickets, clientes, config, branding) |
| **partner_admin** | Gestão do tenant parceiro + sub-tenants + licenças |
| **agent** | Gestão de tickets e visualização de clientes |
| **client** | Criar/ver próprios tickets |

## 🎨 White-Label Customizável

Cada tenant pode personalizar:
- **Logo e Favicon**
- **Nome da empresa** (exibido na sidebar e login)
- **10 cores** (primária, secundária, sidebar, botões, header...)
- **Fonte** (8 opções do Google Fonts)
- **Border radius** (quadrado a pílula)
- **CSS personalizado** (total controle)

## 📊 Hierarquia de Licenças

```
MASTER emite licença → PARCEIRO
PARCEIRO emite licença → CLIENTE FINAL
MASTER emite licença → CLIENTE FINAL (direto)
```

Cada licença tem: chave única, plano vinculado, data de início/expiração, status (ativa/suspensa/expirada).

## 🔒 Segurança

- Senhas com bcrypt (password_hash)
- CSRF protection em todos os formulários
- Prepared statements (SQL injection prevention)
- XSS prevention (htmlspecialchars)
- Session-based authentication
- Role-based access control

## 🛠️ Tecnologias

- **PHP 8.1+** (sem frameworks, vanilla PHP)
- **MySQL/MariaDB**
- **Chart.js** (gráficos)
- **Font Awesome 6** (ícones)
- **Google Fonts (Inter)**
- CSS puro com variáveis CSS para theming

## 📝 Licença

Projeto proprietário - todos os direitos reservados.
