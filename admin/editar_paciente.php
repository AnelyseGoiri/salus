<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';

$mensagem_sucesso = false;
$mensagem_erro = false;

// 1. IDENTIFICA QUEM ESTÁ ACESSANDO
$usuario_id_logado = $_SESSION['usuario_id'] ?? null;
$tipo_usuario = $_SESSION['usuario_tipo'] ?? $_SESSION['usuario_nivel'] ?? '';

// Define qual ID será editado (Se veio via URL ?id=X é o admin editando alguém, se não, é o próprio paciente)
$id_paciente_editar = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$usuario_id_logado) {
    header("Location: ../login/index.php");
    exit;
}

// Se não for admin e tentar passar um ID de outra pessoa pela URL, bloqueia
if (($tipo_usuario !== 'admin' && $tipo_usuario !== 'administrador') && $id_paciente_editar !== null) {
    header("Location: ../dashboard_paciente.php");
    exit;
}

// Se for o próprio paciente editando, o ID alvo é o dele mesmo
if ($id_paciente_editar === null) {
    // Busca o id da tabela pacientes baseado no usuario_id da sessão
    $stmt_p_id = $pdo->prepare("SELECT id FROM pacientes WHERE usuario_id = ?");
    $stmt_p_id->execute([$usuario_id_logado]);
    $id_paciente_editar = $stmt_p_id->fetchColumn();
    
    if (!$id_paciente_editar) {
        die("Perfil de paciente não encontrado.");
    }
}

// ==========================================
// PROCESSAMENTO DO FORMULÁRIO (SALVAR)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $cpf = preg_replace('/[^0-9]/', '', $_POST['cpf']);
    $telefone = trim($_POST['telefone']);
    $data_nascimento = $_POST['data_nascimento'];
    $sexo = $_POST['sexo'];
    $tipo_sanguineo = $_POST['tipo_sanguineo'];
    $endereco = trim($_POST['endereco']);

    try {
        $pdo->beginTransaction();

        // 1. Descobre o usuario_id ligado a este paciente
        $stmt_get_user = $pdo->prepare("SELECT usuario_id FROM pacientes WHERE id = ?");
        $stmt_get_user->execute([$id_paciente_editar]);
        $usuario_id = $stmt_get_user->fetchColumn();

        // 2. Atualiza a tabela USUARIOS (Nome)
        $stmt_u = $pdo->prepare("UPDATE usuarios SET nome = ? WHERE id = ?");
        $stmt_u->execute([$nome, $usuario_id]);

        // 3. Atualiza a tabela PACIENTES (Demais informações)
        $stmt_p = $pdo->prepare("
            UPDATE pacientes 
            SET cpf = ?, telefone = ?, data_nascimento = ?, sexo = ?, tipo_sanguineo = ?, endereco = ? 
            WHERE id = ?
        ");
        $stmt_p->execute([$cpf, $telefone, $data_nascimento, $sexo, $tipo_sanguineo, $endereco, $id_paciente_editar]);

        $pdo->commit();
        $mensagem_sucesso = "Cadastro atualizado com sucesso!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensagem_erro = "Erro ao atualizar dados: " . $e->getMessage();
    }
}

// ==========================================
// BUSCA DOS DADOS REAIS PARA PREENCHER O FORMULÁRIO
// ==========================================
$stmt_dados = $pdo->prepare("
    SELECT u.nome, u.email, p.cpf, p.telefone, p.data_nascimento, p.sexo, p.tipo_sanguineo, p.endereco 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    WHERE p.id = ?
");
$stmt_dados->execute([$id_paciente_editar]);
$paciente = $stmt_dados->fetch(PDO::FETCH_ASSOC);

if (!$paciente) {
    die("Paciente não encontrado.");
}

// Define o link de cancelamento dinâmico
$link_cancelar = ($tipo_usuario === 'admin' || $tipo_usuario === 'administrador') ? 'lista_pacientes.php' : '../dashboard_paciente.php';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Editar Perfil do Paciente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; color: #333; }
        .card-custom { background: #fff; border-radius: 16px; border: 1px solid #eef2f6; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .form-label { font-weight: 500; color: #475569; font-size: 14px; }
        .form-control, .form-select { border-radius: 10px; border: 1px solid #e2e8f0; padding: 10px 14px; font-size: 14px; }
        .form-control:focus, .form-select:focus { border-color: #117947; box-shadow: 0 0 0 3px rgba(17, 121, 71, 0.1); }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <div class="mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 fw-bold text-dark m-0">Editar Perfil do Paciente</h1>
                    <p class="text-muted m-0">Mantenha as informações médicas e de contato atualizadas.</p>
                </div>
                <a href="<?= $link_cancelar ?>" class="btn btn-light" style="border-radius: 10px;"><i class="fa-solid fa-arrow-left me-1"></i> Voltar</a>
            </div>

            <?php if ($mensagem_sucesso): ?>
                <div class="alert alert-success d-flex align-items-center" style="border-radius: 12px;">
                    <i class="fa-solid fa-circle-check me-2"></i> <?= $mensagem_sucesso ?>
                </div>
            <?php endif; ?>

            <?php if ($mensagem_erro): ?>
                <div class="alert alert-danger d-flex align-items-center" style="border-radius: 12px;">
                    <i class="fa-solid fa-circle-xmark me-2"></i> <?= $mensagem_erro ?>
                </div>
            <?php endif; ?>

            <div class="card-custom">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nome Completo</label>
                            <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($paciente['nome']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">E-mail (Não alterável)</label>
                            <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($paciente['email']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">CPF</label>
                            <input type="text" name="cpf" class="form-control" value="<?= htmlspecialchars($paciente['cpf']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telefone</label>
                            <input type="text" name="telefone" class="form-control" value="<?= htmlspecialchars($paciente['telefone']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Data de Nascimento</label>
                            <input type="date" name="data_nascimento" class="form-control" value="<?= $paciente['data_nascimento'] ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sexo</label>
                            <select name="sexo" class="form-select">
                                <option value="">Selecione...</option>
                                <option value="Masculino" <?= $paciente['sexo'] === 'Masculino' ? 'selected' : '' ?>>Masculino</option>
                                <option value="Feminino" <?= $paciente['sexo'] === 'Feminino' ? 'selected' : '' ?>>Feminino</option>
                                <option value="Outro" <?= $paciente['sexo'] === 'Outro' ? 'selected' : '' ?>>Outro</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tipo Sanguíneo</label>
                            <select name="tipo_sanguineo" class="form-select">
                                <option value="">Selecione...</option>
                                <?php foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $tipo): ?>
                                    <option value="<?= $tipo ?>" <?= $paciente['tipo_sanguineo'] === $tipo ? 'selected' : '' ?>><?= $tipo ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Endereço Completo</label>
                            <input type="text" name="endereco" class="form-control" value="<?= htmlspecialchars($paciente['endereco'] ?? '') ?>" placeholder="Rua, número, bairro, cidade - UF">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="<?= $link_cancelar ?>" class="btn btn-light" style="border-radius: 10px; padding: 10px 20px;">Cancelar</a>
                        <button type="submit" class="btn btn-success" style="background-color: #117947; border: none; border-radius: 10px; padding: 10px 24px;">Salvar Alterações</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

</body>
</html>