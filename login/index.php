<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f0fdf4; /* Fundo suave alinhado ao ecossistema SALUS */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .login-container {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            max-width: 950px;
            width: 100%;
            display: flex;
        }
        .login-sidebar {
            background: #ffffff;
            padding: 60px 40px;
            width: 45%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #eef2f6;
        }
        .login-form-section {
            padding: 60px 50px;
            width: 55%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
    </style>
</head>
<body>

<div class="login-container">
    
    <div class="login-sidebar text-center">
        <div class="mb-3">
            <i class="fa-solid fa-heart-pulse" style="font-size: 80px; color: #198754;"></i>
        </div>
        <h1 style="font-weight: 700; color: #198754; letter-spacing: 1px; margin: 0; font-size: 36px;">SALUS</h1>
        <p style="color: #64748b; font-size: 14px; max-width: 220px;" class="mt-2">Sistema de Gerenciamento de Consultas Médicas</p>
    </div>

    <div class="login-form-section">
        
        <?php if (isset($_GET['erro']) && $_GET['erro'] == 1): ?>
            <div class="alert alert-danger d-flex align-items-center border-0 mb-4" role="alert" style="border-radius: 12px; background-color: #fef2f2; color: #dc2626; font-size: 14px; font-weight: 500; padding: 12px 16px;">
                <i class="fa-solid fa-circle-exclamation me-2"></i> E-mail ou senha incorretos. Tente novamente!
            </div>
        <?php endif; ?>

        <h2 style="font-weight: 700; color: #1e293b; font-size: 32px;" class="mb-1">Bem-vindo(a)!</h2>
        <p style="color: #64748b; font-size: 16px;" class="mb-4">Acesse sua conta para continuar.</p>

        <form action="logar.php" method="POST">
            <div class="mb-3">
                <label for="email" class="form-label-custom" style="font-size: 14px; font-weight: 600; color: #1e293b; margin-bottom: 8px; display: block;">E-mail</label>
                <div class="input-group-custom" style="display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 12px; height: 48px; background: #fff; padding: 0 16px; width: 100%;">
                    <i class="fa-regular fa-envelope" style="color: #64748b; font-size: 16px; margin-right: 12px;"></i>
                    <input type="email" id="email" name="email" placeholder="Digite seu e-mail" required style="border: none; background: transparent; flex: 1; outline: none; font-size: 14px; color: #333; width: 100%;">
                </div>
            </div>

            <div class="mb-3">
                <label for="senha" class="form-label-custom" style="font-size: 14px; font-weight: 600; color: #1e293b; margin-bottom: 8px; display: block;">Senha</label>
                <div class="input-group-custom" style="display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 12px; height: 48px; background: #fff; padding: 0 16px; width: 100%;">
                    <i class="fa-solid fa-lock" style="color: #64748b; font-size: 16px; margin-right: 12px;"></i>
                    <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required style="border: none; background: transparent; flex: 1; outline: none; font-size: 14px; color: #333; width: 100%;">
                    <button type="button" onclick="toggleSenha()" style="border: none; background: transparent; cursor: pointer; color: #64748b; padding: 0;"><i class="fa-regular fa-eye" id="icon-eye"></i></button>
                </div>
            </div>

            <div class="mb-4 text-start">
                <a href="esqueceu_senha.php" style="color: #198754; font-size: 14px; font-weight: 500; text-decoration: none;">Esqueceu sua senha?</a>
            </div>

            <button type="submit" class="btn-entrar" style="background-color: #198754; border: none; color: white; font-weight: 500; font-size: 16px; height: 48px; width: 100%; border-radius: 12px; cursor: pointer; transition: background 0.2s;">Entrar</button>
        </form>

        <div class="text-center mt-4" style="font-size: 14px; color: #64748b;">
            Não tem uma conta? <a href="cadastro.php" style="color: #198754; font-weight: 600; text-decoration: none;">Clique aqui</a>
        </div>
        
    </div>
</div>

<script>
function toggleSenha() {
    const input = document.getElementById('senha');
    const icon = document.getElementById('icon-eye');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-regular', 'fa-solid');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-solid', 'fa-regular');
    }
    elseif ($_GET['erro'] == 'pendente')
}
</script>

</body>
</html>