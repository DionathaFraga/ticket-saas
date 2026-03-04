<?php $pageTitle = 'Contrato de Horas - ' . e($client->name ?? ''); $activeMenu = 'clients';
$months = ['01'=>'Janeiro','02'=>'Fevereiro','03'=>'Marco','04'=>'Abril','05'=>'Maio','06'=>'Junho','07'=>'Julho','08'=>'Agosto','09'=>'Setembro','10'=>'Outubro','11'=>'Novembro','12'=>'Dezembro'];
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">
        Relatório de Contrato de Horas - <?= e($client->name ?? '') ?>
    </h1>
    <a href="/clients" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<div class="card mb-2">
    <div class="card-header">Filtros</div>
    <div class="card-body">
        <form method="GET" action="/clients/<?= $client->id ?>/hours">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Buscar por:</label>
                    <div style="display:flex;flex-direction:column;gap:8px;margin-top:4px">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <input type="radio" name="period" value="all" <?= ($period ?? 'all') === 'all' ? 'checked' : '' ?> onchange="togglePeriod()"> Todo Periodo
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <input type="radio" name="period" value="interval" <?= ($period ?? '') === 'interval' ? 'checked' : '' ?> onchange="togglePeriod()"> Intervalo
                        </label>
                    </div>
                </div>
            </div>

            <div id="intervalFields" style="<?= ($period ?? 'all') !== 'interval' ? 'display:none' : '' ?>">
                <div class="form-row" style="flex-wrap:wrap">
                    <div class="form-group">
                        <label class="form-label">De:</label>
                        <div style="display:flex;gap:8px">
                            <select name="from_month" class="form-control" style="max-width:150px">
                                <?php foreach ($months as $k => $v): ?>
                                <option value="<?= $k ?>" <?= ($fromMonth ?? date('m')) == $k ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="from_year" class="form-control" value="<?= $fromYear ?? date('Y') ?>" style="max-width:90px">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ate:</label>
                        <div style="display:flex;gap:8px">
                            <select name="to_month" class="form-control" style="max-width:150px">
                                <?php foreach ($months as $k => $v): ?>
                                <option value="<?= $k ?>" <?= ($toMonth ?? date('m')) == $k ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="to_year" class="form-control" value="<?= $toYear ?? date('Y') ?>" style="max-width:90px">
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                        <input type="checkbox" name="detailed" value="1" <?= !empty($detailed) ? 'checked' : '' ?>> Detalhado
                    </label>
                </div>
            </div>

            <div style="display:flex;gap:8px">
                <button type="submit" class="btn btn-success"><i class="fas fa-eye"></i> Visualizar</button>
                <a href="/clients" class="btn btn-outline">Fechar</a>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($tickets)): ?>
<div class="card">
    <div class="card-header">
        Resultado: <?= count($tickets) ?> chamado(s) &bull; Tempo total: <?= floor($totalMinutes / 60) ?>h <?= (int)($totalMinutes % 60) ?>min
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>ASSUNTO</th>
                <th>DEPARTAMENTO</th>
                <th>ATENDENTE</th>
                <th>CRIADO EM</th>
                <th>RESOLVIDO EM</th>
                <th>TEMPO</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tickets as $t):
                $mins = 0;
                if (!empty($t->resolved_at) && !empty($t->created_at))
                    $mins = (strtotime($t->resolved_at) - strtotime($t->created_at)) / 60;
            ?>
            <tr>
                <td><?= e($t->subject) ?></td>
                <td><?= e($t->department_name ?? '-') ?></td>
                <td><?= e($t->agent_name ?? '-') ?></td>
                <td class="text-sm"><?= date('d/m/Y H:i', strtotime($t->created_at)) ?></td>
                <td class="text-sm"><?= $t->resolved_at ? date('d/m/Y H:i', strtotime($t->resolved_at)) : '-' ?></td>
                <td class="text-sm"><?= $mins > 0 ? floor($mins/60) . 'h ' . (int)($mins%60) . 'min' : '-' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php elseif (isset($_GET['period'])): ?>
<div class="card">
    <div class="card-body">
        <p class="text-center text-muted" style="padding:20px">Nenhum chamado encontrado para o periodo selecionado.</p>
    </div>
</div>
<?php endif; ?>

<script>
function togglePeriod() {
    var isInterval = document.querySelector('input[name="period"][value="interval"]').checked;
    document.getElementById('intervalFields').style.display = isInterval ? '' : 'none';
}
</script>
