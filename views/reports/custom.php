<?php $pageTitle = 'Novo Relatório Personalizado'; $activeMenu = 'reports'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Novo Relatório Personalizado</h1>
</div>

<div class="card mb-2">
    <div class="card-body">
        <form method="POST" action="/reports/custom/create" id="customReportForm">
            <?= csrf_field() ?>
            <div class="form-row-inline">
                <label class="form-label-inline">Nome:</label>
                <div class="form-field-inline">
                    <input type="text" name="name" class="form-control" required>
                </div>
            </div>

            <div class="form-row-inline" style="align-items:flex-start">
                <label class="form-label-inline" style="padding-top:4px">Tipo de Relatório:</label>
                <div class="form-field-inline">
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;cursor:pointer;font-size:14px">
                        <input type="radio" name="type" value="chamados" required> Chamados
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;cursor:pointer;font-size:14px">
                        <input type="radio" name="type" value="atendimento"> Atendimento Online
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;cursor:pointer;font-size:14px">
                        <input type="radio" name="type" value="clientes"> Clientes
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;cursor:pointer;font-size:14px">
                        <input type="radio" name="type" value="organizacoes"> Organizações
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;cursor:pointer;font-size:14px">
                        <input type="radio" name="type" value="historico"> Histórico de Chamados
                    </label>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="d-flex justify-between align-center">
    <button type="submit" form="customReportForm" class="btn btn-primary"><i class="fas fa-plus"></i> Criar Relatório</button>
    <a href="/reports" class="btn btn-outline">Cancelar</a>
</div>
