<?php $pageTitle = 'Novo Cliente'; $activeMenu = 'partner-clients'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Criar Novo Cliente</h1>
    <a href="/partner/clients" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Voltar</a>
</div>

<?php if (!empty($usage) && !($canCreate ?? true)): ?>
<div class="alert alert-danger" style="margin-bottom:16px">
    <i class="fas fa-exclamation-triangle"></i>
    <strong>Limite de licenças atingido!</strong> Você usou <?= $usage['used'] ?> de <?= $usage['max'] ?> licenças.
    Contate o administrador para adquirir mais.
</div>
<?php elseif (!empty($usage)): ?>
<div class="alert alert-info" style="margin-bottom:16px">
    <i class="fas fa-info-circle"></i>
    Licenças: <?= $usage['used'] ?> de <?= $usage['max'] ?: '∞' ?> usadas (<?= $usage['available'] ?> disponíveis)
</div>
<?php endif; ?>

<form method="POST" action="/partner/clients/create" id="clientForm">
    <?= csrf_field() ?>
    <div class="grid-2">
        <!-- Dados da Empresa -->
        <div class="card">
            <div class="card-header"><i class="fas fa-building" style="margin-right:8px;color:var(--primary,#DC3545)"></i> Dados da Empresa</div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Tipo *</label>
                    <div style="display:flex;gap:8px">
                        <label style="flex:1;cursor:pointer" id="labelFinal">
                            <input type="radio" name="client_type" value="client" checked onchange="toggleClientType()" style="display:none">
                            <div class="type-option selected" id="optFinal" style="border:2px solid var(--primary,#DC3545);border-radius:var(--radius,8px);padding:12px;text-align:center;transition:all .2s">
                                <i class="fas fa-user" style="font-size:20px;margin-bottom:4px;display:block"></i>
                                <strong style="font-size:13px">Cliente Final</strong>
                                <small style="display:block;color:#888;font-size:11px">Usa o sistema diretamente</small>
                            </div>
                        </label>
                        <label style="flex:1;cursor:pointer" id="labelPartner">
                            <input type="radio" name="client_type" value="partner" onchange="toggleClientType()" style="display:none">
                            <div class="type-option" id="optPartner" style="border:2px solid #E5E7EB;border-radius:var(--radius,8px);padding:12px;text-align:center;transition:all .2s">
                                <i class="fas fa-handshake" style="font-size:20px;margin-bottom:4px;display:block"></i>
                                <strong style="font-size:13px">Parceiro</strong>
                                <small style="display:block;color:#888;font-size:11px">Revende para clientes dele</small>
                            </div>
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nome da Empresa *</label>
                    <input type="text" name="name" class="form-control" required placeholder="Ex: Empresa ABC Ltda" value="<?= old('name') ?>">
                </div>
                <div class="form-group" id="subdomainGroup" style="display:none">
                    <label class="form-label">Subdomínio *</label>
                    <div style="display:flex;align-items:center;gap:0">
                        <input type="text" name="subdomain" id="subdomainInput" class="form-control" placeholder="parceiro" style="border-radius:var(--radius,8px) 0 0 var(--radius,8px);text-align:right" pattern="[a-z0-9\-]*">
                        <span style="background:#F3F4F6;border:1px solid #DDD;border-left:none;padding:8px 12px;font-size:14px;color:#555;border-radius:0 var(--radius,8px) var(--radius,8px) 0;white-space:nowrap">.helpboot.com.br</span>
                    </div>
                    <small style="color:#888;font-size:12px">Endereço de acesso do parceiro. Ex: meuparceiro.helpboot.com.br</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Plano *</label>
                    <select name="plan_id" class="form-control" required>
                        <?php foreach ($plans as $p): ?>
                        <option value="<?= $p->id ?>"><?= e($p->name) ?> (R$ <?= number_format($p->price_monthly, 2, ',', '.') ?>/mês)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" id="maxLicensesGroup" style="display:none">
                    <label class="form-label">Quantidade de Licenças</label>
                    <input type="number" name="max_licenses" class="form-control" value="10" min="1" style="max-width:120px">
                    <small style="color:#888;font-size:12px">Quantas licenças o parceiro poderá distribuir</small>
                </div>
            </div>
        </div>

        <!-- Admin do Cliente -->
        <div class="card">
            <div class="card-header"><i class="fas fa-user-shield" style="margin-right:8px;color:var(--primary,#DC3545)"></i> Administrador do Cliente</div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Nome do Administrador *</label>
                    <input type="text" name="admin_name" class="form-control" required placeholder="Nome completo">
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="admin_email" class="form-control" required placeholder="admin@empresa.com">
                    <small style="color:#888;font-size:12px">O cliente vai usar este email para fazer login</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Senha Inicial *</label>
                    <div style="position:relative">
                        <input type="password" name="admin_password" id="adminPass" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
                        <button type="button" onclick="togglePass()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);border:none;background:none;color:#888;cursor:pointer"><i class="fas fa-eye" id="passIcon"></i></button>
                    </div>
                    <small style="color:#888;font-size:12px">O cliente poderá alterar depois</small>
                </div>
                <button type="button" class="btn btn-outline btn-sm" onclick="generatePass()" style="margin-top:-8px"><i class="fas fa-magic"></i> Gerar senha</button>
            </div>
        </div>
    </div>

    <!-- Trial & Licença -->
    <div class="card mt-2">
        <div class="card-header"><i class="fas fa-flask" style="margin-right:8px;color:#F59E0B"></i> Período de Teste (Trial)</div>
        <div class="card-body">
            <div style="display:flex;align-items:flex-start;gap:24px;flex-wrap:wrap">
                <!-- Toggle Trial -->
                <div style="flex-shrink:0">
                    <label class="trial-toggle" style="display:flex;align-items:center;gap:12px;cursor:pointer;padding:12px 16px;border:2px solid #E5E7EB;border-radius:10px;transition:all .2s" id="trialLabel">
                        <input type="checkbox" name="trial_enabled" value="1" id="trialToggle" onchange="toggleTrial()" style="display:none">
                        <div class="trial-switch" id="trialSwitch" style="width:48px;height:26px;border-radius:13px;background:#D1D5DB;position:relative;transition:background .2s;flex-shrink:0">
                            <div style="width:22px;height:22px;border-radius:50%;background:#fff;position:absolute;top:2px;left:2px;transition:transform .2s;box-shadow:0 1px 3px rgba(0,0,0,0.2)" id="trialKnob"></div>
                        </div>
                        <div>
                            <div style="font-weight:600;font-size:14px" id="trialStatusText">Trial desativado</div>
                            <div style="font-size:12px;color:#888">Cliente terá acesso imediato sem período de teste</div>
                        </div>
                    </label>
                </div>

                <!-- Config Trial -->
                <div id="trialConfig" style="display:none;flex:1;min-width:280px">
                    <div style="background:#FFFBEB;border:1px solid #FDE68A;border-radius:10px;padding:16px">
                        <div class="form-group" style="margin-bottom:12px">
                            <label class="form-label" style="font-weight:600;color:#92400E"><i class="fas fa-calendar-alt"></i> Duração do Trial</label>
                            <div style="display:flex;align-items:center;gap:8px">
                                <input type="number" name="trial_days" id="trialDays" class="form-control" value="7" min="1" max="365" style="max-width:100px;text-align:center;font-size:18px;font-weight:700">
                                <span style="font-size:14px;color:#555">dias</span>
                            </div>
                        </div>
                        <div class="trial-presets" style="display:flex;gap:6px;flex-wrap:wrap">
                            <button type="button" class="btn btn-outline btn-sm trial-preset" onclick="setTrialDays(7)" style="font-size:11px">7 dias</button>
                            <button type="button" class="btn btn-outline btn-sm trial-preset" onclick="setTrialDays(14)" style="font-size:11px">14 dias</button>
                            <button type="button" class="btn btn-outline btn-sm trial-preset" onclick="setTrialDays(30)" style="font-size:11px">30 dias</button>
                            <button type="button" class="btn btn-outline btn-sm trial-preset" onclick="setTrialDays(60)" style="font-size:11px">60 dias</button>
                            <button type="button" class="btn btn-outline btn-sm trial-preset" onclick="setTrialDays(90)" style="font-size:11px">90 dias</button>
                        </div>
                        <div style="margin-top:12px;font-size:12px;color:#92400E">
                            <i class="fas fa-info-circle"></i> O trial expira em <strong id="trialExpiryPreview"><?= date('d/m/Y', strtotime('+7 days')) ?></strong>.
                            Após expirar, o cliente não conseguirá acessar até ser ativado.
                        </div>
                    </div>
                </div>

                <!-- Sem trial - data expiração manual -->
                <div id="noTrialConfig" style="flex:1;min-width:280px">
                    <div style="background:#F0FDF4;border:1px solid #BBF7D0;border-radius:10px;padding:16px">
                        <div class="form-group" style="margin-bottom:0">
                            <label class="form-label" style="font-weight:600;color:#166534"><i class="fas fa-calendar-check"></i> Expiração da Licença <small style="font-weight:400;color:#888">(opcional)</small></label>
                            <input type="date" name="expires_at" class="form-control" style="max-width:200px">
                            <small style="color:#888;font-size:12px">Deixe vazio para licença sem expiração</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Botões -->
    <div class="d-flex align-center mt-2" style="gap:8px">
        <button type="submit" class="btn btn-primary btn-lg" <?= !($canCreate ?? true) ? 'disabled style="opacity:0.5"' : '' ?>>
            <i class="fas fa-plus-circle"></i> Criar Cliente
        </button>
        <a href="/partner/clients" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<style>
.trial-toggle:has(input:checked) { border-color: #F59E0B; background: #FFFBEB; }
.trial-preset { border-color: #FDE68A !important; color: #92400E !important; }
.trial-preset:hover { background: #FEF3C7 !important; }
</style>

<script>
// Toggle client type (Final vs Parceiro)
function toggleClientType() {
    var isPartner = document.querySelector('input[name=client_type]:checked').value === 'partner';
    document.getElementById('subdomainGroup').style.display = isPartner ? 'block' : 'none';
    document.getElementById('maxLicensesGroup').style.display = isPartner ? 'block' : 'none';
    document.getElementById('optFinal').style.borderColor = isPartner ? '#E5E7EB' : 'var(--primary,#DC3545)';
    document.getElementById('optPartner').style.borderColor = isPartner ? 'var(--primary,#DC3545)' : '#E5E7EB';
    document.getElementById('optFinal').style.background = isPartner ? '#fff' : '#FEF2F2';
    document.getElementById('optPartner').style.background = isPartner ? '#FEF2F2' : '#fff';
    if (!isPartner) document.getElementById('subdomainInput').value = '';
}

// Toggle password visibility
function togglePass() {
    var p = document.getElementById('adminPass');
    var i = document.getElementById('passIcon');
    if (p.type === 'password') { p.type = 'text'; i.className = 'fas fa-eye-slash'; }
    else { p.type = 'password'; i.className = 'fas fa-eye'; }
}

// Generate random password
function generatePass() {
    var chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$';
    var pass = '';
    for (var i = 0; i < 10; i++) pass += chars.charAt(Math.floor(Math.random() * chars.length));
    var p = document.getElementById('adminPass');
    p.value = pass;
    p.type = 'text';
    document.getElementById('passIcon').className = 'fas fa-eye-slash';
}

// Toggle trial
function toggleTrial() {
    var on = document.getElementById('trialToggle').checked;
    document.getElementById('trialConfig').style.display = on ? 'block' : 'none';
    document.getElementById('noTrialConfig').style.display = on ? 'none' : 'block';
    document.getElementById('trialSwitch').style.background = on ? '#F59E0B' : '#D1D5DB';
    document.getElementById('trialKnob').style.transform = on ? 'translateX(22px)' : 'translateX(0)';
    document.getElementById('trialStatusText').textContent = on ? 'Trial ativado' : 'Trial desativado';
    document.getElementById('trialStatusText').nextElementSibling.textContent = on
        ? 'Cliente terá acesso por tempo limitado para testar'
        : 'Cliente terá acesso imediato sem período de teste';
    if (on) updateExpiryPreview();
}

// Set trial days from preset buttons
function setTrialDays(d) {
    document.getElementById('trialDays').value = d;
    updateExpiryPreview();
}

// Update expiry date preview
function updateExpiryPreview() {
    var days = parseInt(document.getElementById('trialDays').value) || 7;
    var d = new Date();
    d.setDate(d.getDate() + days);
    var dd = String(d.getDate()).padStart(2, '0');
    var mm = String(d.getMonth() + 1).padStart(2, '0');
    var yy = d.getFullYear();
    document.getElementById('trialExpiryPreview').textContent = dd + '/' + mm + '/' + yy;
}

document.getElementById('trialDays').addEventListener('input', updateExpiryPreview);

// Auto-generate subdomain from company name (only for partner type)
document.querySelector('[name=name]').addEventListener('input', function() {
    var sub = document.getElementById('subdomainInput');
    if (!sub.dataset.touched && document.querySelector('input[name=client_type]:checked').value === 'partner') {
        sub.value = this.value.toLowerCase().replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
    }
});
document.getElementById('subdomainInput').addEventListener('input', function() {
    this.dataset.touched = '1';
    this.value = this.value.toLowerCase().replace(/[^a-z0-9\-]/g, '');
});
</script>
