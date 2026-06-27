<?php
session_start();

// 1. Conexão real com o banco de dados usando o caminho absoluto ajustado para o seu XAMPP
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';

// Inicializa o array de solicitações na sessão se ele não existir (mantido por compatibilidade de telas antigas)
if (!isset($_SESSION['solicitacoes_medicos'])) {
    $_SESSION['solicitacoes_medicos'] = [];
}

// Captura os dados do formulário de cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crm'])) {
    
    // Captura e limpa as variáveis vindas do formulário
    $nome = trim($_POST['nome']);
    $crm = trim($_POST['crm']);
    $email = trim($_POST['email']);
    $especialidade = trim($_POST['especialidade']);
    $senha = trim($_POST['senha']);

    try {
        // 2. PROTEÇÃO: Evita e-mails duplicados na tabela usuarios
        $stmt_check = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt_check->execute([$email]);
        
        if ($stmt_check->rowCount() > 0) {
            die("<script>alert('Este e-mail já está registrado em nossa plataforma.'); window.history.back();</script>");
        }

        // Inicia uma transação segura no MySQL (Se um insert falhar, o banco desfaz tudo)
        $pdo->beginTransaction();

        // 3. PASSO 1: Insere na tabela 'usuarios' como 'medico' e ativo = 0 (Pendente de análise)
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT); // Criptografia profissional compatível com o novo logar.php
        $stmt_user = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, tipo, ativo) VALUES (?, ?, ?, 'medico', 0)");
        $stmt_user->execute([$nome, $email, $senha_hash]);

        // Captura o ID auto-incremento gerado para este usuário
        $novo_usuario_id = $pdo->lastInsertId();

        // 4. PASSO 2: Verifica ou cria a Especialidade
        // Busca se o nome da especialidade já existe na tabela de especialidades
        $stmt_esp = $pdo->prepare("SELECT id FROM especialidades WHERE LOWER(nome) = LOWER(?)");
        $stmt_esp->execute([$especialidade]);
        $especialidade_id = $stmt_esp->fetchColumn();

        // Se não existir, insere dinamicamente uma nova especialidade
        if (!$especialidade_id) {
            $stmt_nova_esp = $pdo->prepare("INSERT INTO especialidades (nome) VALUES (?)");
            $stmt_nova_esp->execute([$especialidade]);
            $especialidade_id = $pdo->lastInsertId();
        }

        // 5. PASSO 3: Insere na tabela 'medicos' seguindo estritamente as colunas reais mapeadas na imagem
        $stmt_medico = $pdo->prepare("INSERT INTO medicos (usuario_id, crm, especialidade_id, telefone, foto) VALUES (?, ?, ?, NULL, NULL)");
        $stmt_medico->execute([$novo_usuario_id, $crm, $especialidade_id]);

        // 6. Alimenta a sessão antiga para compatibilidade visual do painel administrativo
        $novo_medico = [
            'id' => $novo_usuario_id,
            'nome' => $nome,
            'crm' => $crm,
            'email' => $email,
            'especialidade' => $especialidade,
            'senha' => $senha,
            'status' => 'Pendente' // Mantido para a listagem da interface saber separar as solicitações
        ];
        $_SESSION['solicitacoes_medicos'][] = $novo_medico;

        // Confirma a gravação permanente de todas as operações no MySQL
        $pdo->commit();

        // Variáveis utilizadas na renderização do HTML abaixo
        $nome_medico = $nome;
        $crm_medico = $crm;

    } catch (Exception $e) {
        // Desfaz as inserções incompletas caso haja algum erro de banco
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Erro crítico ao salvar no banco de dados: " . $e->getMessage());
    }

} else {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Solicitação Enviada</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; padding: 20px; }
        .status-card { background: #fff; padding: 40px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.02); border: 1px solid #eef2f6; max-width: 500px; width: 100%; text-align: center; }
    </style>
</head>
<body>

<div class="status-card">
    <div style="color: #f97316; font-size: 48px; margin-bottom: 20px;"><i class="fa-solid fa-hourglass-half"></i></div>
    <h2 style="font-weight: 700; color: #1e293b; font-size: 22px;" class="mb-2">Solicitação em Análise!</h2>
    <p style="color: #64748b; font-size: 15px;" class="mb-4">
        Obrigado pelo seu cadastro, <strong class="text-dark"><?= htmlspecialchars($nome_medico) ?></strong>! 
        Seus dados e registro profissional (<?= htmlspecialchars($crm_medico) ?>) foram encaminhados ao painel do administrador.
    </p>

    <div class="p-3 text-start mb-4" style="background: #fff7ed; border-left: 4px solid #f97316; border-radius: 6px;">
        <span style="font-size: 11px; color:#c2410c; font-weight:700; display:block; text-transform: uppercase;"><i class="fa-solid fa-shield-halved"></i> Fluxo do Administrador:</span>
        <p class="m-0 mt-1" style="font-size: 13px; color:#7c2d12; line-height: 1.5;">
            Sua conta foi criada no sistema com o status <strong>'Pendente'</strong>. Assim que o administrador aprovar no painel dele, seu acesso estará liberado.
        </p>
    </div>

    <a href="index.php" class="btn btn-success" style="background-color: #198754; border: none; padding: 12px 30px; border-radius: 12px; font-weight: 500;">
        Entendido, Voltar ao Login
    </a>
</div>

</body>
</html>