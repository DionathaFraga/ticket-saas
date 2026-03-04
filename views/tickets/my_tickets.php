<?php
$pageTitle = 'Meus Chamados';
$activeMenu = 'my-tickets';
$status = $status ?? ($_GET['status'] ?? '');
$filter = $filter ?? ($_GET['filter'] ?? '');
$priority = $priority ?? ($_GET['priority'] ?? '');
$isAll = (!$status && !$filter && !$priority);

$priorityLabels = ['urgente'=>'Urgente','alta'=>'Alta','normal'=>'Normal','baixa'=>'Baixa'];
$statusLabels = ['open'=>'Abertos','closed'=>'Finalizados','replied'=>'Respondidos'];
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Meus Chamados<?php if ($priority && isset($priorityLabels[$priority])): ?>: <?= $priorityLabels[$priority] ?><?php endif; ?></h1>
    <div class="d-flex gap-1">
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                Ordenar por <i class="fas fa-chevron-down" style="font-size:9px"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="?<?= http_build_query(array_merge($_GET, ['order'=>'date_desc'])) ?>" class="dropdown-item">Data (mais recente)</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['order'=>'date_asc'])) ?>" class="dropdown-item">Data (mais antigo)</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['order'=>'priority'])) ?>" class="dropdown-item">Prioridade</a>
            </div>
        </div>
    </div>
</div>

<div class="ticket-tabs mb-2">
    <a href="/my-tickets" class="ticket-tab <?= $isAll ? 'active' : '' ?>">Todos</a>
    <a href="/my-tickets?status=open" class="ticket-tab <?= $status === 'open' ? 'active' : '' ?>">Abertos</a>
    <a href="/my-tickets?status=closed" class="ticket-tab <?= $status === 'closed' ? 'active' : '' ?>">Finalizados</a>
    <a href="/my-tickets?status=replied" class="ticket-tab <?= $status === 'replied' ? 'active' : '' ?>">Respondidos</a>
</div>

<!-- Filters -->
<div class="d-flex gap-1 mb-2">
    <div style="flex:1;position:relative">
        <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#999"></i>
        <input type="text" id="myTicketSearch" class="form-control" placeholder="Buscar por assunto..." value="<?= e($_GET['q'] ?? '') ?>" style="padding-left:36px">
    </div>
    <div class="dropdown">
        <button class="btn btn-outline" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
            <?= ($priority && isset($priorityLabels[$priority])) ? $priorityLabels[$priority] : 'Prioridade' ?> <i class="fas fa-chevron-down" style="font-size:9px"></i>
        </button>
        <div class="dropdown-menu">
            <a href="/my-tickets?<?= http_build_query(array_merge($_GET, ['priority'=>''])) ?>" class="dropdown-item <?= !$priority ? 'active' : '' ?>">Todas</a>
            <a href="/my-tickets?<?= http_build_query(array_merge($_GET, ['priority'=>'urgente'])) ?>" class="dropdown-item <?= $priority === 'urgente' ? 'active' : '' ?>">Urgente</a>
            <a href="/my-tickets?<?= http_build_query(array_merge($_GET, ['priority'=>'alta'])) ?>" class="dropdown-item <?= $priority === 'alta' ? 'active' : '' ?>">Alta</a>
            <a href="/my-tickets?<?= http_build_query(array_merge($_GET, ['priority'=>'normal'])) ?>" class="dropdown-item <?= $priority === 'normal' ? 'active' : '' ?>">Normal</a>
            <a href="/my-tickets?<?= http_build_query(array_merge($_GET, ['priority'=>'baixa'])) ?>" class="dropdown-item <?= $priority === 'baixa' ? 'active' : '' ?>">Baixa</a>
        </div>
    </div>
    <button class="btn btn-primary" onclick="var q=document.getElementById('myTicketSearch').value;var u=new URLSearchParams(window.location.search);u.set('q',q);window.location.search=u.toString()">
        <i class="fas fa-filter"></i> Filtrar
    </button>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>ASSUNTO</th>
                    <th>DEPARTAMENTO</th>
                    <th>CLIENTE</th>
                    <th>DATA/HORA</th>
                    <th>STATUS</th>
                    <th>SITUAÇÃO</th>
                    <th>PRIORIDADE</th>
                    <th>ATENDENTE</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                <tr><td colspan="7" class="text-center text-muted" style="padding:40px">Nenhum chamado.</td></tr>
                <?php endif; ?>
                <?php foreach ($tickets as $t): ?>
                <tr onclick="window.location='/tickets/<?= $t->id ?>'" style="cursor:pointer">
                    <td><strong><?= e($t->subject) ?></strong></td>
                    <td><?= e($t->department_name ?? '-') ?></td>
                    <td><?= e($t->client_name ?? '-') ?></td>
                    <td class="text-sm"><?= formatDate($t->created_at) ?></td>
                    <td><?php if (!empty($t->custom_status_name)): ?><span class="badge" style="background:<?= e($t->custom_status_color ?? '#055ff0') ?>;color:#fff"><?= e($t->custom_status_name) ?></span><?php endif; ?></td>
                    <td class="text-sm"><?php $sitMap=['new'=>'Aguardando interação do atendente','open'=>'Aguardando interação do atendente','pending'=>'Pendente','awaiting_client'=>'Aguardando resposta do cliente','awaiting_agent'=>'Aguardando interação do atendente','on_hold'=>'Em espera','resolved'=>'Finalizado','closed'=>'Finalizado','cancelled'=>'Cancelado']; echo e($sitMap[$t->status] ?? ucfirst($t->status)); ?></td>
                    <td><?= priorityBadge($t->priority) ?></td>
                    <td class="text-sm"><?= e($t->agent_name ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!empty($pagination) && $pagination->total_pages > 1): ?>
<div class="d-flex justify-center mt-2">
    <?php for ($p = 1; $p <= $pagination->total_pages; $p++): ?>
    <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$p])) ?>" class="btn btn-sm <?= $p == ($pagination->current_page ?? 1) ? 'btn-primary' : 'btn-outline' ?>" style="margin:0 2px"><?= $p ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<style>
.ticket-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;overflow-x:auto}
.ticket-tab{padding:10px 16px;font-size:13px;color:#666;text-decoration:none;border-bottom:2px solid transparent;margin-bottom:-2px;white-space:nowrap}
.ticket-tab:hover{color:#333;border-bottom-color:#CCC}
.ticket-tab.active{color:var(--primary,#3B82F6);border-bottom-color:var(--primary,#3B82F6);font-weight:600}
</style>

<script>
document.addEventListener('click',function(e){
    if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown-menu.show').forEach(function(d){d.classList.remove('show')});
});
</script>
