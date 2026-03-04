<?php
$pageTitle = $user ? 'Alterar Atendente' : 'Novo Atendente';
$activeMenu = 'admin-users';
$isEdit = (bool)$user;

// Buscar departamentos vinculados ao usuário
$userDepts = [];
if ($isEdit) {
    $deptRows = \Core\Database::fetchAll("SELECT department_id FROM department_users WHERE user_id = ?", [$user->id]);
    foreach ($deptRows as $dr) $userDepts[] = $dr->department_id;
}

// Buscar grupos de permissões
$permGroups = [];
try {
    $permGroups = \Core\Database::fetchAll("SELECT * FROM permission_groups WHERE tenant_id = ? ORDER BY name", [\Core\Auth::tenantId()]);
} catch (\Throwable $e) {}
?>

<style>
.user-form-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;margin-bottom:0}
.user-form-tab{padding:10px 24px;font-size:14px;font-weight:500;color:#666;cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.user-form-tab:hover{color:#333}
.user-form-tab.active{color:var(--primary,#DC3545);border-bottom-color:var(--primary,#DC3545)}
.user-form-panel{display:none}
.user-form-panel.active{display:block}
.form-row-inline{display:flex;align-items:flex-start;margin-bottom:16px;min-height:38px}
.form-row-inline .form-label-side{width:180px;min-width:180px;text-align:right;padding-right:20px;padding-top:8px;font-size:13px;color:#555;font-weight:500}
.form-row-inline .form-field{flex:1;max-width:420px}
.form-row-inline .form-field-wide{flex:1;max-width:860px}
.form-check-inline{display:flex;align-items:center;gap:8px;padding:4px 0}
.form-check-inline label{font-size:13px;color:#444;cursor:pointer;user-select:none}
.form-check-inline input[type="checkbox"]{width:16px;height:16px;accent-color:var(--primary,#3B82F6);cursor:pointer}
.toggle-switch{position:relative;display:inline-block;width:44px;height:24px}
.toggle-switch input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background:#ccc;border-radius:24px;transition:.3s}
.toggle-slider:before{content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s}
.toggle-switch input:checked+.toggle-slider{background:var(--primary,#3B82F6)}
.toggle-switch input:checked+.toggle-slider:before{transform:translateX(20px)}
.toggle-row{display:flex;align-items:center;gap:10px;padding:4px 0}
.dept-list{max-height:300px;overflow-y:auto;border:1px solid #E8E8E8;border-radius:var(--radius,8px);padding:12px 16px}
.dept-item{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f5f5f5}
.dept-item:last-child{border-bottom:none}
.dept-item label{font-size:13px;color:#333;cursor:pointer}
.btn-actions-bar{display:flex;justify-content:space-between;align-items:center;padding:20px 0;border-top:1px solid #E8E8E8;margin-top:24px}
.signature-editor{border:1px solid #E8E8E8;border-radius:var(--radius,8px);overflow:hidden}
.signature-toolbar{display:flex;gap:2px;padding:8px 12px;border-bottom:1px solid #E8E8E8;background:#FAFAFA;flex-wrap:wrap}
.signature-toolbar button{background:none;border:none;padding:6px 8px;cursor:pointer;color:#555;border-radius:4px;font-size:14px}
.signature-toolbar button:hover{background:#E8E8E8;color:#333}
.signature-body{min-height:120px;padding:12px;font-size:13px;outline:none}
.signature-body:empty:before{content:attr(data-placeholder);color:#aaa}
.link-action{color:var(--primary,#3B82F6);text-decoration:none;font-size:13px;cursor:pointer}
.link-action:hover{text-decoration:underline}
</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $isEdit ? 'Alterar Atendente' : 'Novo Atendente' ?></h1>
</div>

<?php if ($isEdit): ?>
<form id="deleteForm" method="POST" action="/settings/users/<?= $user->id ?>/delete" style="display:none">
    <input type="hidden" name="_method" value="DELETE">
</form>
<?php endif; ?>

<form method="POST" action="/settings/users" id="userForm">
    <?php if ($isEdit): ?>
    <input type="hidden" name="id" value="<?= $user->id ?>">
    <?php endif; ?>

    <div class="card">
        <div class="card-body" style="padding:0">
            <!-- Tabs -->
            <div class="user-form-tabs" style="padding:0 24px">
                <button type="button" class="user-form-tab active" onclick="switchTab(this,'info')">Informações</button>
                <button type="button" class="user-form-tab" onclick="switchTab(this,'departments')">Departamentos</button>
            </div>

            <!-- Tab: Informações -->
            <div class="user-form-panel active" id="panel-info" style="padding:24px">

                <!-- Nome -->
                <div class="form-row-inline">
                    <div class="form-label-side">Nome:</div>
                    <div class="form-field">
                        <input type="text" name="name" class="form-control" value="<?= e($user->name ?? '') ?>" required>
                    </div>
                </div>

                <!-- Email -->
                <div class="form-row-inline">
                    <div class="form-label-side">Email:</div>
                    <div class="form-field">
                        <?php if ($isEdit): ?>
                            <div style="padding-top:8px;font-size:13px">
                                <?= e($user->email) ?> – <a href="#" class="link-action" onclick="event.preventDefault();var r=document.getElementById('emailEditRow');r.style.display=r.style.display==='none'?'flex':'none'">Alterar Email</a>
                            </div>
                        <?php else: ?>
                            <input type="email" name="email" class="form-control" value="" required>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($isEdit): ?>
                <div class="form-row-inline" id="emailEditRow" style="display:none">
                    <div class="form-label-side">Novo Email:</div>
                    <div class="form-field">
                        <input type="email" name="email" class="form-control" value="<?= e($user->email) ?>">
                    </div>
                </div>

                <div class="form-row-inline">
                    <div class="form-label-side"></div>
                    <div class="form-field">
                        <a href="#" class="link-action" onclick="event.preventDefault();var r=document.getElementById('passwordRow');r.style.display=r.style.display==='none'?'flex':'none'">Alterar Senha</a>
                    </div>
                </div>

                <div class="form-row-inline" id="passwordRow" style="display:none">
                    <div class="form-label-side">Nova Senha:</div>
                    <div class="form-field">
                        <input type="password" name="password" class="form-control" minlength="6" placeholder="Mínimo 6 caracteres">
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!$isEdit): ?>
                <div class="form-row-inline">
                    <div class="form-label-side"></div>
                    <div class="form-field">
                        <div class="form-check-inline" style="margin-bottom:6px">
                            <input type="checkbox" name="send_validation_email" value="1" id="chkValidation" checked>
                            <label for="chkValidation">Enviar email para validação de cadastro</label>
                        </div>
                        <div class="form-check-inline">
                            <input type="checkbox" name="allow_set_password" value="1" id="chkSetPwd" checked>
                            <label for="chkSetPwd">Permitir ao atendente definir sua senha ao validar seu email</label>
                        </div>
                    </div>
                </div>

                <div class="form-row-inline" id="passwordCreateRow" style="display:none">
                    <div class="form-label-side">Senha:</div>
                    <div class="form-field">
                        <input type="password" name="password" class="form-control" minlength="6" placeholder="Mínimo 6 caracteres" id="passwordCreateInput">
                    </div>
                </div>
                <?php endif; ?>

                <!-- Políticas de Acesso -->
                <div class="form-row-inline">
                    <div class="form-label-side">Políticas de Acesso:</div>
                    <div class="form-field">
                        <div class="form-check-inline" style="margin-bottom:6px">
                            <input type="checkbox" name="is_admin" value="1" id="chkAdmin" <?= ($user->is_admin ?? 0) ? 'checked' : '' ?>>
                            <label for="chkAdmin">Herdar permissões de administrador</label>
                        </div>
                        <div class="form-check-inline" style="margin-bottom:8px">
                            <input type="checkbox" name="financial_access" value="1" id="chkFinancial" <?= ($user->financial_access ?? 0) ? 'checked' : '' ?>>
                            <label for="chkFinancial">Acesso Financeiro</label>
                        </div>
                        <div class="toggle-row" style="margin-bottom:8px">
                            <label class="toggle-switch">
                                <input type="checkbox" name="is_active" value="1" <?= ($user->is_active ?? 1) ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                            <span style="font-size:13px;color:#444">Conta ativa</span>
                        </div>
                        <div class="form-check-inline" style="opacity:0.6">
                            <input type="checkbox" name="is_trainee" value="1" id="chkTrainee" <?= ($user->is_trainee ?? 0) ? 'checked' : '' ?>>
                            <label for="chkTrainee">Trainee <i class="fas fa-graduation-cap" style="font-size:11px;color:#999"></i></label>
                        </div>
                    </div>
                </div>

                <!-- Apelido no Chat -->
                <div class="form-row-inline">
                    <div class="form-label-side">Apelido no Chat:</div>
                    <div class="form-field">
                        <input type="text" name="chat_nickname" class="form-control" value="<?= e($user->chat_nickname ?? '') ?>">
                    </div>
                </div>

                <!-- Status no Chat ao Entrar -->
                <div class="form-row-inline">
                    <div class="form-label-side">Status no Chat ao Entrar:</div>
                    <div class="form-field">
                        <select name="chat_status" class="form-control">
                            <option value="online" <?= ($user->chat_status ?? 'online') === 'online' ? 'selected' : '' ?>>Online</option>
                            <option value="offline" <?= ($user->chat_status ?? '') === 'offline' ? 'selected' : '' ?>>Offline</option>
                            <option value="away" <?= ($user->chat_status ?? '') === 'away' ? 'selected' : '' ?>>Ausente</option>
                        </select>
                    </div>
                </div>

                <!-- Assinatura no Email -->
                <div class="form-row-inline">
                    <div class="form-label-side">Assinatura no Email:</div>
                    <div class="form-field-wide">
                        <div class="signature-editor">
                            <div class="signature-toolbar">
                                <button type="button" onclick="execCmd('bold')" title="Negrito"><b>B</b></button>
                                <button type="button" onclick="execCmd('italic')" title="Itálico"><i style="font-style:italic">i</i></button>
                                <button type="button" onclick="execCmd('underline')" title="Sublinhado"><u>U</u></button>
                                <button type="button" onclick="execFontSize()" title="Tamanho"><b>A</b><span style="font-size:10px">:</span></button>
                                <button type="button" onclick="execCmd('justifyLeft')" title="Alinhar esquerda"><i class="fas fa-align-left"></i></button>
                                <button type="button" onclick="execCmd('justifyCenter')" title="Centralizar"><i class="fas fa-align-center"></i></button>
                                <button type="button" onclick="execCmd('insertOrderedList')" title="Lista ordenada"><i class="fas fa-list-ol"></i></button>
                                <button type="button" onclick="execCmd('formatBlock','blockquote')" title="Citação"><i class="fas fa-paragraph"></i></button>
                                <button type="button" onclick="insertLink()" title="Link"><i class="fas fa-link"></i></button>
                                <button type="button" onclick="insertImage()" title="Imagem"><i class="fas fa-image"></i></button>
                                <button type="button" onclick="insertHR()" title="Mais opções"><i class="fas fa-plus"></i>:</button>
                            </div>
                            <div class="signature-body" contenteditable="true" id="signatureEditor" data-placeholder="Digite algo"><?= $user->email_signature ?? '' ?></div>
                        </div>
                        <input type="hidden" name="email_signature" id="signatureInput">
                    </div>
                </div>

                <!-- Grupo de Permissões -->
                <div class="form-row-inline">
                    <div class="form-label-side">Grupo de Permissões:</div>
                    <div class="form-field">
                        <select name="permission_group_id" class="form-control">
                            <option value="">Grupo Padrão</option>
                            <?php foreach ($permGroups as $pg): ?>
                            <option value="<?= $pg->id ?>" <?= ($user->permission_group_id ?? '') == $pg->id ? 'selected' : '' ?>><?= e($pg->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Idioma -->
                <div class="form-row-inline">
                    <div class="form-label-side">Idioma:</div>
                    <div class="form-field">
                        <select name="language" class="form-control">
                            <option value="" <?= empty($user->language ?? '') ? 'selected' : '' ?>>Padrão da Conta</option>
                            <option value="pt_BR" <?= ($user->language ?? '') === 'pt_BR' ? 'selected' : '' ?>>Português (Brasil)</option>
                            <option value="en" <?= ($user->language ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                            <option value="es" <?= ($user->language ?? '') === 'es' ? 'selected' : '' ?>>Español</option>
                        </select>
                    </div>
                </div>

            </div>

            <!-- Tab: Departamentos -->
            <div class="user-form-panel" id="panel-departments" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina em quais departamentos este atendente irá atuar:</p>

                <div class="form-row-inline">
                    <div class="form-label-side">Filtro:</div>
                    <div class="form-field">
                        <input type="text" class="form-control" id="deptFilter" placeholder="Buscar..." oninput="filterDepts()">
                    </div>
                </div>

                <div style="max-width:660px;margin-left:200px">
                    <div class="dept-list" id="deptList">
                        <?php if (empty($departments)): ?>
                            <p style="color:#999;font-size:13px;text-align:center;padding:20px 0">Nenhum departamento cadastrado.</p>
                        <?php else: ?>
                            <?php foreach ($departments as $dept): ?>
                            <div class="dept-item" data-name="<?= strtolower(e($dept->name)) ?>">
                                <input type="checkbox" name="departments[]" value="<?= $dept->id ?>" id="dept_<?= $dept->id ?>"
                                    <?= in_array($dept->id, $userDepts) ? 'checked' : '' ?>
                                    style="width:16px;height:16px;accent-color:var(--primary,#3B82F6);cursor:pointer">
                                <label for="dept_<?= $dept->id ?>"><?= e($dept->name) ?></label>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Bottom action bar -->
    <div class="btn-actions-bar">
        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 24px;font-size:14px">
            <?= $isEdit ? 'Salvar Atendente' : 'Criar Atendente' ?>
        </button>
        <div style="display:flex;gap:8px">
            <?php if ($isEdit): ?>
            <button type="button" class="btn" style="background:#DC3545;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 16px;font-size:14px" onclick="if(confirm('Tem certeza que deseja excluir este atendente?')) document.getElementById('deleteForm').submit()">Excluir</button>
            <?php endif; ?>
            <a href="/settings/users" class="btn btn-outline" style="padding:8px 16px;font-size:14px">Cancelar</a>
        </div>
    </div>
</form>

<script>
function switchTab(btn, tab) {
    document.querySelectorAll('.user-form-tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.user-form-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
}

function filterDepts() {
    var q = document.getElementById('deptFilter').value.toLowerCase();
    document.querySelectorAll('.dept-item').forEach(function(item) {
        item.style.display = item.getAttribute('data-name').includes(q) ? 'flex' : 'none';
    });
}

// Signature editor commands
function execCmd(cmd, val) {
    document.execCommand(cmd, false, val || null);
    document.getElementById('signatureEditor').focus();
}
function execFontSize() {
    var size = prompt('Tamanho (1-7):', '3');
    if (size) document.execCommand('fontSize', false, size);
}
function insertLink() {
    var url = prompt('URL:', 'https://');
    if (url) document.execCommand('createLink', false, url);
}
function insertImage() {
    var url = prompt('URL da imagem:', 'https://');
    if (url) document.execCommand('insertImage', false, url);
}
function insertHR() {
    document.execCommand('insertHorizontalRule');
}

// Sync signature before submit
document.getElementById('userForm').addEventListener('submit', function() {
    document.getElementById('signatureInput').value = document.getElementById('signatureEditor').innerHTML;
});

<?php if (!$isEdit): ?>
// Toggle password field based on "allow set password" checkbox
function togglePasswordCreate() {
    var checked = document.getElementById('chkSetPwd').checked;
    var row = document.getElementById('passwordCreateRow');
    var input = document.getElementById('passwordCreateInput');
    if (checked) {
        row.style.display = 'none';
        if (input) input.removeAttribute('required');
    } else {
        row.style.display = 'flex';
        if (input) input.setAttribute('required', 'required');
    }
}
document.getElementById('chkSetPwd').addEventListener('change', togglePasswordCreate);
togglePasswordCreate();
<?php endif; ?>
</script>
