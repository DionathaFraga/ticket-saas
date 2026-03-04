<?php $pageTitle = 'Parceiro: ' . e($partner->name); $activeMenu = 'partners'; 
$usage = \Core\Tenant::licenseUsage($partner->id);
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= e($partner->name) ?></h1>
    <div class="d-flex gap-1">
        <a href="/admin/partners/<?= $partner->id ?>/edit" class="btn btn-outline"><i class="fas fa-edit"></i> Editar</a>
        <a href="/admin/partners" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
    </div>
</div>

<div class="grid-2 mb-2">
    <!-- Info Card -->
    <div class="card">
        <div class="card-header">Dados do Parceiro</div>
        <div class="card-body">
            <div class="info-row"><span class="info-label" style="width:140px">Nome:</span><span class="info-value"><?= e($partner->name) ?></span></div>
            <div class="info-row"><span class="info-label" style="width:140px">Subdomínio:</span><span class="info-value">
                <?php if (!empty($partner->domain)): ?>
                <a href="https://<?= e($partner->domain) ?>" target="_blank" style="color:#3B82F6"><?= e($partner->domain) ?></a>
                <button type="button" class="btn btn-outline btn-sm" style="margin-left:8px;font-size:11px;padding:2px 8px" onclick="navigator.clipboard.writeText('https://<?= e($partner->domain) ?>');this.textContent='Copiado!'"><i class="fas fa-copy"></i></button>
                <?php else: ?><span class="text-muted">Não configurado</span><?php endif; ?>
            </span></div>
            <div class="info-row"><span class="info-label" style="width:140px">Slug:</span><span class="info-value"><?= e($partner->slug) ?></span></div>
            <div class="info-row"><span class="info-label" style="width:140px">Plano:</span><span class="info-value"><span class="badge bg-info"><?= e($partner->plan_name ?? '-') ?></span></span></div>
            <div class="info-row"><span class="info-label" style="width:140px">Status:</span><span class="info-value">
                <?php $sc = ['active'=>'bg-success','suspended'=>'bg-warning','trial'=>'bg-info','expired'=>'bg-danger']; ?>
                <span class="badge <?= $sc[$partner->status] ?? 'bg-secondary' ?>"><?= ucfirst($partner->status) ?></span>
                <form method="POST" action="/admin/partners/<?= $partner->id ?>/status" style="display:inline;margin-left:8px">
                    <?= csrf_field() ?>
                    <?php if ($partner->status === 'active'): ?>
                    <input type="hidden" name="status" value="suspended">
                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;color:#F59E0B" onclick="return confirm('Suspender parceiro?')"><i class="fas fa-pause"></i> Suspender</button>
                    <?php else: ?>
                    <input type="hidden" name="status" value="active">
                    <button type="submit" class="btn btn-outline btn-sm" style="font-size:11px;color:#10B981"><i class="fas fa-play"></i> Ativar</button>
                    <?php endif; ?>
                </form>
            </span></div>
            <div class="info-row"><span class="info-label" style="width:140px">Criado em:</span><span class="info-value"><?= formatDate($partner->created_at, 'd/m/Y H:i') ?></span></div>
        </div>
    </div>

    <!-- License Quota Card -->
    <div class="card">
        <div class="card-header">Controle de Licenças</div>
        <div class="card-body">
            <?php
            $pct = $usage['max'] > 0 ? round(($usage['used'] / $usage['max']) * 100) : 0;
            $barColor = $pct >= 90 ? '#EF4444' : ($pct >= 70 ? '#F59E0B' : '#10B981');
            ?>
            <div style="text-align:center;margin-bottom:20px">
                <div style="font-size:48px;font-weight:700;color:<?= $barColor ?>"><?= $usage['used'] ?></div>
                <div style="font-size:14px;color:#777">de <?= $usage['max'] ?: '∞' ?> licenças usadas</div>
                <?php if ($usage['max'] > 0): ?>
                <div style="background:#E5E7EB;border-radius:6px;height:10px;width:100%;margin-top:12px">
                    <div style="background:<?= $barColor ?>;border-radius:6px;height:10px;width:<?= min(100,$pct) ?>%"></div>
                </div>
                <div style="font-size:13px;color:#777;margin-top:6px"><?= $usage['available'] ?> disponíveis</div>
                <?php endif; ?>
            </div>

            <form method="POST" action="/admin/partners/<?= $partner->id ?>/licenses" style="display:flex;gap:8px;align-items:flex-end">
                <?= csrf_field() ?>
                <div style="flex:1">
                    <label class="form-label">Ajustar limite de licenças</label>
                    <input type="number" name="max_licenses" class="form-control" value="<?= (int)($partner->max_licenses ?? 0) ?>" min="0">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar</button>
            </form>
            <small style="color:#888;font-size:12px;margin-top:8px;display:block">0 = ilimitado. Aumente quando o parceiro comprar mais licenças.</small>
        </div>
    </div>
</div>

<!-- Users -->
<div class="card mb-2">
    <div class="card-header">Usuários do Parceiro (<?= count($users) ?>)</div>
    <div class="table-container">
        <table class="data-table">
            <thead><tr><th>Nome</th><th>Email</th><th>Papel</th><th>Último Login</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u->name) ?></td>
                    <td><?= e($u->email) ?></td>
                    <td><span class="badge bg-info"><?= e($u->role) ?></span></td>
                    <td class="text-sm"><?= $u->last_login_at ? formatDate($u->last_login_at, 'd/m/Y H:i') : 'Nunca' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Sub-Tenants (clients created by partner) -->
<div class="card mb-2">
    <div class="card-header">Clientes do Parceiro (<?= count($subTenants) ?>)</div>
    <div class="table-container">
        <table class="data-table">
            <thead><tr><th>Nome</th><th>Plano</th><th>Licença</th><th>Expira em</th><th>Status</th></tr></thead>
            <tbody>
                <?php if (empty($subTenants)): ?>
                <tr><td colspan="5" class="text-center text-muted" style="padding:20px">Nenhum cliente criado pelo parceiro.</td></tr>
                <?php endif; ?>
                <?php foreach ($subTenants as $st): ?>
                <tr>
                    <td><strong><?= e($st->name) ?></strong><br><small class="text-muted"><?= e($st->slug) ?></small></td>
                    <td><span class="badge bg-info"><?= e($st->plan_name ?? '-') ?></span></td>
                    <td><span class="badge <?= ($st->license_status ?? '') === 'active' ? 'bg-success' : 'bg-danger' ?>"><?= ucfirst($st->license_status ?? 'sem licença') ?></span></td>
                    <td><?= !empty($st->expires_at) ? formatDate($st->expires_at, 'd/m/Y') : 'Sem prazo' ?></td>
                    <td><span class="badge <?= $st->status === 'active' ? 'bg-success' : 'bg-danger' ?>"><?= ucfirst($st->status) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Licenses -->
<div class="card mb-2">
    <div class="card-header">Licenças Emitidas (<?= count($licenses) ?>)</div>
    <div class="table-container">
        <table class="data-table">
            <thead><tr><th>Chave</th><th>Tenant</th><th>Tipo</th><th>Status</th><th>Expira</th></tr></thead>
            <tbody>
                <?php if (empty($licenses)): ?>
                <tr><td colspan="5" class="text-center text-muted" style="padding:20px">Nenhuma licença emitida.</td></tr>
                <?php endif; ?>
                <?php foreach ($licenses as $l): ?>
                <tr>
                    <td><code style="font-size:11px"><?= e($l->license_key) ?></code></td>
                    <td><?= e($l->tenant_name ?? '-') ?></td>
                    <td><span class="badge bg-secondary"><?= ucfirst($l->type) ?></span></td>
                    <td><span class="badge <?= $l->status === 'active' ? 'bg-success' : 'bg-danger' ?>"><?= ucfirst($l->status) ?></span></td>
                    <td><?= $l->expires_at ? formatDate($l->expires_at, 'd/m/Y') : 'Sem prazo' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.info-row{display:flex;margin-bottom:12px;font-size:14px}
.info-label{text-align:right;padding-right:12px;color:#777;flex-shrink:0}
.info-value{color:#333;flex:1}
</style>
