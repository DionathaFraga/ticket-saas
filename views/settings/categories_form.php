<?php $pageTitle = isset($category) ? 'Editar Categoria' : 'Nova Categoria'; $activeMenu = 'admin-categories'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $pageTitle ?></h1>
    <a href="/settings/categories" class="btn btn-outline">Cancelar</a>
</div>

<div class="card mb-2">
    <div class="card-body" style="padding-bottom:0">
        <div class="tt-tabs mb-2">
            <a href="#" class="tt-tab active" onclick="showCatTab(event,'info')">Informações</a>
            <a href="#" class="tt-tab" onclick="showCatTab(event,'depts')">Departamentos</a>
        </div>
        <form method="POST" action="/settings/categories" id="catForm">
            <?= csrf_field() ?>
            <?php if (isset($category)): ?><input type="hidden" name="id" value="<?= $category->id ?>"><?php endif; ?>
            <div class="cat-tab" id="tab-info">
                <div class="form-row-inline">
                    <label class="form-label-inline">Nome:</label>
                    <div class="form-field-inline"><input type="text" name="name" class="form-control" required value="<?= e($category->name ?? '') ?>" style="max-width:500px"></div>
                </div>
                <div class="form-row-inline">
                    <label class="form-label-inline"></label>
                    <div class="form-field-inline">
                        <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                            <div class="toggle-switch"><input type="checkbox" name="is_active" value="1" <?= ($category->is_active ?? 1) ? 'checked' : '' ?>><span class="toggle-slider"></span></div>Ativo
                        </label>
                    </div>
                </div>
            </div>
            <div class="cat-tab" id="tab-depts" style="display:none">
                <p class="text-muted mb-2">Defina em quais departamentos esta categoria ira aparecer:</p>
                <div class="form-row-inline"><label class="form-label-inline">Filtro:</label><div class="form-field-inline"><input type="text" class="form-control" placeholder="Buscar..." id="deptFilter" oninput="filterDepts(this.value)" style="max-width:500px"></div></div>
                <div style="border-top:1px solid #E8E8E8;padding-top:16px;margin-top:8px">
                    <?php foreach ($departments ?? [] as $d): ?>
                    <label class="dept-item" style="display:flex;align-items:center;gap:8px;padding:6px 0;cursor:pointer;font-size:14px"><input type="checkbox" name="departments[]" value="<?= $d->id ?>" <?= in_array($d->id, $selectedDepts ?? []) ? 'checked' : '' ?>> <?= e($d->name) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
        </form>
    </div>
</div>
<div class="d-flex align-center">
    <button type="submit" form="catForm" class="btn" style="background:#22C55E;color:#fff"><?= isset($category) ? 'Salvar' : 'Criar Categoria' ?></button>
</div>
<style>
.tt-tabs{display:flex;border-bottom:1px solid #E8E8E8}.tt-tab{padding:10px 20px;font-size:14px;color:#666;text-decoration:none;border:1px solid transparent;border-bottom:none;margin-bottom:-1px;border-radius:4px 4px 0 0}.tt-tab.active{color:#333;background:#fff;border-color:#E8E8E8;font-weight:500}
.toggle-switch{position:relative;display:inline-block;width:44px;height:24px}.toggle-switch input{opacity:0;width:0;height:0}.toggle-slider{position:absolute;cursor:pointer;inset:0;background:#CCC;border-radius:24px;transition:.3s}.toggle-slider:before{content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s}.toggle-switch input:checked+.toggle-slider{background:#3B82F6}.toggle-switch input:checked+.toggle-slider:before{transform:translateX(20px)}
</style>
<script>
function showCatTab(e,id){e.preventDefault();document.querySelectorAll('.cat-tab').forEach(function(t){t.style.display='none'});document.querySelectorAll('.tt-tab').forEach(function(t){t.classList.remove('active')});document.getElementById('tab-'+id).style.display='block';e.target.classList.add('active')}
function filterDepts(q){q=q.toLowerCase();document.querySelectorAll('.dept-item').forEach(function(i){i.style.display=i.textContent.toLowerCase().indexOf(q)>-1?'flex':'none'})}
</script>
