<?php $pageTitle = 'Status'; $activeMenu = 'admin-status'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Status</h1>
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
        <a href="/settings/ticket-status/create" class="btn btn-primary btn-sm">Criar Status</a>
    </div>
</div>

<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Nome</th><th style="width:60px;text-align:right"></th></tr></thead>
        <tbody>
        <?php if (empty($statuses)): ?>
        <tr><td colspan="2" class="text-center text-muted" style="padding:40px">Nenhum status cadastrado.</td></tr>
        <?php endif; ?>
        <?php foreach ($statuses as $s): ?>
        <tr<?= !$s->is_active ? ' style="color:#bbb"' : '' ?>>
            <td><a href="/settings/ticket-status/<?= $s->id ?>/edit" style="color:<?= $s->is_active ? '#333' : '#bbb' ?>;text-decoration:none" class="status-link"><?= e($s->name) ?></a></td>
            <td style="text-align:right">
                <a href="/settings/ticket-status/<?= $s->id ?>/tickets" title="Chamados vinculados" style="color:#888"><i class="fas fa-clipboard-list"></i></a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>.status-link:hover{text-decoration:underline!important;color:var(--primary,#DC3545)!important}</style>
<script>document.addEventListener('click',function(e){if(!e.target.closest('.dropdown'))document.querySelectorAll('.dropdown-menu.show').forEach(function(m){m.classList.remove('show')})});</script>
