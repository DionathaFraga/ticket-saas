<?php $pageTitle = 'Categorias'; $activeMenu = 'admin-categories'; ?>
<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Categorias</h1>
    <div class="d-flex gap-1 align-center">
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                Ordenar por <i class="fas fa-chevron-down" style="font-size:9px"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="?order=name" class="dropdown-item">Nome</a>
                <a href="?order=created" class="dropdown-item">Data de criação</a>
            </div>
        </div>
        <a href="/settings/categories/create" class="btn btn-primary btn-sm">Criar Categoria</a>
    </div>
</div>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Nome</th><th style="width:80px;text-align:right"></th></tr></thead>
        <tbody>
        <?php if (empty($categories)): ?><tr><td colspan="2" class="text-center text-muted" style="padding:40px">Nenhuma categoria.</td></tr><?php endif; ?>
        <?php foreach ($categories as $c): ?>
        <tr>
            <td><?= e($c->name) ?></td>
            <td style="text-align:right;white-space:nowrap">
                <a href="/settings/categories/<?= $c->id ?>/edit" title="Duplicar" style="color:#888;margin-right:8px"><i class="far fa-copy"></i></a>
                <a href="/settings/categories/<?= $c->id ?>/edit" title="Editar" style="color:#888"><i class="far fa-edit"></i></a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<script>document.addEventListener('click',function(e){if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown-menu.show').forEach(function(m){m.classList.remove('show')})});</script>
