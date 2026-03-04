<?php $pageTitle = 'Clientes'; $activeMenu = 'clients'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Clientes</h1>
    <div class="d-flex align-center" style="gap:12px;">
        <!-- Filtrar por -->
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                <i class="fas fa-filter"></i> Filtrar por <i class="fas fa-chevron-down" style="font-size:10px;margin-left:4px"></i>
            </button>
            <div class="dropdown-menu" style="min-width:180px">
                <a href="/clients" class="dropdown-item <?= empty($_GET['validation']) ? 'active' : '' ?>">Exibir Todos</a>
                <a href="/clients?validation=not_validated" class="dropdown-item <?= ($_GET['validation'] ?? '') === 'not_validated' ? 'active' : '' ?>">Exibir Não Validados</a>
                <a href="/clients?validation=validated" class="dropdown-item <?= ($_GET['validation'] ?? '') === 'validated' ? 'active' : '' ?>">Exibir Apenas Validados</a>
            </div>
        </div>

        <!-- Ordenar por -->
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                <i class="fas fa-sort"></i> Ordenar por <i class="fas fa-chevron-down" style="font-size:10px;margin-left:4px"></i>
            </button>
            <div class="dropdown-menu" style="min-width:160px">
                <a href="/clients?order=name" class="dropdown-item <?= ($_GET['order'] ?? 'name') === 'name' ? 'active' : '' ?>"><i class="fas fa-check" style="width:16px;<?= ($_GET['order'] ?? 'name') === 'name' ? '' : 'visibility:hidden' ?>"></i> Nome</a>
                <a href="/clients?order=phone" class="dropdown-item <?= ($_GET['order'] ?? '') === 'phone' ? 'active' : '' ?>"><i class="fas fa-check" style="width:16px;<?= ($_GET['order'] ?? '') === 'phone' ? '' : 'visibility:hidden' ?>"></i> Telefone</a>
                <a href="/clients?order=email" class="dropdown-item <?= ($_GET['order'] ?? '') === 'email' ? 'active' : '' ?>"><i class="fas fa-check" style="width:16px;<?= ($_GET['order'] ?? '') === 'email' ? '' : 'visibility:hidden' ?>"></i> Email</a>
                <a href="/clients?order=organization" class="dropdown-item <?= ($_GET['order'] ?? '') === 'organization' ? 'active' : '' ?>"><i class="fas fa-check" style="width:16px;<?= ($_GET['order'] ?? '') === 'organization' ? '' : 'visibility:hidden' ?>"></i> Organização</a>
            </div>
        </div>

        <a href="/clients/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Criar Cliente</a>
    </div>
</div>

<!-- Search bar -->
<div class="mb-2">
    <form method="GET" action="/clients" class="d-flex" style="gap:8px;max-width:400px">
        <input type="text" name="search" class="form-control" placeholder="Buscar por nome, email, CNPJ..." value="<?= e($_GET['search'] ?? '') ?>">
        <button type="submit" class="btn btn-outline btn-sm"><i class="fas fa-search"></i></button>
    </form>
</div>

<div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:30px"><input type="checkbox" id="selectAll"></th>
                    <th>Nome</th>
                    <th>Organização</th>
                    <th>Telefone</th>
                    <th style="width:100px;text-align:center">Opções</th>
                </tr>
            </thead>
        <tbody>
            <?php if (empty($clients)): ?>
            <tr><td colspan="5" class="text-center text-muted" style="padding:40px">Nenhum cliente encontrado.</td></tr>
            <?php endif; ?>
            <?php foreach ($clients as $c): ?>
            <tr>
                <td><input type="checkbox" name="selected[]" value="<?= $c->id ?>"></td>
                <td>
                    <div><?= e($c->name) ?></div>
                </td>
                <td>
                    <?php if (!empty($c->org_name)): ?>
                    <span class="badge badge-info"><?= e($c->org_name) ?></span>
                    <?php endif; ?>
                </td>
                <td><?= e($c->phone ?? '') ?></td>
                <td style="text-align:center">
                    <div class="dropdown" style="display:inline-block">
                        <button class="btn btn-outline btn-sm" onclick="toggleDropdown(this)">
                            Mais <i class="fas fa-chevron-down" style="font-size:9px"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a href="/tickets?client=<?= $c->id ?>" class="dropdown-item"><i class="fas fa-ticket-alt"></i> Chamados deste cliente</a>
                            <a href="/clients/<?= $c->id ?>/sla" class="dropdown-item"><i class="fas fa-tachometer-alt"></i> SLA - Acordo de Nivel de Servico</a>
                            <a href="#" class="dropdown-item" onclick="event.preventDefault();openHoursModal(<?= $c->id ?>)"><i class="fas fa-clock"></i> Relatório de Horas usadas em Contrato</a>
                            <a href="#" class="dropdown-item"><i class="fas fa-desktop"></i> Atendimentos Online deste cliente</a>
                            <a href="/clients/<?= $c->id ?>/edit" class="dropdown-item"><i class="fas fa-lock"></i> Alterar Senha</a>
                            <a href="/clients/<?= $c->id ?>/departments" class="dropdown-item"><i class="fas fa-building"></i> Departamentos</a>
                            <a href="#" class="dropdown-item"><i class="fas fa-file-alt"></i> Documentação</a>
                            <a href="/clients/<?= $c->id ?>/logs" class="dropdown-item"><i class="fas fa-list-alt"></i> Log de Acessos</a>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        </table>
</div>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('input[name="selected[]"]').forEach(function(cb) { cb.checked = this.checked; }.bind(this));
});
document.addEventListener('click', function(e) {
    if (!e.target.closest('.dropdown')) {
        document.querySelectorAll('.dropdown-menu.show').forEach(function(m) { m.classList.remove('show'); });
    }
});
function toggleDropdown(btn) {
    var menu = btn.parentElement.querySelector('.dropdown-menu');
    var isOpen = menu.classList.contains('show');
    document.querySelectorAll('.dropdown-menu.show').forEach(function(m) { m.classList.remove('show'); });
    if (!isOpen) menu.classList.add('show');
}

// Hours Report Modal
var hoursClientId = 0;
function openHoursModal(clientId) {
    hoursClientId = clientId;
    document.getElementById('hoursModal').style.display = 'flex';
    document.getElementById('hoursPeriodAll').checked = true;
    document.getElementById('hoursIntervalFields').style.display = 'none';
}
function closeHoursModal() {
    document.getElementById('hoursModal').style.display = 'none';
}
function toggleHoursInterval() {
    var isInterval = document.getElementById('hoursPeriodInterval').checked;
    document.getElementById('hoursIntervalFields').style.display = isInterval ? '' : 'none';
}
function submitHoursReport() {
    var period = document.getElementById('hoursPeriodInterval').checked ? 'interval' : 'all';
    var url = '/clients/' + hoursClientId + '/hours?period=' + period;
    if (period === 'interval') {
        url += '&from_month=' + document.getElementById('hoursFromMonth').value;
        url += '&from_year=' + document.getElementById('hoursFromYear').value;
        url += '&to_month=' + document.getElementById('hoursToMonth').value;
        url += '&to_year=' + document.getElementById('hoursToYear').value;
    }
    if (document.getElementById('hoursDetailed').checked) url += '&detailed=1';
    window.location.href = url;
}
</script>

<!-- Hours Report Modal -->
<div id="hoursModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;justify-content:center;align-items:center">
    <div class="card" style="width:480px;max-width:90vw;margin:0;box-shadow:0 10px 40px rgba(0,0,0,0.2)">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center">
            <span>Relatório de uso de Contrato de Horas</span>
            <button onclick="closeHoursModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#666;line-height:1">&times;</button>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Buscar por:</label>
                    <div style="display:flex;flex-direction:column;gap:8px;margin-top:4px">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <input type="radio" name="hours_period" id="hoursPeriodAll" value="all" checked onchange="toggleHoursInterval()"> Todo Periodo
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <input type="radio" name="hours_period" id="hoursPeriodInterval" value="interval" onchange="toggleHoursInterval()"> Intervalo
                        </label>
                    </div>
                </div>
            </div>

            <div id="hoursIntervalFields" style="display:none">
                <div class="form-row" style="flex-wrap:wrap">
                    <div class="form-group">
                        <label class="form-label">De:</label>
                        <div style="display:flex;gap:8px">
                            <select id="hoursFromMonth" class="form-control" style="max-width:150px">
                                <option value="01">Janeiro</option><option value="02" selected>Fevereiro</option><option value="03">Marco</option><option value="04">Abril</option><option value="05">Maio</option><option value="06">Junho</option><option value="07">Julho</option><option value="08">Agosto</option><option value="09">Setembro</option><option value="10">Outubro</option><option value="11">Novembro</option><option value="12">Dezembro</option>
                            </select>
                            <input type="number" id="hoursFromYear" class="form-control" value="2026" style="max-width:90px">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ate:</label>
                        <div style="display:flex;gap:8px">
                            <select id="hoursToMonth" class="form-control" style="max-width:150px">
                                <option value="01">Janeiro</option><option value="02" selected>Fevereiro</option><option value="03">Marco</option><option value="04">Abril</option><option value="05">Maio</option><option value="06">Junho</option><option value="07">Julho</option><option value="08">Agosto</option><option value="09">Setembro</option><option value="10">Outubro</option><option value="11">Novembro</option><option value="12">Dezembro</option>
                            </select>
                            <input type="number" id="hoursToYear" class="form-control" value="2026" style="max-width:90px">
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                        <input type="checkbox" id="hoursDetailed"> Detalhado
                    </label>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px">
                <button onclick="submitHoursReport()" class="btn btn-success"><i class="fas fa-eye"></i> Visualizar</button>
                <button onclick="closeHoursModal()" class="btn btn-outline">Fechar</button>
            </div>
        </div>
    </div>
</div>
