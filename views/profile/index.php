<?php $pageTitle = 'Meus Dados'; $activeMenu = 'profile'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Meus Dados</h1>
</div>

<form method="POST" action="/profile" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">Nome:</label>
                    <input type="text" name="name" class="form-control" value="<?= e($auth->name ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">Email:</label>
                    <span style="padding:8px 0;display:inline-block"><?= e($auth->email ?? '') ?> - <a href="/profile/email" style="color:var(--primary, #DC3545)">Alterar Email</a></span>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">Apelido no Chat:</label>
                    <input type="text" name="chat_nickname" class="form-control" value="<?= e($profile->chat_nickname ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Status no Chat ao Entrar:</label>
                    <select name="chat_status" class="form-control" style="max-width:200px">
                        <option value="offline" <?= ($profile->chat_status ?? 'offline') === 'offline' ? 'selected' : '' ?>>Offline</option>
                        <option value="online" <?= ($profile->chat_status ?? '') === 'online' ? 'selected' : '' ?>>Online</option>
                        <option value="busy" <?= ($profile->chat_status ?? '') === 'busy' ? 'selected' : '' ?>>Ocupado</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2">
                    <label class="form-label">Assinatura no Email:</label>
                    <div id="signatureEditor" class="rich-editor">
                        <div class="editor-toolbar">
                            <button type="button" onclick="execCmd('bold')" title="Negrito"><i class="fas fa-bold"></i></button>
                            <button type="button" onclick="execCmd('italic')" title="Italico"><i class="fas fa-italic"></i></button>
                            <button type="button" onclick="execCmd('underline')" title="Sublinhado"><i class="fas fa-underline"></i></button>
                            <button type="button" onclick="execCmd('strikeThrough')" title="Tachado"><i class="fas fa-strikethrough"></i></button>
                            <span class="toolbar-divider"></span>
                            <button type="button" onclick="execCmd('justifyLeft')" title="Alinhar esquerda"><i class="fas fa-align-left"></i></button>
                            <button type="button" onclick="execCmd('justifyCenter')" title="Centralizar"><i class="fas fa-align-center"></i></button>
                            <button type="button" onclick="execCmd('insertUnorderedList')" title="Lista"><i class="fas fa-list-ul"></i></button>
                            <span class="toolbar-divider"></span>
                            <button type="button" onclick="insertLink()" title="Link"><i class="fas fa-link"></i></button>
                            <button type="button" onclick="document.getElementById('sigImage').click()" title="Imagem"><i class="fas fa-image"></i></button>
                        </div>
                        <div id="signatureContent" contenteditable="true" class="editor-content"><?= $profile->email_signature ?? '' ?></div>
                        <input type="hidden" name="email_signature" id="signatureHidden">
                        <input type="file" id="sigImage" accept="image/*" style="display:none" onchange="insertImage(this)">
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Idioma:</label>
                    <select name="language" class="form-control" style="max-width:200px">
                        <option value="pt_BR" selected>Portugues (Brasil)</option>
                        <option value="en">English</option>
                        <option value="es">Espanol</option>
                    </select>
                </div>
            </div>
            <div style="padding-top:12px">
                <a href="#" style="color:var(--primary, #DC3545)"><i class="fas fa-shield-alt"></i> Autenticação de dois fatores (2FA)</a>
            </div>
        </div>
    </div>

    <div class="d-flex justify-between">
        <button type="submit" class="btn btn-primary" onclick="document.getElementById('signatureHidden').value = document.getElementById('signatureContent').innerHTML">
            <i class="fas fa-check"></i> Salvar Modificações
        </button>
        <a href="/dashboard" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<style>
.rich-editor { border: 1px solid #DDD; border-radius: var(--radius, 8px); overflow: hidden; }
.editor-toolbar { display: flex; align-items: center; gap: 2px; padding: 8px; border-bottom: 1px solid #E8E8E8; background: #FAFAFA; flex-wrap: wrap; }
.editor-toolbar button { width: 32px; height: 32px; border: none; background: none; cursor: pointer; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; color: #555; font-size: 13px; }
.editor-toolbar button:hover { background: #E8E8E8; }
.toolbar-divider { width: 1px; height: 20px; background: #DDD; margin: 0 4px; }
.editor-content { min-height: 150px; padding: 12px; font-size: 14px; outline: none; }
.editor-content:focus { background: #FEFEFE; }
</style>

<script>
function execCmd(cmd) { document.execCommand(cmd, false, null); }
function insertLink() {
    var url = prompt('URL do link:');
    if (url) document.execCommand('createLink', false, url);
}
function insertImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.execCommand('insertImage', false, e.target.result);
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
