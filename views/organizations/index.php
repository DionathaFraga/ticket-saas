<?php $pageTitle = 'Organizações'; $activeMenu = 'organizations'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Organizações</h1>
    <a href="/organizations/create" class="btn btn-primary"><i class="fas fa-plus"></i> Nova Organização</a>
</div>

<div class="card">
    <div class="table-container">
        <table class="data-table">
            <thead><tr><th>Nome</th><th>Email</th><th>Telefone</th><th>Clientes</th><th>Opções</th></tr></thead>
            <tbody>
                <?php if (empty($orgs)): ?>
                <tr><td colspan="5" class="text-center text-muted" style="padding:40px">Nenhuma organização.</td></tr>
                <?php endif; ?>
                <?php foreach ($orgs as $o): ?>
                <tr>
                    <td><strong><?= e($o->name) ?></strong></td>
                    <td><?= e($o->email ?? '-') ?></td>
                    <td><?= e($o->phone ?? '-') ?></td>
                    <td><span class="badge bg-info"><?= $o->client_count ?></span></td>
                    <td><a href="/organizations/<?= $o->id ?>/edit" class="btn btn-outline btn-sm"><i class="fas fa-edit"></i> Editar</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
