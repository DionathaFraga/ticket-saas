<?php
$isEdit = isset($department) && $department;
$pageTitle = $isEdit ? 'Alterar Departamento' : 'Novo Departamento';
$activeMenu = 'admin-departments';

$deptUsers = [];
$deptManagers = [];
$deptCategories = [];
if ($isEdit) {
    $duRows = \Core\Database::fetchAll("SELECT user_id FROM department_users WHERE department_id = ?", [$department->id]);
    foreach ($duRows as $r) $deptUsers[] = $r->user_id;
    try { $deptManagers = json_decode($department->managers ?? '[]', true) ?: []; } catch (\Throwable $e) {}
    try { $deptCategories = json_decode($department->categories ?? '[]', true) ?: []; } catch (\Throwable $e) {}
}
?>

<style>
.dept-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;margin-bottom:0}
.dept-tab-btn{padding:10px 24px;font-size:14px;font-weight:500;color:#666;cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.dept-tab-btn:hover{color:#333}
.dept-tab-btn.active{color:var(--primary,#DC3545);border-bottom-color:var(--primary,#DC3545)}
.dept-panel{display:none}
.dept-panel.active{display:block}
.fr{display:flex;align-items:flex-start;margin-bottom:16px;min-height:38px}
.fr .lb{width:220px;min-width:220px;text-align:right;padding-right:20px;padding-top:8px;font-size:13px;color:#555;font-weight:500}
.fr .fd{flex:1;max-width:460px}
.fr .fd-wide{flex:1;max-width:700px}
.tg{display:flex;align-items:center;gap:10px;padding:8px 0;font-size:14px}
.tg-switch{position:relative;display:inline-block;width:44px;height:24px;flex-shrink:0}
.tg-switch input{opacity:0;width:0;height:0}
.tg-sl{position:absolute;cursor:pointer;inset:0;background:#CCC;border-radius:24px;transition:.3s}
.tg-sl:before{content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s}
.tg-switch input:checked+.tg-sl{background:var(--primary,#3B82F6)}
.tg-switch input:checked+.tg-sl:before{transform:translateX(20px)}
.sub-checks{padding-left:40px}
.sub-checks label{display:flex;align-items:center;gap:8px;padding:5px 0;font-size:13px;color:#444;cursor:pointer}
.sub-checks input{width:16px;height:16px;accent-color:var(--primary,#3B82F6)}
.section-title{font-weight:600;font-size:15px;margin:20px 0 12px;color:#333}
.list-item{display:flex;align-items:center;gap:10px;padding:6px 0;border-bottom:1px solid #f5f5f5}
.list-item label{font-size:13px;cursor:pointer;color:#333}
.list-item input{width:16px;height:16px;accent-color:var(--primary,#3B82F6);cursor:pointer}
.img-upload-row{display:flex;align-items:center;margin-bottom:20px;padding:16px 0;border-bottom:1px solid #f5f5f5}
.img-upload-row .lb{width:220px;min-width:220px;text-align:right;padding-right:20px;font-size:13px;color:#555;font-weight:500}
.btn-bar{display:flex;justify-content:space-between;align-items:center;padding:20px 0;border-top:1px solid #E8E8E8;margin-top:24px}
.link-more{color:var(--primary,#3B82F6);font-size:13px;text-decoration:none;cursor:pointer}
.link-more:hover{text-decoration:underline}
</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $pageTitle ?></h1>
</div>

<?php if ($isEdit): ?>
<form id="deleteForm" method="POST" action="/settings/departments/<?= $department->id ?>/delete" style="display:none"></form>
<?php endif; ?>

<form method="POST" action="/settings/departments/save" id="deptForm" enctype="multipart/form-data">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $department->id ?>"><?php endif; ?>

    <div class="card">
        <div class="card-body" style="padding:0">
            <div class="dept-tabs" style="padding:0 24px">
                <button type="button" class="dept-tab-btn active" onclick="switchDeptTab(this,'info')">Informações</button>
                <button type="button" class="dept-tab-btn" onclick="switchDeptTab(this,'images')">Imagens</button>
                <button type="button" class="dept-tab-btn" onclick="switchDeptTab(this,'config')">Configurações</button>
                <button type="button" class="dept-tab-btn" onclick="switchDeptTab(this,'categories')">Categorias</button>
                <button type="button" class="dept-tab-btn" onclick="switchDeptTab(this,'agents')">Atendentes</button>
                <button type="button" class="dept-tab-btn" onclick="switchDeptTab(this,'managers')">Gerentes</button>
            </div>

            <!-- Tab: Informações -->
            <div class="dept-panel active" id="panel-info" style="padding:24px">
                <div class="fr">
                    <div class="lb">Nome:</div>
                    <div class="fd"><input type="text" name="name" class="form-control" value="<?= e($department->name ?? '') ?>" required></div>
                </div>
                <div class="fr">
                    <div class="lb"></div>
                    <div class="fd">
                        <div class="tg">
                            <label class="tg-switch"><input type="checkbox" name="is_active" value="1" <?= ($department->is_active ?? 1) ? 'checked' : '' ?>><span class="tg-sl"></span></label>
                            <span style="font-size:13px">Ativo</span>
                        </div>
                    </div>
                </div>
                <div class="fr">
                    <div class="lb">Mensagem Inicial do Chat:</div>
                    <div class="fd-wide"><textarea name="chat_initial_message" class="form-control" rows="4"><?= e($department->chat_initial_message ?? '') ?></textarea></div>
                </div>
                <div class="fr">
                    <div class="lb"></div>
                    <div class="fd"><a href="#" class="link-more">Saiba Mais</a></div>
                </div>
            </div>

            <!-- Tab: Imagens -->
            <div class="dept-panel" id="panel-images" style="padding:24px">
                <div class="img-upload-row">
                    <div class="lb">Logotipo:</div>
                    <div><input type="file" name="logo" accept="image/*" class="btn btn-outline btn-sm"></div>
                </div>
                <div class="img-upload-row">
                    <div class="lb">Chat Online:</div>
                    <div><input type="file" name="chat_online_img" accept="image/*" class="btn btn-outline btn-sm"></div>
                </div>
                <div class="img-upload-row">
                    <div class="lb">Chat Offline:</div>
                    <div><input type="file" name="chat_offline_img" accept="image/*" class="btn btn-outline btn-sm"></div>
                </div>
            </div>

            <!-- Tab: Configurações -->
            <div class="dept-panel" id="panel-config" style="padding:24px">
                <p class="section-title">Envio de email ao criar um chamado:</p>
                <div style="padding-left:40px">
                    <div class="tg"><label class="tg-switch"><input type="checkbox" name="email_on_create_account" value="1" <?= ($department->email_on_create_account ?? 1) ? 'checked' : '' ?>><span class="tg-sl"></span></label><span>Enviar email para o endereço principal da conta</span></div>
                    <div class="tg"><label class="tg-switch"><input type="checkbox" name="email_on_create_dept" value="1" <?= ($department->email_on_create_dept ?? 1) ? 'checked' : '' ?>><span class="tg-sl"></span></label><span>Enviar email para o endereço principal do departamento</span></div>
                    <div class="tg"><label class="tg-switch"><input type="checkbox" name="email_on_create_agents" value="1" <?= ($department->email_on_create_agents ?? 1) ? 'checked' : '' ?>><span class="tg-sl"></span></label><span>Enviar email para os atendentes do departamento</span></div>
                </div>

                <p class="section-title">Opções:</p>
                <div style="padding-left:40px">
                    <div class="tg"><label class="tg-switch"><input type="checkbox" name="hide_for_non_clients" value="1" <?= !empty($department->hide_for_non_clients) ? 'checked' : '' ?>><span class="tg-sl"></span></label><span>Ocultar departamento e exibir apenas para clientes vinculados nele</span></div>

                    <div class="tg"><label class="tg-switch"><input type="checkbox" name="enable_tickets" value="1" id="chkEnableTickets" <?= ($department->enable_tickets ?? 1) ? 'checked' : '' ?>><span class="tg-sl"></span></label><span>Habilitar a criação de chamados para este departamento</span></div>
                    <div class="sub-checks" id="ticketSubChecks">
                        <label><input type="checkbox" name="tickets_external_agents" value="1" <?= ($department->tickets_external_agents ?? 1) ? 'checked' : '' ?>> Disponível para chamados externos para Atendentes</label>
                        <label><input type="checkbox" name="tickets_internal_agents" value="1" <?= ($department->tickets_internal_agents ?? 1) ? 'checked' : '' ?>> Disponível para chamados internos para Atendentes</label>
                        <label><input type="checkbox" name="tickets_escalated_agents" value="1" <?= ($department->tickets_escalated_agents ?? 1) ? 'checked' : '' ?>> Disponível para chamados escalonados para Atendentes</label>
                        <label><input type="checkbox" name="tickets_external_clients" value="1" <?= ($department->tickets_external_clients ?? 1) ? 'checked' : '' ?>> Disponível para chamados externos para Clientes</label>
                    </div>

                    <div class="tg"><label class="tg-switch"><input type="checkbox" name="enable_chat" value="1" <?= ($department->enable_chat ?? 1) ? 'checked' : '' ?>><span class="tg-sl"></span></label><span>Habilitar atendimento online para este departamento</span></div>
                    <div class="tg"><label class="tg-switch"><input type="checkbox" name="require_signature" value="1" <?= !empty($department->require_signature) ? 'checked' : '' ?>><span class="tg-sl"></span></label><span>Exigir assinatura do cliente ao finalizar chamados como atendente</span></div>
                </div>

                <div class="fr" style="margin-top:16px">
                    <div class="lb">Mensagem Offline:</div>
                    <div class="fd"><select name="offline_message_mode" class="form-control">
                        <option value="offline" <?= ($department->offline_message_mode ?? 'offline') === 'offline' ? 'selected' : '' ?>>Manter como mensagem offline</option>
                        <option value="ticket" <?= ($department->offline_message_mode ?? '') === 'ticket' ? 'selected' : '' ?>>Converter em chamado</option>
                    </select></div>
                </div>
                <div class="fr">
                    <div class="lb">Atendimento Online em Feriados Cadastrados:</div>
                    <div class="fd"><select name="holiday_mode" class="form-control">
                        <option value="">Selecione...</option>
                        <option value="normal" <?= ($department->holiday_mode ?? '') === 'normal' ? 'selected' : '' ?>>Manter atendimento normal</option>
                        <option value="offline" <?= ($department->holiday_mode ?? '') === 'offline' ? 'selected' : '' ?>>Ficar offline</option>
                    </select></div>
                </div>
                <div class="fr">
                    <div class="lb">Tipo de entrada no atendimento online:</div>
                    <div class="fd"><select name="chat_entry_type" class="form-control">
                        <option value="name_email" <?= ($department->chat_entry_type ?? 'name_email') === 'name_email' ? 'selected' : '' ?>>Informar nome e email</option>
                        <option value="name" <?= ($department->chat_entry_type ?? '') === 'name' ? 'selected' : '' ?>>Apenas nome</option>
                        <option value="none" <?= ($department->chat_entry_type ?? '') === 'none' ? 'selected' : '' ?>>Nenhum</option>
                    </select></div>
                </div>
                <div class="fr">
                    <div class="lb">Email de Notificações:</div>
                    <div class="fd"><input type="email" name="notification_email" class="form-control" value="<?= e($department->notification_email ?? '') ?>"></div>
                </div>
                <div class="fr">
                    <div class="lb">Usar Email em Responder Para em Mensagens Offline:</div>
                    <div class="fd"><input type="email" name="reply_to_email" class="form-control" value="<?= e($department->reply_to_email ?? '') ?>"></div>
                </div>
                <div class="fr">
                    <div class="lb">Atribuição Automática de Atendentes nos Chamados:</div>
                    <div class="fd"><select name="auto_assign_mode" class="form-control">
                        <option value="">Selecione...</option>
                        <option value="round_robin" <?= ($department->auto_assign_mode ?? '') === 'round_robin' ? 'selected' : '' ?>>Round Robin</option>
                        <option value="least_busy" <?= ($department->auto_assign_mode ?? '') === 'least_busy' ? 'selected' : '' ?>>Menos ocupado</option>
                    </select> <i class="fas fa-gem" style="color:#A855F7;font-size:11px"></i></div>
                </div>

                <p class="section-title">Notificações por Email:</p>
                <p style="font-size:12px;color:#999;margin-bottom:12px">Aplicado para o envio de email ao cliente quando o atendente realizar uma ação abaixo:</p>
                <?php
                $emailFields = [
                    'email_on_ticket_create' => 'Enviar email ao criar um chamado:',
                    'email_on_ticket_reply' => 'Enviar email ao responder um chamado:',
                    'email_on_ticket_status' => 'Enviar email ao alterar o status do chamado:',
                    'email_on_ticket_close' => 'Enviar email ao finalizar um chamado:',
                    'email_on_ticket_cancel' => 'Enviar email ao cancelar um chamado:',
                    'email_on_ticket_reopen' => 'Enviar email ao reabrir um chamado:',
                ];
                foreach ($emailFields as $fname => $flabel): ?>
                <div class="fr">
                    <div class="lb"><?= $flabel ?></div>
                    <div class="fd"><select name="<?= $fname ?>" class="form-control">
                        <option value="">Usar configurações da conta</option>
                        <option value="always" <?= ($department->$fname ?? '') === 'always' ? 'selected' : '' ?>>Sempre enviar</option>
                        <option value="never" <?= ($department->$fname ?? '') === 'never' ? 'selected' : '' ?>>Nunca enviar</option>
                    </select></div>
                </div>
                <?php endforeach; ?>

                <p class="section-title">Políticas de aprovação de chamados por gerente:</p>
                <?php
                $approvalFields = [
                    'approval_external' => 'Externos:',
                    'approval_internal' => 'Internos:',
                    'approval_escalated' => 'Escalonados:',
                ];
                foreach ($approvalFields as $aname => $alabel): ?>
                <div class="fr">
                    <div class="lb"><?= $alabel ?></div>
                    <div class="fd"><select name="<?= $aname ?>" class="form-control">
                        <option value="account" <?= ($department->$aname ?? 'account') === 'account' ? 'selected' : '' ?>>Usar configurações da conta</option>
                        <option value="required" <?= ($department->$aname ?? '') === 'required' ? 'selected' : '' ?>>Exigir aprovação</option>
                        <option value="none" <?= ($department->$aname ?? '') === 'none' ? 'selected' : '' ?>>Não exigir</option>
                    </select></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Tab: Categorias -->
            <div class="dept-panel" id="panel-categories" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina quais categorias irão aparecer neste departamento:</p>
                <div class="fr">
                    <div class="lb" style="width:80px;min-width:80px">Filtro:</div>
                    <div class="fd-wide"><input type="text" class="form-control" placeholder="Buscar..." oninput="filterList(this.value,'cat-item')"></div>
                </div>
                <div style="border-top:1px solid #E8E8E8;padding-top:16px;max-width:700px;padding-left:40px">
                    <?php foreach ($allCategories ?? [] as $cat): ?>
                    <div class="list-item cat-item" data-name="<?= strtolower(e($cat->name)) ?>">
                        <input type="checkbox" name="categories[]" value="<?= $cat->id ?>" id="cat_<?= $cat->id ?>"
                            <?= in_array($cat->id, $deptCategories) ? 'checked' : '' ?>>
                        <label for="cat_<?= $cat->id ?>"><?= e($cat->name) ?></label>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($allCategories)): ?>
                    <p style="color:#999;font-size:13px;padding:20px 0">Nenhuma categoria cadastrada.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Atendentes -->
            <div class="dept-panel" id="panel-agents" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina quais atendentes irão atender neste departamento:</p>
                <div class="fr">
                    <div class="lb" style="width:80px;min-width:80px">Filtro:</div>
                    <div class="fd-wide"><input type="text" class="form-control" placeholder="Buscar..." oninput="filterList(this.value,'agent-item')"></div>
                </div>
                <div style="border-top:1px solid #E8E8E8;padding-top:16px;max-width:700px;padding-left:40px">
                    <?php foreach ($allUsers ?? [] as $u): ?>
                    <div class="list-item agent-item" data-name="<?= strtolower(e($u->name)) ?>">
                        <input type="checkbox" name="agents[]" value="<?= $u->id ?>" id="agent_<?= $u->id ?>"
                            <?= in_array($u->id, $deptUsers) ? 'checked' : '' ?>>
                        <label for="agent_<?= $u->id ?>"><?= e($u->name) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tab: Gerentes -->
            <div class="dept-panel" id="panel-managers" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina abaixo quais atendentes poderão delegar tarefas para outros atendentes:</p>
                <div class="fr">
                    <div class="lb" style="width:80px;min-width:80px">Filtro:</div>
                    <div class="fd-wide"><input type="text" class="form-control" placeholder="Buscar..." oninput="filterList(this.value,'mgr-item')"></div>
                </div>
                <div style="border-top:1px solid #E8E8E8;padding-top:16px;max-width:700px;padding-left:40px">
                    <?php foreach ($allUsers ?? [] as $u): ?>
                    <div class="list-item mgr-item" data-name="<?= strtolower(e($u->name)) ?>">
                        <input type="checkbox" name="managers[]" value="<?= $u->id ?>" id="mgr_<?= $u->id ?>"
                            <?= in_array($u->id, $deptManagers) ? 'checked' : '' ?>>
                        <label for="mgr_<?= $u->id ?>"><?= e($u->name) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom action bar -->
    <div class="btn-bar">
        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 24px;font-size:14px">
            <?= $isEdit ? 'Salvar Departamento' : 'Criar Departamento' ?>
        </button>
        <div style="display:flex;gap:8px">
            <?php if ($isEdit): ?>
            <button type="button" class="btn" style="background:#DC3545;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 16px;font-size:14px" onclick="if(confirm('Tem certeza que deseja excluir este departamento?')) document.getElementById('deleteForm').submit()">Excluir</button>
            <?php endif; ?>
            <a href="/settings/departments" class="btn btn-outline" style="padding:8px 16px;font-size:14px">Cancelar</a>
        </div>
    </div>
</form>

<script>
function switchDeptTab(btn, tab) {
    document.querySelectorAll('.dept-tab-btn').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.dept-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
}

function filterList(q, cls) {
    q = q.toLowerCase();
    document.querySelectorAll('.' + cls).forEach(function(item) {
        item.style.display = item.getAttribute('data-name').includes(q) ? 'flex' : 'none';
    });
}
</script>
