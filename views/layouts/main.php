<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> - <?= e(\Core\Tenant::name()) ?></title>
    <?php $b = \Core\Tenant::branding(); ?>
    <?php if (!empty($b->favicon_url)): ?>
    <link rel="icon" href="<?= e($b->favicon_url) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/css/app.css">
    <style><?= \Core\Tenant::cssVariables() ?></style>
    <?php if (!empty($b->custom_css)): ?>
    <style><?= $b->custom_css ?></style>
    <?php endif; ?>
</head>
<body>
<div class="app-wrapper">
    <!-- TOP HEADER (full width) -->
    <header class="top-header" id="topHeader">
        <div class="top-header-left">
            <button class="btn btn-outline btn-sm" id="sidebarToggle" style="display:none;">
                <i class="fas fa-bars"></i>
            </button>
            <div class="header-brand">
                <?= \Core\Tenant::logo() ?>
            </div>
        </div>
        <div class="top-header-right">
            <!-- Notificações dropdown -->
            <div class="dropdown">
                <div class="header-icon" title="Notificações" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                    <i class="fas fa-bell"></i>
                    <?php if ($notificationCount > 0): ?>
                    <span class="notification-badge"><?= $notificationCount ?></span>
                    <?php endif; ?>
                </div>
                <div class="dropdown-menu notification-panel">
                    <div class="notification-header">Hub de Notificações</div>
                    <div class="notification-list">
                        <?php foreach ($notifications ?? [] as $n): ?>
                        <a href="<?= $n->link ?? '#' ?>" class="notification-item <?= empty($n->is_read) ? 'unread' : '' ?>">
                            <span class="notification-text"><?= e($n->title ?? $n->message ?? '') ?></span>
                        </a>
                        <?php endforeach; ?>
                        <?php if (empty($notifications)): ?>
                        <div class="notification-empty">Nenhuma notificação.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Chat icon -->
            <div class="header-icon" title="Chat">
                <i class="fas fa-comments"></i>
            </div>

            <!-- User menu dropdown -->
            <div class="dropdown">
                <div class="user-avatar" id="userAvatar" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                    <?php if (!empty($auth->avatar_url)): ?>
                    <img src="<?= e($auth->avatar_url) ?>" alt="" class="avatar-img">
                    <?php else: ?>
                    <span class="avatar-letter"><?= strtoupper(substr($auth->name ?? 'U', 0, 1)) ?></span>
                    <?php endif; ?>
                    <i class="fas fa-caret-down" style="font-size:10px;color:#999"></i>
                </div>
                <div class="dropdown-menu user-menu">
                    <div class="user-menu-header">
                        <div class="user-menu-avatar">
                            <?php if (!empty($auth->avatar_url)): ?>
                            <img src="<?= e($auth->avatar_url) ?>" alt="">
                            <?php else: ?>
                            <div class="avatar-placeholder"><?= strtoupper(substr($auth->name ?? 'U', 0, 1)) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="user-menu-info">
                            <strong><?= e($auth->name ?? 'Usuario') ?></strong>
                            <span><?= e($auth->email ?? '') ?></span>
                        </div>
                    </div>
                    <div class="user-menu-section">
                        <a href="/profile" class="dropdown-item"><i class="fas fa-user"></i> Meus dados</a>
                        <a href="/profile/password" class="dropdown-item"><i class="fas fa-lock"></i> Alterar senha</a>
                        <a href="#" class="dropdown-item" onclick="document.getElementById('avatarUpload').click();return false"><i class="fas fa-camera"></i> Alterar foto...</a>
                        <form id="avatarForm" method="POST" action="/profile/photo" enctype="multipart/form-data" style="display:none">
                            <?= csrf_field() ?>
                            <input type="file" id="avatarUpload" name="photo" accept="image/*" onchange="this.form.submit()">
                        </form>
                    </div>
                    <div class="user-menu-section">
                        <div class="dropdown-item toggle-item">
                            <span><i class="fas fa-moon"></i> Modo Escuro</span>
                            <label class="toggle-switch"><input type="checkbox" id="darkModeToggle" onchange="toggleDarkMode()"><span class="toggle-slider"></span></label>
                        </div>
                        <div class="dropdown-item toggle-item">
                            <span><i class="fas fa-bell"></i> Exibir notificações</span>
                        </div>
                    </div>
                    <div class="user-menu-section">
                        <div class="dropdown-item toggle-item">
                            <span><i class="fas fa-circle online-dot" id="onlineDot" style="font-size:10px;color:#94A3B8"></i> Online</span>
                            <label class="toggle-switch"><input type="checkbox" id="onlineToggle" onchange="toggleOnline()"><span class="toggle-slider"></span></label>
                        </div>
                        <div class="dropdown-item toggle-item">
                            <span><i class="fas fa-tv"></i> Modo TV</span>
                            <label class="toggle-switch"><input type="checkbox" id="tvModeToggle" onchange="toggleTvMode()"><span class="toggle-slider"></span></label>
                        </div>
                    </div>
                    <div class="user-menu-section">
                        <a href="#" class="dropdown-item"><i class="fas fa-life-ring"></i> Contatar Suporte</a>
                        <a href="#" class="dropdown-item"><i class="fas fa-question-circle"></i> Ajuda</a>
                    </div>
                    <div class="user-menu-section">
                        <a href="/logout" class="dropdown-item"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-search">
            <i class="fas fa-search sidebar-search-icon"></i>
            <input type="text" placeholder="Pesquisar..." id="globalSearch">
        </div>

        <a href="/tickets/create" class="btn-new-ticket">
            <i class="fas fa-plus"></i> Novo Chamado
        </a>

        <div class="sidebar-nav-scroll">
        <nav class="sidebar-nav">
            <!-- Inicio -->
            <a href="/dashboard" class="nav-link <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fas fa-home"></i></span> Inicio
            </a>

            <!-- Chamados -->
            <?php
            // Detect active sidebar item from URL
            $currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
            $isTicketsPage = ($currentPath === '/tickets' || str_starts_with($currentPath, '/tickets/'));
            $isFromAdmin = ($_GET['from'] ?? '') === 'admin-users';
            if ($isFromAdmin) $isTicketsPage = false;
            $isMyTicketsPage = ($currentPath === '/my-tickets');
            $currentFilter = $_GET['filter'] ?? '';
            $currentStatus = $_GET['status'] ?? '';
            $currentPriority = $_GET['priority'] ?? '';
            $currentView = $_GET['view'] ?? '';
            $currentCategory = $_GET['category'] ?? '';
            $isChamados = ($activeMenu ?? '') === 'tickets' || str_starts_with($activeMenu ?? '', 'tickets');
            
            // Only match Chamados sidebar items when on /tickets (not /my-tickets)
            $sidebarItems = [
                ['url' => '/tickets', 'label' => 'Todos', 'match' => ($isChamados && !$currentFilter && !$currentStatus && !$currentPriority && !$currentView && !$currentCategory)],
                ['url' => '/tickets?filter=awaiting_agent', 'label' => 'Aguardando Atendente', 'match' => $isTicketsPage && $currentFilter === 'awaiting_agent'],
                ['url' => '/tickets?filter=awaiting_approval', 'label' => 'Aguardando Aprovação', 'match' => $isTicketsPage && $currentFilter === 'awaiting_approval'],
                ['url' => '/tickets?filter=all_deadline_overdue', 'label' => 'Todos com Deadline Vencido', 'match' => $isTicketsPage && $currentFilter === 'all_deadline_overdue'],
                ['url' => '/tickets?filter=deadline_overdue', 'label' => 'Abertos com Deadline Vencido', 'match' => $isTicketsPage && $currentFilter === 'deadline_overdue'],
                ['url' => '/tickets?filter=init_overdue', 'label' => 'Abertos com Inicialização Vencida', 'match' => $isTicketsPage && $currentFilter === 'init_overdue'],
                ['url' => '/tickets?filter=startup', 'label' => 'Inicialização', 'match' => $isTicketsPage && $currentFilter === 'startup'],
                ['url' => '/tickets?status=open', 'label' => 'Abertos', 'match' => $isTicketsPage && $currentStatus === 'open'],
                ['url' => '/tickets?status=closed', 'label' => 'Finalizados', 'match' => $isTicketsPage && $currentStatus === 'closed'],
                ['url' => '/tickets?status=cancelled', 'label' => 'Cancelados', 'match' => $isTicketsPage && $currentStatus === 'cancelled'],
                ['url' => '/tickets?view=search', 'label' => 'Busca Avançada', 'match' => $isTicketsPage && $currentView === 'search'],
            ];
            $anyActive = false;
            foreach ($sidebarItems as $si) { if ($si['match']) $anyActive = true; }
            if ($isTicketsPage && ($currentPriority || $currentCategory || $currentView === 'calendar')) $anyActive = true;
            $chamadosOpen = $isChamados || $anyActive;
            ?>
            <div class="nav-section" id="nav-chamados" data-section="chamados">
                <a href="#" class="nav-toggle <?= $chamadosOpen ? 'open' : '' ?>" onclick="toggleSection(event, 'chamados')">
                    <span class="nav-icon"><i class="fas fa-ticket-alt"></i></span> Chamados
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" <?= $chamadosOpen ? '' : 'style="display:none"' ?>>
                    <?php foreach ($sidebarItems as $si): ?>
                    <a href="<?= $si['url'] ?>" class="nav-sub-link <?= $si['match'] ? 'active' : '' ?>"><?= $si['label'] ?></a>
                    <?php if ($si['label'] === 'Busca Avançada'): ?><div class="nav-sub-divider"></div><?php endif; ?>
                    <?php endforeach; ?>
                    <a href="/tickets?view=calendar" class="nav-sub-link <?= $currentView === 'calendar' ? 'active' : '' ?>">Calendário</a>
                    <div class="nav-sub-divider"></div>
                    <a href="/tickets?priority=urgente" class="nav-sub-link <?= $currentPriority === 'urgente' ? 'active' : '' ?>">Prioridade Urgente</a>
                    <a href="/tickets?priority=alta" class="nav-sub-link <?= $currentPriority === 'alta' ? 'active' : '' ?>">Prioridade Alta</a>
                    <a href="/tickets?priority=normal" class="nav-sub-link <?= $currentPriority === 'normal' ? 'active' : '' ?>">Prioridade Normal</a>
                    <a href="/tickets?priority=baixa" class="nav-sub-link <?= $currentPriority === 'baixa' ? 'active' : '' ?>">Prioridade Baixa</a>
                    <?php
                    $customStatuses = [];
                    try {
                        $customStatuses = \Core\Database::fetchAll(
                            "SELECT * FROM categories WHERE tenant_id = ? AND is_active = 1 ORDER BY name",
                            [\Core\Auth::tenantId()]
                        );
                    } catch (\Throwable $e) {}
                    if (!empty($customStatuses)): ?>
                    <div class="nav-sub-divider"></div>
                    <?php foreach ($customStatuses as $cs): ?>
                    <a href="/tickets?category=<?= $cs->id ?>" class="nav-sub-link <?= $currentCategory == $cs->id ? 'active' : '' ?>"><?= e($cs->name) ?></a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Meus Chamados -->
            <div class="nav-section" id="nav-meus-chamados" data-section="meus-chamados">
                <a href="#" class="nav-toggle <?= $isMyTicketsPage ? 'open' : '' ?>" onclick="toggleSection(event, 'meus-chamados')">
                    <span class="nav-icon"><i class="fas fa-user-tag"></i></span> Meus Chamados
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" <?= $isMyTicketsPage ? '' : 'style="display:none"' ?>>
                    <a href="/my-tickets" class="nav-sub-link <?= $isMyTicketsPage && !$currentStatus && !$currentFilter && !$currentPriority ? 'active' : '' ?>">Todos</a>
                    <a href="/my-tickets?status=not_started" class="nav-sub-link <?= $isMyTicketsPage && $currentStatus === 'not_started' ? 'active' : '' ?>">Não Iniciados</a>
                    <a href="/my-tickets?status=open" class="nav-sub-link <?= $isMyTicketsPage && $currentStatus === 'open' ? 'active' : '' ?>">Abertos</a>
                    <a href="/my-tickets?status=replied" class="nav-sub-link <?= $isMyTicketsPage && $currentStatus === 'replied' ? 'active' : '' ?>">Respondidos</a>
                    <a href="/my-tickets?status=closed" class="nav-sub-link <?= $isMyTicketsPage && $currentStatus === 'closed' ? 'active' : '' ?>">Finalizados</a>
                    <a href="/my-tickets?filter=deadline_overdue" class="nav-sub-link <?= $isMyTicketsPage && $currentFilter === 'deadline_overdue' ? 'active' : '' ?>">Abertos com Deadline Ve...</a>
                    <a href="/my-tickets?filter=init_overdue" class="nav-sub-link <?= $isMyTicketsPage && $currentFilter === 'init_overdue' ? 'active' : '' ?>">Abertos com Inicialização...</a>
                    <a href="/my-tickets?filter=initialization" class="nav-sub-link <?= $isMyTicketsPage && $currentFilter === 'initialization' ? 'active' : '' ?>">Inicialização</a>
                    <a href="/my-tickets?view=calendar" class="nav-sub-link">Calendário</a>
                    <div style="border-bottom:1px solid #E8E8E8;margin:4px 0 4px 16px"></div>
                    <a href="/my-tickets?filter=internal" class="nav-sub-link <?= $isMyTicketsPage && $currentFilter === 'internal' ? 'active' : '' ?>">Internos</a>
                    <a href="/my-tickets?filter=escalated" class="nav-sub-link <?= $isMyTicketsPage && $currentFilter === 'escalated' ? 'active' : '' ?>">Escalonados</a>
                    <a href="/my-tickets?filter=internal_replied" class="nav-sub-link <?= $isMyTicketsPage && $currentFilter === 'internal_replied' ? 'active' : '' ?>">Internos Respondidos</a>
                    <a href="/my-tickets?filter=escalated_replied" class="nav-sub-link <?= $isMyTicketsPage && $currentFilter === 'escalated_replied' ? 'active' : '' ?>">Escalonados Respondidos</a>
                    <div style="border-bottom:1px solid #E8E8E8;margin:4px 0 4px 16px"></div>
                    <a href="/my-tickets?priority=urgente" class="nav-sub-link <?= $isMyTicketsPage && $currentPriority === 'urgente' ? 'active' : '' ?>">Prioridade Urgente</a>
                    <a href="/my-tickets?priority=alta" class="nav-sub-link <?= $isMyTicketsPage && $currentPriority === 'alta' ? 'active' : '' ?>">Prioridade Alta</a>
                    <a href="/my-tickets?priority=normal" class="nav-sub-link <?= $isMyTicketsPage && $currentPriority === 'normal' ? 'active' : '' ?>">Prioridade Normal</a>
                    <a href="/my-tickets?priority=baixa" class="nav-sub-link <?= $isMyTicketsPage && $currentPriority === 'baixa' ? 'active' : '' ?>">Prioridade Baixa</a>
                </div>
            </div>

            <!-- Quadros -->
            <a href="#" class="nav-link">
                <span class="nav-icon"><i class="fas fa-columns"></i></span> Quadros
            </a>

            <!-- Atendimento -->
            <div class="nav-section" data-section="atendimento">
                <a href="#" class="nav-toggle <?= in_array($activeMenu ?? '', ['atendimento','chat','chat-history']) ? 'open' : '' ?>" onclick="toggleSection(event, 'atendimento')">
                    <span class="nav-icon"><i class="fas fa-headset"></i></span> Atendimento
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" <?= in_array($activeMenu ?? '', ['atendimento','chat','chat-history']) ? '' : 'style="display:none"' ?>>
                    <a href="/chat" class="nav-sub-link <?= ($activeMenu ?? '') === 'chat' ? 'active' : '' ?>">Atendimento</a>
                    <a href="/chat/history" class="nav-sub-link <?= ($activeMenu ?? '') === 'chat-history' ? 'active' : '' ?>">Histórico</a>
                    <a href="/chat/my-history" class="nav-sub-link">Meu Histórico</a>
                    <a href="/chat/search" class="nav-sub-link">Busca Avançada</a>
                    <a href="/chat/offline" class="nav-sub-link">Mensagens Offline</a>
                    <a href="/chat/status" class="nav-sub-link">Status de Atendente</a>
                </div>
            </div>

            <!-- Clientes -->
            <div class="nav-section" data-section="clientes">
                <a href="#" class="nav-toggle <?= in_array($activeMenu ?? '', ['clients','organizations']) ? 'open' : '' ?>" onclick="toggleSection(event, 'clientes')">
                    <span class="nav-icon"><i class="fas fa-users"></i></span> Clientes
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" <?= in_array($activeMenu ?? '', ['clients','organizations']) ? '' : 'style="display:none"' ?>>
                    <a href="/clients" class="nav-sub-link <?= ($activeMenu ?? '') === 'clients' ? 'active' : '' ?>">Clientes</a>
                    <a href="/organizations" class="nav-sub-link <?= ($activeMenu ?? '') === 'organizations' ? 'active' : '' ?>">Organizações</a>
                </div>
            </div>

            <!-- Relatórios -->
            <?php
            $reportPage = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
            $isReports = ($activeMenu ?? '') === 'reports' || in_array($reportPage, ['basic','custom','charts','export']);
            ?>
            <div class="nav-section" id="nav-relatorios" data-section="relatorios">
                <a href="#" class="nav-toggle <?= $isReports ? 'open' : '' ?>" onclick="toggleSection(event, 'relatorios')">
                    <span class="nav-icon"><i class="fas fa-chart-bar"></i></span> Relatórios
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" <?= $isReports ? '' : 'style="display:none"' ?>>
                    <a href="/reports/basic" class="nav-sub-link <?= $reportPage === 'basic' ? 'active' : '' ?>">Relatórios Básicos</a>
                    <a href="/reports/custom" class="nav-sub-link <?= $reportPage === 'custom' ? 'active' : '' ?>">Relatórios Personalizados</a>
                    <a href="/reports/charts" class="nav-sub-link <?= $reportPage === 'charts' ? 'active' : '' ?>">Gráficos</a>
                    <a href="/reports/export" class="nav-sub-link <?= $reportPage === 'export' ? 'active' : '' ?>">Exportar Dados</a>
                </div>
            </div>

            <!-- Avisos -->
            <a href="/avisos" class="nav-link <?= ($activeMenu ?? '') === 'avisos' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fas fa-bullhorn"></i></span> Avisos
            </a>

            <!-- Base de Conhecimento -->
            <div class="nav-section" data-section="kb">
                <a href="#" class="nav-toggle" onclick="toggleSection(event, 'kb')">
                    <span class="nav-icon"><i class="fas fa-book"></i></span> Base de Conhecimento
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" style="display:none">
                    <a href="#" class="nav-sub-link">Artigos</a>
                    <a href="#" class="nav-sub-link">Categorias</a>
                </div>
            </div>

            <?php if (\Core\Auth::isAdmin()): ?>
            <!-- Administração -->
            <?php $adminMenus = ['settings','branding','admin-users','admin-categories','admin-departments','admin-sla','admin-responses','admin-fields','admin-chat','admin-labels','admin-import','admin-status','admin-templates','admin-smartviews','admin-tips','admin-portfolio','admin-checklist','admin-processes','admin-trash']; ?>
            <div class="nav-section" id="nav-admin" data-section="admin">
                <a href="#" class="nav-toggle <?= in_array($activeMenu ?? '', $adminMenus) ? 'open' : '' ?>" onclick="toggleSection(event, 'admin')">
                    <span class="nav-icon"><i class="fas fa-cog"></i></span> Administração
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" <?= in_array($activeMenu ?? '', $adminMenus) ? '' : 'style="display:none"' ?>>
                    <a href="/settings/users" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-users' ? 'active' : '' ?>">Atendentes</a>
                    <a href="/settings/categories" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-categories' ? 'active' : '' ?>">Categorias</a>
                    <a href="/settings/custom-fields" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-fields' ? 'active' : '' ?>">Campos Personalizados</a>
                    <a href="/settings/departments" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-departments' ? 'active' : '' ?>">Departamentos</a>
                    <a href="/settings/responses" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-responses' ? 'active' : '' ?>">Respostas Padrões</a>
                    <a href="/settings/sla" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-sla' ? 'active' : '' ?>">SLA</a>
                    <a href="/settings" class="nav-sub-link <?= ($activeMenu ?? '') === 'settings' ? 'active' : '' ?>">Configurações da Conta</a>
                    <a href="/settings/chat" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-chat' ? 'active' : '' ?>">Personalizar Chat</a>
                    <a href="/settings/labels" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-labels' ? 'active' : '' ?>">Rótulos</a>
                    <a href="/settings/import" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-import' ? 'active' : '' ?>">Importar Clientes</a>
                    <a href="/settings/ticket-status" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-status' ? 'active' : '' ?>">Status de Chamado</a>
                    <a href="/settings/templates" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-templates' ? 'active' : '' ?>">Templates de E-mail</a>
                    <a href="/settings/smart-views" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-smartviews' ? 'active' : '' ?>">Smart Views</a>
                    <a href="/settings/tips" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-tips' ? 'active' : '' ?>">Dica Rápida</a>
                    <a href="/settings/portfolio" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-portfolio' ? 'active' : '' ?>">Carteira de Clientes</a>
                    <a href="/settings/checklist" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-checklist' ? 'active' : '' ?>">Checklist</a>
                    <a href="/settings/processes" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-processes' ? 'active' : '' ?>">Processos Internos</a>
                    <a href="/settings/trash" class="nav-sub-link <?= ($activeMenu ?? '') === 'admin-trash' ? 'active' : '' ?>">Lixeira</a>
                </div>
            </div>
            <?php endif; ?>

            <?php if (\Core\Auth::isSuperAdmin() || \Core\Auth::isPartnerAdmin()): ?>
            <!-- Meus Clientes (Partner) -->
            <?php $isPartnerClients = str_starts_with($currentPath, '/partner/clients'); ?>
            <div class="nav-section" data-section="partner-clients">
                <a href="#" class="nav-toggle <?= $isPartnerClients ? 'open' : '' ?>" onclick="toggleSection(event, 'partner-clients')">
                    <span class="nav-icon"><i class="fas fa-building"></i></span> Meus Clientes
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" <?= $isPartnerClients ? '' : 'style="display:none"' ?>>
                    <a href="/partner/clients" class="nav-sub-link <?= $currentPath === '/partner/clients' ? 'active' : '' ?>">Todos os Clientes</a>
                    <a href="/partner/clients/create" class="nav-sub-link <?= $currentPath === '/partner/clients/create' ? 'active' : '' ?>">Criar Novo Cliente</a>
                </div>
            </div>

            <!-- Personalização (Partner + Admin) -->
            <a href="/admin/branding" class="nav-link <?= ($activeMenu ?? '') === 'branding' ? 'active' : '' ?>">
                <span class="nav-icon"><i class="fas fa-paint-brush"></i></span> Personalização
            </a>
            <?php endif; ?>

            <?php if (\Core\Auth::isSuperAdmin() || \Core\Auth::isPartnerAdmin()): ?>
            <!-- Planos & Assinatura -->
            <div class="nav-section" id="nav-planos" data-section="planos">
                <a href="#" class="nav-toggle" onclick="toggleSection(event, 'planos')">
                    <span class="nav-icon"><i class="fas fa-credit-card"></i></span> Planos & Assinatura
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" style="display:none">
                    <a href="/admin/licenses" class="nav-sub-link <?= ($activeMenu ?? '') === 'licenses' ? 'active' : '' ?>">Licenças</a>
                    <?php if (\Core\Auth::isSuperAdmin()): ?>
                    <a href="/admin/partners" class="nav-sub-link <?= ($activeMenu ?? '') === 'partners' ? 'active' : '' ?>">Parceiros</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Integrações -->
            <a href="#" class="nav-link" id="nav-integracoes">
                <span class="nav-icon"><i class="fas fa-puzzle-piece"></i></span> Integrações
            </a>

            <!-- Ajuda & Suporte -->
            <div class="nav-section" id="nav-ajuda" data-section="ajuda">
                <a href="#" class="nav-toggle" onclick="toggleSection(event, 'ajuda')">
                    <span class="nav-icon"><i class="fas fa-question-circle"></i></span> Ajuda & Suporte
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </a>
                <div class="nav-sub" style="display:none">
                    <a href="#" class="nav-sub-link">Central de Ajuda</a>
                    <a href="#" class="nav-sub-link">Contato</a>
                </div>
            </div>
        </nav>
        </div><!-- /sidebar-nav-scroll -->
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- PAGE CONTENT -->
        <div class="page-content">
            <?php $flash = flash(); ?>
            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?>">
                <?= $flash['message'] ?>
            </div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
// =============================================
// SIDEBAR ACCORDION - abre apenas um por vez
// =============================================
function toggleSection(e, sectionName) {
    e.preventDefault();
    var clicked = document.querySelector('[data-section="' + sectionName + '"]');
    var toggle = clicked.querySelector('.nav-toggle');
    var sub = clicked.querySelector('.nav-sub');

    if (!sub) return;

    var isOpen = sub.style.display !== 'none';

    // Fecha TODOS os outros submenus
    document.querySelectorAll('.nav-section').forEach(function(section) {
        if (section.getAttribute('data-section') !== sectionName) {
            var otherSub = section.querySelector('.nav-sub');
            var otherToggle = section.querySelector('.nav-toggle');
            if (otherSub) otherSub.style.display = 'none';
            if (otherToggle) otherToggle.classList.remove('open');
        }
    });

    // Toggle o clicado
    if (isOpen) {
        sub.style.display = 'none';
        toggle.classList.remove('open');
    } else {
        sub.style.display = 'block';
        toggle.classList.add('open');
    }
}

// Close dropdowns
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu.show').forEach(function(m) { m.classList.remove('show'); });
    }
});

// Mobile sidebar
var sidebarToggle = document.getElementById('sidebarToggle');
if (window.innerWidth <= 768 && sidebarToggle) sidebarToggle.style.display = 'inline-flex';
if (sidebarToggle) sidebarToggle.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});

// Dark mode
function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
}
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
    var dm = document.getElementById('darkModeToggle');
    if (dm) dm.checked = true;
}

// Online status
function toggleOnline() {
    var dot = document.getElementById('onlineDot');
    var toggle = document.getElementById('onlineToggle');
    if (dot) dot.style.color = toggle.checked ? '#4CAF50' : '#94A3B8';
    localStorage.setItem('onlineStatus', toggle.checked);
}
if (localStorage.getItem('onlineStatus') === 'true') {
    var ot = document.getElementById('onlineToggle');
    if (ot) { ot.checked = true; toggleOnline(); }
}

// =============================================
// TV MODE - Fullscreen toggle
// =============================================
function toggleTvMode() {
    var toggle = document.getElementById('tvModeToggle');
    if (toggle.checked) {
        var el = document.documentElement;
        if (el.requestFullscreen) el.requestFullscreen();
        else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
        else if (el.msRequestFullscreen) el.msRequestFullscreen();
        document.body.classList.add('tv-mode');
        localStorage.setItem('tvMode', 'true');
    } else {
        if (document.exitFullscreen) document.exitFullscreen();
        else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
        else if (document.msExitFullscreen) document.msExitFullscreen();
        document.body.classList.remove('tv-mode');
        localStorage.setItem('tvMode', 'false');
    }
}
// Listen for Esc key exiting fullscreen
document.addEventListener('fullscreenchange', function() {
    if (!document.fullscreenElement) {
        var toggle = document.getElementById('tvModeToggle');
        if (toggle) toggle.checked = false;
        document.body.classList.remove('tv-mode');
        localStorage.setItem('tvMode', 'false');
    }
});
// Restore TV mode state on load
if (localStorage.getItem('tvMode') === 'true') {
    var tv = document.getElementById('tvModeToggle');
    if (tv) { tv.checked = true; }
}
</script>
<?php if (isset($scripts)): ?>
<?= $scripts ?>
<?php endif; ?>

<!-- Welcome Tour (first access) -->
<div id="tourOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:10000;transition:opacity 0.3s"></div>
<div id="tourPopup" style="display:none;position:fixed;z-index:10001;background:#fff;border-radius:8px;padding:24px;box-shadow:0 10px 40px rgba(0,0,0,0.3);max-width:420px;width:90vw">
    <h3 id="tourTitle" style="color:var(--primary,#DC3545);font-size:18px;margin:0 0 8px 0"></h3>
    <p id="tourText" style="color:#555;font-size:14px;line-height:1.5;margin:0 0 16px 0"></p>
    <div id="tourLink" style="margin-bottom:16px"></div>
    <div style="display:flex;justify-content:space-between;align-items:center">
        <span id="tourCounter" style="color:#999;font-size:13px"></span>
        <div style="display:flex;gap:8px">
            <button id="tourPrev" onclick="tourNav(-1)" style="padding:6px 16px;border:1px solid #d1d5db;background:#fff;border-radius:4px;cursor:pointer;font-size:13px">Anterior</button>
            <button id="tourNext" onclick="tourNav(1)" style="padding:6px 16px;border:1px solid #d1d5db;background:#fff;border-radius:4px;cursor:pointer;font-size:13px">Próximo</button>
        </div>
    </div>
</div>
<style>
#tourPopup .tour-highlight{position:relative;z-index:10001;background:rgba(255,255,255,0.05);border-radius:4px}
</style>
<script>
(function(){
    var companyName = <?= json_encode(\Core\Tenant::name()) ?>;
    var tourSteps = [
        {target:null, title:'Bem vindo ao ' + companyName + '!', text:'Obrigado por se cadastrar e experimentar o ' + companyName + '! A seguir vamos apresentar os principais pontos da ferramenta para você aproveitar ao máximo.', pos:'center'},
        {target:'#userAvatar', title:'Login', text:'Atalho para configurar dados pessoais, foto, notificação, status do chat e acessar ajuda e suporte.', pos:'bottom-left'},
        {target:'.main-content', title:'Dashboard', text:'Nesta área você pode adicionar indicadores para realizar o acompanhamento e monitoramento do seu time.', pos:'center'},
        {target:'#nav-chamados', title:'Chamados', text:'Neste menu você pode acompanhar seus chamados e chamados de sua equipe.', pos:'right'},
        {target:'#nav-relatorios', title:'Relatórios', text:'Tenha uma visão completa dos seus atendimentos em relatórios básicos, personalizados ou gráficos, do jeito que você precisar.', pos:'right'},
        {target:'#nav-admin', title:'Administração', text:'Neste menu você acessa todas as definições essenciais para o atendimento: configuração de chamados, chats, e-mail, API, integrações e personalização do ambiente.', pos:'right'},
        {target:'#nav-integracoes', title:'Integrações', text:'Aqui você pode disponibilizar os acessos aos seus clientes através de URL, links e formulário de contato.', pos:'right'},
        {target:null, title:'Obrigado por acompanhar até aqui!', text:'Pronto! Você já conhece os principais pontos do ' + companyName + '. Esperamos que a ferramenta seja útil e, se surgir alguma dúvida, é só acessar Ajuda & Suporte > Contatar Suporte.', pos:'center'},
        {target:null, title:'Explore ainda mais o ' + companyName + '!', text:'Quer conhecer melhor tudo o que o ' + companyName + ' pode fazer por você? Explore os menus e descubra todas as funcionalidades.', pos:'center', link:true}
    ];
    // Filter out steps where target doesn't exist in DOM
    tourSteps = tourSteps.filter(function(s) {
        if (!s.target) return true;
        return document.querySelector(s.target) !== null;
    });
    var tourStep = 0;
    var overlay = document.getElementById('tourOverlay');
    var popup = document.getElementById('tourPopup');

    function shouldShowTour() {
        if (localStorage.getItem('tour_completed_' + companyName)) return false;
        return true;
    }

    function showStep(i) {
        tourStep = i;
        var s = tourSteps[i];
        document.getElementById('tourTitle').textContent = s.title;
        document.getElementById('tourText').textContent = s.text;
        document.getElementById('tourCounter').textContent = (i+1) + ' of ' + tourSteps.length;
        document.getElementById('tourPrev').style.display = i === 0 ? 'none' : '';
        
        var linkDiv = document.getElementById('tourLink');
        linkDiv.innerHTML = '';

        var nextBtn = document.getElementById('tourNext');
        if (i === tourSteps.length - 1) {
            nextBtn.textContent = 'Concluído';
        } else {
            nextBtn.textContent = 'Próximo';
        }

        // Remove any previous highlights
        document.querySelectorAll('.tour-highlighted').forEach(function(el){
            el.classList.remove('tour-highlighted');
            el.style.removeProperty('position');
            el.style.removeProperty('z-index');
            el.style.removeProperty('background');
            el.style.removeProperty('border-radius');
            el.style.removeProperty('box-shadow');
        });

        if (s.target && document.querySelector(s.target)) {
            var el = document.querySelector(s.target);
            el.classList.add('tour-highlighted');
            el.style.position = 'relative';
            el.style.zIndex = '10001';
            el.style.background = 'rgba(255,255,255,0.98)';
            el.style.borderRadius = '6px';
            el.style.boxShadow = '0 0 0 4px rgba(255,255,255,0.9), 0 0 20px rgba(0,0,0,0.3)';

            // Scroll sidebar if needed
            var scrollContainer = document.querySelector('.sidebar-nav-scroll');
            if (scrollContainer && scrollContainer.contains(el)) {
                el.scrollIntoView({block:'center', behavior:'smooth'});
            }

            // Position popup near target
            var rect = el.getBoundingClientRect();
            popup.style.removeProperty('top');
            popup.style.removeProperty('bottom');
            popup.style.removeProperty('left');
            popup.style.removeProperty('right');
            popup.style.removeProperty('transform');

            if (s.pos === 'right') {
                popup.style.left = (rect.right + 16) + 'px';
                popup.style.top = Math.max(10, rect.top - 20) + 'px';
            } else if (s.pos === 'bottom-left') {
                popup.style.right = '20px';
                popup.style.top = (rect.bottom + 12) + 'px';
            } else {
                popup.style.left = '50%';
                popup.style.top = '50%';
                popup.style.transform = 'translate(-50%,-50%)';
            }
        } else {
            // Center popup
            popup.style.removeProperty('top');
            popup.style.removeProperty('bottom');
            popup.style.removeProperty('right');
            popup.style.left = '50%';
            popup.style.top = '50%';
            popup.style.transform = 'translate(-50%,-50%)';
        }
    }

    window.tourNav = function(dir) {
        var next = tourStep + dir;
        if (next < 0) return;
        if (next >= tourSteps.length) {
            // End tour
            overlay.style.display = 'none';
            popup.style.display = 'none';
            document.querySelectorAll('.tour-highlighted').forEach(function(el){
                el.classList.remove('tour-highlighted');
                el.style.removeProperty('position');
                el.style.removeProperty('z-index');
                el.style.removeProperty('background');
                el.style.removeProperty('border-radius');
                el.style.removeProperty('box-shadow');
            });
            localStorage.setItem('tour_completed_' + companyName, '1');
            return;
        }
        showStep(next);
    };

    // Start tour on page load if first visit
    if (shouldShowTour()) {
        setTimeout(function(){
            overlay.style.display = 'block';
            popup.style.display = 'block';
            showStep(0);
        }, 800);
    }

    // Close on overlay click
    overlay.addEventListener('click', function(){
        window.tourNav(tourSteps.length);
    });
})();
</script>
</body>
</html>
