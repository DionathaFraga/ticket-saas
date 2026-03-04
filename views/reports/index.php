<?php $pageTitle = 'Relatórios'; $activeMenu = 'reports'; ?>

<h1 class="page-title">Gerar Relatórios</h1>
<p class="text-muted mb-2">Escolha abaixo o relatório em XLS que você deseja gerar:</p>

<div class="grid-3">
    <!-- Atendimento Online -->
    <div class="card">
        <div class="card-header" style="color:var(--primary);">Atendimento Online</div>
        <div class="card-body">
            <div class="mb-1"><a href="/reports/charts?type=response_times" class="text-primary" style="text-decoration:none;font-weight:600;">Tempos de Atendimento</a><br><small class="text-muted">Calcula o tempo médio de conversa do atendente com o cliente.</small></div>
            <div class="mb-1"><a href="/reports/charts?type=daily" class="text-primary" style="text-decoration:none;font-weight:600;">Atendimentos por período</a><br><small class="text-muted">Exibe a quantidade de atendimentos por dia.</small></div>
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">Atendimentos por dia da Semana</a><br><small class="text-muted">Exibe os dias da semana com a quantidade de atendimentos.</small></div>
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">Horários de Atendimento</a><br><small class="text-muted">Exibe uma lista com os horários em que os chats são requisitados.</small></div>
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">Satisfação do Cliente</a><br><small class="text-muted">Mostra a satisfação dos clientes por departamento ou atendente.</small></div>
        </div>
    </div>

    <!-- Chamados -->
    <div class="card">
        <div class="card-header" style="color:var(--primary);">Chamados</div>
        <div class="card-body">
            <div class="mb-1"><a href="/reports/charts?type=tickets_timeline" class="text-primary" style="text-decoration:none;font-weight:600;">Criados em Período</a><br><small class="text-muted">Exibe detalhes dos chamados criados no período informado.</small></div>
            <div class="mb-1"><a href="/reports/charts?type=tickets_by_status" class="text-primary" style="text-decoration:none;font-weight:600;">Situações</a><br><small class="text-muted">Gera uma lista com as situações dos chamados criados num período.</small></div>
            <div class="mb-1"><a href="/reports/charts?type=tickets_by_agent" class="text-primary" style="text-decoration:none;font-weight:600;">Atendentes</a><br><small class="text-muted">Mostra em quantos chamados um atendente assumiu.</small></div>
            <div class="mb-1"><a href="/reports/charts?type=tickets_by_department" class="text-primary" style="text-decoration:none;font-weight:600;">Departamento</a><br><small class="text-muted">Total de chamados que foram criados por departamento.</small></div>
            <div class="mb-1"><a href="/reports/charts?type=client_stats" class="text-primary" style="text-decoration:none;font-weight:600;">Estatísticas por Clientes</a><br><small class="text-muted">Exibe a quantidade de chamados criados pelos clientes.</small></div>
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">Backlog</a><br><small class="text-muted">Gera uma lista com backlogs por data.</small></div>
        </div>
    </div>

    <!-- Estatísticas -->
    <div class="card">
        <div class="card-header" style="color:var(--primary);">Estatísticas & SLA</div>
        <div class="card-body">
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">Estatísticas por Organização</a><br><small class="text-muted">Gera uma lista com a quantidade de chamados por organizações.</small></div>
            <div class="mb-1"><a href="/reports/charts?type=sla_compliance" class="text-primary" style="text-decoration:none;font-weight:600;">SLA Cumprido X Vencido por Atendentes</a><br><small class="text-muted">Mostra a quantia total de chamados com SLA cumpridos vs vencidos.</small></div>
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">SLA por Departamentos</a><br><small class="text-muted">Mostra os chamados com SLA por departamento.</small></div>
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">Período de Status</a><br><small class="text-muted">Gera uma lista com o período de trabalho em status em chamados.</small></div>
            <div class="mb-1"><a href="#" class="text-primary" style="text-decoration:none;font-weight:600;">Satisfação do Cliente</a><br><small class="text-muted">Mostra a satisfação dos clientes por departamento ou atendente.</small></div>
        </div>
    </div>
</div>
