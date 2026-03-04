<?php $pageTitle = 'Chamados: Status - ' . e($statusName); $activeMenu = 'admin-status'; ?>

<style>
.tkt-table{width:100%;border-collapse:collapse;font-size:12px}
.tkt-table thead{background:#fff;border-bottom:2px solid #E8E8E8}
.tkt-table th{text-align:left;padding:8px 10px;font-weight:600;color:#555;font-size:12px;white-space:nowrap}
.tkt-table td{padding:8px 10px;border-bottom:1px solid #F0F0F0;color:#333;vertical-align:middle}
.tkt-table tr:hover{background:#fafafa}
.tkt-table td a{color:#333;text-decoration:none}
.tkt-table td a:hover{text-decoration:underline;color:var(--primary,#DC3545)}
.badge-st{display:inline-block;padding:2px 10px;border-radius:4px;font-size:10px;font-weight:700;color:#fff;white-space:nowrap;letter-spacing:.3px}
.badge-pri{display:inline-block;padding:2px 8px;border-radius:4px;font-size:10px;font-weight:700;color:#fff;white-space:nowrap}
.sla-bar{width:60px;height:8px;border-radius:4px;display:inline-block}
.chk-all{display:flex;align-items:center;gap:6px}
.chk-all input{width:15px;height:15px;accent-color:var(--primary,#3B82F6)}
.dropdown-sm{position:relative;display:inline-block}
.dropdown-sm .dd-btn{background:none;border:1px solid #ddd;border-radius:4px;padding:2px 6px;cursor:pointer;font-size:11px;color:#888}
.dropdown-sm .dd-menu{display:none;position:absolute;top:100%;left:0;background:#fff;border:1px solid #ddd;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.1);z-index:10;min-width:120px}
.dropdown-sm .dd-menu.show{display:block}
.dropdown-sm .dd-menu a{display:block;padding:6px 12px;font-size:12px;color:#333;text-decoration:none}
.dropdown-sm .dd-menu a:hover{background:#f5f5f5}
</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0;font-size:18px"><?= $pageTitle ?></h1>
    <div class="dropdown">
        <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
            Ordenar por <i class="fas fa-chevron-down" style="font-size:9px"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-right">
            <a href="?order=date" class="dropdown-item">Data/Hora</a>
            <a href="?order=priority" class="dropdown-item">Prioridade</a>
            <a href="?order=subject" class="dropdown-item">Assunto</a>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="tkt-table">
        <thead>
            <tr>
                <th style="width:30px">
                    <div class="chk-all">
                        <input type="checkbox" id="chkAll" onclick="document.querySelectorAll('.tkt-chk').forEach(c=>c.checked=this.checked)">
                        <div class="dropdown-sm">
                            <button class="dd-btn" onclick="this.nextElementSibling.classList.toggle('show')"><i class="fas fa-caret-down"></i></button>
                            <div class="dd-menu">
                                <a href="#" onclick="document.querySelectorAll('.tkt-chk').forEach(c=>c.checked=true);return false">Selecionar todos</a>
                                <a href="#" onclick="document.querySelectorAll('.tkt-chk').forEach(c=>c.checked=false);return false">Desmarcar todos</a>
                            </div>
                        </div>
                    </div>
                </th>
                <th>Assunto</th>
                <th>Departamento</th>
                <th>Cliente</th>
                <th>Data/Hora</th>
                <th>Deadline</th>
                <th>Agendamento</th>
                <th>Status</th>
                <th>Situação</th>
                <th>Prioridade</th>
                <th>Atendente</th>
                <th>SLA</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($tickets)): ?>
        <tr><td colspan="12" class="text-center text-muted" style="padding:40px">Nenhum chamado encontrado com este status.</td></tr>
        <?php endif; ?>
        <?php foreach ($tickets as $t):
            $prioMap = ['baixa'=>['#3B82F6','BAIXA'],'normal'=>['#4CAF50','NORMAL'],'alta'=>['#F59E0B','ALTA'],'urgente'=>['#DC3545','URGENTE']];
            $pri = $prioMap[$t->priority ?? 'normal'] ?? ['#999','NORMAL'];

            // Status badge - usa o status customizado se existir
            $tStatusName = $statusName;
            $tStatusColor = $statusColor;

            // Mapa de situações
            $sitMap = ['new'=>'Novo','open'=>'Aberto','pending'=>'Pendente','awaiting_client'=>'Aguardando resposta do cliente','awaiting_agent'=>'Aguardando interação do atendente','on_hold'=>'Em espera','resolved'=>'Finalizado','closed'=>'Finalizado','cancelled'=>'Cancelado'];
            $situation = $sitMap[$t->status ?? ''] ?? ($t->status ?? 'Aguardando interação do atendente');
        ?>
        <tr>
            <td><input type="checkbox" class="tkt-chk"></td>
            <td><a href="/tickets/<?= $t->id ?>"><?= e($t->subject ?? '-') ?></a></td>
            <td><?= e($t->dept_name ?? '-') ?></td>
            <td style="max-width:320px"><?= e($t->client_name ?? '-') ?></td>
            <td style="white-space:nowrap"><?= $t->created_at ? date('d/m/Y H:i', strtotime($t->created_at)) : '-' ?></td>
            <td style="white-space:nowrap"><?= !empty($t->deadline) ? date('d/m/Y H:i', strtotime($t->deadline)) : '' ?></td>
            <td style="white-space:nowrap"><?= !empty($t->scheduled_at) ? date('d/m/Y H:i', strtotime($t->scheduled_at)) : '' ?></td>
            <td><span class="badge-st" style="background:<?= e($tStatusColor) ?>"><?= e($tStatusName) ?></span></td>
            <td style="font-size:11px;color:#666"><?= e($situation) ?></td>
            <td><span class="badge-pri" style="background:<?= $pri[0] ?>"><?= $pri[1] ?></span></td>
            <td style="white-space:nowrap"><?= e($t->agent_name ?? '-') ?></td>
            <td><span class="sla-bar" style="background:<?= e($tStatusColor) ?>"></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown-sm') && !e.target.closest('.dropdown'))
        document.querySelectorAll('.dd-menu.show, .dropdown-menu.show').forEach(function(m) { m.classList.remove('show'); });
});
</script>
