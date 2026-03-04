<?php $pageTitle = 'Novo Parceiro'; $activeMenu = 'partners'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Novo Parceiro Revendedor</h1>
    <a href="/admin/partners" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<form method="POST" action="/admin/partners/create">
    <?= csrf_field() ?>
    <div class="grid-2">
        <div class="card">
            <div class="card-header">Dados do Parceiro</div>
            <div class="card-body">
                <div class="form-group"><label class="form-label">Nome da Empresa *</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group">
                    <label class="form-label">Subdomínio *</label>
                    <div style="display:flex;align-items:center;gap:0">
                        <input type="text" name="subdomain" class="form-control" required placeholder="parceiro" style="border-radius:var(--radius,8px) 0 0 var(--radius,8px);text-align:right" pattern="[a-z0-9\-]+" title="Apenas letras minúsculas, números e hífens">
                        <span style="background:#F3F4F6;border:1px solid #DDD;border-left:none;padding:8px 12px;font-size:14px;color:#555;border-radius:0 var(--radius,8px) var(--radius,8px) 0;white-space:nowrap">.helpboot.com.br</span>
                    </div>
                    <small style="color:#888;font-size:12px">Este será o endereço de acesso do parceiro. Ex: meuparceiro.helpboot.com.br</small>
                </div>
                <div class="form-group"><label class="form-label">Plano *</label>
                    <select name="plan_id" class="form-control" required>
                        <?php foreach ($plans as $p): ?>
                        <option value="<?= $p->id ?>"><?= e($p->name) ?> (R$ <?= number_format($p->price_monthly, 2, ',', '.') ?>/mês)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Quantidade de Licenças *</label>
                    <input type="number" name="max_licenses" class="form-control" required min="1" value="10" style="max-width:120px">
                    <small style="color:#888;font-size:12px">Quantas licenças o parceiro pode criar/distribuir para clientes dele</small>
                </div>
                <div class="form-group"><label class="form-label">Cor Primária</label>
                    <div class="color-picker-group">
                        <input type="color" name="primary_color" value="#DC3545" id="colorPicker">
                        <input type="text" class="form-control" value="#DC3545" id="colorText" style="width:100px">
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Expiração da Licença</label><input type="date" name="expires_at" class="form-control"></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Administrador do Parceiro</div>
            <div class="card-body">
                <div class="form-group"><label class="form-label">Nome *</label><input type="text" name="admin_name" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Email *</label><input type="email" name="admin_email" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Senha *</label><input type="password" name="admin_password" class="form-control" required minlength="6"></div>
                <button type="submit" class="btn btn-primary w-100 btn-lg mt-2"><i class="fas fa-handshake"></i> Criar Parceiro</button>
            </div>
        </div>
    </div>
</form>

<script>
document.getElementById('colorPicker').addEventListener('input',function(){document.getElementById('colorText').value=this.value});
document.getElementById('colorText').addEventListener('input',function(){document.getElementById('colorPicker').value=this.value});
// Auto-generate subdomain from name
document.querySelector('[name=name]').addEventListener('input',function(){
    var sub = document.querySelector('[name=subdomain]');
    if(!sub.dataset.touched){
        sub.value = this.value.toLowerCase().replace(/[^a-z0-9]/g,'-').replace(/-+/g,'-').replace(/^-|-$/g,'');
    }
});
document.querySelector('[name=subdomain]').addEventListener('input',function(){this.dataset.touched='1';this.value=this.value.toLowerCase().replace(/[^a-z0-9\-]/g,'')});
</script>
