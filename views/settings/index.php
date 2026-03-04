<?php $pageTitle = 'Configurações'; $activeMenu = 'settings'; ?>

<h1 class="page-title">Configurações</h1>

<div class="grid-2">
    <div class="card">
        <div class="card-header">Informações do Tenant</div>
        <div class="card-body">
            <div class="form-group"><label class="form-label">Nome</label><div class="sidebar-value"><?= e($tenant->name ?? '-') ?></div></div>
            <div class="form-group"><label class="form-label">Slug</label><div class="sidebar-value"><?= e($tenant->slug ?? '-') ?></div></div>
            <div class="form-group"><label class="form-label">Tipo</label><div class="sidebar-value"><?= ucfirst($tenant->type ?? 'client') ?></div></div>
            <div class="form-group"><label class="form-label">Status</label><span class="badge <?= ($tenant->status ?? '') === 'active' ? 'bg-success' : 'bg-warning' ?>"><?= ucfirst($tenant->status ?? '-') ?></span></div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Plano Atual</div>
        <div class="card-body">
            <div class="form-group"><label class="form-label">Plano</label><div class="sidebar-value" style="font-size:18px;color:var(--primary)"><?= e($plan->name ?? 'N/A') ?></div></div>
            <div class="form-group"><label class="form-label">Preço</label><div class="sidebar-value">R$ <?= number_format($plan->price_monthly ?? 0, 2, ',', '.') ?>/mês</div></div>
            <div class="form-group"><label class="form-label">Limite Usuários</label><div class="sidebar-value"><?= $plan->max_users ?? '-' ?></div></div>
            <div class="form-group"><label class="form-label">Limite Tickets/mês</label><div class="sidebar-value"><?= $plan->max_tickets_month ?? '-' ?></div></div>
            <div class="form-group"><label class="form-label">SLA</label><div class="sidebar-value"><?= ($plan->has_sla ?? 0) ? '✅ Sim' : '❌ Não' ?></div></div>
            <div class="form-group"><label class="form-label">White-Label</label><div class="sidebar-value"><?= ($plan->has_whitelabel ?? 0) ? '✅ Sim' : '❌ Não' ?></div></div>
        </div>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">Links Rápidos</div>
    <div class="card-body d-flex gap-1" style="flex-wrap:wrap;">
        <a href="/settings/departments" class="btn btn-outline"><i class="fas fa-sitemap"></i> Departamentos</a>
        <a href="/settings/users" class="btn btn-outline"><i class="fas fa-users-cog"></i> Usuários</a>
        <a href="/settings/sla" class="btn btn-outline"><i class="fas fa-clock"></i> Políticas SLA</a>
        <a href="/admin/branding" class="btn btn-outline"><i class="fas fa-palette"></i> Personalização</a>
        <?php if (\Core\Auth::isSuperAdmin() || \Core\Auth::isPartnerAdmin()): ?>
        <a href="/admin/licenses" class="btn btn-outline"><i class="fas fa-key"></i> Licenças</a>
        <?php endif; ?>
    </div>
</div>
