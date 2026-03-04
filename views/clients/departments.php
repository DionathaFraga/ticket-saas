<?php $pageTitle = 'Departamentos do Cliente - ' . e($client->name ?? ''); $activeMenu = 'clients'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">
        Departamentos do Cliente - <?= e($client->name ?? '') ?> <?= !empty($client->cnpj) ? e($client->cnpj) : '' ?>
    </h1>
    <a href="/clients" class="btn btn-outline">Cancelar</a>
</div>

<p class="text-muted" style="margin-bottom:16px">Defina quais departamentos este cliente podera visualizar:</p>

<form method="POST" action="/clients/<?= $client->id ?>/departments" id="deptForm">
    <?= csrf_field() ?>

    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex:2;margin-bottom:0">
                    <label class="form-label">Filtro:</label>
                    <input type="text" id="deptFilter" class="form-control" placeholder="Buscar departamento..." oninput="filterDepts()">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-2">
        <div class="card-body">
            <?php if (empty($departments)): ?>
            <p class="text-center text-muted" style="padding:20px">Nenhum departamento cadastrado.</p>
            <?php endif; ?>
            <?php foreach ($departments as $d): ?>
            <div class="dept-item" data-name="<?= strtolower(e($d->name)) ?>">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:8px 0;font-size:14px;margin:0">
                    <input type="checkbox" name="departments[]" value="<?= $d->id ?>" <?= in_array((int)$d->id, $assigned) ? 'checked' : '' ?>>
                    <?= e($d->name) ?>
                </label>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="d-flex justify-between align-center">
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Salvar Modificações</button>
        <a href="/clients" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<script>
function filterDepts() {
    var q = document.getElementById('deptFilter').value.toLowerCase();
    document.querySelectorAll('.dept-item').forEach(function(el) {
        el.style.display = el.getAttribute('data-name').indexOf(q) >= 0 ? '' : 'none';
    });
}
</script>
