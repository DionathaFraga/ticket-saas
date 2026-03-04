<?php
$b = \Core\Tenant::branding();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e($b->company_name ?? 'TicketSaaS') ?></title>
    <link rel="stylesheet" href="/css/app.css">
    <style><?= \Core\Tenant::cssVariables() ?></style>
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="logo">
            <?php if ($b->logo_url): ?>
            <img src="<?= e($b->logo_url) ?>" alt="Logo">
            <?php else: ?>
            <h1><?= e($b->company_name ?? 'TicketSaaS') ?></h1>
            <?php endif; ?>
        </div>

        <h2>Entrar no Sistema</h2>

        <?php $flash = flash(); ?>
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
        <?php endif; ?>

        <form method="POST" action="/login">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="seu@email.com" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Senha</label>
                <input type="password" name="password" class="form-control" placeholder="Sua senha" required>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-lg">Entrar</button>
            </div>
        </form>

        <div class="login-footer">
            <p>Não tem conta? <a href="/register">Crie uma agora</a></p>
        </div>
    </div>
</div>
</body>
</html>
