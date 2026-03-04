<?php $pageTitle = 'Licenças'; $activeMenu = 'licenses'; ?>

<h1 class="page-title">Gestão de Licenças</h1>

<?php if (!\Core\Auth::isSuperAdmin()):
    $usage = \Core\Tenant::licenseUsage(\Core\Auth::tenantId());
    $pct = $usage['max'] > 0 ? round(($usage['used'] / $usage['max']) * 100) : 0;
    $barColor = $pct >= 90 ? '#EF4444' : ($pct >= 70 ? '#F59E0B' : '#10B981');
?>
<div class="card mb-2">
    <div class="card-body" style="display:flex;align-items:center;gap:20px">
        <div><i class="fas fa-key" style="font-size:24px;color:<?= $barColor ?>"></i></div>
        <div style="flex:1">
            <div style="font-size:14px;font-weight:600;margin-bottom:4px">Licenças: <?= $usage['used'] ?> de <?= $usage['max'] ?: '∞' ?> usadas</div>
            <?php if ($usage['max'] > 0): ?>
            <div style="background:#E5E7EB;border-radius:4px;height:8px;width:100%">
                <div style="background:<?= $barColor ?>;border-radius:4px;height:8px;width:<?= min(100,$pct) ?>%"></div>
            </div>
            <div style="font-size:12px;color:#777;margin-top:2px"><?= $usage['available'] ?> disponíveis. Para mais licenças, entre em contato com o administrador.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-icon green"><i class="fas fa-check-circle"></i></div><div class="stat-info"><div class="stat-value"><?= $stats['active'] ?></div><div class="stat-label">Ativas</div></div></div>
    <div class="stat-card"><div class="stat-icon yellow"><i class="fas fa-pause-circle"></i></div><div class="stat-info"><div class="stat-value"><?= $stats['suspended'] ?></div><div class="stat-label">Suspensas</div></div></div>
    <div class="stat-card"><div class="stat-icon red"><i class="fas fa-times-circle"></i></div><div class="stat-info"><div class="stat-value"><?= $stats['expired'] ?></div><div class="stat-label">Expiradas</div></div></div>
    <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-key"></i></div><div class="stat-info"><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total</div></div></div>
</div>

<div class="d-flex justify-between align-center mb-2">
    <div></div>
    <a href="/admin/licenses/create" class="btn btn-primary"><i class="fas fa-plus"></i> Nova Licença</a>
</div>

<div class="card">
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Chave</th>
                    <th>Plano</th>
                    <th>Tipo</th>
                    <th>Tenant</th>
                    <th>Status</th>
                    <th>Início</th>
                    <th>Expiração</th>
                    <?php if (\Core\Auth::isSuperAdmin()): ?><th>Emitida por</th><?php endif; ?>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($licenses as $l): ?>
                <tr>
                    <td><code style="font-size:12px;background:#f5f5f5;padding:2px 6px;border-radius:4px;"><?= e($l->license_key) ?></code></td>
                    <td><span class="badge bg-info"><?= e($l->plan_name ?? '-') ?></span></td>
                    <td><?= $l->type === 'partner' ? '<span class="badge bg-primary">Parceiro</span>' : '<span class="badge bg-secondary">Cliente</span>' ?></td>
                    <td><?= e($l->tenant_name ?? 'Não atribuída') ?></td>
                    <td>
                        <?php $statusMap = ['active'=>'bg-success','suspended'=>'bg-warning','expired'=>'bg-danger','cancelled'=>'bg-dark']; ?>
                        <span class="badge <?= $statusMap[$l->status] ?? 'bg-secondary' ?>"><?= ucfirst($l->status) ?></span>
                    </td>
                    <td class="text-sm"><?= formatDate($l->starts_at, 'd/m/Y') ?></td>
                    <td class="text-sm"><?= $l->expires_at ? formatDate($l->expires_at, 'd/m/Y') : 'Sem expiração' ?></td>
                    <?php if (\Core\Auth::isSuperAdmin()): ?><td class="text-sm"><?= e($l->issuer_name ?? 'Master') ?></td><?php endif; ?>
                    <td>
                        <form method="POST" action="/admin/licenses/<?= $l->id ?>/toggle" style="display:inline;">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm <?= $l->status === 'active' ? 'btn-warning' : 'btn-success' ?>" onclick="return confirm('Tem certeza?')">
                                <?= $l->status === 'active' ? '<i class="fas fa-pause"></i> Suspender' : '<i class="fas fa-play"></i> Ativar' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
