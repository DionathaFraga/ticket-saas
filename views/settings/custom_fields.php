<?php $pageTitle = 'Campos Personalizados'; $activeMenu = 'admin-fields'; ?>
<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Campos Personalizados</h1>
    <div class="d-flex gap-1 align-center">
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                Ordenar por <i class="fas fa-chevron-down" style="font-size:9px"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="?order=name" class="dropdown-item">Nome</a>
                <a href="?order=order" class="dropdown-item">Ordem</a>
            </div>
        </div>
        <a href="/settings/custom-fields/create" class="btn btn-primary btn-sm">Criar Campo Personalizado</a>
    </div>
</div>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Nome</th><th style="width:80px;text-align:right"></th></tr></thead>
        <tbody>
        <?php if (empty($fields)): ?><tr><td colspan="2" class="text-center text-muted" style="padding:40px">Nenhum campo personalizado.</td></tr><?php endif; ?>
        <?php foreach ($fields as $i => $f): ?>
        <tr>
            <td><a href="/settings/custom-fields/<?= $f->id ?>/edit" style="color:#333;text-decoration:none;font-weight:400"><?= e(str_pad($f->sort_order ?? ($i+1), 2, '0', STR_PAD_LEFT)) ?>. <?= e($f->name) ?></a></td>
            <td style="text-align:right;white-space:nowrap">
                <a href="/settings/custom-fields/<?= $f->id ?>/edit" title="Editar" style="color:#888"><i class="fas fa-cog"></i></a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<script>document.addEventListener('click',function(e){if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown-menu.show').forEach(function(m){m.classList.remove('show')})});</script>
