<?php $pageTitle = 'Meu Painel'; $activeMenu = 'dashboard'; ?>

<h1 class="page-title">Meu Painel</h1>

<!-- Stats Cards -->
<div class="stats-grid">
    <a href="/tickets?status=new" class="stat-card" style="text-decoration:none;color:inherit">
        <div class="stat-icon red"><i class="fas fa-plus-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['new_tickets'] ?></div>
            <div class="stat-label">Novos Chamados</div>
        </div>
    </a>
    <a href="/tickets?status=open" class="stat-card" style="text-decoration:none;color:inherit">
        <div class="stat-icon blue"><i class="fas fa-folder-open"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_open'] ?></div>
            <div class="stat-label">Abertos</div>
        </div>
    </a>
    <a href="/tickets?filter=awaiting_agent" class="stat-card" style="text-decoration:none;color:inherit">
        <div class="stat-icon yellow"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['awaiting_team'] ?></div>
            <div class="stat-label">Aguardando Equipe</div>
        </div>
    </a>
    <a href="/tickets?status=closed" class="stat-card" style="text-decoration:none;color:inherit">
        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['resolved_today'] ?></div>
            <div class="stat-label">Resolvidos Hoje</div>
        </div>
    </a>
    <a href="/clients" class="stat-card" style="text-decoration:none;color:inherit">
        <div class="stat-icon purple"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total_clients'] ?></div>
            <div class="stat-label">Clientes</div>
        </div>
    </a>
</div>

<?php if ($partnerStats): ?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-building"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $partnerStats['total_tenants'] ?></div>
            <div class="stat-label">Total Tenants</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-key"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $partnerStats['active_licenses'] ?></div>
            <div class="stat-label">Licenças Ativas</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-handshake"></i></div>
        <div class="stat-info">
            <div class="stat-value"><?= $partnerStats['total_partners'] ?></div>
            <div class="stat-label">Parceiros</div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Charts -->
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            Chamados recebidos nos últimos 7 dias
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="ticketsChart"></canvas>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            Chamados por Status
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="ticket-tabs mb-0" style="flex-wrap:wrap">
    <a href="#" class="ticket-tab active" data-tab="new" onclick="switchDashTab(event,'new')">
        Novos Chamados <span class="tab-count"><?= $stats['new_tickets'] ?></span>
    </a>
    <a href="#" class="ticket-tab" data-tab="replied" onclick="switchDashTab(event,'replied')">
        Chamados Respondidos <span class="tab-count"><?= $stats['replied'] ?? 0 ?></span>
    </a>
    <a href="#" class="ticket-tab" data-tab="linked" onclick="switchDashTab(event,'linked')">
        Novos Chamados Vinculados <span class="tab-count"><?= $stats['linked_new'] ?? 0 ?></span>
    </a>
    <a href="#" class="ticket-tab" data-tab="open" onclick="switchDashTab(event,'open')">
        Abertos <span class="tab-count"><?= $stats['total_open'] ?></span>
    </a>
    <a href="#" class="ticket-tab" data-tab="openteam" onclick="switchDashTab(event,'openteam')">
        Abertos da Equipe <span class="tab-count"><?= $stats['open_team'] ?? 0 ?></span>
    </a>
    <a href="#" class="ticket-tab" data-tab="awaiting" onclick="switchDashTab(event,'awaiting')">
        Aguardando Ação da Equipe <span class="tab-count"><?= $stats['awaiting_team'] ?></span>
    </a>
    <a href="#" class="ticket-tab" data-tab="internal" onclick="switchDashTab(event,'internal')">
        Internos e Escalonados Respondidos <span class="tab-count"><?= $stats['internal_escalated_replied'] ?? 0 ?></span>
    </a>
</div>

<!-- Tickets Tables (one per tab, only one visible) -->
<?php
$tabData = [
    'new' => $awaitingAgent ?? [],
    'replied' => $repliedTickets ?? [],
    'linked' => $linkedNew ?? [],
    'open' => $openTickets ?? [],
    'openteam' => $openTeam ?? [],
    'awaiting' => $awaitingTeam ?? [],
    'internal' => $internalEscalatedReplied ?? [],
];
foreach ($tabData as $tabId => $tabTickets):
?>
<div class="card dash-tab-content" id="tab-<?= $tabId ?>" style="<?= $tabId !== 'new' ? 'display:none' : '' ?>">
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Assunto</th>
                    <th>Departamento</th>
                    <th>Cliente</th>
                    <th>Data/Hora</th>
                    <th>Status</th>
                    <th>Prioridade</th>
                    <th>Atendente</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tabTickets)): ?>
                <tr><td colspan="7" class="text-center text-muted" style="padding:40px">Nenhum chamado nesta categoria.</td></tr>
                <?php endif; ?>
                <?php foreach ($tabTickets as $ticket): ?>
                <tr onclick="window.location='/tickets/<?= $ticket->id ?>'" style="cursor:pointer">
                    <td><strong><?= e($ticket->subject) ?></strong></td>
                    <td><?= e($ticket->department_name ?? '-') ?></td>
                    <td><?= e($ticket->client_name ?? '-') ?></td>
                    <td class="text-sm"><?= formatDate($ticket->created_at) ?></td>
                    <td><?= statusBadge($ticket->status) ?></td>
                    <td><?= priorityBadge($ticket->priority) ?></td>
                    <td class="text-sm"><?= e($ticket->agent_name ?? 'Não definido') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>

<script>
function switchDashTab(e, tabId) {
    e.preventDefault();
    document.querySelectorAll('.ticket-tabs .ticket-tab').forEach(function(t) { t.classList.remove('active'); });
    e.target.closest('.ticket-tab').classList.add('active');
    document.querySelectorAll('.dash-tab-content').forEach(function(c) { c.style.display = 'none'; });
    document.getElementById('tab-' + tabId).style.display = '';
}
</script>

<?php
// Build chart data as JSON for safe JS injection
$statusChartData = json_encode([
    (int)$stats['new_tickets'],
    (int)$stats['open_tickets'],
    (int)$stats['awaiting_team'],
    (int)$stats['resolved_today']
]);

$scripts = '<script>
// Tickets Chart - last 7 days
fetch("/api/dashboard/chart?days=7")
    .then(function(r) { return r.json(); })
    .then(function(data) {
        var labels = data.created.map(function(d) {
            var dt = new Date(d.date + "T00:00:00");
            return dt.toLocaleDateString("pt-BR", {day:"2-digit", month:"2-digit"});
        });
        var values = data.created.map(function(d) { return d.total; });
        var resolved = data.resolved.map(function(d) { return d.total; });

        new Chart(document.getElementById("ticketsChart"), {
            type: "line",
            data: {
                labels: labels.length ? labels : ["Sem dados"],
                datasets: [{
                    label: "Criados",
                    data: values.length ? values : [0],
                    borderColor: getComputedStyle(document.documentElement).getPropertyValue("--primary").trim() || "#DC3545",
                    backgroundColor: "rgba(220,53,69,0.1)",
                    fill: true,
                    tension: 0.4
                }, {
                    label: "Resolvidos",
                    data: resolved.length ? resolved : [0],
                    borderColor: "#10B981",
                    backgroundColor: "rgba(16,185,129,0.1)",
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } } }
        });
    })
    .catch(function(e) { console.log("Chart fetch error:", e); });

// Status Chart - doughnut
var statusData = ' . $statusChartData . ';
if (statusData.some(function(v) { return v > 0; })) {
    new Chart(document.getElementById("statusChart"), {
        type: "doughnut",
        data: {
            labels: ["Novos", "Abertos", "Aguardando Equipe", "Resolvidos Hoje"],
            datasets: [{
                data: statusData,
                backgroundColor: ["#3B82F6", "#F59E0B", "#EF4444", "#10B981"]
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom" } } }
    });
} else {
    document.getElementById("statusChart").parentElement.innerHTML = "<div style=\"display:flex;align-items:center;justify-content:center;height:100%;color:#aaa;font-size:14px\">Nenhum chamado ainda</div>";
}
</script>';
?>
