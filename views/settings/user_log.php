<?php
$pageTitle = 'Log de Acessos - ' . e($user->name);
$activeMenu = 'admin-users';

$actionLabels = [
    'login' => ['Login', '#22C55E'],
    'logout' => ['Logout', '#6B7280'],
    'login_failed' => ['Falha no Login', '#EF4444'],
];
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Log de Acessos: <?= e($user->name) ?></h1>
    <a href="/settings/users" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<div class="card">
    <?php if (empty($logs)): ?>
    <div style="padding:40px;text-align:center;color:#999">
        <i class="fas fa-list-alt" style="font-size:40px;margin-bottom:12px;display:block"></i>
        <p>Nenhum registro de acesso encontrado.</p>
        <p style="font-size:12px">Os logs serão registrados a partir do próximo login deste usuário.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Ação</th>
                    <th>IP</th>
                    <th>Navegador</th>
                    <th>Data/Hora</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <?php
                    $label = $actionLabels[$log->action] ?? [$log->action, '#999'];
                    $browser = '';
                    $ua = $log->user_agent ?? '';
                    if (str_contains($ua, 'Firefox')) $browser = 'Firefox';
                    elseif (str_contains($ua, 'Edg')) $browser = 'Edge';
                    elseif (str_contains($ua, 'Chrome')) $browser = 'Chrome';
                    elseif (str_contains($ua, 'Safari')) $browser = 'Safari';
                    else $browser = substr($ua, 0, 50);

                    $os = '';
                    if (str_contains($ua, 'Windows')) $os = 'Windows';
                    elseif (str_contains($ua, 'Mac')) $os = 'macOS';
                    elseif (str_contains($ua, 'Linux')) $os = 'Linux';
                    elseif (str_contains($ua, 'Android')) $os = 'Android';
                    elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) $os = 'iOS';
                ?>
                <tr>
                    <td>
                        <span style="background:<?= $label[1] ?>;color:#fff;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600">
                            <?= $label[0] ?>
                        </span>
                    </td>
                    <td class="text-sm"><?= e($log->ip_address ?? '-') ?></td>
                    <td class="text-sm"><?= e($browser) ?><?= $os ? " ({$os})" : '' ?></td>
                    <td class="text-sm"><?= date('d/m/Y H:i:s', strtotime($log->created_at)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
