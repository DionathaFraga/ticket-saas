<?php
$pageTitle = 'Detalhes do Chamado: #' . e($ticket->ticket_number) . ' - ' . e($ticket->subject);
$activeMenu = 'tickets';
$isClosed = in_array($ticket->status, ['closed', 'resolved']);
$isCancelled = $ticket->status === 'cancelled';
$isOpen = !$isClosed && !$isCancelled;
?>

<!-- Top bar with actions -->
<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0;font-size:18px">
        Detalhes do Chamado: #<?= e($ticket->ticket_number) ?> - <?= e($ticket->subject) ?>
    </h1>
    <div class="d-flex gap-1">
        <!-- Mais dropdown -->
        <div class="dropdown">
            <button class="btn btn-outline" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                Mais <i class="fas fa-chevron-down" style="font-size:9px"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="/tickets/<?= $ticket->id ?>/delete" class="dropdown-item" onclick="return confirm('Tem certeza que deseja excluir este chamado?')"><i class="fas fa-trash"></i> Excluir</a>
                <?php if ($isOpen): ?>
                <form method="POST" action="/tickets/<?= $ticket->id ?>/status" style="margin:0">
                    <?= csrf_field() ?><input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="dropdown-item" style="width:100%;text-align:left;border:none;background:none;cursor:pointer" onclick="return confirm('Cancelar este chamado?')"><i class="fas fa-times"></i> Cancelar</button>
                </form>
                <?php endif; ?>
                <a href="/tickets/<?= $ticket->id ?>/print" class="dropdown-item" target="_blank"><i class="fas fa-print"></i> Imprimir</a>
                <?php if ($isOpen): ?>
                <div style="border-top:1px solid #E8E8E8;margin:4px 0"></div>
                <a href="#" class="dropdown-item" onclick="event.preventDefault();document.getElementById('replyForm').style.display='block';document.querySelector('#replySection button').style.display='none';document.querySelector('[name=is_internal]').checked=true"><i class="fas fa-comment"></i> Comentario Interno...</a>
                <a href="#" class="dropdown-item" onclick="event.preventDefault();document.getElementById('statusModal').style.display='flex'"><i class="fas fa-exchange-alt"></i> Alterar Status...</a>
                <div style="border-top:1px solid #E8E8E8;margin:4px 0"></div>
                <a href="#" class="dropdown-item" onclick="event.preventDefault();document.getElementById('transferModal').style.display='flex'"><i class="fas fa-arrow-up"></i> Escalonar Chamado</a>
                <a href="#" class="dropdown-item" onclick="event.preventDefault();document.getElementById('transferModal').style.display='flex'"><i class="fas fa-exchange-alt"></i> Transferir</a>
                <?php endif; ?>
                <a href="/tickets/<?= $ticket->id ?>/edit" class="dropdown-item"><i class="fas fa-edit"></i> Editar</a>
                <a href="/tickets/<?= $ticket->id ?>/changelog" class="dropdown-item"><i class="fas fa-list-alt"></i> Log de Alteracoes</a>
            </div>
        </div>

        <?php if ($isClosed || $isCancelled): ?>
        <form method="POST" action="/tickets/<?= $ticket->id ?>/status" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="open">
            <button type="submit" class="btn" style="background:#2DD4BF;color:#fff">Reabrir Chamado</button>
        </form>
        <?php else: ?>
        <form method="POST" action="/tickets/<?= $ticket->id ?>/status" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="closed">
            <button type="submit" class="btn" style="background:#2DD4BF;color:#fff">Finalizar</button>
        </form>
        <?php endif; ?>
        <form method="POST" action="/tickets/<?= $ticket->id ?>/status" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="status" value="cancelled">
            <button type="submit" class="btn btn-outline" onclick="return confirm('Cancelar este chamado?')">Cancelar</button>
        </form>
    </div>
</div>

<div class="ticket-detail-grid">
    <!-- Left: Conversation -->
    <div class="ticket-conversation">
        <?php
        // Collect all messages: first message + replies, ordered newest first
        $allMessages = [];
        // Add original ticket as first message
        $allMessages[] = (object)[
            'user_name' => $ticket->created_by_name ?? null,
            'client_name' => $ticket->client_name ?? 'Cliente',
            'avatar_url' => $ticket->created_by_avatar ?? null,
            'message' => $ticket->description ?? '',
            'created_at' => $ticket->created_at,
            'is_agent' => !empty($ticket->created_by_name),
            'is_internal' => false,
            'is_system' => false,
            'badge' => null,
        ];
        // Add replies
        foreach ($replies as $r) {
            // Normalize avatar field name
            if (!isset($r->avatar_url) && isset($r->user_avatar)) {
                $r->avatar_url = $r->user_avatar;
            }
            $allMessages[] = $r;
        }
        // Reverse to show newest on top (like TomTicket)
        $allMessages = array_reverse($allMessages);
        ?>

        <?php foreach ($allMessages as $msg): ?>
        <div class="conversation-message <?= !empty($msg->is_internal) ? 'internal' : '' ?>">
            <div class="msg-avatar">
                <?php if (!empty($msg->avatar_url)): ?>
                <img src="<?= e($msg->avatar_url) ?>" alt="">
                <?php else: ?>
                <div class="msg-avatar-placeholder"><i class="fas fa-user"></i></div>
                <?php endif; ?>
            </div>
            <div class="msg-content">
                <div class="msg-header">
                    <span class="msg-author">
                        <strong><?= e($msg->user_name ?? $msg->client_name ?? 'Sistema') ?></strong>
                        <?php if (!empty($msg->user_name)): ?>
                        <span class="msg-role">Atendente</span>
                        <?php endif; ?>
                    </span>
                    <span class="msg-date"><?= date('d/m/Y H:i', strtotime($msg->created_at)) ?></span>
                </div>
                <?php if (!empty($msg->badge)): ?>
                <span class="badge" style="background:#DC3545;color:#fff;font-size:10px;margin-bottom:6px;display:inline-block"><?= e($msg->badge) ?></span>
                <?php endif; ?>
                <?php if (!empty($msg->is_internal)): ?>
                <span class="badge bg-warning" style="font-size:10px;margin-bottom:6px;display:inline-block">NOTA INTERNA</span>
                <?php endif; ?>
                <div class="msg-body"><?= $msg->message ?></div>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Reply button at bottom -->
        <div class="mt-2" id="replySection">
            <button class="btn btn-outline" onclick="document.getElementById('replyForm').style.display='block';this.style.display='none'">
                <i class="fas fa-reply"></i> Responder
            </button>
        </div>

        <!-- Reply Form (hidden by default) -->
        <div id="replyForm" class="card mt-2" style="display:none">
            <div class="card-body">
                <form method="POST" action="/tickets/<?= $ticket->id ?>/reply" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="rich-editor mb-1">
                        <div id="replyContent" contenteditable="true" class="editor-content" style="min-height:120px"></div>
                        <div class="editor-toolbar">
                            <button type="button" onclick="document.execCommand('bold',false,null)"><i class="fas fa-bold"></i></button>
                            <button type="button" onclick="document.execCommand('italic',false,null)"><i class="fas fa-italic"></i></button>
                            <button type="button" onclick="document.execCommand('underline',false,null)"><i class="fas fa-underline"></i></button>
                            <span class="toolbar-divider"></span>
                            <button type="button" onclick="document.execCommand('insertUnorderedList',false,null)"><i class="fas fa-list-ul"></i></button>
                            <button type="button" onclick="var u=prompt('URL:');if(u)document.execCommand('createLink',false,u)"><i class="fas fa-link"></i></button>
                        </div>
                        <input type="hidden" name="message" id="replyHidden">
                    </div>
                    <div class="d-flex justify-between align-center">
                        <div class="d-flex gap-1 align-center">
                            <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer">
                                <input type="checkbox" name="is_internal" value="1"> Nota interna
                            </label>
                            <label class="btn btn-outline btn-sm" style="cursor:pointer;margin:0"><i class="fas fa-paperclip"></i><input type="file" name="attachment" style="display:none"></label>
                        </div>
                        <button type="submit" class="btn btn-primary" onclick="document.getElementById('replyHidden').value=document.getElementById('replyContent').innerHTML">
                            <i class="fas fa-paper-plane"></i> Enviar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom action buttons -->
        <div class="d-flex justify-end gap-1 mt-2">
            <?php if ($isClosed || $isCancelled): ?>
            <form method="POST" action="/tickets/<?= $ticket->id ?>/status" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="status" value="open">
                <button class="btn" style="background:#2DD4BF;color:#fff">Reabrir Chamado</button>
            </form>
            <?php else: ?>
            <form method="POST" action="/tickets/<?= $ticket->id ?>/status" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="status" value="closed">
                <button class="btn" style="background:#2DD4BF;color:#fff">Finalizar</button>
            </form>
            <?php endif; ?>
            <form method="POST" action="/tickets/<?= $ticket->id ?>/status" style="display:inline">
                <?= csrf_field() ?><input type="hidden" name="status" value="cancelled">
                <button type="submit" class="btn btn-outline" onclick="return confirm('Cancelar este chamado?')">Cancelar</button>
            </form>
        </div>
    </div>

    <!-- Right Sidebar -->
    <div class="ticket-info-sidebar">
        <!-- Cliente card -->
        <div class="info-card mb-2">
            <div class="info-card-header">Cliente</div>
            <div class="info-card-body">
                <?php $cl = $clientFull ?? null; ?>
                <div class="info-row"><span class="info-label">Cliente:</span><span class="info-value"><?= e($cl->name ?? $ticket->client_name ?? 'N/A') ?></span></div>
                <?php if (!empty($cl->org_name ?? $ticket->org_name)): ?>
                <div class="info-row"><span class="info-label">Organização:</span><span class="info-value"><?= e($cl->org_name ?? $ticket->org_name) ?></span></div>
                <?php endif; ?>
                <?php if (!empty($cl->email ?? $ticket->client_email)): ?>
                <div class="info-row"><span class="info-label">Email:</span><span class="info-value"><?= e($cl->email ?? $ticket->client_email) ?></span></div>
                <?php endif; ?>
                <?php if (!empty($cl->phone ?? $ticket->client_phone)): ?>
                <div class="info-row"><span class="info-label">Telefone:</span><span class="info-value"><?= e($cl->phone ?? $ticket->client_phone) ?></span></div>
                <?php endif; ?>

                <div id="clientDetailsExtra" style="display:none">
                    <?php if ($cl): ?>
                    <div class="info-row"><span class="info-label">01. Nome Fantasia:</span><span class="info-value"><?= e($cl->fantasy_name ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">02. Endereço:</span><span class="info-value"><?= e($cl->address ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">03. CNPJ:</span><span class="info-value"><?= e($cl->cnpj ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">05. Inscrição Estadual:</span><span class="info-value"><?= e($cl->inscricao_estadual ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">06. Nome Contato:</span><span class="info-value"><?= e($cl->nome_contato ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">07. Vendedor:</span><span class="info-value"><?= e($cl->vendedor ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">08. Filial:</span><span class="info-value"><?= e($cl->filial ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">09. Fone 2:</span><span class="info-value"><?= e($cl->fone2 ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">10. Fone 3:</span><span class="info-value"><?= e($cl->fone3 ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">11. Fone 4:</span><span class="info-value"><?= e($cl->fone4 ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">12. Softwares e Módulos Contratados:</span><span class="info-value"><?= !empty($clientModules) ? e(implode(', ', array_map(fn($m) => $m->name, $clientModules))) : '-' ?></span></div>
                    <div class="info-row"><span class="info-label">13. Observações:</span><span class="info-value"><?= e($cl->observacoes ?? '-') ?></span></div>
                    <div class="info-row"><span class="info-label">14. Nome Gerente (Responsável por liberações no sistema):</span><span class="info-value"><?= e($cl->nome_gerente ?? '-') ?></span></div>
                    <?php endif; ?>
                </div>
                <div style="text-align:center;padding-top:8px">
                    <button type="button" class="btn btn-outline btn-sm" onclick="var e=document.getElementById('clientDetailsExtra'),b=this;if(e.style.display==='none'){e.style.display='block';b.textContent='Esconder Detalhes'}else{e.style.display='none';b.textContent='Mostrar Detalhes'}">Mostrar Detalhes</button>
                </div>
            </div>
        </div>

        <!-- Informações do Chamado -->
        <div class="info-card mb-2">
            <div class="info-card-header">Informações do Chamado</div>
            <div class="info-card-body">
                <div class="info-row"><span class="info-label">Responsável:</span><span class="info-value"><?= e($ticket->agent_name ?? 'Sem atendente vinculado') ?></span></div>
                <div class="info-row"><span class="info-label">Departamento:</span><span class="info-value"><?= e($ticket->department_name ?? 'N/A') ?></span></div>
                <div class="info-row"><span class="info-label">Categoria:</span><span class="info-value"><?= e($ticket->category_name ?? '') ?></span></div>
                <div class="info-row"><span class="info-label">Criado em:</span><span class="info-value"><?= date('d/m/Y H:i', strtotime($ticket->created_at)) ?></span></div>
                <div class="info-row"><span class="info-label">Prioridade:</span><span class="info-value"><?= e(ucfirst($ticket->priority ?? 'Normal')) ?></span></div>
                <div id="ticketDetailsExtra" style="display:none">
                    <?php if (!empty($ticket->deadline)): ?>
                    <div class="info-row"><span class="info-label">Deadline:</span><span class="info-value <?= strtotime($ticket->deadline) < time() ? 'text-danger' : '' ?>"><?= date('d/m/Y H:i', strtotime($ticket->deadline)) ?></span></div>
                    <?php endif; ?>
                    <?php if (!empty($ticket->scheduled_at)): ?>
                    <div class="info-row"><span class="info-label">Inicialização:</span><span class="info-value"><?= date('d/m/Y H:i', strtotime($ticket->scheduled_at)) ?></span></div>
                    <?php endif; ?>
                    <div class="info-row"><span class="info-label">Origem:</span><span class="info-value">Painel do Atendente</span></div>
                    <div class="info-row"><span class="info-label">Criado por:</span><span class="info-value"><?= e($ticket->created_by_name ?? 'Sistema') ?> (Atendente)</span></div>
                </div>
                <div style="text-align:center;padding-top:8px">
                    <button type="button" class="btn btn-outline btn-sm" onclick="var e=document.getElementById('ticketDetailsExtra'),b=this;if(e.style.display==='none'){e.style.display='block';b.textContent='Esconder Detalhes'}else{e.style.display='none';b.textContent='Mostrar Detalhes'}">Mostrar Detalhes</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.ticket-detail-grid{display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start}
@media(max-width:900px){.ticket-detail-grid{grid-template-columns:1fr}}

/* Conversation messages */
.conversation-message{display:flex;gap:12px;padding:16px;border:1px solid #E8E8E8;border-radius:var(--radius,8px);margin-bottom:12px;background:#fff}
.conversation-message.internal{background:#FFFBEB;border-color:#FDE68A}
.msg-avatar{flex-shrink:0}
.msg-avatar img{width:44px;height:44px;border-radius:50%;object-fit:cover}
.msg-avatar-placeholder{width:44px;height:44px;border-radius:50%;background:#E5E7EB;display:flex;align-items:center;justify-content:center;color:#9CA3AF;font-size:18px}
.msg-content{flex:1;min-width:0}
.msg-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px}
.msg-author strong{font-size:14px;color:#333}
.msg-role{font-size:12px;color:#999;margin-left:6px}
.msg-date{font-size:12px;color:#999}
.msg-body{font-size:14px;line-height:1.7;color:#444;word-wrap:break-word}
.msg-body img{max-width:100%;height:auto}
.msg-body table{border-collapse:collapse;margin:8px 0}
.msg-body table td,.msg-body table th{border:1px solid #DDD;padding:4px 8px;font-size:13px}

/* Info cards in sidebar */
.info-card{border:1px solid #E8E8E8;border-radius:var(--radius,8px);overflow:hidden;background:#fff}
.info-card-header{padding:12px 16px;font-size:14px;font-weight:600;color:#333;border-bottom:1px solid #E8E8E8;background:#FAFAFA}
.info-card-body{padding:16px}
.info-row{display:flex;margin-bottom:10px;font-size:13px}
.info-label{width:110px;text-align:right;padding-right:12px;color:#777;flex-shrink:0}
.info-value{color:#333;flex:1}
.justify-end{justify-content:flex-end}

/* Rich editor used in reply */
.rich-editor{border:1px solid #DDD;border-radius:var(--radius,8px);overflow:hidden}
.editor-content{padding:12px;font-size:14px;outline:none;min-height:100px}
.editor-toolbar{display:flex;align-items:center;gap:2px;padding:8px;border-top:1px solid #E8E8E8;background:#FAFAFA;flex-wrap:wrap}
.editor-toolbar button{width:32px;height:32px;border:none;background:none;cursor:pointer;border-radius:4px;display:inline-flex;align-items:center;justify-content:center;color:#555;font-size:13px}
.editor-toolbar button:hover{background:#E8E8E8}
.toolbar-divider{width:1px;height:20px;background:#DDD;margin:0 4px}

/* Dark mode */
body.dark-mode .conversation-message{background:#1E293B;border-color:#334155;color:#E2E8F0}
body.dark-mode .conversation-message.internal{background:#1a2744;border-color:#334155}
body.dark-mode .msg-author strong{color:#F1F5F9}
body.dark-mode .msg-body{color:#CBD5E1}
body.dark-mode .msg-avatar-placeholder{background:#334155;color:#64748B}
body.dark-mode .info-card{background:#1E293B;border-color:#334155}
body.dark-mode .info-card-header{background:#0F172A;border-color:#334155;color:#F1F5F9}
body.dark-mode .info-card-body{color:#E2E8F0}
body.dark-mode .info-label{color:#94A3B8}
body.dark-mode .info-value{color:#E2E8F0}
body.dark-mode .rich-editor{border-color:#334155}
body.dark-mode .editor-toolbar{background:#0F172A;border-color:#334155}
body.dark-mode .editor-toolbar button{color:#94A3B8}
body.dark-mode .editor-content{background:#1E293B;color:#E2E8F0}
</style>

<!-- Modal Alterar Status -->
<div id="statusModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;z-index:9999;background:rgba(0,0,0,0.5);align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:8px;width:420px;max-width:90vw;box-shadow:0 8px 32px rgba(0,0,0,0.2)">
        <div style="padding:16px 20px;border-bottom:1px solid #E8E8E8;display:flex;justify-content:space-between;align-items:center">
            <h3 style="margin:0;font-size:16px">Alterar Status</h3>
            <button type="button" onclick="document.getElementById('statusModal').style.display='none'" style="border:none;background:none;font-size:20px;cursor:pointer;color:#999">&times;</button>
        </div>
        <form method="POST" action="/tickets/<?= $ticket->id ?>/status">
            <?= csrf_field() ?>
            <div style="padding:20px">
                <label class="form-label" style="font-size:13px;font-weight:600;margin-bottom:6px;display:block">Status:</label>
                <!-- Custom searchable select -->
                <div class="cs-wrap" id="csWrap">
                    <div class="cs-trigger" onclick="toggleCsDropdown()">
                        <span id="csLabel" style="color:#999">Escolher Status...</span>
                        <i class="fas fa-chevron-down" style="font-size:10px;color:#999"></i>
                    </div>
                    <input type="hidden" name="status" id="csValue" required>
                    <div class="cs-dropdown" id="csDropdown">
                        <div style="padding:8px;border-bottom:1px solid #eee">
                            <div style="position:relative">
                                <input type="text" class="form-control" placeholder="" id="csSearch" oninput="filterCsOptions(this.value)" style="padding-right:30px;font-size:13px">
                                <i class="fas fa-search" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#ccc;font-size:12px"></i>
                            </div>
                        </div>
                        <div class="cs-list" id="csList">
                            <?php foreach ($customStatuses ?? [] as $cs): ?>
                            <div class="cs-option" data-value="custom_<?= $cs->id ?>" data-name="<?= strtolower(e($cs->name)) ?>" onclick="selectCsOption(this)">
                                <?= e($cs->name) ?>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($customStatuses)): ?>
                            <div style="padding:12px;color:#999;font-size:13px;text-align:center">Nenhum status personalizado cadastrado.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-1" style="justify-content:flex-end;margin-top:20px">
                    <button type="submit" class="btn" style="background:#4CAF50;color:#fff;border:none;border-radius:6px;padding:8px 20px;font-size:14px">Alterar</button>
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('statusModal').style.display='none'" style="padding:8px 20px;font-size:14px">Fechar</button>
                </div>
            </div>
        </form>
    </div>
</div>
<style>
.cs-wrap{position:relative}
.cs-trigger{border:1px solid #ddd;border-radius:6px;padding:8px 12px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;background:#fff;font-size:13px}
.cs-trigger:hover{border-color:#bbb}
.cs-dropdown{display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #ddd;border-radius:6px;box-shadow:0 4px 16px rgba(0,0,0,.15);z-index:10;margin-top:4px;max-height:280px;overflow:hidden}
.cs-dropdown.open{display:block}
.cs-list{max-height:220px;overflow-y:auto}
.cs-option{padding:8px 14px;cursor:pointer;font-size:13px;color:#333;border-bottom:1px solid #f5f5f5}
.cs-option:hover{background:#f0f7ff}
.cs-option.selected{background:#e8f4e8;font-weight:600}
</style>
<script>
function toggleCsDropdown(){document.getElementById('csDropdown').classList.toggle('open');var s=document.getElementById('csSearch');if(s)setTimeout(function(){s.focus()},50)}
function filterCsOptions(q){q=q.toLowerCase();document.querySelectorAll('.cs-option').forEach(function(o){o.style.display=o.getAttribute('data-name').includes(q)?'':'none'})}
function selectCsOption(el){
    document.getElementById('csValue').value=el.getAttribute('data-value');
    document.getElementById('csLabel').textContent=el.textContent.trim();
    document.getElementById('csLabel').style.color='#333';
    document.querySelectorAll('.cs-option').forEach(function(o){o.classList.remove('selected')});
    el.classList.add('selected');
    document.getElementById('csDropdown').classList.remove('open');
}
document.addEventListener('click',function(e){if(!e.target.closest('#csWrap'))document.getElementById('csDropdown').classList.remove('open')});
</script>

<!-- Modal Transferir / Escalonar -->
<div id="transferModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;z-index:9999;background:rgba(0,0,0,0.5);align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:8px;width:400px;max-width:90vw;box-shadow:0 8px 32px rgba(0,0,0,0.2)">
        <div style="padding:16px 20px;border-bottom:1px solid #E8E8E8;display:flex;justify-content:space-between;align-items:center">
            <h3 style="margin:0;font-size:16px">Transferir Chamado</h3>
            <button type="button" onclick="document.getElementById('transferModal').style.display='none'" style="border:none;background:none;font-size:20px;cursor:pointer;color:#999">&times;</button>
        </div>
        <form method="POST" action="/tickets/<?= $ticket->id ?>/transfer">
            <?= csrf_field() ?>
            <div style="padding:20px">
                <div style="margin-bottom:12px">
                    <label class="form-label">Atendente:</label>
                    <select name="assigned_to" class="form-control">
                        <option value="">Nenhum</option>
                        <?php foreach ($agents as $a): ?>
                        <option value="<?= $a->id ?>" <?= ($ticket->assigned_to ?? '') == $a->id ? 'selected' : '' ?>><?= e($a->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom:12px">
                    <label class="form-label">Departamento:</label>
                    <select name="department_id" class="form-control">
                        <?php foreach ($departments as $d): ?>
                        <option value="<?= $d->id ?>" <?= ($ticket->department_id ?? '') == $d->id ? 'selected' : '' ?>><?= e($d->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="d-flex gap-1" style="justify-content:flex-end">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('transferModal').style.display='none'">Fechar</button>
                    <button type="submit" class="btn btn-primary">Transferir</button>
                </div>
            </div>
        </form>
    </div>
</div>