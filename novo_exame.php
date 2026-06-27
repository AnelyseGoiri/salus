<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');

// 1. CONEXÃO COM O BANCO DE DADOS
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';

// Trava de segurança para médicos logados
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login/index.php");
    exit;
}

$id_usuario_logado = $_SESSION['usuario_id'];

try {
    // 2. BUSCA NOME E CRM DO MÉDICO REAL NO BANCO
    // Busca apenas os exames que pertencem ao médico logado
$stmt_exames = $pdo->prepare("
    SELECT 
        id, 
        paciente_id, 
        nome_exame AS nome, 
        DATE_FORMAT(data_solicitacao, '%d/%m/%Y') AS data, 
        status, 
        arquivo_path AS arquivo,
        CASE 
            WHEN status = 'Pendente' THEN 'badge-warning' 
            ELSE 'badge-success' 
        END AS badge_class
    FROM exames
    WHERE medico_id = ?
    ORDER BY id DESC
");
$stmt_exames->execute([$medico_id]);
$exames = $stmt_exames->fetchAll(PDO::FETCH_ASSOC);

    $medico_id   = $dados_medico['medico_id'] ?? 0;
    $medico_nome = $dados_medico['medico_nome'] ?? 'Médico';
    $medico_crm  = $dados_medico['crm'] ?? 'CRM não informado';

    // 3. SE O FORMULÁRIO FOR ENVIADO (Salvar nova solicitação)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $paciente_id = isset($_POST['paciente_id']) ? (int)$_POST['paciente_id'] : 0;
        $nome_exame  = trim($_POST['nome_exame'] ?? '');
        $data_hoje   = date('Y-m-d'); // Formato do banco MySQL

        if ($paciente_id > 0 && !empty($nome_exame)) {
            // Insere o exame com status Pendente
            $stmt_insert = $pdo->prepare("
                INSERT INTO exames (paciente_id, medico_id, nome_exame, data_solicitacao, status, arquivo_path) 
                VALUES (?, ?, ?, ?, 'Pendente', NULL)
            ");
            $stmt_insert->execute([$paciente_id, $medico_id, $nome_exame, $data_hoje]);

            // Redireciona de volta para a listagem enviando o ID para já vir filtrado
            header("Location: exames.php?paciente_id=" . $paciente_id);
            exit;
        } else {
            $erro_validacao = "Por favor, preencha todos os campos obrigatórios.";
        }
    }

    // 4. CAPTURA SE VEM PACIENTE VIA GET (Ex: clicou em solicitar vindo de outra tela)
    $paciente_selecionado_id = isset($_GET['paciente_id']) ? (int)$_GET['paciente_id'] : '';

    // 5. BUSCA OS PACIENTES REAIS DO BANCO PARA O DROPDOWN
    $stmt_pacientes = $pdo->query("
        SELECT p.id, u.nome 
        FROM pacientes p
        JOIN usuarios u ON p.usuario_id = u.id
        ORDER BY u.nome ASC
    ");
    $pacientes = $stmt_pacientes->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro crítico ao carregar dados da solicitação: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Novo Exame</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/novo_exame.css">
</head>
<body>

<div class="dashboard-container">
    
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="assets/img/logo.png" alt="SALUS Logo">
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item">
                <i class="fa-solid fa-house"></i> <span>Início</span>
            </a>
            <a href="agenda.php" class="menu-item">
                <i class="fa-regular fa-calendar-days"></i> <span>Agenda</span>
            </a>
            <a href="pacientes.php" class="menu-item">
                <i class="fa-solid fa-user-group"></i> <span>Pacientes</span>
            </a>
            <a href="prontuario.php" class="menu-item">
                <i class="fa-regular fa-file-lines"></i> <span>Prontuários</span>
            </a>
            <a href="exames.php" class="menu-item active">
                <i class="fa-solid fa-mobile-screen-button"></i> <span>Exames</span>
            </a>
            <a href="receitas.php" class="menu-item">
                <i class="fa-solid fa-prescription-bottle-medical"></i> <span>Receitas</span>
            </a>
            <a href="relatorios.php" class="menu-item">
                <i class="fa-regular fa-file-lines"></i> <span>Relatórios</span>
            </a>
            <a href="perfil.php" class="menu-item">
                <i class="fa-regular fa-user"></i> <span>Perfil</span>
            </a>
            <div class="menu-separator"></div>
            <a href="login/logout.php" class="menu-item logout">
                <i class="fa-solid fa-right-from-bracket"></i> <span>Sair</span>
            </a>
        </nav>
    </aside>

    <main class="main-content">
        
        <header class="topbar">
            <button class="toggle-sidebar d-md-none">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="topbar-right ms-auto">
                <div class="user-profile">
                    <div class="user-info text-end">
                        <span class="user-name"><?= htmlspecialchars($medico_nome) ?></span>
                        <span class="user-crm"><?= htmlspecialchars($medico_crm) ?></span>
                    </div>
                    <div class="user-avatar">
                        <i class="fa-solid fa-user"></i>
                    </div>
                </div>
            </div>
        </header>

        <div class="content-body">
            
            <div class="mb-3">
                <a href="exames.php" class="btn-back-link">
                    <i class="fa-solid fa-arrow-left-long"></i> Voltar
                </a>
            </div>

            <div class="dashboard-header mb-4">
                <h1>Solicitar Novo Exame</h1>
                <p>Preencha os dados abaixo para gerar a guia de solicitação de exame.</p>
            </div>

            <div class="form-card-container">
                <?php if (isset($erro_validacao)): ?>
                    <div class="alert alert-danger mb-4" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i> <?= htmlspecialchars($erro_validacao) ?>
                    </div>
                <?php endif; ?>

                <form action="" method="POST">
                    
                    <div class="mb-4">
                        <label for="paciente" class="form-label-custom">Paciente</label>
                        <select name="paciente_id" id="paciente" class="form-select custom-input" required>
                            <option value="" disabled <?= empty($paciente_selecionado_id) ? 'selected' : '' ?>>Selecione o paciente...</option>
                            <?php if (!empty($pacientes)): ?>
                                <?php foreach ($pacientes as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= ((int)$paciente_selecionado_id === (int)$p['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="nome_exame" class="form-label-custom">Nome do Exame / Procedimento</label>
                        <input type="text" name="nome_exame" id="nome_exame" class="form-control custom-input" placeholder="Ex: Hemograma Completo, Ressonância Magnética..." required>
                    </div>

                    <div class="mb-4">
                        <label for="observacoes" class="form-label-custom">Indicação Clínica / Observações (Opcional)</label>
                        <textarea name="observacoes" id="observacoes" class="form-control custom-textarea" rows="4" placeholder="Digite aqui a justificativa médica ou recomendações para o exame..."></textarea>
                    </div>

                    <div class="form-actions-group">
                        <button type="button" onclick="location.href='exames.php'" class="btn btn-cancelar">Cancelar</button>
                        <button type="submit" class="btn btn-salvar">Salvar e Emitir Guia</button>
                    </div>

                </form>
            </div>

        </div>
    </main>
</div>

<script>
    // Menu mobile responsivo
    document.querySelector('.toggle-sidebar')?.addEventListener('click', () => {
        document.querySelector('.sidebar').classList.toggle('active');
    });
</script>
</body>
</html>