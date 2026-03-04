<?php $pageTitle = 'Novo Aviso no Mural'; $activeMenu = 'avisos'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Novo Aviso no Mural</h1>
    <a href="/avisos" class="btn btn-outline">Cancelar</a>
</div>

<div class="card mb-2">
    <div class="card-body" style="padding-bottom:0">
        <div class="tt-tabs mb-2">
            <a href="#" class="tt-tab active">Informações</a>
        </div>
        <form method="POST" action="/avisos/create" id="avisoForm">
            <?= csrf_field() ?>
            <div class="form-row-inline"><label class="form-label-inline">Resumo:</label><div class="form-field-inline"><input type="text" name="summary" class="form-control" required style="max-width:500px"></div></div>
            <div class="form-row-inline" style="align-items:flex-start"><label class="form-label-inline" style="padding-top:8px">Mensagem:</label><div class="form-field-inline" style="max-width:800px">
                <div class="rich-editor">
                    <div class="editor-toolbar">
                        <button type="button" onclick="document.execCommand('bold',false,null)"><i class="fas fa-bold"></i></button>
                        <button type="button" onclick="document.execCommand('italic',false,null)"><i class="fas fa-italic"></i></button>
                        <button type="button" onclick="document.execCommand('underline',false,null)"><i class="fas fa-underline"></i></button>
                        <button type="button" onclick="document.execCommand('strikeThrough',false,null)"><i class="fas fa-strikethrough"></i></button>
                        <span class="toolbar-divider"></span>
                        <button type="button" onclick="document.execCommand('justifyLeft',false,null)"><i class="fas fa-align-left"></i></button>
                        <button type="button" onclick="document.execCommand('justifyCenter',false,null)"><i class="fas fa-align-center"></i></button>
                        <span class="toolbar-divider"></span>
                        <button type="button" onclick="document.execCommand('insertUnorderedList',false,null)"><i class="fas fa-list-ul"></i></button>
                        <button type="button" onclick="document.execCommand('insertOrderedList',false,null)"><i class="fas fa-list-ol"></i></button>
                        <span class="toolbar-divider"></span>
                        <button type="button" onclick="var u=prompt('URL:');if(u)document.execCommand('createLink',false,u)"><i class="fas fa-link"></i></button>
                        <button type="button" onclick="document.getElementById('avisoImg').click()"><i class="fas fa-image"></i></button>
                        <button type="button" onclick="alert('Emoji')"><i class="far fa-smile"></i></button>
                        <button type="button" onclick="alert('Mais')"><i class="fas fa-plus"></i></button>
                    </div>
                    <div id="avisoContent" contenteditable="true" class="editor-content" style="min-height:150px" placeholder="Digite algo"></div>
                    <input type="hidden" name="message" id="avisoMsgHidden">
                    <input type="file" id="avisoImg" accept="image/*" style="display:none" onchange="if(this.files[0]){var r=new FileReader();r.onload=function(e){document.execCommand('insertImage',false,e.target.result)};r.readAsDataURL(this.files[0])}">
                </div>
            </div></div>
            <div class="form-row-inline"><label class="form-label-inline">Destinatarios:</label><div class="form-field-inline"><select name="recipients" class="form-control" style="max-width:500px"><option value="all">Todos os Clientes</option><option value="organization">Por Organização</option><option value="department">Por Departamento</option></select></div></div>
            <div class="form-row-inline"><label class="form-label-inline"></label><div class="form-field-inline">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="show_message" value="1" checked> Exibir mensagem</label>
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" name="scheduled" value="1" id="scheduledCheck" onchange="document.getElementById('periodRow').style.display=this.checked?'flex':'none'"> Exibir durante periodo programado</label>
            </div></div>
            <div class="form-row-inline" id="periodRow"><label class="form-label-inline">Periodo de Exibicao:</label><div class="form-field-inline"><input type="date" name="display_until" class="form-control" style="max-width:250px"></div></div>
        </form>
    </div>
</div>
<div class="d-flex align-center">
    <button type="submit" form="avisoForm" class="btn" style="background:#22C55E;color:#fff" onclick="document.getElementById('avisoMsgHidden').value=document.getElementById('avisoContent').innerHTML"><i class="fas fa-check"></i> Criar Aviso</button>
</div>
<style>
.tt-tabs{display:flex;border-bottom:1px solid #E8E8E8}.tt-tab{padding:10px 20px;font-size:14px;color:#666;text-decoration:none;border:1px solid transparent;border-bottom:none;margin-bottom:-1px;border-radius:4px 4px 0 0}.tt-tab.active{color:#333;background:#fff;border-color:#E8E8E8;font-weight:500}
</style>
