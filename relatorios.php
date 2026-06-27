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

    // 3. INDICADORES DE EXAMES E LAUDOS (Filtro estrito pelo médico logado)
    // Total Geral de Exames solicitados por este médico
    $stmt_total = $pdo->prepare("SELECT COUNT(*) FROM exames WHERE medico_id = ?");
    $stmt_total->execute([$medico_id]);
    $total_exames = $stmt_total->fetchColumn();

    // Total de Exames com status 'Pendente'
    $stmt_pendentes = $pdo->prepare("SELECT COUNT(*) FROM exames WHERE medico_id = ? AND status = 'Pendente'");
    $stmt_pendentes->execute([$medico_id]);
    $exames_pendentes = $stmt_pendentes->fetchColumn();

    // Total de Laudos emitidos (Exames com status 'Concluído')
    $stmt_concluidos = $pdo->prepare("
        SELECT COUNT(*) 
        FROM exames 
        WHERE medico_id = ? AND (status = 'Concluído' OR status = 'Concluido')
    ");
    $stmt_concluidos->execute([$medico_id]);
    $exames_concluidos = $stmt_concluidos->fetchColumn();

    // 4. INDICADOR DE RECEITAS REAIS (Puxando da tabela receitas do médico logado)
    $stmt_receitas = $pdo->prepare("SELECT COUNT(*) FROM receitas WHERE medico_id = ?");
    $stmt_receitas->execute([$medico_id]);
    $total_receitas = $stmt_receitas->fetchColumn();

} catch (PDOException $e) {
    // Valores padrão de segurança caso ocorra erro na estrutura das tabelas
    $total_exames = 0;
    $exames_pendentes = 0;
    $exames_concluidos = 0;
    $total_receitas = 0;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Relatórios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/relatorios.css">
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
            <a href="receitas.php" class="menu-item"><i class="fa-solid fa-prescription-bottle-medical"></i> <span>Receitas</span></a>
            <a href="relatorios.php" class="menu-item active"><i class="fa-regular fa-file-lines"></i> <span>Relatórios</span></a>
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
                <h1>Relatórios Gerenciais</h1>
                <p>Acompanhe em tempo real as métricas e produtividade da clínica.</p>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="metric-card card-blue">
                        <div class="metric-icon"><i class="fa-solid fa-list-check"></i></div>
                        <div class="metric-data">
                            <h3><?= (int)$total_exames ?></h3>
                            <p>Exames Solicitados</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="metric-card card-orange">
                        <div class="metric-icon"><i class="fa-solid fa-hourglass-half"></i></div>
                        <div class="metric-data">
                            <h3><?= (int)$exames_pendentes ?></h3>
                            <p>Laudos Pendentes</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="metric-card card-green">
                        <div class="metric-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="metric-data">
                            <h3><?= (int)$exames_concluidos ?></h3>
                            <p>Laudos Anexados</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="metric-card card-purple">
                        <div class="metric-icon"><i class="fa-solid fa-file-prescription"></i></div>
                        <div class="metric-data">
                            <h3><?= (int)$total_receitas ?></h3>
                            <p>Receitas Emitidas</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="report-box p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="section-title m-0">Detalhamento dos Exames Recentes</h2>
                    <button onclick="window.print()" class="btn btn-outline-success btn-sm">
                        <i class="fa-solid fa-print me-1"></i> Imprimir Relatório
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle m-0">
                        <thead>
                            <tr>
                                <th>Nome do Exame</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Documento Associado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dados_exames)): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Nenhum exame cadastrado sob sua responsabilidade.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($dados_exames, 0, 6) as $e): ?>
                                    <?php 
                                        $status_normalizado = mb_strtolower($e['status'] ?? '');
                                        $is_pendente = ($status_normalizado === 'pendente');
                                    ?>
                                    <tr>
                                        <td class="fw-semibold text-dark"><?= htmlspecialchars($e['nome_exame'] ?? $e['nome']) ?></td>
                                        <td class="text-center">
                                            <span class="badge rounded-pill <?= $is_pendente ? 'bg-warning text-dark' : 'bg-success' ?> px-3 py-2">
                                                <?= htmlspecialchars($e['status'] ?? 'Pendente') ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-muted">
                                            <?= !empty($e['arquivo_path'] ?? $e['arquivo']) ? '<span class="text-success fw-medium"><i class="fa-solid fa-file-pdf me-1"></i> PDF Anexado</span>' : '<span class="text-secondary">Nenhum</span>' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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