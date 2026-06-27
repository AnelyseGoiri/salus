<?php
session_start();

$sucesso = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    if ($nova_senha === $confirmar_senha) {
        $sucesso = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if ($sucesso): ?>
        <meta http-equiv="refresh" content="3;url=index.php">
    <?php endif; ?>
    <title>SALUS | Nova Senha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0;}
        .redefine-card { background: #fff; padding: 40px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.02); border: 1px solid #eef2f6; max-width: 450px; width: 100%; }
        .input-box { display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 12px; height: 48px; padding: 0 16px; margin-bottom: 16px; }
        .input-box input { border: none; background: transparent; flex: 1; outline: none; font-size: 14px; }
        .btn-change { background-color: #198754; color: white; height: 48px; border-radius: 12px; font-weight: 500; border: none; width: 100%; }
    </style>
</head>
<body>

<div class="redefine-card">
    <?php if ($sucesso): ?>
        <div class="text-center">
            <div style="color: #16a34a; font-size: 48px; margin-bottom: 15px;"><i class="fa-solid fa-circle-check"></i></div>
            <h2 style="font-weight: 700; color: #1e293b; font-size: 22px;">Senha Alterada!</h2>
            <p style="color: #64748b; font-size: 14px;">Sua credencial foi atualizada. Redirecionando você de volta para fazer login com a nova senha...</p>
            <div class="spinner-border text-success mt-2" role="status"><span class="visually-hidden">Carregando...</span></div>
        </div>
    <?php else: ?>
        <div class="text-center mb-4">
            <div style="color: #198754; font-size: 32px; margin-bottom: 10px;"><i class="fa-solid fa-lock-open"></i></div>
            <h2 style="font-weight: 700; color: #1e293b; font-size: 22px;">Criar Nova Senha</h2>
            <p style="color: #64748b; font-size: 14px;">Crie uma nova senha de acesso segura para a sua conta.</p>
        </div>

        <form action="redefinir_senha.php" method="POST" onsubmit="return validarSenhas()">
            <label style="font-size: 13px; font-weight:600; color:#475569; display:block; margin-bottom:6px;">Nova Senha</label>
            <div class="input-box">
                <i class="fa-solid fa-lock" style="color: #64748b; margin-right: 12px;"></i>
                <input type="password" id="nova_senha" name="nova_senha" placeholder="Mínimo 6 caracteres" required>
            </div>

            <label style="font-size: 13px; font-weight:600; color:#475569; display:block; margin-bottom:6px;">Confirmar Nova Senha</label>
            <div class="input-box">
                <i class="fa-solid fa-circle-check" style="color: #64748b; margin-right: 12px;"></i>
                <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Digite novamente" required>
            </div>

            <div id="erro-senha" class="text-danger mb-3 text-start d-none" style="font-size: 13px; font-weight: 500;">
                <i class="fa-solid fa-circle-exclamation me-1"></i> As senhas não coincidem.
            </div>

            <button type="submit" class="btn-change mt-2">Alterar e Fazer Login</button>
        </form>
    <?php endif; ?>
</div>

<script>
function validarSenhas() {
    const senha = document.getElementById('nova_senha').value;
    const confirma = document.getElementById('confirmar_senha').value;
    const erro = document.getElementById('erro-senha');

    if (senha !== confirma) {
        erro.classList.remove('d-none');
        return false;
    }
    return true;
}
</script>
</body>
</html>