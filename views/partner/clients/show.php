<?php $pageTitle = 'Cliente: ' . e($client->name); $activeMenu = 'partner-clients';
$isTrial = ($client->status ?? '') === 'trial';
$trialExpired = $isTrial && !empty($client->trial_ends_at) && strtotime($client->trial_ends_at) < time();
$trialDaysLeft = $isTrial && !empty($client->trial_ends_at) ? max(0, (int)ceil((strtotime($client->trial_ends_at) - time()) / 86400)) : 0;
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= e($client->name) ?></h1>
    <div class="d-flex gap-1">
        <form method="POST" action="/partner/clients/<?= $client->id ?>/delete" style="display:inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline" style="color:#EF4444;border-color:#EF4444" onclick="return confirm('ATENÇÃO: Excluir o cliente \'<?= e(addslashes($client->name)) ?>\' permanentemente?\n\nTodos os dados serão apagados.\nEsta ação NÃO pode ser desfeita!')">
                <i class="fas fa-trash"></i> Excluir
            </button>
        </form>
        <a href="/partner/clients" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
    </div>
</div>

<?php if ($isTrial && $trialExpired): ?>
<div class="alert alert-danger" style="margin-bottom:16px">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Trial expirado!</strong> O cliente não consegue mais acessar o sistema. Ative ou estenda o trial.
</div>
<?php elseif ($isTrial): ?>
<div class="alert alert-warning" style="margin-bottom:16px">
    <i class="fas fa-clock"></i>
    <strong>Em período de teste.</strong> Restam <strong><?= $trialDaysLeft ?> dia(s)</strong> (expira em <?= date('d/m/Y', strtotime($client->trial_ends_at)) ?>).
</div>
<?php endif; ?>

<div class="grid-2 mb-2">
    <!-- Info -->
    <div class="card">
        <div class="card-header">Dados do Cliente</div>
        <div class="card-body">
            <div class="info-row"><span class="info-label">Nome:</span><span class="info-value"><?= e($client->name) ?></span></div>
            <div class="info-row"><span class="info-label">Subdomínio:</span><span class="info-value">
                <?php if (!empty($client->domain)): ?>
                    <a href="https://<?= e($client->domain) ?>" target="_blank" style="color:#3B82F6"><?= e($client->domain) ?></a>
                <?php else: ?>
                    <span style="color:#888">Não configurado</span>
                <?php endif; ?>
            </span></div>
            <div class="info-row"><span class="info-label">Plano:</span><span class="info-value"><span class="badge bg-info"><?= e($client->plan_name ?? '-') ?></span></span></div>
            <div class="info-row"><span class="info-label">Status:</span><span class="info-value">
                <?php
                $sc = ['active'=>'bg-success','trial'=>'bg-warning','suspended'=>'bg-danger','expired'=>'bg-danger'];
                $sl = ['active'=>'Ativo','trial'=>'Trial','suspended'=>'Suspenso','expired'=>'Expirado'];
                ?>
                <span class="badge <?= $sc[$client->status] ?? 'bg-secondary' ?>"><?= $sl[$client->status] ?? $client->status ?></span>
            </span></div>
            <?php if ($isTrial && !empty($client->trial_ends_at)): ?>
            <div class="info-row"><span class="info-label">Trial expira:</span><span class="info-value">
                <strong style="color:<?= $trialExpired ? '#EF4444' : '#F59E0B' ?>"><?= date('d/m/Y', strtotime($client->trial_ends_at)) ?></strong>
            </span></div>
            <?php endif; ?>
            <div class="info-row"><span class="info-label">Chamados:</span><span class="info-value"><?= (int)$ticketCount ?></span></div>
            <div class="info-row"><span class="info-label">Criado em:</span><span class="info-value"><?= formatDate($client->created_at, 'd/m/Y H:i') ?></span></div>
        </div>
    </div>

    <!-- Actions -->
    <div class="card">
        <div class="card-header">Ações</div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:12px">
            <?php if ($isTrial): ?>
                <!-- Ativar -->
                <form method="POST" action="/partner/clients/<?= $client->id ?>/activate" style="display:flex;gap:8px;align-items:flex-end;padding:16px;background:#F0FDF4;border-radius:8px;border:1px solid #BBF7D0">
                    <?= csrf_field() ?>
                    <div style="flex:1">
                        <label class="form-label" style="font-weight:600;color:#166534"><i class="fas fa-check-circle"></i> Ativar Cliente</label>
                        <small style="display:block;color:#888;font-size:12px;margin-bottom:8px">Encerra o trial e ativa a conta permanentemente</small>
                        <label class="form-label" style="font-size:12px">Expiração da licença (opcional):</label>
                        <input type="date" name="expires_at" class="form-control" style="max-width:200px">
                    </div>
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Ativar este cliente?')"><i class="fas fa-check"></i> Ativar</button>
                </form>

                <!-- Estender Trial -->
                <form method="POST" action="/partner/clients/<?= $client->id ?>/extend-trial" style="display:flex;gap:8px;align-items:flex-end;padding:16px;background:#FFFBEB;border-radius:8px;border:1px solid #FDE68A">
                    <?= csrf_field() ?>
                    <div style="flex:1">
                        <label class="form-label" style="font-weight:600;color:#92400E"><i class="fas fa-clock"></i> Estender Trial</label>
                        <small style="display:block;color:#888;font-size:12px;margin-bottom:8px">Adiciona mais dias ao período de teste</small>
                        <div style="display:flex;align-items:center;gap:8px">
                            <input type="number" name="days" class="form-control" value="7" min="1" max="365" style="max-width:80px">
                            <span style="font-size:13px;color:#555">dias</span>
                        </div>
                    </div>
                    <button type="submit" class="btn" style="background:#F59E0B;color:#fff"><i class="fas fa-clock"></i> Estender</button>
                </form>
            <?php endif; ?>

            <?php if ($client->status === 'active'): ?>
                <form method="POST" action="/partner/clients/<?= $client->id ?>/status" style="padding:16px;background:#FEF2F2;border-radius:8px;border:1px solid #FECACA">
                    <?= csrf_field() ?><input type="hidden" name="status" value="suspended">
                    <label class="form-label" style="font-weight:600;color:#991B1B"><i class="fas fa-pause-circle"></i> Suspender Cliente</label>
                    <small style="display:block;color:#888;font-size:12px;margin-bottom:12px">O cliente não poderá acessar o sistema enquanto suspenso</small>
                    <button type="submit" class="btn" style="background:#EF4444;color:#fff" onclick="return confirm('Suspender este cliente?')"><i class="fas fa-pause"></i> Suspender</button>
                </form>
            <?php elseif ($client->status === 'suspended'): ?>
                <form method="POST" action="/partner/clients/<?= $client->id ?>/status" style="padding:16px;background:#F0FDF4;border-radius:8px;border:1px solid #BBF7D0">
                    <?= csrf_field() ?><input type="hidden" name="status" value="active">
                    <label class="form-label" style="font-weight:600;color:#166534"><i class="fas fa-play-circle"></i> Reativar Cliente</label>
                    <small style="display:block;color:#888;font-size:12px;margin-bottom:12px">O cliente voltará a ter acesso ao sistema</small>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-play"></i> Reativar</button>
                </form>
            <?php endif; ?>

            <?php if (!empty($client->domain)): ?>
            <div style="padding:16px;background:#EFF6FF;border-radius:8px;border:1px solid #BFDBFE">
                <label class="form-label" style="font-weight:600;color:#1E40AF"><i class="fas fa-link"></i> Link de Acesso do Cliente</label>
                <div style="display:flex;gap:8px;align-items:center;margin-top:8px">
                    <input type="text" class="form-control" value="https://<?= e($client->domain) ?>" readonly id="clientUrl" style="font-size:13px">
                    <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('clientUrl').value);this.innerHTML='<i class=\'fas fa-check\'></i> Copiado!'"><i class="fas fa-copy"></i> Copiar</button>
                </div>
                <small style="color:#888;font-size:12px;margin-top:4px;display:block">Envie este link para o cliente acessar o sistema</small>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Users -->
<div class="card mb-2">
    <div class="card-header">Usuários do Cliente (<?= count($users) ?>)</div>
    <div class="table-container">
        <table class="data-table">
            <thead><tr><th>Nome</th><th>Email</th><th>Papel</th><th>Último Login</th><th style="width:120px">Ações</th></tr></thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr><td colspan="5" class="text-center" style="padding:20px;color:#888">Nenhum usuário</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u->name) ?></td>
                    <td><?= e($u->email) ?></td>
                    <td><span class="badge bg-info"><?= e($u->role) ?></span></td>
                    <td style="font-size:12px;color:#888"><?= $u->last_login_at ? formatDate($u->last_login_at, 'd/m/Y H:i') : 'Nunca' ?></td>
                    <td>
                        <button type="button" class="btn btn-outline btn-sm" onclick="openResetModal(<?= $u->id ?>,'<?= e(addslashes($u->name)) ?>','<?= e($u->email) ?>')" title="Redefinir senha">
                            <i class="fas fa-key"></i> Senha
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Redefinir Senha -->
<div id="resetPassModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;z-index:9999;background:rgba(0,0,0,0.5);align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:12px;width:440px;max-width:95vw;box-shadow:0 8px 32px rgba(0,0,0,0.2)">
        <div style="padding:16px 20px;border-bottom:1px solid #E8E8E8;display:flex;justify-content:space-between;align-items:center">
            <h3 style="margin:0;font-size:16px"><i class="fas fa-key" style="color:var(--primary,#DC3545)"></i> Redefinir Senha</h3>
            <button type="button" onclick="document.getElementById('resetPassModal').style.display='none'" style="border:none;background:none;font-size:20px;cursor:pointer;color:#999">&times;</button>
        </div>
        <form method="POST" id="resetPassForm" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" id="rpUserId">
            <div style="padding:20px">
                <p style="margin:0 0 4px;font-size:14px;color:#555">Redefinir senha de:</p>
                <p style="margin:0 0 16px;font-size:15px"><strong id="rpUserName"></strong> <span style="color:#888;font-size:12px">(<span id="rpUserEmail"></span>)</span></p>
                <div class="form-group">
                    <label class="form-label">Nova Senha *</label>
                    <div style="display:flex;gap:8px">
                        <div style="position:relative;flex:1">
                            <input type="text" name="new_password" id="rpNewPass" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="rpGeneratePass()" style="white-space:nowrap"><i class="fas fa-magic"></i> Gerar</button>
                    </div>
                </div>
                <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;padding:10px;margin-top:12px">
                    <small style="color:#92400E"><i class="fas fa-info-circle"></i> Informe a nova senha ao usuário. Ele poderá alterar depois no perfil.</small>
                </div>
                <div class="d-flex gap-1" style="justify-content:flex-end;margin-top:16px">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('resetPassModal').style.display='none'">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Redefinir Senha</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openResetModal(userId, name, email) {
    document.getElementById('rpUserId').value = userId;
    document.getElementById('rpUserName').textContent = name;
    document.getElementById('rpUserEmail').textContent = email;
    document.getElementById('rpNewPass').value = '';
    document.getElementById('resetPassForm').action = '/partner/clients/<?= $client->id ?>/reset-password';
    document.getElementById('resetPassModal').style.display = 'flex';
}
function rpGeneratePass() {
    var chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$';
    var pass = '';
    for (var i = 0; i < 10; i++) pass += chars.charAt(Math.floor(Math.random() * chars.length));
    document.getElementById('rpNewPass').value = pass;
}
</script>

<?php if (!empty($license)): ?>
<div class="card">
    <div class="card-header">Licença</div>
    <div class="card-body">
        <div class="info-row"><span class="info-label">Chave:</span><span class="info-value"><code style="font-size:12px"><?= e($license->license_key) ?></code></span></div>
        <div class="info-row"><span class="info-label">Status:</span><span class="info-value"><span class="badge <?= $license->status === 'active' ? 'bg-success' : 'bg-danger' ?>"><?= ucfirst($license->status) ?></span></span></div>
        <div class="info-row"><span class="info-label">Início:</span><span class="info-value"><?= formatDate($license->starts_at, 'd/m/Y') ?></span></div>
        <div class="info-row"><span class="info-label">Expira:</span><span class="info-value"><?= $license->expires_at ? formatDate($license->expires_at, 'd/m/Y') : 'Sem expiração' ?></span></div>
        <?php if (!empty($license->notes)): ?>
        <div class="info-row"><span class="info-label">Obs:</span><span class="info-value"><?= e($license->notes) ?></span></div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<style>
.info-row{display:flex;margin-bottom:12px;font-size:14px}
.info-label{width:140px;text-align:right;padding-right:12px;color:#777;flex-shrink:0}
.info-value{color:#333;flex:1}
</style>
