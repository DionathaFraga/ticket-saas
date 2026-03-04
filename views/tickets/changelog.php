<?php $pageTitle = 'Log de Alteracoes Chamado: #' . e($ticket->ticket_number) . ' - ' . e($ticket->subject); $activeMenu = 'tickets'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0;font-size:18px">
        Log de Alteracoes Chamado: #<?= e($ticket->ticket_number) ?> - <?= e($ticket->subject) ?>
    </h1>
    <a href="/tickets/<?= $ticket->id ?>" class="btn btn-outline">Cancelar</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Campo</th>
                    <th>Anterior</th>
                    <th>Alteração</th>
                    <th>Data/Hora</th>
                    <th>Atendente</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="text-center text-muted" style="padding:40px">Nenhuma alteração registrada.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= e($log->field ?? $log->action ?? '') ?></td>
                    <td><span class="log-old"><?= e($log->old_value ?? 'N/A') ?></span></td>
                    <td><span class="log-new"><?= e($log->new_value ?? '') ?></span></td>
                    <td class="text-sm"><?= date('d/m/Y H:i', strtotime($log->created_at)) ?></td>
                    <td><?= e($log->user_name ?? 'Sistema') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
.log-old{background:#FEE2E2;color:#991B1B;padding:4px 10px;border-radius:4px;font-size:13px;display:inline-block}
.log-new{background:#DCFCE7;color:#166534;padding:4px 10px;border-radius:4px;font-size:13px;display:inline-block}
body.dark-mode .log-old{background:#7F1D1D;color:#FCA5A5}
body.dark-mode .log-new{background:#14532D;color:#86EFAC}
</style>
