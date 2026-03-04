<?php
$activeMenu = 'tickets';
// Keep sidebar on Administração > Atendentes when coming from settings/users
if (($_GET['from'] ?? '') === 'admin-users') {
    $activeMenu = 'admin-users';
}
// Dynamic page title based on filter
$filter = $_GET['filter'] ?? '';
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';
$view = $_GET['view'] ?? '';
$category = $_GET['category'] ?? '';
$clientName = $clientName ?? '';
$clientFilter = $clientFilter ?? '';

$titleMap = [
    'awaiting_agent' => 'Aguardando Atendente',
    'awaiting_approval' => 'Aguardando Aprovação',
    'all_deadline_overdue' => 'Todos com Deadline Vencido',
    'deadline_overdue' => 'Abertos com Deadline Vencido',
    'init_overdue' => 'Abertos com Inicialização Vencida',
    'startup' => 'Inicialização',
];
$statusMap = [
    'open' => 'Abertos',
    'closed' => 'Finalizados',
    'cancelled' => 'Cancelados',
    'not_started' => 'Não Iniciados',
];
$priorityMap = [
    'urgente' => 'Prioridade Urgente',
    'alta' => 'Prioridade Alta',
    'normal' => 'Prioridade Normal',
    'baixa' => 'Prioridade Baixa',
];

$subtitle = 'Todos';
if (!empty($clientName)) $subtitle = 'Cliente - ' . $clientName;
elseif (!empty($agentName ?? '')) $subtitle = 'Atendente - ' . $agentName;
elseif ($filter && isset($titleMap[$filter])) $subtitle = $titleMap[$filter];
elseif ($status && isset($statusMap[$status])) $subtitle = $statusMap[$status];
elseif ($priority && isset($priorityMap[$priority])) $subtitle = $priorityMap[$priority];
elseif ($view === 'calendar') $subtitle = 'Calendário';
elseif ($view === 'search') $subtitle = 'Busca Avançada';
elseif ($category && !empty($categoryName)) $subtitle = $categoryName;

$pageTitle = 'Chamados: ' . $subtitle;

// Tab counts
$countAll = $ticketCounts['all'] ?? count($tickets);
$countAwaiting = $ticketCounts['awaiting_agent'] ?? 0;
$countOpen = $ticketCounts['open'] ?? 0;
$countClosed = $ticketCounts['closed'] ?? 0;
$countDeadline = $ticketCounts['deadline_overdue'] ?? 0;
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Chamados: <?= e($subtitle) ?></h1>
    <div class="d-flex gap-1">
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                Ordenar por <i class="fas fa-chevron-down" style="font-size:9px"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="?<?= http_build_query(array_merge($_GET, ['order'=>'date_desc'])) ?>" class="dropdown-item">Data (mais recente)</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['order'=>'date_asc'])) ?>" class="dropdown-item">Data (mais antigo)</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['order'=>'priority'])) ?>" class="dropdown-item">Prioridade</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['order'=>'subject'])) ?>" class="dropdown-item">Assunto</a>
            </div>
        </div>
        <a href="/tickets/create" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Chamado</a>
    </div>
</div>

<!-- Tabs (hidden when viewing client-specific tickets) -->
<?php if (empty($clientFilter) && empty($agentFilter ?? '')): ?>
<div class="ticket-tabs mb-2">
    <a href="/tickets" class="ticket-tab <?= (!$filter && !$status && !$priority && !$view && !$category) ? 'active' : '' ?>">
        Todos <span class="tab-count"><?= $countAll ?></span>
    </a>
    <a href="/tickets?filter=awaiting_agent" class="ticket-tab <?= $filter === 'awaiting_agent' ? 'active' : '' ?>">
        Aguardando Atendente <span class="tab-count"><?= $countAwaiting ?></span>
    </a>
    <a href="/tickets?status=open" class="ticket-tab <?= $status === 'open' ? 'active' : '' ?>">
        Abertos <span class="tab-count"><?= $countOpen ?></span>
    </a>
    <a href="/tickets?status=closed" class="ticket-tab <?= $status === 'closed' ? 'active' : '' ?>">
        Finalizados <span class="tab-count"><?= $countClosed ?></span>
    </a>
    <a href="/tickets?filter=deadline_overdue" class="ticket-tab <?= $filter === 'deadline_overdue' ? 'active' : '' ?>">
        Deadline Vencido <span class="tab-count"><?= $countDeadline ?></span>
    </a>
</div>
<?php endif; ?>

<!-- Search bar -->
<div class="d-flex gap-1 mb-2">
    <div style="flex:1;position:relative">
        <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#999"></i>
        <input type="text" id="ticketSearch" class="form-control" placeholder="Buscar por assunto, número ou cliente..." value="<?= e($_GET['q'] ?? '') ?>" style="padding-left:36px">
    </div>
    <div class="dropdown">
        <button class="btn btn-outline" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">Prioridade <i class="fas fa-chevron-down" style="font-size:9px"></i></button>
        <div class="dropdown-menu">
            <a href="?<?= http_build_query(array_merge($_GET, ['priority'=>''])) ?>" class="dropdown-item">Todas</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['priority'=>'urgente'])) ?>" class="dropdown-item">Urgente</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['priority'=>'alta'])) ?>" class="dropdown-item">Alta</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['priority'=>'normal'])) ?>" class="dropdown-item">Normal</a>
            <a href="?<?= http_build_query(array_merge($_GET, ['priority'=>'baixa'])) ?>" class="dropdown-item">Baixa</a>
        </div>
    </div>
    <div class="dropdown">
        <button class="btn btn-outline" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">Departamento <i class="fas fa-chevron-down" style="font-size:9px"></i></button>
        <div class="dropdown-menu">
            <a href="?<?= http_build_query(array_merge($_GET, ['dept'=>''])) ?>" class="dropdown-item">Todos</a>
            <?php foreach ($departments ?? [] as $d): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['dept'=>$d->id])) ?>" class="dropdown-item"><?= e($d->name) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <button class="btn btn-primary" onclick="var q=document.getElementById('ticketSearch').value;var u=new URLSearchParams(window.location.search);u.set('q',q);window.location.search=u.toString()">
        <i class="fas fa-filter"></i> Filtrar
    </button>
</div>

<!-- Table -->
<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:30px"><input type="checkbox" id="selectAll"></th>
                    <th>ASSUNTO</th>
                    <th>DEPARTAMENTO</th>
                    <th>CLIENTE</th>
                    <th>DATA/HORA</th>
                    <th>DEADLINE</th>
                    <th>AGENDAMENTO</th>
                    <th>STATUS</th>
                    <th>SITUACAO</th>
                    <th>PRIORIDADE</th>
                    <th>ATENDENTE</th>
                    <th>SLA</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                <tr><td colspan="12" class="text-center text-muted" style="padding:40px">Nenhum chamado encontrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($tickets as $t): ?>
                <tr onclick="window.location='/tickets/<?= $t->id ?>'" style="cursor:pointer">
                    <td onclick="event.stopPropagation()"><input type="checkbox" name="selected[]" value="<?= $t->id ?>"></td>
                    <td><strong><?= e($t->subject) ?></strong></td>
                    <td><?= e($t->department_name ?? '') ?></td>
                    <td><?= e($t->client_name ?? '') ?></td>
                    <td class="text-sm"><?= date('d/m/Y H:i', strtotime($t->created_at)) ?></td>
                    <td class="text-sm"><?= $t->deadline ? date('d/m/Y H:i', strtotime($t->deadline)) : '' ?></td>
                    <td class="text-sm"><?= $t->scheduled_at ? date('d/m/Y H:i', strtotime($t->scheduled_at)) : '' ?></td>
                    <td><?php if (!empty($t->custom_status_name)): ?><span class="badge" style="background:<?= e($t->custom_status_color ?? '#055ff0') ?>;color:#fff"><?= e($t->custom_status_name) ?></span><?php endif; ?></td>
                    <td class="text-sm"><?php
                        $sitMap = ['new'=>'Aguardando interação do atendente','open'=>'Aguardando interação do atendente','pending'=>'Pendente','awaiting_client'=>'Aguardando resposta do cliente','awaiting_agent'=>'Aguardando interação do atendente','on_hold'=>'Em espera','resolved'=>'Finalizado','closed'=>'Finalizado','cancelled'=>'Cancelado'];
                        echo e($sitMap[$t->status] ?? ucfirst($t->status));
                    ?></td>
                    <td><?= priorityBadge($t->priority) ?></td>
                    <td class="text-sm"><?= e($t->agent_name ?? 'Não definido') ?></td>
                    <td><?= !empty($t->sla_status) ? slaBadge($t->sla_status) : '' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.ticket-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;overflow-x:auto;scrollbar-width:none;-ms-overflow-style:none}
.ticket-tabs::-webkit-scrollbar{display:none}
.ticket-tab{padding:10px 16px;font-size:13px;color:#666;text-decoration:none;border-bottom:2px solid transparent;margin-bottom:-2px;white-space:nowrap;transition:all 0.2s}
.ticket-tab:hover{color:#333;border-bottom-color:#CCC}
.ticket-tab.active{color:var(--primary,#3B82F6);border-bottom-color:var(--primary,#3B82F6);font-weight:600}
.tab-count{background:#E8E8E8;color:#555;font-size:11px;padding:1px 6px;border-radius:8px;margin-left:4px}
.ticket-tab.active .tab-count{background:var(--primary,#3B82F6);color:#fff}
</style>

<script>
document.getElementById('selectAll').addEventListener('change',function(){
    document.querySelectorAll('input[name="selected[]"]').forEach(function(cb){cb.checked=this.checked}.bind(this));
});
document.addEventListener('click',function(e){
    if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown-menu.show').forEach(function(d){d.classList.remove('show')});
});
</script>
