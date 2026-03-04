<?php
$isEdit = isset($status) && $status;
$pageTitle = $isEdit ? 'Alterar Status' : 'Novo Status';
$activeMenu = 'admin-status';

$savedDepts = [];
if ($isEdit) {
    try { $savedDepts = json_decode($status->dept_ids ?? '[]', true) ?: []; } catch (\Throwable $e) {}
}
?>

<style>
.st-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;margin-bottom:0}
.st-tab-btn{padding:10px 24px;font-size:14px;font-weight:500;color:#666;cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.st-tab-btn:hover{color:#333}
.st-tab-btn.active{color:var(--primary,#DC3545);border-bottom-color:var(--primary,#DC3545)}
.st-panel{display:none}
.st-panel.active{display:block}
.fr{display:flex;align-items:flex-start;margin-bottom:16px}
.fr .lb{width:180px;min-width:180px;text-align:right;padding-right:20px;padding-top:8px;font-size:13px;color:#555;font-weight:500}
.fr .fd{flex:1;max-width:460px}
.tg{display:flex;align-items:center;gap:10px;padding:6px 0;font-size:14px}
.tg-sw{position:relative;display:inline-block;width:44px;height:24px;flex-shrink:0}
.tg-sw input{opacity:0;width:0;height:0}
.tg-sl{position:absolute;cursor:pointer;inset:0;background:#CCC;border-radius:24px;transition:.3s}
.tg-sl:before{content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s}
.tg-sw input:checked+.tg-sl{background:var(--primary,#3B82F6)}
.tg-sw input:checked+.tg-sl:before{transform:translateX(20px)}
.chk-opt{display:flex;align-items:center;gap:10px;padding:8px 0;font-size:13px;cursor:pointer}
.chk-opt input{width:16px;height:16px;accent-color:var(--primary,#3B82F6);cursor:pointer}
.dept-item{display:flex;align-items:center;gap:10px;padding:6px 0;border-bottom:1px solid #f5f5f5;font-size:14px}
.dept-item input{width:16px;height:16px;accent-color:var(--primary,#3B82F6);cursor:pointer}
.btn-bar{display:flex;justify-content:space-between;align-items:center;padding:20px 0;border-top:1px solid #E8E8E8;margin-top:24px}
</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $pageTitle ?></h1>
</div>

<?php if ($isEdit): ?>
<form id="deleteForm" method="POST" action="/settings/ticket-status/<?= $status->id ?>/delete" style="display:none"></form>
<?php endif; ?>

<form method="POST" action="/settings/ticket-status/save" id="stForm">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $status->id ?>"><?php endif; ?>

    <div class="card">
        <div class="card-body" style="padding:0">
            <div class="st-tabs" style="padding:0 24px">
                <button type="button" class="st-tab-btn active" onclick="switchStTab(this,'info')">Informações</button>
                <button type="button" class="st-tab-btn" onclick="switchStTab(this,'depts')">Departamentos</button>
            </div>

            <!-- Tab: Informações -->
            <div class="st-panel active" id="panel-info" style="padding:24px">
                <div class="fr">
                    <div class="lb">Nome:</div>
                    <div class="fd"><input type="text" name="name" class="form-control" value="<?= e($status->name ?? '') ?>" required></div>
                </div>
                <div class="fr">
                    <div class="lb">Cor:</div>
                    <div class="fd" style="display:flex;align-items:center;gap:10px">
                        <input type="text" name="color" id="colorHex" class="form-control" value="<?= e($status->color ?? '#055ff0') ?>" style="max-width:120px" oninput="document.getElementById('colorPicker').value=this.value">
                        <input type="color" id="colorPicker" value="<?= e($status->color ?? '#055ff0') ?>" style="width:36px;height:36px;padding:0;border:1px solid #ddd;border-radius:4px;cursor:pointer" oninput="document.getElementById('colorHex').value=this.value">
                    </div>
                </div>
                <div class="fr">
                    <div class="lb"></div>
                    <div class="fd">
                        <div class="tg">
                            <label class="tg-sw"><input type="checkbox" name="is_active" value="1" <?= ($status->is_active ?? 1) ? 'checked' : '' ?>><span class="tg-sl"></span></label>
                            <span style="font-size:13px">Ativo</span>
                        </div>
                    </div>
                </div>
                <div style="padding-left:200px;max-width:700px">
                    <label class="chk-opt"><input type="checkbox" name="allow_client_close" value="1" <?= !empty($status->allow_client_close) ? 'checked' : '' ?>> Permitir o cliente finalizar chamados com este status aplicado</label>
                    <label class="chk-opt"><input type="checkbox" name="ignore_inactivity_close" value="1" <?= !empty($status->ignore_inactivity_close) ? 'checked' : '' ?>> Ignorar a finalização por inatividade quando este status estiver aplicado</label>
                </div>
                <div class="fr" style="margin-top:16px">
                    <div class="lb">Instruções de Email:</div>
                    <div class="fd"><textarea name="email_instructions" class="form-control" rows="3" placeholder="Instruções que são enviadas via email ao alterar o status."><?= e($status->email_instructions ?? '') ?></textarea></div>
                </div>
                <div style="padding-left:200px;max-width:700px">
                    <label class="chk-opt"><input type="checkbox" name="pause_deadline" value="1" <?= !empty($status->pause_deadline) ? 'checked' : '' ?>> Ao aplicar em um chamado realizar a pausa de deadline</label>
                </div>
            </div>

            <!-- Tab: Departamentos -->
            <div class="st-panel" id="panel-depts" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina abaixo quais atendentes poderão delegar tarefas para outros atendentes:</p>
                <div class="fr">
                    <div class="lb" style="width:80px;min-width:80px">Filtro:</div>
                    <div class="fd"><input type="text" class="form-control" placeholder="Buscar..." oninput="filterStDepts(this.value)"></div>
                </div>
                <div style="border-top:1px solid #E8E8E8;padding-top:16px;max-width:700px;padding-left:40px">
                    <?php foreach ($departments ?? [] as $d): ?>
                    <div class="dept-item st-dept" data-name="<?= strtolower(e($d->name)) ?>">
                        <input type="checkbox" name="dept_ids[]" value="<?= $d->id ?>" id="std_<?= $d->id ?>"
                            <?= in_array($d->id, $savedDepts) ? 'checked' : '' ?>>
                        <label for="std_<?= $d->id ?>" style="cursor:pointer"><?= e($d->name) ?></label>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($departments)): ?>
                    <p style="color:#999;font-size:13px;padding:20px 0">Nenhum departamento cadastrado.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom bar only -->
    <div class="btn-bar">
        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 24px;font-size:14px">
            <?= $isEdit ? 'Salvar Status' : 'Criar Status' ?>
        </button>
        <div style="display:flex;gap:8px">
            <?php if ($isEdit): ?>
            <button type="button" class="btn" style="background:#DC3545;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 16px;font-size:14px" onclick="if(confirm('Excluir este status?')) document.getElementById('deleteForm').submit()">Excluir</button>
            <?php endif; ?>
            <a href="/settings/ticket-status" class="btn btn-outline" style="padding:8px 16px;font-size:14px">Cancelar</a>
        </div>
    </div>
</form>

<script>
function switchStTab(btn, tab) {
    document.querySelectorAll('.st-tab-btn').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.st-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
}
function filterStDepts(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.st-dept').forEach(function(s) {
        s.style.display = s.getAttribute('data-name').includes(q) ? 'flex' : 'none';
    });
}
</script>
