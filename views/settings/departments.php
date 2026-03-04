<?php $pageTitle = 'Departamentos'; $activeMenu = 'admin-departments'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Departamentos</h1>
    <div class="d-flex gap-1 align-center">
        <a href="/settings/departments/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Criar Departamento</a>
    </div>
</div>

<div class="table-responsive">
    <table class="table">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Email</th>
                <th>Atendentes</th>
                <th>Ativo</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($departments)): ?>
            <tr><td colspan="4" class="text-center text-muted" style="padding:40px">Nenhum departamento cadastrado.</td></tr>
            <?php endif; ?>
            <?php foreach ($departments as $d): ?>
            <tr>
                <td><a href="/settings/departments/<?= $d->id ?>/edit" style="color:#333;text-decoration:none;font-weight:500" class="dept-link"><?= e($d->name) ?></a></td>
                <td class="text-sm"><?= e($d->email ?? '-') ?></td>
                <td><span style="background:#E0F2FE;color:#0369A1;padding:2px 8px;border-radius:8px;font-size:11px"><?= $d->user_count ?></span></td>
                <td><?= $d->is_active ? '<span style="color:#16A34A"><i class="fas fa-check-circle"></i></span>' : '<span style="color:#DC2626"><i class="fas fa-times-circle"></i></span>' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>.dept-link:hover{text-decoration:underline!important;color:var(--primary,#DC3545)!important}</style>
