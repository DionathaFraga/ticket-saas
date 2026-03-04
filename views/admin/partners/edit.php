<?php $pageTitle = 'Editar Parceiro: ' . e($partner->name); $activeMenu = 'partners'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Editar Parceiro: <?= e($partner->name) ?></h1>
    <a href="/admin/partners/<?= $partner->id ?>" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<form method="POST" action="/admin/partners/<?= $partner->id ?>/edit">
    <?= csrf_field() ?>
    <div class="grid-2">
        <div class="card">
            <div class="card-header">Dados do Parceiro</div>
            <div class="card-body">
                <div class="form-group"><label class="form-label">Nome da Empresa *</label><input type="text" name="name" class="form-control" required value="<?= e($partner->name) ?>"></div>
                <div class="form-group">
                    <label class="form-label">Subdomínio *</label>
                    <div style="display:flex;align-items:center;gap:0">
                        <input type="text" name="subdomain" class="form-control" required value="<?= e(str_replace('.helpboot.com.br', '', $partner->domain ?? '')) ?>" style="border-radius:var(--radius,8px) 0 0 var(--radius,8px);text-align:right" pattern="[a-z0-9\-]+">
                        <span style="background:#F3F4F6;border:1px solid #DDD;border-left:none;padding:8px 12px;font-size:14px;color:#555;border-radius:0 var(--radius,8px) var(--radius,8px) 0;white-space:nowrap">.helpboot.com.br</span>
                    </div>
                    <small style="color:#888;font-size:12px">Mude com cuidado — precisa atualizar no Cloudflare também</small>
                </div>
                <div class="form-group"><label class="form-label">Plano *</label>
                    <select name="plan_id" class="form-control" required>
                        <?php foreach ($plans as $p): ?>
                        <option value="<?= $p->id ?>" <?= ($partner->plan_id ?? '') == $p->id ? 'selected' : '' ?>><?= e($p->name) ?> (R$ <?= number_format($p->price_monthly, 2, ',', '.') ?>/mês)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Limite de Licenças</label>
                    <input type="number" name="max_licenses" class="form-control" value="<?= (int)($partner->max_licenses ?? 0) ?>" min="0" style="max-width:120px">
                    <small style="color:#888;font-size:12px">0 = ilimitado</small>
                </div>
                <div class="form-group"><label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <?php foreach (['active'=>'Ativo','suspended'=>'Suspenso','trial'=>'Trial','expired'=>'Expirado'] as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= ($partner->status ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Personalização</div>
            <div class="card-body">
                <div class="form-group"><label class="form-label">Cor Primária</label>
                    <div class="color-picker-group">
                        <input type="color" name="primary_color" value="<?= e($partnerBranding->primary_color ?? '#DC3545') ?>" id="colorPicker">
                        <input type="text" class="form-control" value="<?= e($partnerBranding->primary_color ?? '#DC3545') ?>" id="colorText" style="width:100px">
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Nome exibido no sistema</label><input type="text" name="company_name" class="form-control" value="<?= e(($partnerBranding->company_name ?? null) ?: $partner->name) ?>"></div>

                <div style="border-top:1px solid #E8E8E8;margin:20px 0;padding-top:16px">
                    <h4 style="font-size:14px;margin-bottom:12px;color:#555">Licença do Parceiro</h4>
                    <div class="form-group"><label class="form-label">Expiração</label><input type="date" name="expires_at" class="form-control" value="<?= !empty($license->expires_at) ? date('Y-m-d', strtotime($license->expires_at)) : '' ?>"></div>
                </div>

                <button type="submit" class="btn btn-primary w-100 btn-lg mt-2"><i class="fas fa-save"></i> Salvar Alterações</button>
            </div>
        </div>
    </div>
</form>

<script>
document.getElementById('colorPicker').addEventListener('input',function(){document.getElementById('colorText').value=this.value});
document.getElementById('colorText').addEventListener('input',function(){document.getElementById('colorPicker').value=this.value});
document.querySelector('[name=subdomain]').addEventListener('input',function(){this.value=this.value.toLowerCase().replace(/[^a-z0-9\-]/g,'')});
</script>
