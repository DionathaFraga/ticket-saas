<?php
$pageTitle = 'Sessões Recentes - ' . e($user->name);
$activeMenu = 'admin-users';
?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Sessões Recentes: <?= e($user->name) ?></h1>
    <a href="/settings/users" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<div class="card">
    <?php if (empty($sessions)): ?>
    <div style="padding:40px;text-align:center;color:#999">
        <i class="fas fa-desktop" style="font-size:40px;margin-bottom:12px;display:block"></i>
        <p>Nenhuma sessão registrada.</p>
        <p style="font-size:12px">As sessões serão registradas a partir do próximo login deste usuário.</p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>IP</th>
                    <th>Navegador / Dispositivo</th>
                    <th>Última Atividade</th>
                    <th>Criada em</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sessions as $s): ?>
                <?php
                    $ua = $s->user_agent ?? '';
                    $browser = '';
                    if (str_contains($ua, 'Firefox')) $browser = 'Firefox';
                    elseif (str_contains($ua, 'Edg')) $browser = 'Edge';
                    elseif (str_contains($ua, 'Chrome')) $browser = 'Chrome';
                    elseif (str_contains($ua, 'Safari')) $browser = 'Safari';
                    else $browser = substr($ua, 0, 40);

                    $os = '';
                    if (str_contains($ua, 'Windows')) $os = 'Windows';
                    elseif (str_contains($ua, 'Mac')) $os = 'macOS';
                    elseif (str_contains($ua, 'Linux')) $os = 'Linux';
                    elseif (str_contains($ua, 'Android')) $os = 'Android';
                    elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) $os = 'iOS';

                    $isActive = $s->is_active && (strtotime($s->last_activity) > strtotime('-2 hours'));
                ?>
                <tr>
                    <td>
                        <?php if ($isActive): ?>
                        <span style="background:#22C55E;color:#fff;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600">
                            <i class="fas fa-circle" style="font-size:6px;vertical-align:middle;margin-right:4px"></i> Ativa
                        </span>
                        <?php else: ?>
                        <span style="background:#E5E7EB;color:#666;padding:2px 10px;border-radius:12px;font-size:11px;font-weight:600">Encerrada</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-sm"><?= e($s->ip_address ?? '-') ?></td>
                    <td class="text-sm">
                        <?php if ($os): ?><i class="fas fa-<?= $os === 'Windows' ? 'windows' : ($os === 'macOS' ? 'apple' : ($os === 'Android' ? 'android' : ($os === 'iOS' ? 'apple' : 'desktop'))) ?>" style="width:16px;color:#666"></i><?php endif; ?>
                        <?= e($browser) ?><?= $os ? " / {$os}" : '' ?>
                    </td>
                    <td class="text-sm"><?= date('d/m/Y H:i', strtotime($s->last_activity)) ?></td>
                    <td class="text-sm"><?= date('d/m/Y H:i', strtotime($s->created_at)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
