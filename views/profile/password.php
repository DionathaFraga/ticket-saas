<?php $pageTitle = 'Alterar Senha Pessoal'; $activeMenu = 'profile'; ?>

<div class="d-flex justify-between align-center mb-2">
    <h1 class="page-title" style="margin-bottom:0">Alterar Senha Pessoal</h1>
</div>

<form method="POST" action="/profile/password">
    <?= csrf_field() ?>
    <div class="card mb-2">
        <div class="card-body">
            <div class="form-row">
                <div class="form-group" style="flex:2;max-width:500px">
                    <label class="form-label">Senha Atual:</label>
                    <input type="password" name="current_password" class="form-control" placeholder="Digite aqui a sua senha atual" required>
                </div>
            </div>
            <hr style="border:none;border-top:1px solid #E8E8E8;margin:16px 0">
            <div class="form-row">
                <div class="form-group" style="flex:2;max-width:500px">
                    <label class="form-label">Nova Senha:</label>
                    <input type="password" name="new_password" id="newPassword" class="form-control" placeholder="Digite aqui a sua nova senha" required oninput="checkStrength(this.value)">
                    <div class="password-strength" id="strengthBar">
                        <div class="strength-segment" id="seg1"></div>
                        <div class="strength-segment" id="seg2"></div>
                        <div class="strength-segment" id="seg3"></div>
                        <div class="strength-segment" id="seg4"></div>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group" style="flex:2;max-width:500px">
                    <label class="form-label">Confirme a Nova Senha:</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirme aqui a sua nova senha" required>
                </div>
            </div>
            <hr style="border:none;border-top:1px solid #E8E8E8;margin:16px 0">
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                    <input type="checkbox" name="end_sessions" value="1">
                    Encerrar outras sessoes ativas
                </label>
            </div>
        </div>
    </div>

    <div class="d-flex justify-between">
        <button type="submit" class="btn btn-primary"><i class="fas fa-lock"></i> Alterar Senha</button>
        <a href="/dashboard" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<style>
.password-strength { display: flex; gap: 6px; margin-top: 8px; }
.strength-segment { height: 4px; flex: 1; background: #E0E0E0; border-radius: 2px; transition: background 0.3s; }
.strength-segment.weak { background: #EF4444; }
.strength-segment.fair { background: #F59E0B; }
.strength-segment.good { background: #3B82F6; }
.strength-segment.strong { background: #10B981; }
</style>

<script>
function checkStrength(pw) {
    var score = 0;
    if (pw.length >= 6) score++;
    if (pw.length >= 10) score++;
    if (/[A-Z]/.test(pw) && /[a-z]/.test(pw)) score++;
    if (/[0-9]/.test(pw) && /[^A-Za-z0-9]/.test(pw)) score++;

    var classes = ['weak', 'fair', 'good', 'strong'];
    for (var i = 1; i <= 4; i++) {
        var seg = document.getElementById('seg' + i);
        seg.className = 'strength-segment';
        if (i <= score) seg.classList.add(classes[Math.min(score - 1, 3)]);
    }
}
</script>
