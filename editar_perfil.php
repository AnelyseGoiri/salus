<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'conexao.php';

// Segurança: Se não estiver logado, joga para o login
if (!isset($_SESSION['paciente_id'])) {
    header("Location: login/");
    exit;
}

$paciente_id = $_SESSION['paciente_id'];
$erro = '';

// CORREÇÃO DA LINHA 15: Busca os dados mesclando as duas tabelas através do JOIN
$stmt = $pdo->prepare("
    SELECT u.nome, u.email, p.cpf, p.telefone 
    FROM pacientes p 
    JOIN usuarios u ON p.usuario_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$paciente_id]);
$paciente = $stmt->fetch(PDO::FETCH_ASSOC);

// Processa o formulário quando o paciente clica em "Salvar"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($nome)) {
        $erro = 'O campo Nome Completo é obrigatório.';
    } else {
        try {
            // Inicia uma transação para garantir que ambas as tabelas atualizem juntas
            $pdo->beginTransaction();

            // 1. Atualiza o nome e o e-mail na tabela central de USUARIOS
            $stmt_user = $pdo->prepare("
                UPDATE usuarios 
                SET nome = ?, email = ? 
                WHERE id = (SELECT usuario_id FROM pacientes WHERE id = ?)
            ");
            $stmt_user->execute([$nome, $email, $paciente_id]);

            // 2. Atualiza o telefone na tabela de PACIENTES
            $stmt_pac = $pdo->prepare("UPDATE pacientes SET telefone = ? WHERE id = ?");
            $stmt_pac->execute([$telefone, $paciente_id]);
            
            // Confirma as alterações no banco de dados
            $pdo->commit();

            header("Location: dashboard_paciente.php?perfil_atualizado=1");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = 'Erro ao atualizar os dados: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Editar Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; color: #1e293b; }
        .main-container { max-width: 600px; margin: 60px auto; padding: 0 20px; }
        .section-box { background: #ffffff; border-radius: 16px; border: 1px solid #eef2f6; padding: 35px; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .section-title { font-size: 20px; font-weight: 600; color: #1e293b; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; }
        .custom-input { height: 50px; border-radius: 12px; border: 1px solid #dcdfdc; padding: 0 18px; font-size: 14px; transition: all 0.2s; }
        .custom-input:focus { border-color: #117947; box-shadow: 0 0 0 3px rgba(17,121,71,0.1); }
        .btn-salus { background-color: #117947; color: white; border: none; height: 50px; border-radius: 12px; font-weight: 500; font-size: 15px; transition: background 0.2s; }
        .btn-salus:hover { background-color: #0a4f2e; color: white; }
    </style>
</head>
<body>

    <div class="main-container">
        <div class="section-box">
            <h2 class="section-title">
                <i class="fa-solid fa-user-gear text-success"></i> Meus Dados Pessoais
            </h2>
            
            <form action="editar_perfil.php" method="POST" class="row g-3">
                <div class="col-12">
                    <label class="form-label text-muted small fw-medium">CPF (Não pode ser alterado)</label>
                    <input type="text" class="form-control custom-input bg-light text-muted" value="<?= htmlspecialchars($paciente['cpf'] ?? '') ?>" readonly>
                </div>

                <div class="col-12">
                    <label class="form-label fw-medium">Nome Completo</label>
                    <input type="text" name="nome" class="form-control custom-input" value="<?= htmlspecialchars($paciente['nome'] ?? '') ?>" required>
                </div>

                <div class="col-12">
                    <label class="form-label fw-medium">Telefone de Contato</label>
                    <input type="text" name="telefone" class="form-control custom-input" placeholder="(00) 00000-0000" value="<?= htmlspecialchars($paciente['telefone'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label fw-medium">E-mail</label>
                    <input type="email" name="email" class="form-control custom-input" value="<?= htmlspecialchars($paciente['email'] ?? '') ?>">
                </div>

                <div class="col-12 d-flex gap-3 mt-4">
                    <a href="dashboard_paciente.php" class="btn btn-light w-50 d-flex align-items-center justify-content-center" style="height: 50px; border-radius: 12px; font-weight: 500;">
                        Voltar
                    </a>
                    <button type="submit" class="btn btn-salus w-50">
                        <i class="fa-regular fa-floppy-disk me-2"></i> Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>