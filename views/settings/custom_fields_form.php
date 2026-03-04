<?php
$isEdit = isset($field) && $field;
$pageTitle = $isEdit ? 'Alterar Campo Personalizado' : 'Novo Campo Personalizado';
$activeMenu = 'admin-fields';

// Decode saved dept selections
$savedDeptTickets = [];
$savedDeptChat = [];
if ($isEdit) {
    try { $savedDeptTickets = json_decode($field->dept_tickets ?? '[]', true) ?: []; } catch (\Throwable $e) {}
    try { $savedDeptChat = json_decode($field->dept_chat ?? '[]', true) ?: []; } catch (\Throwable $e) {}
}

// Field type labels
$fieldTypeLabels = [
    'text' => 'Campo de Texto',
    'textarea' => 'Área de Texto',
    'select' => 'Lista Suspensa',
    'checkbox' => 'Caixa de Seleção',
    'radio' => 'Botão de Rádio',
    'date' => 'Data',
    'number' => 'Número',
];
?>

<style>
.cf-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;margin-bottom:0}
.cf-tab-btn{padding:10px 24px;font-size:14px;font-weight:500;color:#666;cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.cf-tab-btn:hover{color:#333}
.cf-tab-btn.active{color:var(--primary,#DC3545);border-bottom-color:var(--primary,#DC3545)}
.cf-panel{display:none}
.cf-panel.active{display:block}
.form-row-h{display:flex;align-items:flex-start;margin-bottom:16px;min-height:38px}
.form-row-h .lbl{width:180px;min-width:180px;text-align:right;padding-right:20px;padding-top:8px;font-size:13px;color:#555;font-weight:500}
.form-row-h .fld{flex:1;max-width:420px}
.cf-toggle-item{display:flex;align-items:center;gap:10px;padding:10px 0;cursor:pointer;font-size:14px;border-bottom:1px solid #F5F5F5;user-select:none}
.cf-toggle-item:last-child{border-bottom:none}
.toggle-sw{position:relative;display:inline-block;width:44px;height:24px;flex-shrink:0}
.toggle-sw input{opacity:0;width:0;height:0}
.toggle-sl{position:absolute;cursor:pointer;inset:0;background:#CCC;border-radius:24px;transition:.3s}
.toggle-sl:before{content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s}
.toggle-sw input:checked+.toggle-sl{background:var(--primary,#3B82F6)}
.toggle-sw input:checked+.toggle-sl:before{transform:translateX(20px)}
.dept-section{margin-bottom:12px}
.dept-header{display:flex;align-items:center;gap:8px;padding:8px 0;font-size:14px;font-weight:500}
.dept-header input[type="checkbox"]{width:18px;height:18px;accent-color:var(--primary,#3B82F6);cursor:pointer}
.dept-cat{display:flex;align-items:center;gap:8px;padding:4px 0 4px 32px;font-size:13px;color:#444}
.dept-cat input[type="checkbox"]{width:15px;height:15px;accent-color:var(--primary,#3B82F6);cursor:pointer}
.dept-select-all{display:flex;align-items:center;gap:8px;padding:3px 0 3px 32px;font-size:12px;color:#999;cursor:pointer}
.dept-select-all input{width:14px;height:14px;cursor:pointer}
.btn-bar{display:flex;justify-content:space-between;align-items:center;padding:20px 0;border-top:1px solid #E8E8E8;margin-top:24px}
</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $pageTitle ?></h1>
</div>

<?php if ($isEdit): ?>
<form id="deleteForm" method="POST" action="/settings/custom-fields/<?= $field->id ?>/delete" style="display:none"></form>
<?php endif; ?>

<form method="POST" action="/settings/custom-fields" id="cfForm">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $field->id ?>"><?php endif; ?>

    <div class="card">
        <div class="card-body" style="padding:0">
            <div class="cf-tabs" style="padding:0 24px">
                <button type="button" class="cf-tab-btn active" onclick="switchCfTab(this,'info')">Informações</button>
                <button type="button" class="cf-tab-btn" onclick="switchCfTab(this,'display')">Exibição</button>
                <button type="button" class="cf-tab-btn" onclick="switchCfTab(this,'dept-tickets')">Departamentos para Chamados</button>
                <button type="button" class="cf-tab-btn" onclick="switchCfTab(this,'dept-chat')">Departamentos para Chat</button>
                <button type="button" class="cf-tab-btn" onclick="switchCfTab(this,'format')">Formatação</button>
            </div>

            <!-- Tab: Informações -->
            <div class="cf-panel active" id="panel-info" style="padding:24px">
                <div class="form-row-h">
                    <div class="lbl">Nome:</div>
                    <div class="fld">
                        <input type="text" name="name" class="form-control" value="<?= e($field->name ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-row-h">
                    <div class="lbl">Modo de exibição:</div>
                    <div class="fld">
                        <?php if ($isEdit): ?>
                            <span style="padding-top:8px;display:inline-block;font-size:13px"><?= $fieldTypeLabels[$field->field_type ?? 'text'] ?? 'Campo de Texto' ?></span>
                        <?php else: ?>
                            <select name="field_type" class="form-control">
                                <option value="text">Campo de Texto</option>
                                <option value="textarea">Área de Texto</option>
                                <option value="select">Lista Suspensa</option>
                                <option value="checkbox">Caixa de Seleção</option>
                                <option value="radio">Botão de Rádio</option>
                                <option value="date">Data</option>
                                <option value="number">Número</option>
                            </select>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-row-h">
                    <div class="lbl">Ordem de exibição:</div>
                    <div class="fld" style="display:flex;align-items:center;gap:8px">
                        <input type="number" name="sort_order" class="form-control" value="<?= e($field->sort_order ?? '') ?>" style="max-width:100px">
                        <span title="Define a ordem em que o campo aparecerá nos formulários" style="cursor:help"><i class="fas fa-info-circle" style="color:#3B82F6"></i></span>
                    </div>
                </div>
            </div>

            <!-- Tab: Exibição -->
            <div class="cf-panel" id="panel-display" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina em quais formulários o campo irá aparecer:</p>
                <div style="max-width:700px;padding-left:40px">
                    <label class="cf-toggle-item">
                        <input type="checkbox" name="is_required" value="1" <?= !empty($field->is_required) ? 'checked' : '' ?> style="width:16px;height:16px;accent-color:var(--primary,#3B82F6)">
                        Obrigatório
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_external_open" value="1" <?= !empty($field->show_external_open) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar na abertura de chamados externos
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_external_close" value="1" <?= !empty($field->show_external_close) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar no encerramento de chamados externos
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_internal_open" value="1" <?= !empty($field->show_internal_open) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar na abertura de chamados internos
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_internal_close" value="1" <?= !empty($field->show_internal_close) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar no encerramento de chamados internos
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_chat" value="1" <?= !empty($field->show_chat) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar no atendimento online
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_chat_offline" value="1" <?= !empty($field->show_chat_offline) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar no atendimento quando offline
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_client_register" value="1" <?= !empty($field->show_client_register) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar para o cadastro de clientes
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_client_internal" value="1" <?= !empty($field->show_client_internal) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar internamente para o cadastro de clientes (não visível para o cliente)
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_org_register" value="1" <?= !empty($field->show_org_register) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar para o cadastro de organizações
                    </label>
                    <label class="cf-toggle-item">
                        <input type="checkbox" name="searchable_clients" value="1" <?= !empty($field->searchable_clients) ? 'checked' : '' ?> style="width:16px;height:16px;accent-color:var(--primary,#3B82F6)">
                        Pesquisável para clientes na criação de chamados <span title="Permite que o campo seja usado como filtro de busca" style="cursor:help"><i class="fas fa-info-circle" style="color:#3B82F6;font-size:11px"></i></span>
                    </label>
                    <label class="cf-toggle-item">
                        <input type="checkbox" name="invisible_helpdesk" value="1" <?= !empty($field->invisible_helpdesk) ? 'checked' : '' ?> style="width:16px;height:16px;accent-color:var(--primary,#3B82F6)">
                        Campo invisível no helpdesk do cliente
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_evaluation" value="1" <?= !empty($field->show_evaluation) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar para avaliação de chamados <i class="fas fa-gem" style="color:#A855F7;font-size:11px"></i>
                    </label>
                    <label class="cf-toggle-item">
                        <div class="toggle-sw"><input type="checkbox" name="show_chat_evaluation" value="1" <?= !empty($field->show_chat_evaluation) ? 'checked' : '' ?>><span class="toggle-sl"></span></div>
                        Usar para avaliação de chat <i class="fas fa-gem" style="color:#A855F7;font-size:11px"></i>
                    </label>
                </div>
            </div>

            <!-- Tab: Departamentos para Chamados -->
            <div class="cf-panel" id="panel-dept-tickets" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina em quais departamentos este campo irá aparecer ao abrir um chamado:</p>

                <div class="form-row-h">
                    <div class="lbl">Filtrar:</div>
                    <div class="fld">
                        <input type="text" class="form-control" placeholder="Buscar..." oninput="filterDeptTickets(this.value)">
                    </div>
                </div>

                <div style="max-width:700px;padding-left:40px;margin-top:8px" id="deptTicketsContainer">
                    <?php foreach ($departments ?? [] as $d): ?>
                    <div class="dept-section dept-ticket-section" data-name="<?= strtolower(e($d->name)) ?>">
                        <div class="dept-header">
                            <input type="checkbox" name="dept_tickets[]" value="<?= $d->id ?>" id="dt_<?= $d->id ?>"
                                <?= in_array($d->id, $savedDeptTickets) ? 'checked' : '' ?>
                                onchange="toggleDeptCats(this, 'dtc_<?= $d->id ?>')">
                            <label for="dt_<?= $d->id ?>" style="cursor:pointer"><?= e($d->name) ?></label>
                        </div>
                        <div id="dtc_<?= $d->id ?>">
                            <label class="dept-select-all">
                                <input type="checkbox" onchange="selectAllCats(this, 'dtc_<?= $d->id ?>')"> Selecionar Todos
                            </label>
                            <label class="dept-cat"><input type="checkbox" name="dept_ticket_cat_<?= $d->id ?>[]" value="0"> Sem categoria</label>
                            <?php foreach ($categoriesByDept[$d->id] ?? [] as $cat): ?>
                            <label class="dept-cat"><input type="checkbox" name="dept_ticket_cat_<?= $d->id ?>[]" value="<?= $cat->id ?>"> <?= e($cat->name) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tab: Departamentos para Chat -->
            <div class="cf-panel" id="panel-dept-chat" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina em quais departamentos este campo irá aparecer ao abrir um chat:</p>

                <div class="form-row-h">
                    <div class="lbl">Filtro:</div>
                    <div class="fld">
                        <input type="text" class="form-control" placeholder="Buscar..." oninput="filterDeptChat(this.value)">
                    </div>
                </div>

                <div style="max-width:700px;padding-left:40px;margin-top:8px" id="deptChatContainer">
                    <?php foreach ($departments ?? [] as $d): ?>
                    <div class="dept-chat-item" data-name="<?= strtolower(e($d->name)) ?>" style="display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid #f5f5f5">
                        <input type="checkbox" name="dept_chat[]" value="<?= $d->id ?>" id="dc_<?= $d->id ?>"
                            <?= in_array($d->id, $savedDeptChat) ? 'checked' : '' ?>
                            style="width:16px;height:16px;accent-color:var(--primary,#3B82F6);cursor:pointer">
                        <label for="dc_<?= $d->id ?>" style="font-size:14px;cursor:pointer"><?= e($d->name) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tab: Formatação -->
            <div class="cf-panel" id="panel-format" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina a formatação visual que o seu campo irá possuir:</p>

                <div class="form-row-h">
                    <div class="lbl">Tipagem:</div>
                    <div class="fld">
                        <span style="padding-top:8px;display:inline-block;font-size:13px">
                            <?php
                            $ft = $field->format_type ?? 'characters';
                            $ftLabels = ['characters' => 'Caracteres', 'numeric' => 'Numérico', 'currency' => 'Monetário'];
                            echo $ftLabels[$ft] ?? 'Caracteres';
                            ?>
                        </span>
                        <input type="hidden" name="format_type" value="<?= e($ft) ?>">
                    </div>
                </div>
                <div class="form-row-h">
                    <div class="lbl">Máscara:</div>
                    <div class="fld">
                        <input type="text" name="format_mask" class="form-control" value="<?= e($field->format_mask ?? '') ?>" placeholder="Ex.: 99/99/9999, 9,99, 99999-999" style="max-width:300px">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom action bar -->
    <div class="btn-bar">
        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 24px;font-size:14px">
            <?= $isEdit ? 'Salvar Campo Personalizado' : 'Criar Campo Personalizado' ?>
        </button>
        <div style="display:flex;gap:8px">
            <?php if ($isEdit): ?>
            <button type="button" class="btn" style="background:#DC3545;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 16px;font-size:14px" onclick="if(confirm('Tem certeza que deseja excluir este campo?')) document.getElementById('deleteForm').submit()">Excluir</button>
            <?php endif; ?>
            <a href="/settings/custom-fields" class="btn btn-outline" style="padding:8px 16px;font-size:14px">Cancelar</a>
        </div>
    </div>
</form>

<script>
function switchCfTab(btn, tab) {
    document.querySelectorAll('.cf-tab-btn').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.cf-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
}

function filterDeptTickets(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.dept-ticket-section').forEach(function(s) {
        s.style.display = s.getAttribute('data-name').includes(q) ? '' : 'none';
    });
}

function filterDeptChat(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.dept-chat-item').forEach(function(s) {
        s.style.display = s.getAttribute('data-name').includes(q) ? 'flex' : 'none';
    });
}

function toggleDeptCats(checkbox, containerId) {
    // Just visual toggle - categories remain independently selectable
}

function selectAllCats(checkbox, containerId) {
    var container = document.getElementById(containerId);
    var cats = container.querySelectorAll('.dept-cat input[type="checkbox"]');
    cats.forEach(function(c) { c.checked = checkbox.checked; });
}
</script>
