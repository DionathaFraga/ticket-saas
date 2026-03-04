<?php $pageTitle = 'Respostas Padrões'; $activeMenu = 'admin-responses'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Respostas Padrões</h1>
    <a href="/settings/responses/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Nova Resposta Padrão</a>
</div>

<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Descrição</th><th style="width:80px;text-align:right"></th></tr></thead>
        <tbody>
        <?php if (empty($responses)): ?>
        <tr><td colspan="2" class="text-center text-muted" style="padding:40px">Nenhuma resposta padrão criada.</td></tr>
        <?php endif; ?>
        <?php foreach ($responses as $r): ?>
        <tr>
            <td><a href="/settings/responses/<?= $r->id ?>/edit" style="color:#333;text-decoration:none" class="resp-link"><?= e($r->title) ?></a></td>
            <td style="text-align:right"><a href="/settings/responses/<?= $r->id ?>/edit" style="color:#888"><i class="fas fa-cog"></i></a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>.resp-link:hover{text-decoration:underline!important;color:var(--primary,#DC3545)!important}</style>
