<?php
session_start();

// 1. Importa a conexão com o banco de dados (Ajuste o caminho se necessário)
require_once '../conexao.php'; 

$mensagem_sucesso = false;
$mensagem_erro = false;

// Função PHP para dupla validação no servidor (Garantia de segurança)
function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) return false;
    }
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $cpf_digitado = preg_replace('/[^0-9]/', '', $_POST['cpf']); // Limpa pontos e traços do CPF
    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);

    if (!validarCPF($cpf_digitado)) {
        $mensagem_erro = "O CPF digitado é matematicamente inválido. Por favor, verifique os dígitos.";
    } else {
        try {
            // 2. Verifica se o e-mail ou o CPF já não estão cadastrados para evitar duplicidade
            $stmt_verificar = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmt_verificar->execute([$email]);
            
            $stmt_verificar_cpf = $pdo->prepare("SELECT id FROM pacientes WHERE cpf = ?");
            $stmt_verificar_cpf->execute([$cpf_digitado]);

            if ($stmt_verificar->rowCount() > 0) {
                $mensagem_erro = "Este endereço de e-mail já está cadastrado no sistema.";
            } elseif ($stmt_verificar_cpf->rowCount() > 0) {
                $mensagem_erro = "Este CPF já está cadastrado no sistema.";
            } else {
                // Inicia uma transação no banco (garante que salve nas duas tabelas ou em nenhuma se der erro)
                $pdo->beginTransaction();

                // 3. PASSO 1: Insere na tabela 'usuarios'
                // Nota: Criptografamos a senha com password_hash por segurança
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt_user = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, tipo, ativo) VALUES (?, ?, ?, 'paciente', 1)");
                $stmt_user->execute([$nome, $email, $senha_hash]);

                // 4. PASSO 2: Captura o ID que o MySQL acabou de gerar para esse usuário
                $novo_usuario_id = $pdo->lastInsertId();

                // 5. PASSO 3: Insere na tabela 'pacientes' vinculando o usuario_id correto
                $stmt_paciente = $pdo->prepare("INSERT INTO pacientes (usuario_id, cpf, telefone) VALUES (?, ?, ?)");
                // Adicione o campo telefone se tiver no formulário (ex: $_POST['telefone']), caso contrário salve vazio ou null
                $telefone = trim($_POST['telefone'] ?? ''); 
                $stmt_paciente->execute([$novo_usuario_id, $cpf_digitado, $telefone]);

                // Confirma as inserções no banco de dados
                $pdo->commit();

                // Mantém na sessão apenas para compatibilidade se o seu sistema antigo usava
                $novo_paciente = [
                    'id' => $novo_usuario_id,
                    'nome' => $nome,
                    'cpf' => $cpf_digitado,
                    'email' => $email
                ];
                $_SESSION['pacientes_cadastrados'][] = $novo_paciente;

                $mensagem_sucesso = true;
            }
        } catch (PDOException $e) {
            // Cancela as alterações caso algo dê errado no banco de dados
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $mensagem_erro = "Erro ao salvar no banco de dados: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS Admin | Cadastrar Paciente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; color: #333; }
        .admin-container { display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #fff; border-right: 1px solid #eef2f6; height: 100vh; position: fixed; }
        .sidebar-brand { padding: 24px; font-weight: 700; color: #198754; font-size: 24px; display: flex; align-items: center; gap: 10px; }
        .sidebar-menu { display: flex; flex-direction: column; padding: 10px 14px; gap: 4px; }
        .menu-item { display: flex; align-items: center; padding: 12px 16px; color: #64748b; text-decoration: none; font-weight: 500; font-size: 15px; border-radius: 12px; }
        .menu-item i { width: 24px; font-size: 18px; margin-right: 12px; }
        .menu-item.active, .menu-item:hover { background-color: #eef8f3; color: #198754; }
        .menu-item.logout:hover { background-color: #fef2f2; color: #dc2626; }
        .main-content { flex: 1; margin-left: 260px; display: flex; flex-direction: column; }
        .topbar { height: 75px; background: #fff; padding: 0 40px; display: flex; align-items: center; border-bottom: 1px solid #eef2f6; }
        .content-body { padding: 40px; max-width: 700px; }
        .form-container { background: #fff; border-radius: 16px; border: 1px solid #eef2f6; padding: 30px; }
        .custom-input { height: 48px; border-radius: 12px; border: 1px solid #e2e8f0; font-size: 14px; }
        .form-label { font-weight: 600; color: #1e293b; font-size: 14px; }
    </style>
</head>
<body>

<div class="admin-container">
    <aside class="sidebar">
        <div class="sidebar-brand"><i class="fa-solid fa-shield-halved"></i> <span>SALUS Admin</span></div>
        <nav class="sidebar-menu">
    <a href="dashboard.php" class="menu-item"><i class="fa-solid fa-users-gear"></i> <span>Análise de Médicos</span></a>
    
    <a href="lista_pacientes.php" class="menu-item"><i class="fa-solid fa-user-injured"></i> <span>Pacientes</span></a>
    
    <a href="cadastrar_paciente.php" class="menu-item active"><i class="fa-solid fa-user-plus"></i> <span>Cadastrar Paciente</span></a>
    
    <div style="height: 1px; background-color: #e2e8f0; margin: 15px 16px;"></div>
    <a href="../login/index.php" class="menu-item logout"><i class="fa-solid fa-right-from-bracket"></i> <span>Sair do Painel</span></a>
</nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <h2 style="font-size: 20px; font-weight: 600; color: #1e293b; margin: 0;">Novo Cadastro de Paciente</h2>
        </header>

        <div class="content-body">
            <?php if ($mensagem_sucesso): ?>
                <div class="alert alert-success border-0 p-3 mb-4" style="border-radius: 12px; background-color: #dcfce7; color: #16a34a; font-weight: 500;">
                    <i class="fa-solid fa-circle-check me-2"></i> Paciente cadastrado com sucesso!
                </div>
            <?php endif; ?>

            <?php if ($mensagem_erro): ?>
                <div class="alert alert-danger border-0 p-3 mb-4" style="border-radius: 12px; background-color: #fef2f2; color: #dc2626; font-weight: 500;">
                    <i class="fa-solid fa-circle-xmark me-2"></i> <?= $mensagem_erro ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <form action="cadastrar_paciente.php" method="POST" onsubmit="return validarFormulario()">
                    <div class="mb-3">
                        <label class="form-label">Nome Completo do Paciente</label>
                        <input type="text" name="nome" class="form-control custom-input" placeholder="Ex: João Silva dos Santos" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">CPF</label>
                        <input type="text" id="cpf" name="cpf" maxlength="14" class="form-control custom-input" placeholder="000.000.000-00" autocomplete="off" required>
                        <div id="cpf-error" class="text-danger mt-1 d-none" style="font-size: 13px; font-weight: 500;">
                            <i class="fa-solid fa-triangle-exclamation"></i> CPF inválido. Certifique-se dos dígitos corretos.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">E-mail de Acesso</label>
                        <input type="email" name="email" class="form-control custom-input" placeholder="Ex: joao@email.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Senha Inicial</label>
                        <input type="password" name="senha" class="form-control custom-input" placeholder="Defina uma senha" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100 style-radius mt-3" style="height: 48px; border-radius: 12px; background-color: #198754; border:none; font-weight:500;">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Concluir Cadastro do Paciente
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
// Máscara Javascript em tempo real para o formato 000.000.000-00
document.getElementById('cpf').addEventListener('input', function (e) {
    let value = e.target.value.replace(/\D/g, "");
    if (value.length > 11) value = value.slice(0, 11);
    
    value = value.replace(/(\d{3})(\d)/, "$1.$2");
    value = value.replace(/(\d{3})(\d)/, "$1.$2");
    value = value.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
    
    e.target.value = value;
});

// Validador Algorítmico Oficial do CPF (Calcula e valida os 11 números)
function testaCPF(strCPF) {
    let soma = 0;
    let resto;
    strCPF = strCPF.replace(/\D/g, "");
    
    if (strCPF.length !== 11 || /^(\d)\1{10}$/.test(strCPF)) return false;
    
    for (let i = 1; i <= 9; i++) soma = soma + parseInt(strCPF.substring(i-1, i)) * (11 - i);
    resto = (soma * 10) % 11;
    
    if ((resto == 10) || (resto == 11)) resto = 0;
    if (resto != parseInt(strCPF.substring(9, 10)) ) return false;
    
    soma = 0;
    for (let i = 1; i <= 10; i++) soma = soma + parseInt(strCPF.substring(i-1, i)) * (12 - i);
    resto = (soma * 10) % 11;
    
    if ((resto == 10) || (resto == 11)) resto = 0;
    if (resto != parseInt(strCPF.substring(10, 11) ) ) return false;
    
    return true;
}

function validarFormulario() {
    const cpfInput = document.getElementById('cpf').value;
    const errorDiv = document.getElementById('cpf-error');
    
    if (!testaCPF(cpfInput)) {
        errorDiv.classList.remove('d-none');
        return false;
    }
    errorDiv.classList.add('d-none');
    return true;
}
</script>

</body>
</html>