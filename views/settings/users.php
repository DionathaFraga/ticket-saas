<?php $pageTitle = 'Atendentes'; $activeMenu = 'admin-users'; ?>
<style>.user-name-link:hover{text-decoration:underline!important;color:var(--primary,#DC3545)!important}</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Atendentes</h1>
    <div class="d-flex gap-1 align-center">
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                Ordenar por <i class="fas fa-chevron-down" style="font-size:9px"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="?order=name" class="dropdown-item">Nome</a>
                <a href="?order=email" class="dropdown-item">Email</a>
                <a href="?order=last_login" class="dropdown-item">Ultimo Login</a>
            </div>
        </div>
        <a href="/settings/users/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Criar Atendente</a>
    </div>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Email</th>
                <th>Perfil</th>
                <th>Último Login</th>
                <th style="width:140px;text-align:right">Opções</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $roleLabels = [
                'superadmin' => ['Super Admin', '#7C3AED'],
                'admin' => ['Admin', '#2563EB'],
                'partner_admin' => ['Parceiro', '#0891B2'],
                'agent' => ['Atendente', '#059669'],
                'client' => ['Cliente', '#6B7280'],
            ];
            ?>
            <?php foreach ($users as $u): ?>
            <?php $rl = $roleLabels[$u->role] ?? [$u->role, '#999']; ?>
            <tr style="<?= !$u->is_active ? 'color:#bbb' : '' ?>">
                <td>
                    <a href="/settings/users/<?= $u->id ?>/edit" class="user-name-link" style="color:<?= !$u->is_active ? '#bbb' : '#333' ?>;text-decoration:none;font-weight:500"><?= e($u->name) ?></a>
                    <?php if (!$u->is_active): ?>
                    <span style="background:#FEE2E2;color:#DC2626;padding:1px 6px;border-radius:8px;font-size:10px;margin-left:4px">Inativo</span>
                    <?php endif; ?>
                </td>
                <td style="<?= !$u->is_active ? 'color:#bbb' : '' ?>"><?= e($u->email) ?></td>
                <td>
                    <span style="background:<?= $rl[1] ?>;color:#fff;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600"><?= $rl[0] ?></span>
                </td>
                <td class="text-sm"><?= $u->last_login_at ? date('d/m/Y H:i', strtotime($u->last_login_at)) : '<span style="color:#999">Nunca</span>' ?></td>
                <td style="text-align:right;white-space:nowrap">
                    <?php if ($u->role === 'superadmin'): ?>
                    <span title="O atendente é o proprietário da conta" style="cursor:help;margin-right:4px"><i class="fas fa-cog" style="color:#555"></i></span>
                    <?php endif; ?>
                    <?php if (in_array($u->role, ['admin','superadmin'])): ?>
                    <span title="O atendente possui permissões de administrador" style="cursor:help;margin-right:4px"><i class="fas fa-user-shield" style="color:#555"></i></span>
                    <?php endif; ?>
                    <div class="dropdown" style="display:inline-block">
                        <button class="btn btn-outline btn-sm" onclick="event.stopPropagation();this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                            Mais <i class="fas fa-chevron-down" style="font-size:8px"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right" style="min-width:260px">
                            <a href="/settings/users/<?= $u->id ?>/edit" class="dropdown-item"><i class="fas fa-edit" style="width:18px"></i> Editar</a>
                            <div style="border-top:1px solid #eee;margin:4px 0"></div>
                            <a href="/tickets?agent=<?= $u->id ?>&from=admin-users" class="dropdown-item"><i class="fas fa-ticket-alt" style="width:18px"></i> Chamados vinculados</a>
                            <a href="/tickets?agent=<?= $u->id ?>&status=open&from=admin-users" class="dropdown-item"><i class="fas fa-folder-open" style="width:18px"></i> Chamados vinculados (abertos)</a>
                            <a href="/tickets?agent=<?= $u->id ?>&status=closed&from=admin-users" class="dropdown-item"><i class="fas fa-comments" style="width:18px"></i> Atendimentos vinculados</a>
                            <div style="border-top:1px solid #eee;margin:4px 0"></div>
                            <a href="#" class="dropdown-item" onclick="event.preventDefault();openPasswordModal(<?= $u->id ?>, '<?= e(addslashes($u->name)) ?>')"><i class="fas fa-lock" style="width:18px"></i> Alterar Senha</a>
                            <a href="/settings/users/<?= $u->id ?>/log" class="dropdown-item"><i class="fas fa-list-alt" style="width:18px"></i> Log de Acessos</a>
                            <a href="/settings/users/<?= $u->id ?>/sessions" class="dropdown-item"><i class="fas fa-desktop" style="width:18px"></i> Sessões Recentes</a>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Alterar Senha -->
<div id="passwordModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:12px;padding:28px;width:420px;max-width:90vw;box-shadow:0 20px 60px rgba(0,0,0,.3)">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
            <h3 style="margin:0;font-size:18px"><i class="fas fa-lock" style="color:var(--primary,#DC3545);margin-right:8px"></i>Alterar Senha</h3>
            <button onclick="closePasswordModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#999">&times;</button>
        </div>
        <p style="margin:0 0 16px;color:#666;font-size:13px">Alterando senha de: <strong id="pwUserName"></strong></p>
        <form method="POST" action="/settings/users/password" id="passwordForm">
            <input type="hidden" name="user_id" id="pwUserId">
            <div class="form-group mb-2">
                <label class="form-label"><strong>Nova Senha *</strong></label>
                <input type="password" name="new_password" id="pwNew" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
            </div>
            <div class="form-group mb-2">
                <label class="form-label"><strong>Confirmar Senha *</strong></label>
                <input type="password" name="confirm_password" id="pwConfirm" class="form-control" required minlength="6" placeholder="Repita a senha">
            </div>
            <div id="pwError" style="display:none;color:#DC2626;font-size:12px;margin-bottom:8px"><i class="fas fa-exclamation-circle"></i> <span></span></div>
            <div style="display:flex;gap:8px;margin-top:16px">
                <button type="submit" class="btn btn-primary" style="flex:1"><i class="fas fa-save"></i> Salvar</button>
                <button type="button" class="btn btn-outline" onclick="closePasswordModal()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu.show').forEach(function(m) { m.classList.remove('show'); });
    }
});

function openPasswordModal(userId, userName) {
    document.getElementById('pwUserId').value = userId;
    document.getElementById('pwUserName').textContent = userName;
    document.getElementById('pwNew').value = '';
    document.getElementById('pwConfirm').value = '';
    document.getElementById('pwError').style.display = 'none';
    document.getElementById('passwordModal').style.display = 'flex';
    document.getElementById('pwNew').focus();
}

function closePasswordModal() {
    document.getElementById('passwordModal').style.display = 'none';
}

// Fechar ao clicar fora
document.getElementById('passwordModal').addEventListener('click', function(e) {
    if (e.target === this) closePasswordModal();
});

// Validar senhas antes de enviar
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    var pw = document.getElementById('pwNew').value;
    var cf = document.getElementById('pwConfirm').value;
    var err = document.getElementById('pwError');
    if (pw.length < 6) {
        e.preventDefault();
        err.querySelector('span').textContent = 'A senha deve ter no mínimo 6 caracteres.';
        err.style.display = 'block';
        return;
    }
    if (pw !== cf) {
        e.preventDefault();
        err.querySelector('span').textContent = 'As senhas não conferem.';
        err.style.display = 'block';
        return;
    }
});

// ESC fecha modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePasswordModal();
});
</script>
