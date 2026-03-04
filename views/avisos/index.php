<?php $pageTitle = 'Mural de Avisos'; $activeMenu = 'avisos'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Mural de Avisos</h1>
    <div class="d-flex gap-1">
        <div class="dropdown">
            <button class="btn btn-outline btn-sm" onclick="this.parentElement.querySelector('.dropdown-menu').classList.toggle('show')">
                Ordenar por <i class="fas fa-chevron-down" style="font-size:9px"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-right">
                <a href="?order=newest" class="dropdown-item">Mais recente</a>
                <a href="?order=oldest" class="dropdown-item">Mais antigo</a>
            </div>
        </div>
        <a href="/avisos/create" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Criar Aviso</a>
    </div>
</div>

<?php if (empty($avisos ?? [])): ?>
<div class="card">
    <div class="card-body" style="text-align:center;padding:80px 20px">
        <div style="font-size:64px;color:#DDD;margin-bottom:16px"><i class="fas fa-inbox"></i></div>
        <p class="text-muted">Não ha dados para exibir.</p>
    </div>
</div>
<?php else: ?>
<?php foreach ($avisos as $a): ?>
<div class="card mb-2">
    <div class="card-body">
        <div class="d-flex justify-between align-center mb-1">
            <h3 style="margin:0;font-size:16px;font-weight:600"><?= e($a->title ?? $a->summary ?? '') ?></h3>
            <span class="text-sm text-muted"><?= date('d/m/Y H:i', strtotime($a->created_at)) ?></span>
        </div>
        <div style="font-size:14px;line-height:1.6;color:#555"><?= $a->message ?? '' ?></div>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
