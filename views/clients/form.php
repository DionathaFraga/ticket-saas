<?php $pageTitle = $client ? 'Editar Cliente' : 'Novo Cliente'; $activeMenu = 'clients'; $isEdit = (bool)$client; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $isEdit ? 'Editar Cliente' : 'Novo Cliente' ?></h1>
</div>

<form method="POST" action="/clients/<?= $isEdit ? $client->id . '/edit' : 'create' ?>">
    <?= csrf_field() ?>

    <!-- Dados Básicos -->
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">Nome:</label>
                    <input type="text" name="name" class="form-control" required value="<?= e($client->name ?? old('name')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">Email:</label>
                    <input type="email" name="email" class="form-control" required value="<?= e($client->email ?? old('email')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Senha: <?= $isEdit ? '<span class="text-muted text-sm">(deixe em branco para manter)</span>' : '' ?></label>
                    <input type="password" name="password" class="form-control">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Telefone:</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($client->phone ?? old('phone')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">Organização:</label>
                    <select name="organization_id" class="form-control">
                        <option value="">Escolher organização...</option>
                        <?php foreach ($organizations as $o): ?>
                        <option value="<?= $o->id ?>" <?= ($client->organization_id ?? '') == $o->id ? 'selected' : '' ?>><?= e($o->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Identificador Interno:</label>
                    <input type="text" name="identificador_interno" class="form-control" value="<?= e($client->identificador_interno ?? old('identificador_interno')) ?>">
                    <span class="text-sm text-muted">(Usado apenas para integração via API)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Dados Complementares -->
    <div class="card mb-2">
        <div class="card-header">Dados Complementares</div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">01. Nome Fantasia:</label>
                    <input type="text" name="fantasy_name" class="form-control" value="<?= e($client->fantasy_name ?? old('fantasy_name')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">02. Endereço:</label>
                    <textarea name="address" class="form-control" rows="3"><?= e($client->address ?? old('address')) ?></textarea>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">03. CNPJ:</label>
                    <input type="text" name="cnpj" class="form-control" value="<?= e($client->cnpj ?? old('cnpj')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">05. Inscrição Estadual:</label>
                    <input type="text" name="inscricao_estadual" class="form-control" value="<?= e($client->inscricao_estadual ?? old('inscricao_estadual')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">06. Nome Contato:</label>
                    <input type="text" name="nome_contato" class="form-control" value="<?= e($client->nome_contato ?? old('nome_contato')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">07. Vendedor:</label>
                    <input type="text" name="vendedor" class="form-control" value="<?= e($client->vendedor ?? old('vendedor')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">08. Filial:</label>
                    <div style="padding-top:6px">
                        <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer">
                            <input type="radio" name="filial" value="HUB" <?= ($client->filial ?? '') === 'HUB' ? 'checked' : '' ?>> HUB
                        </label>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">09. Fone 2:</label>
                    <input type="text" name="fone2" class="form-control" value="<?= e($client->fone2 ?? old('fone2')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">10. Fone 3:</label>
                    <input type="text" name="fone3" class="form-control" value="<?= e($client->fone3 ?? old('fone3')) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">11. Fone 4:</label>
                    <input type="text" name="fone4" class="form-control" value="<?= e($client->fone4 ?? old('fone4')) ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Softwares e Módulos -->
    <?php if (!empty($modules)): ?>
    <div class="card mb-2">
        <div class="card-header">12. Softwares e Módulos Contratados</div>
        <div class="card-body">
            <div class="modules-grid">
                <?php foreach ($modules as $mod): ?>
                <label class="module-checkbox">
                    <input type="checkbox" name="modules[]" value="<?= $mod->id ?>"
                        <?= in_array($mod->id, $clientModules ?? []) ? 'checked' : '' ?>>
                    <?= e($mod->name) ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Observações e Gerente -->
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">13. Observações:</label>
                    <textarea name="observacoes" class="form-control" rows="4"><?= e($client->observacoes ?? old('observacoes')) ?></textarea>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">14. Nome Gerente (Responsável por liberações no sistema):</label>
                    <textarea name="nome_gerente" class="form-control" rows="2"><?= e($client->nome_gerente ?? old('nome_gerente')) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-between align-center">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-check"></i> <?= $isEdit ? 'Atualizar' : 'Criar Cliente' ?>
        </button>
        <a href="/clients" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<style>
.modules-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 8px;
}
.module-checkbox {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    padding: 4px 0;
    font-size: 14px;
}
.module-checkbox input[type="checkbox"] {
    width: 16px;
    height: 16px;
    cursor: pointer;
}
</style>
