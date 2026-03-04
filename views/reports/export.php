<?php $pageTitle = 'Exportar Dados'; $activeMenu = 'reports'; ?>

<h1 class="page-title">Exportar Dados</h1>

<div class="card">
    <div class="card-body" style="padding:0">
        <div class="export-item" style="padding:20px 24px;border-bottom:1px solid #E8E8E8">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:600">Clientes</h3>
                    <p class="text-muted" style="margin:4px 0 0;font-size:13px">Lista de todos os clientes cadastrados.</p>
                </div>
                <a href="/reports/export/clients" class="btn btn-outline btn-sm"><i class="fas fa-download"></i> Exportar</a>
            </div>
        </div>
        <div class="export-item" style="padding:20px 24px;border-bottom:1px solid #E8E8E8">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:600">Clientes de Atendimento Online</h3>
                    <p class="text-muted" style="margin:4px 0 0;font-size:13px">Lista de todos os clientes que foram atendidos no atendimento online.</p>
                </div>
                <a href="/reports/export/online-clients" class="btn btn-outline btn-sm"><i class="fas fa-download"></i> Exportar</a>
            </div>
        </div>
        <div class="export-item" style="padding:20px 24px">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:600">Gerar Backup</h3>
                    <p class="text-muted" style="margin:4px 0 0;font-size:13px">Gera um XML com todos os seus dados do sistema.</p>
                </div>
                <a href="/reports/export/backup" class="btn btn-outline btn-sm"><i class="fas fa-database"></i> Gerar</a>
            </div>
        </div>
    </div>
</div>
