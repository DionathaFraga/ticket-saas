<?php $pageTitle = 'Editar Chamado: #' . e($ticket->ticket_number) . ' - ' . e($ticket->subject); $activeMenu = 'tickets'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0;font-size:18px">Editar Chamado: #<?= e($ticket->ticket_number) ?> - <?= e($ticket->subject) ?></h1>
    <a href="/tickets/<?= $ticket->id ?>" class="btn btn-outline">Cancelar</a>
</div>

<form method="POST" action="/tickets/<?= $ticket->id ?>/edit" id="editForm">
    <?= csrf_field() ?>
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row-inline">
                <label class="form-label-inline">Assunto:</label>
                <div class="form-field-inline">
                    <input type="text" name="subject" class="form-control" value="<?= e($ticket->subject) ?>" required>
                </div>
            </div>
            <div class="form-row-inline">
                <label class="form-label-inline">Cliente:</label>
                <div class="form-field-inline">
                    <div class="client-search-wrapper">
                        <div class="client-input-row">
                            <input type="text" id="clientSearch" class="form-control" placeholder="Cliente..." autocomplete="off" value="<?= e($clientInfo->name ?? '') ?>">
                            <input type="hidden" name="client_id" id="clientId" value="<?= e($ticket->client_id ?? '') ?>">
                            <button type="button" class="btn btn-outline btn-sm" onclick="openClientModal()">Criar Cliente...</button>
                        </div>
                        <div id="clientResults" class="autocomplete-results" style="display:none"></div>
                    </div>
                </div>
            </div>
            <div class="form-row-inline" style="align-items:flex-start">
                <label class="form-label-inline" style="padding-top:10px">Mensagem:</label>
                <div class="form-field-inline">
                    <div class="rich-editor">
                        <div class="editor-content" id="editDescription" contenteditable="true" style="min-height:150px"><?= $ticket->description ?></div>
                        <div class="editor-toolbar">
                            <button type="button" onclick="document.execCommand('bold')"><b>B</b></button>
                            <button type="button" onclick="document.execCommand('italic')"><i>i</i></button>
                            <button type="button" onclick="document.execCommand('underline')"><u>U</u></button>
                            <button type="button" onclick="document.execCommand('strikeThrough')"><s>S</s></button>
                            <span style="border-left:1px solid #DDD;margin:0 4px"></span>
                            <button type="button" onclick="document.execCommand('justifyLeft')"><i class="fas fa-align-left"></i></button>
                            <button type="button" onclick="document.execCommand('insertUnorderedList')"><i class="fas fa-list-ul"></i></button>
                            <button type="button" onclick="document.execCommand('insertOrderedList')"><i class="fas fa-list-ol"></i></button>
                            <span style="border-left:1px solid #DDD;margin:0 4px"></span>
                            <button type="button" onclick="var u=prompt('URL:');if(u)document.execCommand('createLink',false,u)"><i class="fas fa-link"></i></button>
                            <button type="button" onclick="var u=prompt('URL da imagem:');if(u)document.execCommand('insertImage',false,u)"><i class="fas fa-image"></i></button>
                        </div>
                    </div>
                    <textarea name="description" id="descriptionHidden" style="display:none"><?= e($ticket->description) ?></textarea>
                </div>
            </div>
            <div class="form-row-inline">
                <label class="form-label-inline">Departamento:</label>
                <div class="form-field-inline">
                    <select name="department_id" class="form-control" required>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= $d->id ?>" <?= $ticket->department_id == $d->id ? 'selected' : '' ?>><?= e($d->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row-inline">
                <label class="form-label-inline">Categoria:</label>
                <div class="form-field-inline">
                    <select name="category_id" class="form-control">
                        <option value="">Nenhuma</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat->id ?>" <?= $ticket->category_id == $cat->id ? 'selected' : '' ?>><?= e($cat->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row-inline">
                <label class="form-label-inline">Prioridade:</label>
                <div class="form-field-inline">
                    <select name="priority" class="form-control">
                        <?php foreach (['baixa'=>'Baixa','normal'=>'Normal','alta'=>'Alta','urgente'=>'Urgente'] as $k=>$v): ?>
                        <option value="<?= $k ?>" <?= $ticket->priority === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row-inline">
                <label class="form-label-inline">Data/Hora:</label>
                <div class="form-field-inline">
                    <span style="font-size:14px;color:#555"><?= date('d/m/Y H:i', strtotime($ticket->created_at)) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Client info display -->
    <?php if ($clientInfo ?? null): ?>
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row-inline">
                <label class="form-label-inline">Cliente:</label>
                <div class="form-field-inline">
                    <span style="font-size:14px"><?= e($clientInfo->name) ?><?= !empty($clientInfo->cnpj) ? ' - ' . e($clientInfo->cnpj) : '' ?></span>
                </div>
            </div>
            <?php if (!empty($clientInfo->email)): ?>
            <div class="form-row-inline">
                <label class="form-label-inline">Email:</label>
                <div class="form-field-inline"><span style="font-size:14px"><?= e($clientInfo->email) ?></span></div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Dates & Agent -->
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row-inline">
                <label class="form-label-inline">Deadline:</label>
                <div class="form-field-inline">
                    <input type="datetime-local" name="deadline" class="form-control" value="<?= $ticket->deadline ? date('Y-m-d\TH:i', strtotime($ticket->deadline)) : '' ?>" style="max-width:300px">
                </div>
            </div>
            <div class="form-row-inline">
                <label class="form-label-inline">Agendamento:</label>
                <div class="form-field-inline">
                    <input type="datetime-local" name="scheduled_at" class="form-control" value="<?= $ticket->scheduled_at ? date('Y-m-d\TH:i', strtotime($ticket->scheduled_at)) : '' ?>" style="max-width:300px">
                </div>
            </div>
            <div class="form-row-inline">
                <label class="form-label-inline">Atendente:</label>
                <div class="form-field-inline">
                    <select name="assigned_to" class="form-control">
                        <option value="">Sem atendente</option>
                        <?php foreach ($agents as $a): ?>
                        <option value="<?= $a->id ?>" <?= $ticket->assigned_to == $a->id ? 'selected' : '' ?>><?= e($a->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-between">
        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Salvar Modificações</button>
        <a href="/tickets/<?= $ticket->id ?>" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<!-- FULL CLIENT MODAL (same as create ticket page) -->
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
.form-field-inline{flex:1;max-width:700px}
.client-search-wrapper{position:relative}
.client-input-row{display:flex;gap:8px;align-items:center}
.client-input-row input[type="text"]{flex:1}
.autocomplete-results{position:absolute;left:0;right:0;top:100%;max-height:200px;overflow-y:auto;border:1px solid #DDD;border-radius:0 0 4px 4px;background:#fff;z-index:1000;box-shadow:0 4px 12px rgba(0,0,0,0.15);margin-top:1px}
.autocomplete-results .ac-item{padding:10px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f0f0f0}
.autocomplete-results .ac-item:hover{background:#F0F7FF}
</style>

<script>
var clients = <?= json_encode(array_map(fn($c) => ['id'=>$c->id,'name'=>$c->name,'email'=>$c->email??''], $clients)) ?>;
var si = document.getElementById('clientSearch');
var cr = document.getElementById('clientResults');

si.addEventListener('input', function(){
    var v = this.value.toLowerCase();
    if(v.length < 1){cr.style.display='none';return}
    var html = '';
    clients.forEach(function(c){
        if(c.name.toLowerCase().includes(v) || (c.email && c.email.toLowerCase().includes(v))){
            html += '<div class="ac-item" data-id="'+c.id+'" data-name="'+c.name+'">'+c.name+(c.email?' ('+c.email+')':'')+'</div>';
        }
    });
    cr.innerHTML = html || '<div style="padding:10px 12px;color:#999;font-size:13px">Nenhum resultado</div>';
    cr.style.display = 'block';
});
cr.addEventListener('click', function(e){
    var item = e.target.closest('.ac-item');
    if(item){ document.getElementById('clientId').value = item.dataset.id; si.value = item.dataset.name; cr.style.display = 'none'; }
});
document.addEventListener('click', function(e){ if(!e.target.closest('.client-search-wrapper')) cr.style.display='none'; });

function openClientModal(){document.getElementById('clientModal').style.display='flex'}
function closeClientModal(){document.getElementById('clientModal').style.display='none'}
function saveClient(){
    var name=document.getElementById('mcName').value.trim();
    if(!name){alert('Nome e obrigatorio');return}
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
    fd.append('_csrf','<?= csrf_token() ?>');
    fetch('/api/clients/create',{method:'POST',body:fd}).then(r=>r.json()).then(data=>{
        if(data.success){clients.push({id:data.id,name:data.name,email:data.email||''});document.getElementById('clientId').value=data.id;si.value=data.name;closeClientModal()}
        else{alert(data.error||'Erro')}
    }).catch(()=>alert('Erro ao criar cliente'));
}

document.getElementById('editForm').addEventListener('submit', function(){
    document.getElementById('descriptionHidden').value = document.getElementById('editDescription').innerHTML;
});
</script>
