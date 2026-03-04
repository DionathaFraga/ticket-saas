<?php
$pageTitle = 'SLA - Acordo de Nível de Serviço';
$activeMenu = 'admin-sla';

// Group rules by tab_type
$rulesByTab = ['hours' => [], 'values' => [], 'init' => [], 'deadline' => [], 'priority' => []];
foreach ($rules ?? [] as $r) {
    $rulesByTab[$r->tab_type][] = $r;
}

// Helper to get dept/cat name
$deptMap = [];
foreach ($departments ?? [] as $d) $deptMap[$d->id] = $d->name;
$catMap = [];
foreach ($categories ?? [] as $c) $catMap[$c->id] = $c->name;
function dName($id, $map) { return $id ? ($map[$id] ?? 'N/A') : 'Todos'; }
?>

<style>
.sla-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;margin-bottom:0}
.sla-tab-btn{padding:10px 20px;font-size:14px;font-weight:500;color:#666;cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.sla-tab-btn:hover{color:#333}
.sla-tab-btn.active{color:var(--primary,#DC3545);border-bottom-color:var(--primary,#DC3545)}
.sla-panel{display:none}
.sla-panel.active{display:block}
.rule-box{border:1px solid #E8E8E8;border-radius:8px;padding:20px;margin-bottom:20px;background:#fafafa}
.rule-box .section-label{font-weight:600;font-size:14px;color:#333;margin-bottom:12px}
.rule-row{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end;margin-bottom:12px}
.rule-field label{display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px}
.rule-field select,.rule-field input{font-size:13px;padding:6px 10px;border:1px solid #ddd;border-radius:4px;background:#fff}
.rule-field select{min-width:140px}
.rule-field input[type="number"]{width:80px}
.rule-field input[type="text"]{width:280px}
.chk-row{display:flex;gap:16px;align-items:center;flex-wrap:wrap;margin-bottom:8px}
.chk-row label{display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer}
.chk-row input{width:16px;height:16px;accent-color:var(--primary,#3B82F6)}
.chk-list label{display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;padding:4px 0}
.chk-list input{width:15px;height:15px}
.sla-table{width:100%;border-collapse:collapse;font-size:13px;margin-top:16px}
.sla-table thead{background:#f5f5f5}
.sla-table th{text-align:left;padding:10px 12px;font-weight:600;color:#555;border-bottom:2px solid #E8E8E8}
.sla-table td{padding:10px 12px;border-bottom:1px solid #F0F0F0;color:#333}
.sla-table .empty-msg{text-align:center;color:#999;padding:24px}
.badge-type{display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;color:#fff;margin-right:4px}
.badge-ext{background:#666}.badge-int{background:#4CAF50}.badge-esc{background:#DC3545}
.action-icons{display:flex;gap:6px;align-items:center}
.action-icons a,.action-icons button{background:none;border:none;cursor:pointer;color:#888;font-size:14px;padding:4px}
.action-icons a:hover,.action-icons button:hover{color:#333}
.action-icons .del{color:#DC3545}
.btn-bar-sla{display:flex;justify-content:flex-end;padding:20px 0;border-top:1px solid #E8E8E8;margin-top:24px}
</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $pageTitle ?></h1>
</div>

<div class="card">
    <div class="card-body" style="padding:0">
        <div class="sla-tabs" style="padding:0 24px">
            <button type="button" class="sla-tab-btn active" onclick="switchSlaTab(this,'hours')">Contrato de Horas</button>
            <button type="button" class="sla-tab-btn" onclick="switchSlaTab(this,'values')">Valores</button>
            <button type="button" class="sla-tab-btn" onclick="switchSlaTab(this,'init')">Inicialização</button>
            <button type="button" class="sla-tab-btn" onclick="switchSlaTab(this,'deadline')">Deadline</button>
            <button type="button" class="sla-tab-btn" onclick="switchSlaTab(this,'priority')">Priorização</button>
        </div>

        <!-- Tab 1: Contrato de Horas -->
        <div class="sla-panel active" id="panel-hours" style="padding:24px">
            <p style="font-size:13px;color:#666;margin-bottom:16px">Defina a quantidade de horas em contrato para o SLA.</p>
            <form method="POST" action="/settings/sla/rule">
                <input type="hidden" name="tab_type" value="hours">
                <div class="rule-box">
                    <div class="section-label">Regra:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Departamento:</label><select name="department_id"><option value="">Todos</option><?php foreach ($departments ?? [] as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Categoria:</label><select name="category_id"><option value="">Todos</option><?php foreach ($categories ?? [] as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="section-label" style="margin-top:16px">Aplicar:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Horas Contratadas:</label><div style="display:flex;gap:8px"><input type="number" name="hours" placeholder="Horas" min="0"><input type="number" name="minutes" placeholder="Minutos" min="0" max="59"></div></div>
                        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:6px;padding:8px 20px;font-size:13px">Criar Regra</button>
                    </div>
                </div>
            </form>
            <table class="sla-table">
                <thead><tr><th>Departamento</th><th>Categoria</th><th>Horas Contratadas</th><th style="width:80px"></th></tr></thead>
                <tbody>
                <?php if (empty($rulesByTab['hours'])): ?><tr><td colspan="4" class="empty-msg">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                <?php foreach ($rulesByTab['hours'] as $r): ?>
                <tr>
                    <td><?= dName($r->department_id, $deptMap) ?></td>
                    <td><?= dName($r->category_id, $catMap) ?></td>
                    <td><?= ($r->hours ?? 0) ?>h<?= ($r->minutes ?? 0) > 0 ? ' ' . $r->minutes . 'min' : '' ?></td>
                    <td><div class="action-icons"><a href="#" onclick="openEditModal(<?= $r->id ?>);return false" title="Editar"><i class="fas fa-edit"></i></a><form method="POST" action="/settings/sla/rule/<?= $r->id ?>/delete" style="display:inline"><button type="submit" class="del" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tab 2: Valores -->
        <div class="sla-panel" id="panel-values" style="padding:24px">
            <p style="font-size:13px;color:#666;margin-bottom:16px">Defina os valores por hora trabalhada e o deadline das solicitações.</p>
            <form method="POST" action="/settings/sla/rule">
                <input type="hidden" name="tab_type" value="values">
                <div class="rule-box">
                    <div class="section-label">Regra:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Departamento:</label><select name="department_id"><option value="">Todos</option><?php foreach ($departments ?? [] as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Categoria:</label><select name="category_id"><option value="">Todos</option><?php foreach ($categories ?? [] as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Prioridade:</label><select name="priority"><option value="">Todas</option><option value="baixa">Baixa</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select></div>
                    </div>
                    <div class="section-label" style="margin-top:16px">Aplicar:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Valor Hora:</label><input type="text" name="hourly_rate" value="0,00" style="width:120px"></div>
                        <div class="rule-field"><label>Valor Hora ao Exceder Contrato:</label><input type="text" name="overtime_rate" value="0,00" style="width:120px"></div>
                        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:6px;padding:8px 20px;font-size:13px">Criar Regra</button>
                    </div>
                </div>
            </form>
            <table class="sla-table">
                <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th>Valor por Hora</th><th>Valor por Hora Excedente</th><th style="width:80px"></th></tr></thead>
                <tbody>
                <?php if (empty($rulesByTab['values'])): ?><tr><td colspan="6" class="empty-msg">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                <?php foreach ($rulesByTab['values'] as $r): ?>
                <tr>
                    <td><?= dName($r->department_id, $deptMap) ?></td>
                    <td><?= dName($r->category_id, $catMap) ?></td>
                    <td><?= $r->priority ? ucfirst($r->priority) : 'Todas' ?></td>
                    <td>R$ <?= number_format($r->hourly_rate ?? 0, 2, ',', '.') ?></td>
                    <td>R$ <?= number_format($r->overtime_rate ?? 0, 2, ',', '.') ?></td>
                    <td><div class="action-icons"><a href="#" onclick="openEditModal(<?= $r->id ?>);return false" title="Editar"><i class="fas fa-edit"></i></a><form method="POST" action="/settings/sla/rule/<?= $r->id ?>/delete" style="display:inline"><button type="submit" class="del" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tab 3: Inicialização -->
        <div class="sla-panel" id="panel-init" style="padding:24px">
            <p style="font-size:13px;color:#666;margin-bottom:16px">Defina os valores por hora trabalhada e o deadline das solicitações.</p>
            <form method="POST" action="/settings/sla/rule">
                <input type="hidden" name="tab_type" value="init">
                <div class="rule-box">
                    <div class="section-label">Regra:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Departamento:</label><select name="department_id"><option value="">Todos</option><?php foreach ($departments ?? [] as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Categoria:</label><select name="category_id"><option value="">Todos</option><?php foreach ($categories ?? [] as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Prioridade:</label><select name="priority"><option value="">Todas</option><option value="baixa">Baixa</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select></div>
                    </div>
                    <div class="chk-row" style="margin-top:8px">
                        <span style="font-weight:600;font-size:13px">Tipo de Chamado:</span>
                        <label><input type="checkbox" name="type_external" value="1" checked> Externos</label>
                        <label><input type="checkbox" name="type_internal" value="1" checked> Internos</label>
                        <label><input type="checkbox" name="type_escalated" value="1" checked> Escalonados</label>
                    </div>
                    <div class="section-label" style="margin-top:16px">Aplicar:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Tempo para Inicialização:</label><div style="display:flex;gap:8px"><input type="number" name="hours" placeholder="Horas" min="0"><input type="number" name="minutes" placeholder="Minutos" min="0" max="59"></div></div>
                        <div class="rule-field"><label>Turno de SLA:</label><select name="sla_shift"><option value="default">Turno Padrão de SLA</option><option value="business">Horário Comercial</option><option value="24h">24 Horas</option></select></div>
                    </div>
                    <div class="chk-list" style="margin-top:8px">
                        <label><input type="checkbox" name="email_critical" value="1"> Enviar email ao alcançar nível crítico (50% à 70% da inicialização)</label>
                        <label><input type="checkbox" name="email_urgent" value="1"> Enviar email ao alcançar nível urgente (70% à 100% da inicialização)</label>
                        <label><input type="checkbox" name="email_expired" value="1"> Enviar email ao prazo de inicialização expirar</label>
                    </div>
                    <div style="margin-top:16px">
                        <label style="font-weight:600;font-size:13px;display:block;margin-bottom:6px">Endereço(s) de email de notificações:</label>
                        <input type="text" name="notification_emails" class="form-control" placeholder="inserir emails (enter)" style="max-width:400px">
                        <span style="font-size:11px;color:#999">Digite o endereço de email e então pressione a tecla ENTER para adicioná-lo à lista.</span>
                    </div>
                    <div style="margin-top:16px"><button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:6px;padding:8px 20px;font-size:13px">Criar Regra</button></div>
                </div>
            </form>
            <table class="sla-table">
                <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th>Início</th><th>Turno</th><th>Tipo de Chamado</th><th>Configuração de Email</th><th style="width:120px"></th></tr></thead>
                <tbody>
                <?php if (empty($rulesByTab['init'])): ?><tr><td colspan="8" class="empty-msg">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                <?php foreach ($rulesByTab['init'] as $r): $types = json_decode($r->ticket_types ?? '[]', true) ?: []; ?>
                <tr>
                    <td><?= dName($r->department_id, $deptMap) ?></td>
                    <td><?= dName($r->category_id, $catMap) ?></td>
                    <td><?= $r->priority ? ucfirst($r->priority) : 'Todos' ?></td>
                    <td><?= ($r->hours ?? 0) ?> horas</td>
                    <td><?= $r->sla_shift === 'default' ? 'Turno Padrão de SLA' : $r->sla_shift ?></td>
                    <td><?php if (in_array('external', $types)): ?><span class="badge-type badge-ext">EXTERNO</span><?php endif; ?><?php if (in_array('internal', $types)): ?><span class="badge-type badge-int">INTERNO</span><?php endif; ?><?php if (in_array('escalated', $types)): ?><span class="badge-type badge-esc">ESCALONADO</span><?php endif; ?></td>
                    <td><?= ($r->email_critical || $r->email_urgent || $r->email_expired) ? '<i class="fas fa-envelope" style="color:#666"></i>' : '' ?></td>
                    <td><div class="action-icons"><a href="#" onclick="openLogModal(<?= $r->id ?>);return false" title="Log de alterações"><i class="fas fa-list"></i></a><a href="#" onclick="openEditModal(<?= $r->id ?>);return false" title="Editar"><i class="fas fa-edit"></i></a><form method="POST" action="/settings/sla/rule/<?= $r->id ?>/delete" style="display:inline"><button type="submit" class="del" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tab 4: Deadline -->
        <div class="sla-panel" id="panel-deadline" style="padding:24px">
            <p style="font-size:13px;color:#666;margin-bottom:16px">Defina uma regra para definir quando o chamado deve receber uma resolução.</p>
            <form method="POST" action="/settings/sla/rule">
                <input type="hidden" name="tab_type" value="deadline">
                <div class="rule-box">
                    <div class="section-label">Regra:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Departamento:</label><select name="department_id"><option value="">Todos</option><?php foreach ($departments ?? [] as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Categoria:</label><select name="category_id"><option value="">Todos</option><?php foreach ($categories ?? [] as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Prioridade:</label><select name="priority"><option value="">Todas</option><option value="baixa">Baixa</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select></div>
                    </div>
                    <div class="chk-row" style="margin-top:8px">
                        <span style="font-weight:600;font-size:13px">Tipo de Chamado:</span>
                        <label><input type="checkbox" name="type_external" value="1" checked> Externos</label>
                        <label><input type="checkbox" name="type_internal" value="1" checked> Internos</label>
                        <label><input type="checkbox" name="type_escalated" value="1" checked> Escalonados</label>
                    </div>
                    <div class="section-label" style="margin-top:16px">Aplicar:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Deadline:</label><div style="display:flex;gap:8px"><input type="number" name="hours" placeholder="Horas" min="0"><input type="number" name="minutes" placeholder="Minutos" min="0" max="59"></div></div>
                        <div class="rule-field"><label>Pausa:</label><select name="pause_mode"><option value="">Não Pausar</option><option value="on_reply">Pausar ao ser respondido</option><option value="on_status">Pausar com status</option></select></div>
                        <div class="rule-field"><label>Turno de SLA:</label><select name="sla_shift"><option value="default">Turno Padrão de SLA</option><option value="business">Horário Comercial</option><option value="24h">24 Horas</option></select></div>
                    </div>
                    <div class="chk-list" style="margin-top:8px">
                        <label><input type="checkbox" name="email_critical" value="1"> Enviar email ao alcançar nível crítico (50% à 70% da inicialização)</label>
                        <label><input type="checkbox" name="email_urgent" value="1"> Enviar email ao alcançar nível urgente (70% à 100% da inicialização)</label>
                        <label><input type="checkbox" name="email_expired" value="1"> Enviar email ao prazo de inicialização expirar</label>
                    </div>
                    <div style="margin-top:16px">
                        <label style="font-weight:600;font-size:13px;display:block;margin-bottom:6px">Endereço(s) de email de notificações:</label>
                        <input type="text" name="notification_emails" class="form-control" placeholder="inserir emails (enter)" style="max-width:400px">
                        <span style="font-size:11px;color:#999">Digite o endereço de email e então pressione a tecla ENTER para adicioná-lo à lista.</span>
                    </div>
                    <div style="margin-top:16px"><button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:6px;padding:8px 20px;font-size:13px">Criar Regra</button></div>
                </div>
            </form>
            <table class="sla-table">
                <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th>Deadline</th><th>Pausa ao ser respondido</th><th>Permitir Pausa com Status</th><th>Turno</th><th>Tipo de Chamado</th><th>Configuração de Email</th><th style="width:80px"></th></tr></thead>
                <tbody>
                <?php if (empty($rulesByTab['deadline'])): ?><tr><td colspan="10" class="empty-msg">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                <?php foreach ($rulesByTab['deadline'] as $r): $types = json_decode($r->ticket_types ?? '[]', true) ?: []; ?>
                <tr>
                    <td><?= dName($r->department_id, $deptMap) ?></td>
                    <td><?= dName($r->category_id, $catMap) ?></td>
                    <td><?= $r->priority ? ucfirst($r->priority) : 'Todos' ?></td>
                    <td><?= ($r->hours ?? 0) ?> horas</td>
                    <td><?= $r->pause_mode === 'on_reply' ? 'Sim' : 'Não' ?></td>
                    <td><?= $r->pause_mode === 'on_status' ? 'Sim' : 'Não' ?></td>
                    <td><?= $r->sla_shift === 'default' ? 'Turno Padrão de SLA' : $r->sla_shift ?></td>
                    <td><?php if (in_array('external', $types)): ?><span class="badge-type badge-ext">EXTERNO</span><?php endif; ?><?php if (in_array('internal', $types)): ?><span class="badge-type badge-int">INTERNO</span><?php endif; ?><?php if (in_array('escalated', $types)): ?><span class="badge-type badge-esc">ESCALONADO</span><?php endif; ?></td>
                    <td><?= ($r->email_critical || $r->email_urgent || $r->email_expired) ? '<i class="fas fa-envelope" style="color:#666"></i>' : '' ?></td>
                    <td><div class="action-icons"><a href="#" onclick="openEditModal(<?= $r->id ?>);return false" title="Editar"><i class="fas fa-edit"></i></a><form method="POST" action="/settings/sla/rule/<?= $r->id ?>/delete" style="display:inline"><button type="submit" class="del" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tab 5: Priorização -->
        <div class="sla-panel" id="panel-priority" style="padding:24px">
            <p style="font-size:13px;color:#666;margin-bottom:16px">Defina a prioridade padrão para um chamado ao ele ser criado.</p>
            <form method="POST" action="/settings/sla/rule">
                <input type="hidden" name="tab_type" value="priority">
                <div class="rule-box">
                    <div class="section-label">Regra:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Departamento:</label><select name="department_id"><option value="">Todos</option><?php foreach ($departments ?? [] as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select></div>
                        <div class="rule-field"><label>Categoria:</label><select name="category_id"><option value="">Todos</option><?php foreach ($categories ?? [] as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select></div>
                    </div>
                    <div class="chk-row" style="margin-top:8px">
                        <span style="font-weight:600;font-size:13px">Tipo de Chamado:</span>
                        <label><input type="checkbox" name="type_external" value="1" checked> Externos</label>
                        <label><input type="checkbox" name="type_internal" value="1" checked> Internos</label>
                        <label><input type="checkbox" name="type_escalated" value="1" checked> Escalonados</label>
                    </div>
                    <div class="section-label" style="margin-top:16px">Aplicar:</div>
                    <div class="rule-row">
                        <div class="rule-field"><label>Prioridade:</label><select name="apply_priority"><option value="">Escolher Prioridade...</option><option value="baixa">Baixa</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select></div>
                        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:6px;padding:8px 20px;font-size:13px">Criar Regra</button>
                    </div>
                </div>
            </form>
            <table class="sla-table">
                <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th>Tipo de Chamado</th><th style="width:120px"></th></tr></thead>
                <tbody>
                <?php if (empty($rulesByTab['priority'])): ?><tr><td colspan="5" class="empty-msg">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                <?php foreach ($rulesByTab['priority'] as $r): $types = json_decode($r->ticket_types ?? '[]', true) ?: []; ?>
                <tr>
                    <td><?= dName($r->department_id, $deptMap) ?></td>
                    <td><?= dName($r->category_id, $catMap) ?></td>
                    <td><?= $r->apply_priority ? ucfirst($r->apply_priority) : '-' ?></td>
                    <td><?php if (in_array('external', $types)): ?><span class="badge-type badge-ext">EXTERNO</span><?php endif; ?><?php if (in_array('internal', $types)): ?><span class="badge-type badge-int">INTERNO</span><?php endif; ?><?php if (in_array('escalated', $types)): ?><span class="badge-type badge-esc">ESCALONADO</span><?php endif; ?></td>
                    <td><div class="action-icons"><a href="#" onclick="openLogModal(<?= $r->id ?>);return false" title="Log de alterações"><i class="fas fa-list"></i></a><a href="#" onclick="openEditModal(<?= $r->id ?>);return false" title="Editar"><i class="fas fa-edit"></i></a><form method="POST" action="/settings/sla/rule/<?= $r->id ?>/delete" style="display:inline"><button type="submit" class="del" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></div></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bottom bar -->
<div class="btn-bar-sla">
    <a href="/settings" class="btn btn-outline" style="padding:8px 16px;font-size:14px">Cancelar</a>
</div>

<script>
function switchSlaTab(btn, tab) {
    document.querySelectorAll('.sla-tab-btn').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.sla-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
}

// ---- Edit Modal ----
var allRules = <?= json_encode($rules ?? []) ?>;
var ruleMap = {};
allRules.forEach(function(r) { ruleMap[r.id] = r; });

function openEditModal(ruleId) {
    var r = ruleMap[ruleId];
    if (!r) return;
    var tabLabels = {hours:'Contrato de Horas', values:'Valores', init:'Inicialização', deadline:'Deadline', priority:'Priorização'};
    document.getElementById('editModalTitle').textContent = 'Editar regras de ' + (tabLabels[r.tab_type] || r.tab_type);
    document.getElementById('editRuleId').value = r.id;
    document.getElementById('editTabType').value = r.tab_type;

    // Populate common fields
    var deptSel = document.getElementById('editDept');
    deptSel.value = r.department_id || '';
    var catSel = document.getElementById('editCat');
    catSel.value = r.category_id || '';

    document.getElementById('editPriority').value = r.priority || '';

    // Ticket types
    var types = [];
    try { types = JSON.parse(r.ticket_types || '[]'); } catch(e){}
    document.getElementById('editTypeExt').checked = types.indexOf('external') > -1;
    document.getElementById('editTypeInt').checked = types.indexOf('internal') > -1;
    document.getElementById('editTypeEsc').checked = types.indexOf('escalated') > -1;

    document.getElementById('editHours').value = r.hours || '';
    document.getElementById('editMinutes').value = r.minutes || '';
    document.getElementById('editShift').value = r.sla_shift || 'default';
    document.getElementById('editPause').value = r.pause_mode || '';

    document.getElementById('editEmailCrit').checked = r.email_critical == 1;
    document.getElementById('editEmailUrg').checked = r.email_urgent == 1;
    document.getElementById('editEmailExp').checked = r.email_expired == 1;
    document.getElementById('editNotifEmails').value = r.notification_emails || '';

    document.getElementById('editHourlyRate').value = r.hourly_rate || '0,00';
    document.getElementById('editOvertimeRate').value = r.overtime_rate || '0,00';
    document.getElementById('editApplyPriority').value = r.apply_priority || '';

    // Show/hide sections based on tab_type
    var t = r.tab_type;
    document.getElementById('editSecPriority').style.display = (t==='values'||t==='init'||t==='deadline') ? '' : 'none';
    document.getElementById('editSecTypes').style.display = (t==='init'||t==='deadline'||t==='priority') ? '' : 'none';
    document.getElementById('editSecHours').style.display = (t==='hours'||t==='init'||t==='deadline') ? '' : 'none';
    document.getElementById('editSecShift').style.display = (t==='init'||t==='deadline') ? '' : 'none';
    document.getElementById('editSecPause').style.display = (t==='deadline') ? '' : 'none';
    document.getElementById('editSecEmails').style.display = (t==='init'||t==='deadline') ? '' : 'none';
    document.getElementById('editSecValues').style.display = (t==='values') ? '' : 'none';
    document.getElementById('editSecApplyPri').style.display = (t==='priority') ? '' : 'none';

    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// ---- Log Modal ----
function openLogModal(ruleId) {
    var r = ruleMap[ruleId];
    if (!r) return;
    var html = '<p style="color:#666;font-size:13px;margin-bottom:12px">Histórico de alterações da regra #' + r.id + '</p>';
    html += '<table style="width:100%;border-collapse:collapse;font-size:12px">';
    html += '<thead><tr style="background:#f5f5f5"><th style="padding:8px;text-align:left;border-bottom:1px solid #ddd">Data</th><th style="padding:8px;text-align:left;border-bottom:1px solid #ddd">Ação</th></tr></thead>';
    html += '<tbody><tr><td style="padding:8px;border-bottom:1px solid #eee">' + (r.created_at || '-') + '</td><td style="padding:8px;border-bottom:1px solid #eee">Regra criada</td></tr></tbody>';
    html += '</table>';
    document.getElementById('logModalContent').innerHTML = html;
    document.getElementById('logModal').style.display = 'flex';
}

function closeLogModal() {
    document.getElementById('logModal').style.display = 'none';
}

// Close modals on Esc
document.addEventListener('keydown', function(e) { if(e.key==='Escape'){closeEditModal();closeLogModal();} });
</script>

<!-- Edit Modal -->
<div id="editModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.5);justify-content:center;align-items:flex-start;padding-top:40px;overflow-y:auto">
    <div style="background:#fff;border-radius:8px;max-width:640px;width:95%;max-height:90vh;overflow-y:auto;box-shadow:0 8px 32px rgba(0,0,0,.3);position:relative">
        <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 24px;border-bottom:1px solid #E8E8E8">
            <h3 id="editModalTitle" style="margin:0;font-size:16px;font-weight:600">Editar regra</h3>
            <button onclick="closeEditModal()" style="background:none;border:none;font-size:22px;cursor:pointer;color:#888;padding:0;line-height:1">&times;</button>
        </div>
        <form method="POST" action="/settings/sla/rule/update" style="padding:24px">
            <input type="hidden" name="id" id="editRuleId">
            <input type="hidden" name="tab_type" id="editTabType">

            <div style="font-weight:600;font-size:14px;margin-bottom:12px">Regra:</div>

            <div style="margin-bottom:12px">
                <label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Departamento:</label>
                <select id="editDept" name="department_id" class="form-control" style="width:100%">
                    <option value="">Todos</option>
                    <?php foreach ($departments ?? [] as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div style="margin-bottom:12px">
                <label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Categoria:</label>
                <select id="editCat" name="category_id" class="form-control" style="width:100%">
                    <option value="">Todos</option>
                    <?php foreach ($categories ?? [] as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div id="editSecPriority" style="margin-bottom:12px">
                <label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Prioridade:</label>
                <select id="editPriority" name="priority" style="padding:6px 10px;border:1px solid #ddd;border-radius:4px">
                    <option value="">Todas</option>
                    <option value="baixa">Baixa</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option>
                </select>
            </div>
            <div id="editSecTypes" style="margin-bottom:16px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
                <span style="font-weight:600;font-size:13px">Tipo de Chamado:</span>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer"><input type="checkbox" id="editTypeExt" name="type_external" value="1" style="width:16px;height:16px;accent-color:#3B82F6"> Externos</label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer"><input type="checkbox" id="editTypeInt" name="type_internal" value="1" style="width:16px;height:16px;accent-color:#3B82F6"> Internos</label>
                <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer"><input type="checkbox" id="editTypeEsc" name="type_escalated" value="1" style="width:16px;height:16px;accent-color:#3B82F6"> Escalonados</label>
            </div>

            <div style="font-weight:600;font-size:14px;margin-bottom:12px">Aplicar:</div>

            <div id="editSecHours" style="display:flex;gap:16px;margin-bottom:12px;align-items:flex-end">
                <div><label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Tempo para Inicialização:</label><div style="display:flex;gap:8px"><input type="number" id="editHours" name="hours" placeholder="Horas" min="0" style="width:80px;padding:6px 10px;border:1px solid #ddd;border-radius:4px"><input type="number" id="editMinutes" name="minutes" placeholder="Minutos" min="0" max="59" style="width:80px;padding:6px 10px;border:1px solid #ddd;border-radius:4px"></div></div>
                <div id="editSecShift"><label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Turno de SLA:</label><select id="editShift" name="sla_shift" style="padding:6px 10px;border:1px solid #ddd;border-radius:4px;min-width:180px"><option value="default">Turno Padrão de SLA</option><option value="business">Horário Comercial</option><option value="24h">24 Horas</option></select></div>
            </div>
            <div id="editSecPause" style="margin-bottom:12px">
                <label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Pausa:</label>
                <select id="editPause" name="pause_mode" style="padding:6px 10px;border:1px solid #ddd;border-radius:4px;min-width:180px"><option value="">Não Pausar</option><option value="on_reply">Pausar ao ser respondido</option><option value="on_status">Pausar com status</option></select>
            </div>
            <div id="editSecValues" style="display:flex;gap:16px;margin-bottom:12px">
                <div><label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Valor Hora:</label><input type="text" id="editHourlyRate" name="hourly_rate" style="width:120px;padding:6px 10px;border:1px solid #ddd;border-radius:4px"></div>
                <div><label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Valor Hora ao Exceder Contrato:</label><input type="text" id="editOvertimeRate" name="overtime_rate" style="width:120px;padding:6px 10px;border:1px solid #ddd;border-radius:4px"></div>
            </div>
            <div id="editSecApplyPri" style="margin-bottom:12px">
                <label style="display:block;font-size:12px;font-weight:600;color:#444;margin-bottom:4px">Prioridade:</label>
                <select id="editApplyPriority" name="apply_priority" style="padding:6px 10px;border:1px solid #ddd;border-radius:4px"><option value="">Escolher...</option><option value="baixa">Baixa</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select>
            </div>

            <div id="editSecEmails">
                <div style="margin-bottom:8px">
                    <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;padding:4px 0"><input type="checkbox" id="editEmailCrit" name="email_critical" value="1" style="width:16px;height:16px;accent-color:#3B82F6"> Enviar email ao alcançar nível crítico (50% à 70% da inicialização)</label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;padding:4px 0"><input type="checkbox" id="editEmailUrg" name="email_urgent" value="1" style="width:16px;height:16px;accent-color:#3B82F6"> Enviar email ao alcançar nível urgente (70% à 100% da inicialização)</label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;padding:4px 0"><input type="checkbox" id="editEmailExp" name="email_expired" value="1" style="width:16px;height:16px;accent-color:#3B82F6"> Enviar email ao prazo de inicialização expirar</label>
                </div>
                <div style="margin-top:12px">
                    <label style="font-weight:600;font-size:13px;display:block;margin-bottom:6px">Endereço(s) de email de notificações:</label>
                    <input type="text" id="editNotifEmails" name="notification_emails" class="form-control" placeholder="inserir emails (enter)" style="max-width:100%">
                    <span style="font-size:11px;color:#999">Digite o endereço de email e então pressione a tecla ENTER para adicioná-lo à lista.</span>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:20px;padding-top:16px;border-top:1px solid #E8E8E8">
                <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:6px;padding:8px 24px;font-size:14px">Salvar Regra</button>
                <button type="button" class="btn btn-outline" style="padding:8px 16px;font-size:14px" onclick="closeEditModal()">Cancelar</button>
            </div>
        </form>
    </div>
</div>

<!-- Log Modal -->
<div id="logModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.5);justify-content:center;align-items:flex-start;padding-top:80px">
    <div style="background:#fff;border-radius:8px;max-width:500px;width:95%;box-shadow:0 8px 32px rgba(0,0,0,.3);position:relative">
        <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 24px;border-bottom:1px solid #E8E8E8">
            <h3 style="margin:0;font-size:16px;font-weight:600">Log de alterações do Contrato</h3>
            <button onclick="closeLogModal()" style="background:none;border:none;font-size:22px;cursor:pointer;color:#888;padding:0;line-height:1">&times;</button>
        </div>
        <div id="logModalContent" style="padding:24px"></div>
        <div style="padding:0 24px 16px;text-align:right">
            <button type="button" class="btn btn-outline" style="padding:6px 16px;font-size:13px" onclick="closeLogModal()">Fechar</button>
        </div>
    </div>
</div>
