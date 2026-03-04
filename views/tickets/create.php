<?php $pageTitle = 'Novo Chamado'; $activeMenu = 'tickets'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Novo Chamado</h1>
</div>

<form method="POST" action="/tickets/create" enctype="multipart/form-data" id="ticketForm">
    <?= csrf_field() ?>
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row-inline">
                <label class="form-label-inline">Cliente:</label>
                <div class="form-field-inline">
                    <div class="client-search-wrapper">
                        <div class="client-input-row">
                            <input type="text" id="clientSearch" class="form-control" placeholder="Pesquisar cliente..." autocomplete="off">
                            <input type="hidden" name="client_id" id="clientId">
                            <button type="button" class="btn btn-outline btn-sm" onclick="openClientModal()">Criar Cliente...</button>
                        </div>
                        <div id="clientResults" class="autocomplete-results" style="display:none"></div>
                    </div>
                </div>
            </div>

            <div class="form-row-inline">
                <label class="form-label-inline">Departamento:</label>
                <div class="form-field-inline">
                    <select name="department_id" class="form-control" required>
                        <option value="">Escolher departamento...</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= $d->id ?>"><?= e($d->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row-inline">
                <label class="form-label-inline">Assunto:</label>
                <div class="form-field-inline">
                    <input type="text" name="subject" class="form-control" required value="<?= old('subject') ?>">
                </div>
            </div>

            <div class="form-row-inline" style="align-items:flex-start">
                <label class="form-label-inline" style="padding-top:8px">Mensagem:</label>
                <div class="form-field-inline">
                    <div class="rich-editor">
                        <div id="messageContent" contenteditable="true" class="editor-content" style="min-height:200px"></div>
                        <div class="editor-toolbar">
                            <button type="button" onclick="execCmd('bold')"><i class="fas fa-bold"></i></button>
                            <button type="button" onclick="execCmd('italic')"><i class="fas fa-italic"></i></button>
                            <button type="button" onclick="execCmd('underline')"><i class="fas fa-underline"></i></button>
                            <button type="button" onclick="execCmd('strikeThrough')"><i class="fas fa-strikethrough"></i></button>
                            <span class="toolbar-divider"></span>
                            <button type="button" onclick="execCmd('justifyLeft')"><i class="fas fa-align-left"></i></button>
                            <button type="button" onclick="execCmd('insertUnorderedList')"><i class="fas fa-list-ul"></i></button>
                            <button type="button" onclick="execCmd('insertOrderedList')"><i class="fas fa-list-ol"></i></button>
                            <button type="button" onclick="execCmd('indent')"><i class="fas fa-indent"></i></button>
                            <span class="toolbar-divider"></span>
                            <button type="button" onclick="insertLink()"><i class="fas fa-link"></i></button>
                            <button type="button" onclick="document.getElementById('msgImg').click()"><i class="fas fa-image"></i></button>
                            <button type="button" onclick="execCmd('removeFormat')"><i class="fas fa-eraser"></i></button>
                        </div>
                        <input type="hidden" name="description" id="descHidden">
                        <input type="file" id="msgImg" accept="image/*" style="display:none" onchange="insertImg(this)">
                    </div>
                </div>
            </div>

            <div class="form-row-inline">
                <label class="form-label-inline">Prioridade:</label>
                <div class="form-field-inline">
                    <select name="priority" class="form-control"><option value="">Definir Prioridade...</option><option value="baixa">Baixa</option><option value="normal">Normal</option><option value="alta">Alta</option><option value="urgente">Urgente</option></select>
                </div>
            </div>

            <div class="form-row-inline">
                <label class="form-label-inline">Atendente:</label>
                <div class="form-field-inline">
                    <select name="assigned_to" class="form-control"><option value="">Escolher atendente...</option><?php foreach ($agents as $a): ?><option value="<?= $a->id ?>"><?= e($a->name) ?></option><?php endforeach; ?></select>
                </div>
            </div>

            <div id="extraOpts" style="display:none">
                <div class="form-row-inline"><label class="form-label-inline"></label><div class="form-field-inline">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:8px"><input type="checkbox" name="receive_email" value="1"> Receber respostas do cliente por email</label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" name="notify_client" value="1" checked> Enviar notificações por email para o cliente</label>
                </div></div>
                <div class="form-row-inline"><label class="form-label-inline">Categoria:</label><div class="form-field-inline"><select name="category_id" class="form-control"><option value="">Nenhuma</option><?php foreach ($categories as $cat): ?><option value="<?= $cat->id ?>"><?= e($cat->name) ?></option><?php endforeach; ?></select></div></div>
                <div class="form-row-inline"><label class="form-label-inline">Deadline:</label><div class="form-field-inline"><input type="datetime-local" name="deadline" class="form-control" style="max-width:300px"></div></div>
                <div class="form-row-inline"><label class="form-label-inline">Agendamento:</label><div class="form-field-inline"><input type="datetime-local" name="scheduled_at" class="form-control" style="max-width:300px"></div></div>
                <div class="form-row-inline"><label class="form-label-inline">Encaminhar para emails:</label><div class="form-field-inline"><input type="text" name="forward_emails" class="form-control" placeholder="Inserir email (ENTER)"><small class="text-muted">Digite o email e pressione ENTER para adicionar.</small></div></div>
            </div>

            <div class="form-row-inline"><label class="form-label-inline"></label><div class="form-field-inline"><button type="button" class="btn btn-outline btn-sm" onclick="var e=document.getElementById('extraOpts'),l=document.getElementById('optsLbl');if(e.style.display==='none'){e.style.display='block';l.textContent='Esconder Opções'}else{e.style.display='none';l.textContent='Mostrar Opções'}"><span id="optsLbl">Mostrar Opções</span></button></div></div>
        </div>
    </div>

    <div class="d-flex align-center" style="gap:8px">
        <button type="submit" class="btn btn-primary" onclick="document.getElementById('descHidden').value=document.getElementById('messageContent').innerHTML"><i class="fas fa-check"></i> Criar Chamado</button>
        <label class="btn btn-outline btn-sm" style="cursor:pointer;margin:0"><i class="fas fa-paperclip"></i> Anexar<input type="file" name="attachment" style="display:none"></label>
        <a href="/tickets" class="btn" style="background:#DC3545;color:#fff;margin-left:auto">Cancelar</a>
    </div>
</form>

<!-- Modal Criar Cliente -->
<div id="clientModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;z-index:9999;background:rgba(0,0,0,0.5);align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:8px;width:700px;max-width:95vw;max-height:90vh;overflow-y:auto;box-shadow:0 8px 32px rgba(0,0,0,0.2)">
        <div style="padding:16px 20px;border-bottom:1px solid #E8E8E8;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;background:#fff;z-index:1">
            <h3 style="margin:0;font-size:16px">Criar Cliente</h3>
            <button type="button" onclick="closeClientModal()" style="border:none;background:none;font-size:20px;cursor:pointer;color:#999">&times;</button>
        </div>
        <div style="padding:20px">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                <div>
                    <label class="form-label">Nome *</label>
                    <input type="text" id="mcName" class="form-control" required>
                </div>
                <div>
                    <label class="form-label">Email *</label>
                    <input type="email" id="mcEmail" class="form-control">
                </div>
                <div>
                    <label class="form-label">Senha</label>
                    <input type="password" id="mcPassword" class="form-control">
                </div>
                <div>
                    <label class="form-label">Telefone</label>
                    <input type="text" id="mcPhone" class="form-control">
                </div>
                <div>
                    <label class="form-label">Organização</label>
                    <select id="mcOrg" class="form-control">
                        <option value="">Escolher...</option>
                        <?php foreach ($organizations ?? [] as $o): ?>
                        <option value="<?= $o->id ?>"><?= e($o->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Identificador Interno</label>
                    <input type="text" id="mcIdentificador" class="form-control">
                </div>
                <div>
                    <label class="form-label">Nome Fantasia</label>
                    <input type="text" id="mcFantasy" class="form-control">
                </div>
                <div>
                    <label class="form-label">CNPJ</label>
                    <input type="text" id="mcCnpj" class="form-control">
                </div>
                <div style="grid-column:1/3">
                    <label class="form-label">Endereço</label>
                    <input type="text" id="mcAddress" class="form-control">
                </div>
                <div>
                    <label class="form-label">Inscrição Estadual</label>
                    <input type="text" id="mcIE" class="form-control">
                </div>
                <div>
                    <label class="form-label">Nome Contato</label>
                    <input type="text" id="mcContato" class="form-control">
                </div>
                <div>
                    <label class="form-label">Vendedor</label>
                    <input type="text" id="mcVendedor" class="form-control">
                </div>
                <div>
                    <label class="form-label">Filial</label>
                    <input type="text" id="mcFilial" class="form-control">
                </div>
                <div>
                    <label class="form-label">Fone 2</label>
                    <input type="text" id="mcFone2" class="form-control">
                </div>
                <div>
                    <label class="form-label">Fone 3</label>
                    <input type="text" id="mcFone3" class="form-control">
                </div>
                <div>
                    <label class="form-label">Fone 4</label>
                    <input type="text" id="mcFone4" class="form-control">
                </div>
                <div>
                    <label class="form-label">Nome Gerente</label>
                    <input type="text" id="mcGerente" class="form-control">
                </div>
                <div style="grid-column:1/3">
                    <label class="form-label">Observações</label>
                    <textarea id="mcObs" class="form-control" rows="2"></textarea>
                </div>
                <?php if (!empty($modules)): ?>
                <div style="grid-column:1/3">
                    <label class="form-label">Softwares e Módulos Contratados</label>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px;max-height:150px;overflow-y:auto;border:1px solid #DDD;border-radius:4px;padding:8px">
                        <?php foreach ($modules as $mod): ?>
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer">
                            <input type="checkbox" class="mcModule" value="<?= $mod->id ?>"> <?= e($mod->name) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-1" style="justify-content:flex-end;margin-top:16px">
                <button type="button" class="btn btn-outline" onclick="closeClientModal()">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="saveClient()">Salvar Cliente</button>
            </div>
        </div>
    </div>
</div>

<style>
.form-row-inline{display:flex;align-items:center;margin-bottom:16px}
.form-label-inline{width:180px;text-align:right;padding-right:16px;font-size:14px;color:#555;flex-shrink:0}
.form-field-inline{flex:1;max-width:600px}
.autocomplete-results{position:absolute;left:0;right:0;top:100%;max-height:200px;overflow-y:auto;border:1px solid #DDD;border-radius:0 0 4px 4px;background:#fff;z-index:1000;box-shadow:0 4px 12px rgba(0,0,0,0.15);margin:1px 0 0 0}
.autocomplete-results .ac-item{padding:10px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f0f0f0}
.autocomplete-results .ac-item:hover{background:#F0F7FF}
.client-search-wrapper{position:relative}
.client-input-row{display:flex;gap:8px;align-items:center}
.client-input-row input[type="text"]{flex:1}
body.dark-mode #clientModal > div > div{background:#1E293B;color:#E2E8F0}
body.dark-mode #clientModal > div > div:first-child{border-color:#334155}
body.dark-mode #clientModal > div{background:#1E293B}
</style>
<script>
function execCmd(c){document.execCommand(c,false,null)}
function insertLink(){var u=prompt('URL:');if(u)document.execCommand('createLink',false,u)}
function insertImg(i){if(i.files&&i.files[0]){var r=new FileReader();r.onload=function(e){document.execCommand('insertImage',false,e.target.result)};r.readAsDataURL(i.files[0])}}

var clients=<?=json_encode(array_map(fn($c)=>['id'=>$c->id,'name'=>$c->name,'email'=>$c->email??''],$clients))?>;
var si=document.getElementById('clientSearch'),rd=document.getElementById('clientResults');
si.addEventListener('input',function(){var q=this.value.toLowerCase();if(q.length<2){rd.style.display='none';return}var m=clients.filter(function(c){return c.name.toLowerCase().indexOf(q)>-1||c.email.toLowerCase().indexOf(q)>-1}).slice(0,10);if(!m.length){rd.style.display='none';return}rd.innerHTML=m.map(function(c){return'<div class="ac-item" onclick="selCl('+c.id+',\''+c.name.replace(/'/g,"\\'")+'\')">'+c.name+(c.email?' ('+c.email+')':'')+'</div>'}).join('');rd.style.display='block'});
function selCl(id,n){document.getElementById('clientId').value=id;si.value=n;rd.style.display='none'}
document.addEventListener('click',function(e){if(!e.target.closest('.client-search-wrapper'))rd.style.display='none'});

// Client Modal
function openClientModal(){document.getElementById('clientModal').style.display='flex'}
function closeClientModal(){document.getElementById('clientModal').style.display='none'}
function saveClient(){
    var name=document.getElementById('mcName').value.trim();
    if(!name){alert('Nome é obrigatório');return}
    var fd=new FormData();
    fd.append('name',name);
    fd.append('email',document.getElementById('mcEmail').value);
    fd.append('password',document.getElementById('mcPassword').value);
    fd.append('phone',document.getElementById('mcPhone').value);
    fd.append('organization_id',document.getElementById('mcOrg').value);
    fd.append('identificador_interno',document.getElementById('mcIdentificador').value);
    fd.append('fantasy_name',document.getElementById('mcFantasy').value);
    fd.append('cnpj',document.getElementById('mcCnpj').value);
    fd.append('address',document.getElementById('mcAddress').value);
    fd.append('inscricao_estadual',document.getElementById('mcIE').value);
    fd.append('nome_contato',document.getElementById('mcContato').value);
    fd.append('vendedor',document.getElementById('mcVendedor').value);
    fd.append('filial',document.getElementById('mcFilial').value);
    fd.append('fone2',document.getElementById('mcFone2').value);
    fd.append('fone3',document.getElementById('mcFone3').value);
    fd.append('fone4',document.getElementById('mcFone4').value);
    fd.append('nome_gerente',document.getElementById('mcGerente').value);
    fd.append('observacoes',document.getElementById('mcObs').value);
    // Modules
    document.querySelectorAll('.mcModule:checked').forEach(function(cb){fd.append('modules[]',cb.value)});
    fd.append('_csrf','<?= csrf_token() ?>');
    fetch('/api/clients/create',{method:'POST',body:fd})
        .then(r=>r.json())
        .then(data=>{
            if(data.success){
                clients.push({id:data.id,name:data.name,email:data.email||''});
                document.getElementById('clientId').value=data.id;
                si.value=data.name;
                closeClientModal();
            } else {
                alert(data.error||'Erro ao criar cliente');
            }
        })
        .catch(()=>alert('Erro ao criar cliente'));
}
</script>
