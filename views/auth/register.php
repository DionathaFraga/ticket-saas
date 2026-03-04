<?php $b = \Core\Tenant::branding(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - <?= e($b->company_name ?? 'TicketSaaS') ?></title>
    <link rel="stylesheet" href="/css/app.css">
    <style><?= \Core\Tenant::cssVariables() ?></style>
</head>
<body>
<div class="login-page">
    <div class="login-card" style="max-width: 500px;">
        <div class="logo">
            <?php if (!empty($b->logo_url)): ?>
            <img src="<?= e($b->logo_url) ?>" alt="Logo">
            <?php else: ?>
            <h1><?= e($b->company_name ?? 'TicketSaaS') ?></h1>
            <?php endif; ?>
        </div>
        <h2>Criar Nova Conta</h2>

        <?php $flash = flash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
        <?php endif; ?>

        <form method="POST" action="/register">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Nome da Empresa</label>
                <input type="text" name="company_name" class="form-control" required value="<?= old('company_name') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Seu Nome</label>
                <input type="text" name="name" class="form-control" required value="<?= old('name') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?= old('email') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Senha</label>
                <input type="password" name="password" class="form-control" required minlength="6">
            </div>
            <div class="form-group">
                <label class="form-label">Plano</label>
                <select name="plan_id" class="form-control" required>
                    <?php foreach ($plans as $plan): ?>
                    <option value="<?= $plan->id ?>">
                        <?= e($plan->name) ?> - R$ <?= number_format($plan->price_monthly, 2, ',', '.') ?>/mês
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-lg">Criar Conta</button>
            </div>
        </form>
        <div class="login-footer">
            <p>Já tem conta? <a href="/login">Faça login</a></p>
        </div>
    </div>
</div>
</body>
</html>
