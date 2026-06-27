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
    $stmt_medico = $pdo->prepare("
        SELECT m.id AS medico_id, u.nome AS medico_nome, m.crm 
        FROM medicos m
        JOIN usuarios u ON m.usuario_id = u.id
        WHERE m.usuario_id = ?
    ");
    $stmt_medico->execute([$id_usuario_logado]);
    $dados_medico = $stmt_medico->fetch(PDO::FETCH_ASSOC);

    $medico_id   = $dados_medico['medico_id'] ?? 0;
    $medico_nome = $dados_medico['medico_nome'] ?? 'Médico';
    $medico_crm  = $dados_medico['crm'] ?? 'CRM não informado';

    // 3. BUSCA OS PACIENTES REAIS DO BANCO PARA GERAR A RECEITA (Com CPF e Nascimento)
    $stmt_pacientes = $pdo->query("
        SELECT 
            p.id, 
            u.nome, 
            p.cpf, 
            p.data_nascimento AS nascimento 
        FROM pacientes p
        JOIN usuarios u ON p.usuario_id = u.id
        ORDER BY u.nome ASC
    ");
    $pacientes = $stmt_pacientes->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro crítico ao carregar dados para receitas: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Emitir Receita</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/receitas.css">
</head>
<body>

<div class="dashboard-container">
    
    <aside class="sidebar">
        <div class="sidebar-brand"><img src="assets/img/logo.png" alt="SALUS Logo"></div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fa-solid fa-house"></i> <span>Início</span></a>
            <a href="agenda.php" class="menu-item"><i class="fa-regular fa-calendar-days"></i> <span>Agenda</span></a>
            <a href="pacientes.php" class="menu-item"><i class="fa-solid fa-user-group"></i> <span>Pacientes</span></a>
            <a href="prontuario.php" class="menu-item"><i class="fa-regular fa-file-lines"></i> <span>Prontuários</span></a>
            <a href="exames.php" class="menu-item"><i class="fa-solid fa-mobile-screen-button"></i> <span>Exames</span></a>
            <a href="receitas.php" class="menu-item active"><i class="fa-solid fa-prescription-bottle-medical"></i> <span>Receitas</span></a>
            <a href="relatorios.php" class="menu-item"><i class="fa-regular fa-file-lines"></i> <span>Relatórios</span></a>
            <a href="perfil.php" class="menu-item"><i class="fa-regular fa-user"></i> <span>Perfil</span></a>
            <div class="menu-separator"></div>
            <a href="login/logout.php" class="menu-item logout"><i class="fa-solid fa-right-from-bracket"></i> <span>Sair</span></a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <button class="toggle-sidebar d-md-none"><i class="fa-solid fa-bars"></i></button>
            <div class="topbar-right ms-auto">
                <div class="user-profile">
                    <div class="user-info text-end">
                        <span class="user-name"><?= htmlspecialchars($medico_nome) ?></span>
                        <span class="user-crm"><?= htmlspecialchars($medico_crm) ?></span>
                    </div>
                    <div class="user-avatar"><i class="fa-solid fa-user"></i></div>
                </div>
            </div>
        </header>

        <div class="content-body">
            <div class="dashboard-header mb-4">
                <h1>Emitir Receita Médica</h1>
                <p>Preencha os dados abaixo para gerar o PDF oficial do receituário.</p>
            </div>

            <div class="recipe-container">
                <form action="gerar_receita_pdf.php" method="POST" target="_blank">
                    
                    <div class="mb-4">
                        <label for="paciente_id" class="form-label-custom">Paciente</label>
                        <select id="paciente_id" name="paciente_id" class="form-select custom-select" required>
                            <option value="" disabled selected>Selecione um paciente...</option>
                            <?php if (!empty($pacientes)): ?>
                                <?php foreach ($pacientes as $p): ?>
                                    <option value="<?= $p['id'] ?>" data-cpf="<?= htmlspecialchars($p['cpf'] ?? '') ?>" data-nasc="<?= htmlspecialchars($p['nascimento'] ?? '') ?>">
                                        <?= htmlspecialchars($p['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label-custom d-block mb-2">Tipo de Receituário</label>
                        <div class="btn-group-toggle" role="group">
                            <input type="radio" class="btn-check" name="tipo_receita" id="tipo_comum" value="Receituário" checked>
                            <label class="btn btn-outline-custom class-radio" for="tipo_comum">
                                <i class="fa-solid fa-file-medical me-2"></i> Receituário Comum
                            </label>

                            <input type="radio" class="btn-check" name="tipo_receita" id="tipo_especial" value="Receituário Especial">
                            <label class="btn btn-outline-custom class-radio" for="tipo_especial">
                                <i class="fa-solid fa-file-prescription me-2"></i> Receituário Especial
                            </label>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="medicamentos" class="form-label-custom">Medicamentos e Posologia</label>
                        <textarea id="medicamentos" name="medicamentos" class="form-control custom-textarea" rows="8" placeholder="Exemplo:&#10;1. Amoxicilina 500mg ------------ 1 caixa&#10;Tomar 1 cápsula de 8 em 8 horas por 7 dias.&#10;&#10;2. Paracetamol 750mg ----------- 1 frasco&#10;Tomar 1 comprimido em caso de dor ou febre." required></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-success btn-generate">
                            <i class="fa-solid fa-file-pdf me-2"></i> Gerar Receita (PDF)
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </main>
</div>

<script>
    document.querySelector('.toggle-sidebar')?.addEventListener('click', () => {
        document.querySelector('.sidebar').classList.toggle('active');
    });
</script>
</body>
</html>