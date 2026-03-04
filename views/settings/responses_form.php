<?php
$isEdit = isset($response) && $response;
$pageTitle = $isEdit ? 'Alterar Resposta Padrão' : 'Nova Resposta Padrão';
$activeMenu = 'admin-responses';

$savedDepts = [];
if ($isEdit) {
    try { $savedDepts = json_decode($response->dept_ids ?? '[]', true) ?: []; } catch (\Throwable $e) {}
}
?>

<style>
.rp-tabs{display:flex;gap:0;border-bottom:2px solid #E8E8E8;margin-bottom:0}
.rp-tab-btn{padding:10px 24px;font-size:14px;font-weight:500;color:#666;cursor:pointer;border:none;background:none;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .2s}
.rp-tab-btn:hover{color:#333}
.rp-tab-btn.active{color:var(--primary,#DC3545);border-bottom-color:var(--primary,#DC3545)}
.rp-panel{display:none}
.rp-panel.active{display:block}
.fr{display:flex;align-items:flex-start;margin-bottom:16px}
.fr .lb{width:140px;min-width:140px;text-align:right;padding-right:20px;padding-top:8px;font-size:13px;color:#555;font-weight:500}
.fr .fd{flex:1}
.rte-toolbar{display:flex;flex-wrap:wrap;gap:2px;padding:6px 8px;border:1px solid #ddd;border-bottom:none;border-radius:6px 6px 0 0;background:#fafafa}
.rte-toolbar button{background:none;border:1px solid transparent;padding:4px 8px;cursor:pointer;border-radius:3px;font-size:14px;color:#555}
.rte-toolbar button:hover{background:#e8e8e8;border-color:#ccc}
.rte-toolbar .sep{width:1px;background:#ddd;margin:0 4px;align-self:stretch}
.rte-toolbar .spacer{flex:1}
.rte-body{border:1px solid #ddd;border-radius:0 0 6px 6px;min-height:180px;padding:12px;font-size:14px;outline:none;line-height:1.6}
.rte-body:empty:before{content:attr(data-placeholder);color:#aaa}
.chk-item{display:flex;align-items:center;gap:10px;padding:6px 0;font-size:14px;cursor:pointer}
.chk-item input{width:16px;height:16px;accent-color:var(--primary,#3B82F6);cursor:pointer}
.btn-bar{display:flex;justify-content:space-between;align-items:center;padding:20px 0;border-top:1px solid #E8E8E8;margin-top:24px}
</style>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0"><?= $pageTitle ?></h1>
</div>

<?php if ($isEdit): ?>
<form id="deleteForm" method="POST" action="/settings/responses/<?= $response->id ?>/delete" style="display:none"></form>
<?php endif; ?>

<form method="POST" action="/settings/responses/save" id="rpForm">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $response->id ?>"><?php endif; ?>
    <input type="hidden" name="content" id="hiddenContent">

    <div class="card">
        <div class="card-body" style="padding:0">
            <div class="rp-tabs" style="padding:0 24px">
                <button type="button" class="rp-tab-btn active" onclick="switchRpTab(this,'info')">Informações</button>
                <button type="button" class="rp-tab-btn" onclick="switchRpTab(this,'depts')">Departamentos</button>
            </div>

            <!-- Tab: Informações -->
            <div class="rp-panel active" id="panel-info" style="padding:24px">
                <div class="fr">
                    <div class="lb">Descrição:</div>
                    <div class="fd"><input type="text" name="title" class="form-control" value="<?= e($response->title ?? '') ?>" required style="max-width:460px"></div>
                </div>
                <div class="fr">
                    <div class="lb">Mensagem:</div>
                    <div class="fd">
                        <div class="rte-toolbar">
                            <button type="button" onclick="rteCmd('bold')" title="Negrito"><b>B</b></button>
                            <button type="button" onclick="rteCmd('italic')" title="Itálico"><i>i</i></button>
                            <button type="button" onclick="rteCmd('underline')" title="Sublinhado"><u>U</u></button>
                            <button type="button" onclick="rteCmd('fontSize','4')" title="Tamanho"><b>A</b><small>:</small></button>
                            <div class="sep"></div>
                            <button type="button" onclick="rteCmd('justifyLeft')" title="Esquerda"><i class="fas fa-align-left"></i></button>
                            <button type="button" onclick="rteCmd('justifyCenter')" title="Centro"><i class="fas fa-align-center"></i></button>
                            <button type="button" onclick="rteCmd('insertUnorderedList')" title="Lista"><i class="fas fa-list-ul"></i></button>
                            <button type="button" onclick="rteCmd('insertOrderedList')" title="Lista numerada"><i class="fas fa-list-ol"></i></button>
                            <button type="button" onclick="rteCmd('formatBlock','blockquote')" title="Citação"><i class="fas fa-quote-right"></i></button>
                            <div class="sep"></div>
                            <button type="button" onclick="rteLink()" title="Link"><i class="fas fa-link"></i></button>
                            <button type="button" onclick="rteCmd('insertImage',prompt('URL da imagem:'))" title="Imagem"><i class="fas fa-image"></i></button>
                            <button type="button" title="Vídeo"><i class="fas fa-video"></i></button>
                            <button type="button" title="Tabela"><i class="fas fa-plus"></i></button>
                            <div class="spacer"></div>
                            <button type="button" onclick="toggleSource()" title="Código-fonte">&lt;/&gt;</button>
                        </div>
                        <div class="rte-body" id="rteEditor" contenteditable="true" data-placeholder="Conteúdo da resposta padrão."><?= $response->content ?? '' ?></div>
                    </div>
                </div>
                <div style="padding-left:160px;margin-top:8px">
                    <a href="#" style="color:var(--primary,#3B82F6);font-size:13px;text-decoration:none">Saiba Mais</a>
                </div>
                <div style="padding-left:160px;margin-top:16px">
                    <label class="chk-item"><input type="checkbox" name="use_chat" value="1" <?= ($response->use_chat ?? 1) ? 'checked' : '' ?>> Usar em atendimento online</label>
                    <label class="chk-item"><input type="checkbox" name="use_tickets" value="1" <?= ($response->use_tickets ?? 1) ? 'checked' : '' ?>> Usar em chamados</label>
                </div>
            </div>

            <!-- Tab: Departamentos -->
            <div class="rp-panel" id="panel-depts" style="padding:24px">
                <p style="font-size:13px;color:#666;margin-bottom:16px">Defina em quais departamentos esta resposta irá aparecer:</p>
                <div class="fr">
                    <div class="lb" style="width:80px;min-width:80px">Filtro:</div>
                    <div class="fd"><input type="text" class="form-control" placeholder="Buscar..." oninput="filterRpDepts(this.value)" style="max-width:460px"></div>
                </div>
                <div style="border-top:1px solid #E8E8E8;padding-top:16px;max-width:700px;padding-left:40px">
                    <?php foreach ($departments ?? [] as $d): ?>
                    <div class="chk-item rp-dept" data-name="<?= strtolower(e($d->name)) ?>">
                        <input type="checkbox" name="dept_ids[]" value="<?= $d->id ?>" id="rpd_<?= $d->id ?>"
                            <?= in_array($d->id, $savedDepts) ? 'checked' : '' ?>>
                        <label for="rpd_<?= $d->id ?>" style="cursor:pointer"><?= e($d->name) ?></label>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($departments)): ?>
                    <p style="color:#999;font-size:13px;padding:20px 0">Nenhum departamento cadastrado.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom bar -->
    <div class="btn-bar">
        <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 24px;font-size:14px">
            <?= $isEdit ? 'Salvar Resposta Padrão' : 'Criar Resposta Padrão' ?>
        </button>
        <div style="display:flex;gap:8px">
            <?php if ($isEdit): ?>
            <button type="button" class="btn" style="background:#DC3545;color:#fff;border:none;border-radius:var(--radius,8px);padding:8px 16px;font-size:14px" onclick="if(confirm('Excluir esta resposta?')) document.getElementById('deleteForm').submit()">Excluir</button>
            <?php endif; ?>
            <a href="/settings/responses" class="btn btn-outline" style="padding:8px 16px;font-size:14px">Cancelar</a>
        </div>
    </div>
</form>

<script>
function switchRpTab(btn, tab) {
    document.querySelectorAll('.rp-tab-btn').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.rp-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    document.getElementById('panel-' + tab).classList.add('active');
}

function rteCmd(cmd, val) { document.execCommand(cmd, false, val || null); document.getElementById('rteEditor').focus(); }
function rteLink() { var url = prompt('URL:'); if (url) rteCmd('createLink', url); }
function toggleSource() {
    var el = document.getElementById('rteEditor');
    if (el.getAttribute('data-source') === '1') {
        el.innerHTML = el.innerText;
        el.setAttribute('data-source', '0');
    } else {
        el.innerText = el.innerHTML;
        el.setAttribute('data-source', '1');
    }
}

function filterRpDepts(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.rp-dept').forEach(function(s) {
        s.style.display = s.getAttribute('data-name').includes(q) ? 'flex' : 'none';
    });
}

document.getElementById('rpForm').addEventListener('submit', function() {
    document.getElementById('hiddenContent').value = document.getElementById('rteEditor').innerHTML;
});
</script>
