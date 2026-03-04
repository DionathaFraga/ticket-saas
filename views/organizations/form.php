<?php $pageTitle = $org ? 'Alterar Organização' : 'Nova Organização'; $activeMenu = 'organizations'; $isEdit = (bool)$org; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $isEdit ? 'Alterar Organização' : 'Nova Organização' ?></h1>
    <div class="d-flex" style="gap:8px">
        <?php if ($isEdit): ?>
        <form method="POST" action="/organizations/<?= $org->id ?>/delete" style="display:inline" onsubmit="return confirm('Tem certeza que deseja excluir esta organização?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm" style="background:#DC3545;color:#fff">Excluir</button>
        </form>
        <?php endif; ?>
        <a href="/organizations" class="btn btn-outline">Cancelar</a>
    </div>
</div>

<!-- Tabs -->
<div class="tabs mb-2">
    <button class="tab active" onclick="switchTab(event, 'tab-info')">Informações</button>
    <button class="tab" onclick="switchTab(event, 'tab-politicas')">Políticas</button>
    <?php if ($isEdit): ?>
    <button class="tab" onclick="switchTab(event, 'tab-gerentes')">Gerentes</button>
    <?php endif; ?>
</div>

<form method="POST" action="/organizations/<?= $isEdit ? $org->id . '/edit' : 'create' ?>" id="orgForm">
    <?= csrf_field() ?>

    <!-- Tab: Informações -->
    <div class="tab-content active" id="tab-info">
        <div class="card">
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group" style="flex:2">
                        <label class="form-label">Nome *</label>
                        <input type="text" name="name" class="form-control" required value="<?= e($org->name ?? old('name')) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= e($org->email ?? old('email')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefone</label>
                        <input type="text" name="phone" class="form-control" value="<?= e($org->phone ?? old('phone')) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Website</label>
                        <input type="text" name="website" class="form-control" value="<?= e($org->website ?? old('website')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CNPJ</label>
                        <input type="text" name="cnpj" class="form-control" value="<?= e($org->cnpj ?? old('cnpj')) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Endereço</label>
                    <textarea name="address" class="form-control" rows="3"><?= e($org->address ?? old('address')) ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Observações</label>
                    <textarea name="notes" class="form-control" rows="3"><?= e($org->notes ?? old('notes')) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> <?= $isEdit ? 'Salvar' : 'Criar Organização' ?></button>
            </div>
        </div>
    </div>

    <!-- Tab: Políticas -->
    <div class="tab-content" id="tab-politicas" style="display:none">
        <div class="card">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label" style="display:flex;align-items:center;gap:8px;cursor:pointer">
                        <input type="checkbox" name="managers_see_members" value="1" <?= ($org->managers_see_members ?? 0) ? 'checked' : '' ?>>
                        Gerentes podem visualizar chamados de membros
                    </label>
                </div>
                <div class="form-group">
                    <label class="form-label" style="display:flex;align-items:center;gap:8px;cursor:pointer">
                        <input type="checkbox" name="members_see_others" value="1" <?= ($org->members_see_others ?? 0) ? 'checked' : '' ?>>
                        Membros podem visualizar chamados de outros membros
                    </label>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Salvar Políticas</button>
            </div>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
<!-- Tab: Gerentes (outside form, uses AJAX) -->
<div class="tab-content" id="tab-gerentes" style="display:none">
    <div class="card">
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
                <!-- Clientes disponiveis -->
                <div>
                    <input type="text" id="searchClients" class="form-control mb-1" placeholder="Buscar clientes disponiveis" oninput="filterClients(this.value)">
                    <div id="clientList" class="manager-list">
                        <?php foreach ($availableClients ?? [] as $ac): ?>
                        <div class="manager-item" data-name="<?= e(strtolower($ac->name . ' ' . ($ac->email ?? ''))) ?>">
                            <span><?= e($ac->name) ?> <?= $ac->email ? '(' . e($ac->email) . ')' : '' ?></span>
                            <a href="#" class="btn-add-manager" onclick="addManager(event, <?= $ac->id ?>, '<?= e(addslashes($ac->name)) ?>', '<?= e(addslashes($ac->email ?? '')) ?>')">
                                <i class="fas fa-plus"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($availableClients)): ?>
                        <div class="text-muted text-center" style="padding:16px">Nenhum cliente disponivel.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Gerentes atribuidos -->
                <div>
                    <input type="text" id="searchManagers" class="form-control mb-1" placeholder="Buscar gerentes">
                    <div id="managerList" class="manager-list">
                        <?php if (empty($managers)): ?>
                        <div class="text-muted text-center" style="padding:16px" id="noManagers">Nenhum gerente cadastrado.</div>
                        <?php endif; ?>
                        <?php foreach ($managers ?? [] as $m): ?>
                        <div class="manager-item" data-id="<?= $m->client_id ?>">
                            <span><?= e($m->client_name) ?> <?= $m->client_email ? '(' . e($m->client_email) . ')' : '' ?></span>
                            <a href="#" class="btn-remove-manager" onclick="removeManager(event, <?= $m->client_id ?>)">
                                <i class="fas fa-times"></i>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.tabs {
    display: flex;
    gap: 0;
    border-bottom: 2px solid #E8E8E8;
}
.tab {
    padding: 10px 20px;
    background: none;
    border: none;
    font-size: 14px;
    color: #666;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    transition: all 0.15s;
}
.tab:hover { color: #333; }
.tab.active {
    color: var(--primary, #DC3545);
    border-bottom-color: var(--primary, #DC3545);
    font-weight: 500;
}
.manager-list {
    border: 1px solid #E8E8E8;
    border-radius: var(--radius, 8px);
    max-height: 400px;
    overflow-y: auto;
}
.manager-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    border-bottom: 1px solid #F0F0F0;
    font-size: 13px;
}
.manager-item:last-child { border-bottom: none; }
.btn-add-manager, .btn-remove-manager {
    width: 24px;
    height: 24px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    text-decoration: none;
    font-size: 12px;
    color: #666;
    transition: all 0.15s;
}
.btn-add-manager:hover { background: #E8F5E9; color: #2E7D32; }
.btn-remove-manager:hover { background: #FFEBEE; color: #C62828; }
</style>

<script>
function switchTab(e, tabId) {
    e.preventDefault();
    document.querySelectorAll('.tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.tab-content').forEach(function(c) { c.style.display = 'none'; });
    e.target.classList.add('active');
    document.getElementById(tabId).style.display = 'block';
}

function filterClients(val) {
    val = val.toLowerCase();
    document.querySelectorAll('#clientList .manager-item').forEach(function(item) {
        var name = item.getAttribute('data-name') || '';
        item.style.display = name.indexOf(val) > -1 ? 'flex' : 'none';
    });
}

<?php if ($isEdit): ?>
function addManager(e, clientId, name, email) {
    e.preventDefault();
    fetch('/organizations/<?= $org->id ?>/managers', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=add&client_id=' + clientId + '&_csrf=<?= csrf_token() ?>'
    }).then(function(r) { return r.json(); }).then(function(data) {
        if (data.success) location.reload();
    });
}

function removeManager(e, clientId) {
    e.preventDefault();
    fetch('/organizations/<?= $org->id ?>/managers', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=remove&client_id=' + clientId + '&_csrf=<?= csrf_token() ?>'
    }).then(function(r) { return r.json(); }).then(function(data) {
        if (data.success) location.reload();
    });
}
<?php endif; ?>
</script>
