<?php $pageTitle = 'Meus Clientes'; $activeMenu = 'partner-clients'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Meus Clientes</h1>
    <a href="/partner/clients/create" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Cliente</a>
</div>

<?php if (!empty($usage)): ?>
<div class="d-flex gap-1 mb-2">
    <div class="card" style="flex:1;text-align:center;padding:16px">
        <div style="font-size:28px;font-weight:700;color:var(--primary,#DC3545)"><?= $usage['used'] ?></div>
        <div style="font-size:12px;color:#888">Licenças Usadas</div>
    </div>
    <div class="card" style="flex:1;text-align:center;padding:16px">
        <div style="font-size:28px;font-weight:700;color:#10B981"><?= $usage['max'] ?: '∞' ?></div>
        <div style="font-size:12px;color:#888">Limite Total</div>
    </div>
    <div class="card" style="flex:1;text-align:center;padding:16px">
        <div style="font-size:28px;font-weight:700;color:#3B82F6"><?= $usage['available'] ?></div>
        <div style="font-size:12px;color:#888">Disponíveis</div>
    </div>
    <div class="card" style="flex:1;text-align:center;padding:16px">
        <div style="font-size:28px;font-weight:700;color:#F59E0B"><?= count(array_filter($clients, fn($c) => ($c->status ?? '') === 'trial')) ?></div>
        <div style="font-size:12px;color:#888">Em Trial</div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Plano</th>
                    <th>Status</th>
                    <th>Trial</th>
                    <th>Usuários</th>
                    <th>Chamados</th>
                    <th>Criado em</th>
                    <th style="width:180px">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clients)): ?>
                <tr><td colspan="8" class="text-center" style="padding:40px;color:#888">
                    <i class="fas fa-building" style="font-size:32px;margin-bottom:12px;display:block;color:#DDD"></i>
                    Nenhum cliente cadastrado ainda.<br>
                    <a href="/partner/clients/create" style="color:var(--primary,#DC3545)">Criar primeiro cliente</a>
                </td></tr>
                <?php endif; ?>
                <?php foreach ($clients as $c): ?>
                <?php
                    $isTrial = ($c->status ?? '') === 'trial';
                    $trialExpired = $isTrial && !empty($c->trial_ends_at) && strtotime($c->trial_ends_at) < time();
                    $trialDaysLeft = $isTrial && !empty($c->trial_ends_at) ? max(0, (int)ceil((strtotime($c->trial_ends_at) - time()) / 86400)) : 0;
                ?>
                <tr>
                    <td>
                        <strong><?= e($c->name) ?></strong>
                        <?php if (!empty($c->domain)): ?>
                        <br><small style="color:#888"><?= e($c->domain) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-info"><?= e($c->plan_name ?? '-') ?></span></td>
                    <td>
                        <?php
                        $statusMap = [
                            'active' => ['Ativo', 'bg-success'],
                            'trial' => ['Trial', 'bg-warning'],
                            'suspended' => ['Suspenso', 'bg-danger'],
                            'expired' => ['Expirado', 'bg-danger'],
                        ];
                        $st = $statusMap[$c->status] ?? [$c->status, 'bg-secondary'];
                        ?>
                        <span class="badge <?= $st[1] ?>"><?= $st[0] ?></span>
                    </td>
                    <td>
                        <?php if ($isTrial): ?>
                            <?php if ($trialExpired): ?>
                                <span style="color:#EF4444;font-size:12px;font-weight:600"><i class="fas fa-exclamation-circle"></i> Expirado</span>
                            <?php else: ?>
                                <span style="color:#F59E0B;font-size:12px;font-weight:600"><i class="fas fa-clock"></i> <?= $trialDaysLeft ?> dia<?= $trialDaysLeft !== 1 ? 's' : '' ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:#888;font-size:12px">-</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)($c->user_count ?? 0) ?></td>
                    <td><?= (int)($c->ticket_count ?? 0) ?></td>
                    <td style="font-size:12px;color:#888"><?= formatDate($c->created_at, 'd/m/Y') ?></td>
                    <td>
                        <div class="d-flex gap-1" style="flex-wrap:wrap">
                            <a href="/partner/clients/<?= $c->id ?>" class="btn btn-outline btn-sm" title="Ver detalhes"><i class="fas fa-eye"></i></a>
                            <?php if ($c->status === 'active'): ?>
                                <form method="POST" action="/partner/clients/<?= $c->id ?>/status" style="display:inline">
                                    <?= csrf_field() ?><input type="hidden" name="status" value="suspended">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:#EF4444" title="Suspender" onclick="return confirm('Suspender este cliente?')"><i class="fas fa-pause"></i></button>
                                </form>
                            <?php elseif ($c->status === 'suspended'): ?>
                                <form method="POST" action="/partner/clients/<?= $c->id ?>/status" style="display:inline">
                                    <?= csrf_field() ?><input type="hidden" name="status" value="active">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:#10B981" title="Reativar"><i class="fas fa-play"></i></button>
                                </form>
                            <?php elseif ($isTrial): ?>
                                <form method="POST" action="/partner/clients/<?= $c->id ?>/activate" style="display:inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline btn-sm" style="color:#10B981" title="Ativar (encerrar trial)"><i class="fas fa-check-circle"></i></button>
                                </form>
                                <button type="button" class="btn btn-outline btn-sm" style="color:#F59E0B" title="Estender trial" onclick="openExtendModal(<?= $c->id ?>,'<?= e($c->name) ?>',<?= $trialDaysLeft ?>)"><i class="fas fa-clock"></i></button>
                            <?php endif; ?>
                            <form method="POST" action="/partner/clients/<?= $c->id ?>/delete" style="display:inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-outline btn-sm" style="color:#EF4444" title="Excluir" onclick="return confirm('ATENÇÃO: Excluir o cliente \'<?= e(addslashes($c->name)) ?>\' permanentemente?\n\nTodos os dados (chamados, usuários, etc.) serão apagados.\n\nEsta ação NÃO pode ser desfeita!')"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Estender Trial -->
<div id="extendModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;z-index:9999;background:rgba(0,0,0,0.5);align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:12px;width:420px;max-width:95vw;box-shadow:0 8px 32px rgba(0,0,0,0.2)">
        <div style="padding:16px 20px;border-bottom:1px solid #E8E8E8;display:flex;justify-content:space-between;align-items:center">
            <h3 style="margin:0;font-size:16px"><i class="fas fa-clock" style="color:#F59E0B"></i> Estender Trial</h3>
            <button type="button" onclick="document.getElementById('extendModal').style.display='none'" style="border:none;background:none;font-size:20px;cursor:pointer;color:#999">&times;</button>
        </div>
        <form method="POST" id="extendForm" action="">
            <?= csrf_field() ?>
            <div style="padding:20px">
                <p style="margin:0 0 16px;font-size:14px;color:#555">Estender trial de <strong id="extClientName"></strong></p>
                <p style="margin:0 0 16px;font-size:13px;color:#888" id="extCurrentInfo"></p>
                <div class="form-group">
                    <label class="form-label">Adicionar mais quantos dias?</label>
                    <input type="number" name="days" class="form-control" value="7" min="1" max="365" style="max-width:120px">
                </div>
                <div class="d-flex gap-1" style="justify-content:flex-end;margin-top:16px">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('extendModal').style.display='none'">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-clock"></i> Estender</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openExtendModal(id, name, daysLeft) {
    document.getElementById('extendForm').action = '/partner/clients/' + id + '/extend-trial';
    document.getElementById('extClientName').textContent = name;
    document.getElementById('extCurrentInfo').textContent = daysLeft > 0
        ? 'Restam ' + daysLeft + ' dia(s) de trial.'
        : 'Trial expirado.';
    document.getElementById('extendModal').style.display = 'flex';
}
</script>
