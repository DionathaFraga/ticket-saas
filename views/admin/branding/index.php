<?php $pageTitle = 'Personalização'; $activeMenu = 'branding'; ?>

<h1 class="page-title">Personalização / White-Label</h1>
<p class="text-muted mb-2">Personalize a marca, cores, logo e layout do seu sistema. Essas configurações serão aplicadas para todos os usuários do seu tenant.</p>

<form method="POST" action="/admin/branding" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="grid-70-30">
        <div>
            <!-- Marca -->
            <div class="card">
                <div class="card-header"><i class="fas fa-building"></i> Marca</div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Nome da Empresa</label>
                            <input type="text" name="company_name" class="form-control" value="<?= e($branding->company_name ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Fonte</label>
                            <select name="font_family" class="form-control">
                                <?php foreach (['Inter, sans-serif','Roboto, sans-serif','Poppins, sans-serif','Open Sans, sans-serif','Lato, sans-serif','Montserrat, sans-serif','Nunito, sans-serif','Source Sans Pro, sans-serif'] as $f): ?>
                                <option value="<?= $f ?>" <?= ($branding->font_family ?? '') === $f ? 'selected' : '' ?>><?= explode(',',$f)[0] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Logo (imagem)</label>
                            <input type="file" name="logo" class="form-control" accept="image/*">
                            <?php if (!empty($branding->logo_url)): ?>
                            <div class="mt-1"><img src="<?= e($branding->logo_url) ?>" style="max-height:40px;"></div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Favicon</label>
                            <input type="file" name="favicon" class="form-control" accept=".ico,.png,.svg">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Border Radius</label>
                        <select name="border_radius" class="form-control" style="width:auto">
                            <?php foreach (['0px'=>'Quadrado','4px'=>'Levemente arredondado','8px'=>'Padrão','12px'=>'Arredondado','16px'=>'Muito arredondado','50px'=>'Pílula'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= ($branding->border_radius ?? '8px') === $v ? 'selected' : '' ?>><?= $l ?> (<?= $v ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Cores -->
            <div class="card">
                <div class="card-header"><i class="fas fa-palette"></i> Cores</div>
                <div class="card-body">
                    <div class="color-grid">
                        <?php
                        $colors = [
                            ['primary_color', 'Cor Primária', '#DC3545'],
                            ['secondary_color', 'Cor Secundária', '#6C757D'],
                            ['accent_color', 'Cor de Destaque', '#28A745'],
                            ['sidebar_bg', 'Fundo Sidebar', '#FFFFFF'],
                            ['sidebar_text', 'Texto Sidebar', '#333333'],
                            ['sidebar_active_bg', 'Sidebar Item Ativo (fundo)', '#DC3545'],
                            ['sidebar_active_text', 'Sidebar Item Ativo (texto)', '#FFFFFF'],
                            ['header_bg', 'Fundo Header', '#FFFFFF'],
                            ['button_bg', 'Fundo Botões', '#DC3545'],
                            ['button_text', 'Texto Botões', '#FFFFFF'],
                        ];
                        foreach ($colors as [$name, $label, $default]):
                        $val = $branding->$name ?? $default;
                        ?>
                        <div class="form-group">
                            <label class="form-label"><?= $label ?></label>
                            <div class="color-picker-group">
                                <input type="color" name="<?= $name ?>" value="<?= e($val) ?>" onchange="this.nextElementSibling.value=this.value">
                                <input type="text" class="form-control" value="<?= e($val) ?>" onchange="this.previousElementSibling.value=this.value" style="width:100px">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- CSS Customizado -->
            <div class="card">
                <div class="card-header"><i class="fas fa-code"></i> CSS Personalizado</div>
                <div class="card-body">
                    <textarea name="custom_css" class="form-control" rows="6" placeholder="/* Adicione CSS personalizado aqui */"><?= e($branding->custom_css ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Preview + Salvar -->
        <div>
            <div style="position:sticky;top:80px;">
                <div class="card">
                    <div class="card-header"><i class="fas fa-eye"></i> Preview</div>
                    <div class="card-body">
                        <div class="branding-preview" id="brandPreview">
                            <div style="background:var(--sidebar-bg);padding:12px;border-radius:8px;margin-bottom:12px;border:1px solid #eee;">
                                <div id="pvCompanyName" style="color:var(--primary);font-weight:700;font-size:18px;margin-bottom:8px;"><?= e($branding->company_name ?? 'Sua Marca') ?></div>
                                <div id="pvActiveItem" style="background:var(--sidebar-active-bg);color:var(--sidebar-active-text);padding:8px 12px;border-radius:var(--radius);margin-bottom:4px;font-size:13px;cursor:pointer;transition:opacity .15s;" onmousedown="this.style.opacity='0.7'" onmouseup="this.style.opacity='1'" onmouseleave="this.style.opacity='1'">
                                    <i class="fas fa-home"></i> Início
                                </div>
                                <div id="pvMenuItem" style="padding:8px 12px;color:var(--sidebar-text);font-size:13px;cursor:pointer;border-radius:var(--radius);transition:background .15s;" onmouseover="this.style.background='rgba(0,0,0,0.04)'" onmouseout="this.style.background='transparent'">
                                    <i class="fas fa-ticket-alt"></i> Chamados
                                </div>
                            </div>
                            <div style="margin-bottom:8px;display:flex;gap:6px;flex-wrap:wrap;">
                                <span id="pvBtnPrimary" class="pv-btn-primary" onclick="this.classList.add('clicked');setTimeout(()=>this.classList.remove('clicked'),200)">Botão Primário</span>
                                <span id="pvBtnOutline" class="pv-btn-outline" onclick="this.classList.add('clicked');setTimeout(()=>this.classList.remove('clicked'),200)">Botão Outline</span>
                            </div>
                            <div>
                                <span class="badge-priority-low badge">BAIXA</span>
                                <span class="badge-priority-normal badge">NORMAL</span>
                                <span class="badge-priority-high badge">ALTA</span>
                                <span class="badge-priority-urgent badge">URGENTE</span>
                            </div>
                        </div>
                        <p class="text-sm text-muted mt-1">As alterações serão aplicadas ao salvar.</p>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-2 btn-lg"><i class="fas fa-save"></i> Salvar Personalização</button>
            </div>
        </div>
    </div>
</form>

<style>
.pv-btn-primary {
    display:inline-block;padding:6px 14px;border-radius:var(--radius,8px);
    background:var(--btn-bg,var(--primary,#DC3545));color:var(--btn-text,#fff);
    font-size:12px;font-weight:500;cursor:pointer;user-select:none;
    transition:transform .1s, box-shadow .15s, opacity .15s;
}
.pv-btn-primary:hover { opacity:0.85; box-shadow:0 2px 8px rgba(0,0,0,0.15); }
.pv-btn-primary:active, .pv-btn-primary.clicked { transform:scale(0.95); opacity:0.7; }

.pv-btn-outline {
    display:inline-block;padding:5px 13px;border-radius:var(--radius,8px);
    border:1px solid var(--primary,#DC3545);color:var(--primary,#DC3545);
    font-size:12px;font-weight:500;background:transparent;cursor:pointer;user-select:none;
    transition:transform .1s, background .15s, color .15s;
}
.pv-btn-outline:hover { background:var(--primary,#DC3545); color:#fff; }
.pv-btn-outline:active, .pv-btn-outline.clicked { transform:scale(0.95); }
</style>

<script>
// Live preview: update preview when any color/text input changes
document.querySelectorAll('input[name], select[name]').forEach(function(el) {
    el.addEventListener('input', updatePreview);
    el.addEventListener('change', updatePreview);
});

function updatePreview() {
    var pv = document.getElementById('brandPreview');
    if (!pv) return;

    var get = function(n) { var e = document.querySelector('[name="'+n+'"]'); return e ? e.value : ''; };

    // Company name
    var cn = get('company_name');
    var pvName = document.getElementById('pvCompanyName');
    if (pvName && cn) pvName.textContent = cn;

    // Colors → CSS variables on preview
    var map = {
        'primary_color': '--primary',
        'sidebar_bg': '--sidebar-bg',
        'sidebar_text': '--sidebar-text',
        'sidebar_active_bg': '--sidebar-active-bg',
        'sidebar_active_text': '--sidebar-active-text',
        'button_bg': '--btn-bg',
        'button_text': '--btn-text',
    };
    for (var name in map) {
        var v = get(name);
        if (v) pv.style.setProperty(map[name], v);
    }

    // Border radius
    var br = get('border_radius');
    if (br) pv.style.setProperty('--radius', br);
}
</script>
