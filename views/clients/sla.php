<?php $pageTitle = 'SLA por Cliente - ' . e($client->name ?? ''); $activeMenu = 'clients';
$departments = $departments ?? [];
$categories = $categories ?? [];
$rules = $rules ?? [];
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">
        SLA por Cliente - <?= e($client->name ?? '') ?> <?= !empty($client->cnpj) ? e($client->cnpj) : '' ?>
    </h1>
</div>

<div class="card">
    <div class="card-body">
        <!-- Tabs -->
        <div class="ticket-tabs mb-2">
            <a href="#" class="ticket-tab active" data-sla-tab="politicas">Políticas</a>
            <a href="#" class="ticket-tab" data-sla-tab="contrato">Contrato de Horas</a>
            <a href="#" class="ticket-tab" data-sla-tab="valores">Valores</a>
            <a href="#" class="ticket-tab" data-sla-tab="init">Inicialização</a>
            <a href="#" class="ticket-tab" data-sla-tab="deadline">Deadline</a>
            <a href="#" class="ticket-tab" data-sla-tab="prioridade">Priorização</a>
        </div>

        <!-- ========== POLITICAS ========== -->
        <div class="sla-panel" id="sla-politicas">
            <form method="POST" action="/clients/<?= $client->id ?>/sla">
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Cota de chamados mensais:</label>
                        <input type="number" name="monthly_quota" class="form-control" value="<?= e($sla->monthly_quota ?? 0) ?>" style="max-width:140px" min="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <input type="checkbox" name="block_tickets" value="1" <?= !empty($sla->block_tickets) ? 'checked' : '' ?>>
                            Não permitir criação de chamados
                        </label>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <div class="toggle-switch">
                                <input type="checkbox" name="is_active" value="1" <?= ($sla->is_active ?? 1) ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </div>
                            Ativo
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Salvar Modificações</button>
            </form>
        </div>

        <!-- ========== CONTRATO DE HORAS ========== -->
        <div class="sla-panel" id="sla-contrato" style="display:none">
            <p class="text-muted" style="margin-bottom:16px">Defina a quantidade de horas em contrato para o SLA.</p>

            <div class="card mb-2">
                <div class="card-header">Regra</div>
                <div class="card-body">
                    <form method="POST" action="/clients/<?= $client->id ?>/sla/rule">
                        <?= csrf_field() ?>
                        <input type="hidden" name="rule_type" value="contrato">
                        <div class="form-row" style="flex-wrap:wrap">
                            <div class="form-group" style="min-width:180px">
                                <label class="form-label">Departamento:</label>
                                <select name="department_id" class="form-control">
                                    <option value="">Todos</option>
                                    <?php foreach ($departments as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="min-width:180px">
                                <label class="form-label">Categoria:</label>
                                <select name="category_id" class="form-control">
                                    <option value="">Todos</option>
                                    <?php foreach ($categories as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-row" style="flex-wrap:wrap;align-items:flex-end">
                            <div class="form-group" style="min-width:100px">
                                <label class="form-label">Horas:</label>
                                <input type="number" name="hours" class="form-control" placeholder="Horas" min="0" style="max-width:100px">
                            </div>
                            <div class="form-group" style="min-width:100px">
                                <label class="form-label">Minutos:</label>
                                <input type="number" name="minutes" class="form-control" placeholder="Min" min="0" max="59" style="max-width:100px">
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-success">Criar Regra</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php $cr = array_filter($rules, fn($r) => $r->rule_type === 'contrato'); ?>
            <div class="card">
                <table class="table">
                    <thead><tr><th>Departamento</th><th>Categoria</th><th>Horas Contratadas</th><th style="width:50px"></th></tr></thead>
                    <tbody>
                    <?php if (empty($cr)): ?><tr><td colspan="4" class="text-center text-muted" style="padding:30px">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                    <?php foreach ($cr as $r): ?>
                    <tr>
                        <td><?= e($r->department_name ?? 'Todos') ?></td>
                        <td><?= e($r->category_name ?? 'Todos') ?></td>
                        <td><?= (int)$r->hours ?>h <?= (int)$r->minutes ?>min</td>
                        <td><form method="POST" action="/clients/<?= $client->id ?>/sla/rule/<?= $r->id ?>/delete" style="display:inline"><?= csrf_field() ?><button class="btn btn-outline btn-sm" style="color:#EF4444" onclick="return confirm('Excluir regra?')"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== VALORES ========== -->
        <div class="sla-panel" id="sla-valores" style="display:none">
            <p class="text-muted" style="margin-bottom:16px">Defina os valores por hora trabalhada e o deadline das solicitacoes.</p>

            <div class="card mb-2">
                <div class="card-header">Regra</div>
                <div class="card-body">
                    <form method="POST" action="/clients/<?= $client->id ?>/sla/rule">
                        <?= csrf_field() ?>
                        <input type="hidden" name="rule_type" value="valores">
                        <div class="form-row" style="flex-wrap:wrap">
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Departamento:</label>
                                <select name="department_id" class="form-control">
                                    <option value="">Todos</option>
                                    <?php foreach ($departments as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Categoria:</label>
                                <select name="category_id" class="form-control">
                                    <option value="">Todos</option>
                                    <?php foreach ($categories as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="min-width:140px">
                                <label class="form-label">Prioridade:</label>
                                <select name="priority" class="form-control">
                                    <option value="">Todas</option>
                                    <option value="urgente">Urgente</option><option value="alta">Alta</option>
                                    <option value="normal">Normal</option><option value="baixa">Baixa</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row" style="flex-wrap:wrap;align-items:flex-end">
                            <div class="form-group">
                                <label class="form-label">Valor Hora:</label>
                                <input type="text" name="hourly_rate" class="form-control" value="0,00" style="max-width:130px">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Valor Hora ao Exceder:</label>
                                <input type="text" name="overtime_rate" class="form-control" value="0,00" style="max-width:130px">
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-success">Criar Regra</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php $vr = array_filter($rules, fn($r) => $r->rule_type === 'valores'); ?>
            <div class="card">
                <table class="table">
                    <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th>Valor/Hora</th><th>Valor Excedente</th><th style="width:50px"></th></tr></thead>
                    <tbody>
                    <?php if (empty($vr)): ?><tr><td colspan="6" class="text-center text-muted" style="padding:30px">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                    <?php foreach ($vr as $r): ?>
                    <tr>
                        <td><?= e($r->department_name ?? 'Todos') ?></td>
                        <td><?= e($r->category_name ?? 'Todos') ?></td>
                        <td><?= e($r->priority ?: 'Todas') ?></td>
                        <td>R$ <?= number_format((float)($r->hourly_rate ?? 0), 2, ',', '.') ?></td>
                        <td>R$ <?= number_format((float)($r->overtime_rate ?? 0), 2, ',', '.') ?></td>
                        <td><form method="POST" action="/clients/<?= $client->id ?>/sla/rule/<?= $r->id ?>/delete" style="display:inline"><?= csrf_field() ?><button class="btn btn-outline btn-sm" style="color:#EF4444" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== INICIALIZACAO ========== -->
        <div class="sla-panel" id="sla-init" style="display:none">
            <p class="text-muted" style="margin-bottom:16px">Defina o tempo maximo para inicialização dos chamados.</p>

            <div class="card mb-2">
                <div class="card-header">Regra</div>
                <div class="card-body">
                    <form method="POST" action="/clients/<?= $client->id ?>/sla/rule">
                        <?= csrf_field() ?>
                        <input type="hidden" name="rule_type" value="init">
                        <div class="form-row" style="flex-wrap:wrap">
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Departamento:</label>
                                <select name="department_id" class="form-control"><option value="">Todos</option><?php foreach ($departments as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Categoria:</label>
                                <select name="category_id" class="form-control"><option value="">Todos</option><?php foreach ($categories as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="form-group" style="min-width:140px">
                                <label class="form-label">Prioridade:</label>
                                <select name="priority" class="form-control"><option value="">Todas</option><option value="urgente">Urgente</option><option value="alta">Alta</option><option value="normal">Normal</option><option value="baixa">Baixa</option></select>
                            </div>
                        </div>
                        <div class="form-row" style="flex-wrap:wrap;align-items:flex-end">
                            <div class="form-group" style="min-width:100px">
                                <label class="form-label">Horas:</label>
                                <input type="number" name="hours" class="form-control" placeholder="Horas" min="0" style="max-width:100px">
                            </div>
                            <div class="form-group" style="min-width:100px">
                                <label class="form-label">Minutos:</label>
                                <input type="number" name="minutes" class="form-control" placeholder="Min" min="0" max="59" style="max-width:100px">
                            </div>
                            <div class="form-group" style="min-width:180px">
                                <label class="form-label">Turno de SLA:</label>
                                <select name="sla_shift" class="form-control"><option value="default">Turno Padrão de SLA</option><option value="business">Horário Comercial (8h-18h)</option><option value="24x7">24x7</option></select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group" style="margin-bottom:0">
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="email_critical" value="1"> Enviar email ao alcancar nivel critico (50% a 70%)</label>
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="email_urgent" value="1"> Enviar email ao alcancar nivel urgente (70% a 100%)</label>
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="email_expired" value="1"> Enviar email ao prazo expirar</label>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group" style="max-width:360px">
                                <label class="form-label">Email(s) de notificação:</label>
                                <input type="text" name="notification_emails" class="form-control" placeholder="inserir emails (enter)">
                                <span class="text-sm text-muted">Pressione ENTER para adicionar.</span>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">Criar Regra</button>
                    </form>
                </div>
            </div>

            <?php $ir = array_filter($rules, fn($r) => $r->rule_type === 'init'); ?>
            <div class="card">
                <table class="table">
                    <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th>Inicio</th><th>Turno</th><th>Email</th><th style="width:50px"></th></tr></thead>
                    <tbody>
                    <?php if (empty($ir)): ?><tr><td colspan="7" class="text-center text-muted" style="padding:30px">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                    <?php foreach ($ir as $r): ?>
                    <tr>
                        <td><?= e($r->department_name ?? 'Todos') ?></td>
                        <td><?= e($r->category_name ?? 'Todos') ?></td>
                        <td><?= e($r->priority ?: 'Todas') ?></td>
                        <td><?= (int)$r->hours ?>h <?= (int)$r->minutes ?>min</td>
                        <td><?= e($r->sla_shift ?? 'Padrão') ?></td>
                        <td class="text-sm"><?= !empty($r->email_critical) ? 'Critico ' : '' ?><?= !empty($r->email_urgent) ? 'Urgente ' : '' ?><?= !empty($r->email_expired) ? 'Expirado' : '' ?><?= (empty($r->email_critical) && empty($r->email_urgent) && empty($r->email_expired)) ? '-' : '' ?></td>
                        <td><form method="POST" action="/clients/<?= $client->id ?>/sla/rule/<?= $r->id ?>/delete" style="display:inline"><?= csrf_field() ?><button class="btn btn-outline btn-sm" style="color:#EF4444" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== DEADLINE ========== -->
        <div class="sla-panel" id="sla-deadline" style="display:none">
            <p class="text-muted" style="margin-bottom:16px">Defina uma regra para definir quando o chamado deve receber uma resolução.</p>

            <div class="card mb-2">
                <div class="card-header">Regra</div>
                <div class="card-body">
                    <form method="POST" action="/clients/<?= $client->id ?>/sla/rule">
                        <?= csrf_field() ?>
                        <input type="hidden" name="rule_type" value="deadline">
                        <div class="form-row" style="flex-wrap:wrap">
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Departamento:</label>
                                <select name="department_id" class="form-control"><option value="">Todos</option><?php foreach ($departments as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Categoria:</label>
                                <select name="category_id" class="form-control"><option value="">Todos</option><?php foreach ($categories as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="form-group" style="min-width:140px">
                                <label class="form-label">Prioridade:</label>
                                <select name="priority" class="form-control"><option value="">Todas</option><option value="urgente">Urgente</option><option value="alta">Alta</option><option value="normal">Normal</option><option value="baixa">Baixa</option></select>
                            </div>
                        </div>
                        <div class="form-row" style="flex-wrap:wrap;align-items:flex-end">
                            <div class="form-group" style="min-width:100px">
                                <label class="form-label">Horas:</label>
                                <input type="number" name="hours" class="form-control" placeholder="Horas" min="0" style="max-width:100px">
                            </div>
                            <div class="form-group" style="min-width:100px">
                                <label class="form-label">Minutos:</label>
                                <input type="number" name="minutes" class="form-control" placeholder="Min" min="0" max="59" style="max-width:100px">
                            </div>
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Pausa:</label>
                                <select name="pause_type" class="form-control"><option value="none">Não Pausar</option><option value="on_reply">Pausar ao ser respondido</option><option value="on_status">Pausar com Status</option></select>
                            </div>
                            <div class="form-group" style="min-width:180px">
                                <label class="form-label">Turno de SLA:</label>
                                <select name="sla_shift" class="form-control"><option value="default">Turno Padrão de SLA</option><option value="business">Horário Comercial (8h-18h)</option><option value="24x7">24x7</option></select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group" style="margin-bottom:0">
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="email_critical" value="1"> Enviar email ao alcancar nivel critico (50% a 70%)</label>
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="email_urgent" value="1"> Enviar email ao alcancar nivel urgente (70% a 100%)</label>
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="email_expired" value="1"> Enviar email ao prazo expirar</label>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group" style="max-width:360px">
                                <label class="form-label">Email(s) de notificação:</label>
                                <input type="text" name="notification_emails" class="form-control" placeholder="inserir emails (enter)">
                                <span class="text-sm text-muted">Pressione ENTER para adicionar.</span>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">Criar Regra</button>
                    </form>
                </div>
            </div>

            <?php $dr = array_filter($rules, fn($r) => $r->rule_type === 'deadline'); ?>
            <div class="card">
                <table class="table">
                    <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th>Deadline</th><th>Pausa</th><th>Turno</th><th>Email</th><th style="width:50px"></th></tr></thead>
                    <tbody>
                    <?php if (empty($dr)): ?><tr><td colspan="8" class="text-center text-muted" style="padding:30px">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                    <?php foreach ($dr as $r): ?>
                    <tr>
                        <td><?= e($r->department_name ?? 'Todos') ?></td>
                        <td><?= e($r->category_name ?? 'Todos') ?></td>
                        <td><?= e($r->priority ?: 'Todas') ?></td>
                        <td><?= (int)$r->hours ?>h <?= (int)$r->minutes ?>min</td>
                        <td><?= ($r->pause_type ?? 'none') === 'none' ? 'Nao' : (($r->pause_type ?? '') === 'on_reply' ? 'Ao responder' : 'Com status') ?></td>
                        <td><?= e($r->sla_shift ?? 'Padrão') ?></td>
                        <td class="text-sm"><?= !empty($r->email_critical) ? 'Critico ' : '' ?><?= !empty($r->email_urgent) ? 'Urgente ' : '' ?><?= !empty($r->email_expired) ? 'Expirado' : '' ?><?= (empty($r->email_critical) && empty($r->email_urgent) && empty($r->email_expired)) ? '-' : '' ?></td>
                        <td><form method="POST" action="/clients/<?= $client->id ?>/sla/rule/<?= $r->id ?>/delete" style="display:inline"><?= csrf_field() ?><button class="btn btn-outline btn-sm" style="color:#EF4444" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ========== PRIORIZACAO ========== -->
        <div class="sla-panel" id="sla-prioridade" style="display:none">
            <p class="text-muted" style="margin-bottom:16px">Defina a prioridade padrão para um chamado ao ser criado.</p>

            <div class="card mb-2">
                <div class="card-header">Regra</div>
                <div class="card-body">
                    <form method="POST" action="/clients/<?= $client->id ?>/sla/rule">
                        <?= csrf_field() ?>
                        <input type="hidden" name="rule_type" value="prioridade">
                        <div class="form-row" style="flex-wrap:wrap;align-items:flex-end">
                            <div class="form-group" style="min-width:180px">
                                <label class="form-label">Departamento:</label>
                                <select name="department_id" class="form-control"><option value="">Todos</option><?php foreach ($departments as $d): ?><option value="<?= $d->id ?>"><?= e($d->name) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="form-group" style="min-width:180px">
                                <label class="form-label">Categoria:</label>
                                <select name="category_id" class="form-control"><option value="">Todos</option><?php foreach ($categories as $c): ?><option value="<?= $c->id ?>"><?= e($c->name) ?></option><?php endforeach; ?></select>
                            </div>
                            <div class="form-group" style="min-width:160px">
                                <label class="form-label">Prioridade:</label>
                                <select name="priority" class="form-control" required><option value="">Escolher...</option><option value="urgente">Urgente</option><option value="alta">Alta</option><option value="normal">Normal</option><option value="baixa">Baixa</option></select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-success">Criar Regra</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php $pr = array_filter($rules, fn($r) => $r->rule_type === 'prioridade'); ?>
            <div class="card">
                <table class="table">
                    <thead><tr><th>Departamento</th><th>Categoria</th><th>Prioridade</th><th style="width:50px"></th></tr></thead>
                    <tbody>
                    <?php if (empty($pr)): ?><tr><td colspan="4" class="text-center text-muted" style="padding:30px">Ainda não existem contratos criados.</td></tr><?php endif; ?>
                    <?php foreach ($pr as $r): ?>
                    <tr>
                        <td><?= e($r->department_name ?? 'Todos') ?></td>
                        <td><?= e($r->category_name ?? 'Todos') ?></td>
                        <td><?= priorityBadge($r->priority) ?></td>
                        <td><form method="POST" action="/clients/<?= $client->id ?>/sla/rule/<?= $r->id ?>/delete" style="display:inline"><?= csrf_field() ?><button class="btn btn-outline btn-sm" style="color:#EF4444" onclick="return confirm('Excluir?')"><i class="fas fa-trash"></i></button></form></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<div class="d-flex justify-end">
    <a href="/clients" class="btn btn-outline">Cancelar</a>
</div>

<script>
document.querySelectorAll('[data-sla-tab]').forEach(function(tab) {
    tab.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelectorAll('.sla-panel').forEach(function(p){p.style.display='none'});
        document.querySelectorAll('[data-sla-tab]').forEach(function(t){t.classList.remove('active')});
        document.getElementById('sla-' + tab.getAttribute('data-sla-tab')).style.display = 'block';
        tab.classList.add('active');
    });
});
</script>
