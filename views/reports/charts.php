<?php $pageTitle = 'Gráficos'; $activeMenu = 'reports'; ?>

<h1 class="page-title">Relatórios & Gráficos</h1>

<div class="card mb-2">
    <div class="card-body">
        <form id="reportForm" class="d-flex gap-2 align-center" style="flex-wrap:wrap;">
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Tipo</label>
                <select id="reportType" class="form-control" style="width:auto;">
                    <option value="tickets_timeline">Chamados por Período</option>
                    <option value="tickets_by_status">Por Status</option>
                    <option value="tickets_by_priority">Por Prioridade</option>
                    <option value="tickets_by_department">Por Departamento</option>
                    <option value="tickets_by_agent">Por Atendente</option>
                    <option value="client_stats">Por Cliente</option>
                    <option value="sla_compliance">SLA Cumprimento</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">De</label>
                <input type="date" id="reportFrom" class="form-control" value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group" style="margin-bottom:0">
                <label class="form-label">Até</label>
                <input type="date" id="reportTo" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;padding-top:20px;">
                <button type="button" onclick="loadReport()" class="btn btn-primary"><i class="fas fa-chart-bar"></i> Gerar</button>
            </div>
        </form>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header" id="chartTitle">Chamados por Período</div>
        <div class="card-body">
            <div class="chart-container" style="height:400px;">
                <canvas id="mainChart"></canvas>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Distribuição</div>
        <div class="card-body">
            <div class="chart-container" style="height:400px;">
                <canvas id="pieChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card mt-2">
    <div class="card-header">Dados <span id="dataCount" class="badge bg-info">0</span></div>
    <div class="card-body">
        <table class="data-table" id="dataTable">
            <thead><tr><th>Item</th><th>Valor</th></tr></thead>
            <tbody id="dataBody"><tr><td colspan="2" class="text-center text-muted">Clique em "Gerar" para carregar dados.</td></tr></tbody>
        </table>
    </div>
</div>

<?php $scripts = <<<'JS'
<script>
let mainChart, pieChart;
const colors = ['#DC3545','#3B82F6','#10B981','#F59E0B','#8B5CF6','#EC4899','#14B8A6','#F97316','#6366F1','#84CC16'];

function loadReport() {
    const type = document.getElementById('reportType').value;
    const from = document.getElementById('reportFrom').value;
    const to = document.getElementById('reportTo').value;

    fetch(`/api/reports/data?type=${type}&from=${from}&to=${to}`)
        .then(r => r.json())
        .then(res => {
            const data = res.data;
            document.getElementById('chartTitle').textContent = document.getElementById('reportType').selectedOptions[0].text;
            document.getElementById('dataCount').textContent = data.length;

            // Table
            const body = document.getElementById('dataBody');
            body.innerHTML = data.map(d => {
                const label = d.name || d.status || d.priority || d.date || d.sla_status || 'N/A';
                const val = d.total || d.created || 0;
                return `<tr><td>${label}</td><td><strong>${val}</strong></td></tr>`;
            }).join('') || '<tr><td colspan="2" class="text-center text-muted">Sem dados.</td></tr>';

            // Charts
            const labels = data.map(d => d.name || d.status || d.priority || d.date || d.sla_status || 'N/A');
            const values = data.map(d => d.total || d.created || 0);

            if (mainChart) mainChart.destroy();
            if (pieChart) pieChart.destroy();

            mainChart = new Chart(document.getElementById('mainChart'), {
                type: type === 'tickets_timeline' ? 'line' : 'bar',
                data: {
                    labels, datasets: [{
                        label: 'Total',
                        data: values,
                        backgroundColor: type === 'tickets_timeline' ? 'rgba(220,53,69,0.1)' : colors.slice(0, labels.length),
                        borderColor: type === 'tickets_timeline' ? '#DC3545' : colors.slice(0, labels.length),
                        fill: type === 'tickets_timeline',
                        tension: 0.4,
                        borderWidth: 2,
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
            });

            pieChart = new Chart(document.getElementById('pieChart'), {
                type: 'doughnut',
                data: { labels, datasets: [{ data: values, backgroundColor: colors.slice(0, labels.length) }] },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
            });
        });
}

loadReport();
</script>
JS;
?>
