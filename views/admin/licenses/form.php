<?php $pageTitle = 'Nova Licença'; $activeMenu = 'licenses'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Gerar Nova Licença</h1>
    <a href="/admin/licenses" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<?php if (!empty($usage) && !($canCreate ?? true)): ?>
<div class="alert alert-danger" style="margin-bottom:16px">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Limite de licenças atingido!</strong> Você usou <?= $usage['used'] ?> de <?= $usage['max'] ?> licenças.
    Entre em contato com o administrador para adquirir mais licenças.
</div>
<?php elseif (!empty($usage)): ?>
<div class="alert alert-info" style="margin-bottom:16px">
    <i class="fas fa-info-circle"></i>
    Licenças: <?= $usage['used'] ?> de <?= $usage['max'] ?: '∞' ?> usadas (<?= $usage['available'] ?> disponíveis)
</div>
<?php endif; ?>

<?php if (!\Core\Auth::isSuperAdmin()): ?>
<div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:16px;margin-bottom:16px;display:flex;align-items:center;gap:12px">
    <i class="fas fa-lightbulb" style="font-size:24px;color:#3B82F6"></i>
    <div>
        <strong style="color:#1E40AF">Dica: Use "Meus Clientes" para criar tudo de uma vez!</strong>
        <p style="margin:4px 0 0;font-size:13px;color:#555">Em <a href="/partner/clients/create" style="color:#3B82F6;font-weight:600">Meus Clientes → Criar Novo Cliente</a>, você cadastra o cliente, o admin dele, e a licença é gerada automaticamente.</p>
        <p style="margin:4px 0 0;font-size:12px;color:#888">Esta página é para gerar licenças avulsas ou reatribuir licenças existentes.</p>
    </div>
</div>
<?php endif; ?>

<form method="POST" action="/admin/licenses/create">
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Plano *</label>
                    <select name="plan_id" class="form-control" required>
                        <?php foreach ($plans as $p): ?>
                        <option value="<?= $p->id ?>"><?= e($p->name) ?> (R$ <?= number_format($p->price_monthly, 2, ',', '.') ?>/mês)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tipo *</label>
                    <select name="type" class="form-control" required>
                        <option value="client">Cliente Final</option>
                        <?php if (\Core\Auth::isSuperAdmin()): ?>
                        <option value="partner">Parceiro Revendedor</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Vincular a Cliente</label>
                    <select name="tenant_id" class="form-control">
                        <option value="">Não vincular ainda (licença avulsa)</option>
                        <?php if (empty($tenants)): ?>
                        <option disabled>— Nenhum cliente cadastrado —</option>
                        <?php endif; ?>
                        <?php foreach ($tenants as $t): ?>
                        <option value="<?= $t->id ?>"><?= e($t->name) ?><?= !empty($t->domain) ? ' (' . e($t->domain) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($tenants) && !\Core\Auth::isSuperAdmin()): ?>
                    <small style="color:#F59E0B;font-size:12px"><i class="fas fa-info-circle"></i> Nenhum cliente cadastrado. <a href="/partner/clients/create" style="color:#3B82F6;font-weight:600">Criar um cliente primeiro</a></small>
                    <?php else: ?>
                    <small class="text-muted">Selecione um cliente para vincular esta licença</small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Data Início *</label>
                    <input type="date" name="starts_at" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Data Expiração</label>
                    <input type="date" name="expires_at" class="form-control">
                    <small class="text-muted">Deixe vazio para sem expiração</small>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Observações</label>
                <textarea name="notes" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" <?= !($canCreate ?? true) ? 'disabled style="opacity:0.5"' : '' ?>><i class="fas fa-key"></i> Gerar Licença</button>
        </div>
    </div>
</form>
