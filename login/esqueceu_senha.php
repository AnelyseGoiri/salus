<?php
session_start();

$mensagem = "";
$status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_digitado = trim($_POST['email']);
    
    // Simulação de e-mail cadastrado no sistema (Substitua pela sua lógica de banco de dados real se houver)
    $email_cadastrado = "carlos.medico@salus.com.br"; 

    if ($email_digitado === $email_cadastrado) {
        $status = "success";
        $mensagem = "Link de recuperação enviado com sucesso para o e-mail informado!";
    } else {
        $status = "error";
        $mensagem = "O e-mail digitado não foi encontrado em nosso sistema.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Recuperar Senha</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; height: 100vh; display: flex; align-items: center; justify-content: center; margin:0;}
        .recovery-card { background: #fff; padding: 40px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.02); border: 1px solid #eef2f6; max-width: 450px; width: 100%; }
        .btn-submit { background-color: #198754; color: white; height: 48px; border-radius: 12px; font-weight: 500; border: none; width: 100%; transition: background 0.2s; }
        .btn-submit:hover { background-color: #136940; }
    </style>
</head>
<body>

<div class="recovery-card text-center">
    <div style="color: #198754; font-size: 32px; margin-bottom: 15px;"><i class="fa-solid fa-key"></i></div>
    <h2 style="font-weight: 700; color: #1e293b; font-size: 22px;" class="mb-2">Recuperar Senha</h2>
    <p style="color: #64748b; font-size: 14px;" class="mb-4">Insira o e-mail cadastrado na sua conta para receber o link de redefinição.</p>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?= $status === 'success' ? 'success' : 'danger' ?> text-start mb-3" style="font-size: 14px; border-radius: 10px;">
            <?= $mensagem ?>
        </div>
        <?php if ($status === 'success'): ?>
            <div class="p-3 text-start mb-3" style="background: #f1f5f9; border-left: 4px solid #198754; border-radius: 4px;">
                <span style="font-size: 11px; color:#64748b; font-weight:600; display:block;">[Simulador de E-mail do Servidor]</span>
                <p class="m-0 mt-1" style="font-size: 13px; color:#334155;">Você recebeu uma nova mensagem. <br> 
                   <a href="redefinir_senha.php" style="color: #198754; font-weight: 600;">Clique aqui para simular a abertura do link enviado no e-mail</a>
                </p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <form action="esqueceu_senha.php" method="POST">
        <div class="mb-4 text-start">
            <div style="display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 12px; height: 48px; padding: 0 16px;">
                <i class="fa-regular fa-envelope" style="color: #64748b; margin-right: 12px;"></i>
                <input type="email" name="email" placeholder="Digite seu e-mail cadastrado" required style="border: none; background: transparent; flex: 1; outline: none; font-size: 14px;">
            </div>
        </div>
        <button type="submit" class="btn-submit mb-3">Enviar Link de Recuperação</button>
        <a href="index.php" style="color: #64748b; font-size: 14px; text-decoration: none; display: block;">Voltar para o login</a>
    </form>
</div>

</body>
</html>