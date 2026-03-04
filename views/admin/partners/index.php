<?php $pageTitle = 'Parceiros'; $activeMenu = 'partners'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Parceiros Revendedores</h1>
    <a href="/admin/partners/create" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Parceiro</a>
</div>

<div class="card">
    <div class="table-container">
        <table class="data-table">
            <thead><tr><th>Nome</th><th>Subdomínio</th><th>Plano</th><th>Licenças</th><th>Status</th><th>Criado em</th><th>Ações</th></tr></thead>
            <tbody>
                <?php if (empty($partners)): ?>
                <tr><td colspan="7" class="text-center text-muted" style="padding:40px">Nenhum parceiro cadastrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($partners as $p): ?>
                <tr>
                    <td><strong><?= e($p->name) ?></strong></td>
                    <td>
                        <?php if (!empty($p->domain)): ?>
                        <a href="https://<?= e($p->domain) ?>" target="_blank" style="font-size:13px;color:#3B82F6"><?= e($p->domain) ?></a>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-info"><?= e($p->plan_name ?? '-') ?></span></td>
                    <td>
                        <?php
                        $used = (int)($p->license_count ?? 0);
                        $max = (int)($p->max_licenses ?? 0);
                        $pct = $max > 0 ? round(($used / $max) * 100) : 0;
                        $barColor = $pct >= 90 ? '#EF4444' : ($pct >= 70 ? '#F59E0B' : '#10B981');
                        ?>
                        <div style="font-size:13px;font-weight:600"><?= $used ?> / <?= $max ?: '∞' ?></div>
                        <?php if ($max > 0): ?>
                        <div style="background:#E5E7EB;border-radius:4px;height:6px;width:80px;margin-top:3px">
                            <div style="background:<?= $barColor ?>;border-radius:4px;height:6px;width:<?= min(100,$pct) ?>%"></div>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php $statusColors = ['active'=>'bg-success','suspended'=>'bg-warning','trial'=>'bg-info','expired'=>'bg-danger']; ?>
                        <span class="badge <?= $statusColors[$p->status] ?? 'bg-secondary' ?>"><?= ucfirst($p->status) ?></span>
                    </td>
                    <td class="text-sm"><?= formatDate($p->created_at, 'd/m/Y') ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="/admin/partners/<?= $p->id ?>" class="btn btn-outline btn-sm"><i class="fas fa-eye"></i></a>
                            <a href="/admin/partners/<?= $p->id ?>/edit" class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
