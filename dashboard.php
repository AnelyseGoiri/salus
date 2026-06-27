<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');

// 1. CONEXÃO COM O BANCO DE DADOS
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';

// 2. PROTEÇÃO DA PÁGINA
$tipo_usuario = $_SESSION['usuario_tipo'] ?? $_SESSION['usuario_nivel'] ?? '';
if (!isset($_SESSION['usuario_id']) || $tipo_usuario !== 'medico') {
    header("Location: login/index.php");
    exit;
}

$id_usuario_logado = $_SESSION['usuario_id'];

try {
    // 3. BUSCA DOS DADOS DO MÉDICO LOGADO
    $stmt = $pdo->prepare("
        SELECT m.id AS medico_id, u.nome AS medico_nome, m.crm, esp.nome AS especialidade 
        FROM medicos m
        JOIN usuarios u ON m.usuario_id = u.id
        LEFT JOIN especialidades esp ON m.especialidade_id = esp.id
        WHERE m.usuario_id = ?
    ");
    $stmt->execute([$id_usuario_logado]);
    $dados_medico = $stmt->fetch(PDO::FETCH_ASSOC);

    // Define variáveis seguras com valores padrão caso o registro não seja encontrado
    $medico_id     = $dados_medico['medico_id'] ?? 0;
    $medico_nome   = $dados_medico['medico_nome'] ?? 'Médico';
    $medico_crm    = $dados_medico['crm'] ?? 'CRM não informado';
    $especialidade = $dados_medico['especialidade'] ?? 'Geral';

    $hoje = date('Y-m-d'); 

    // 4. MÉTRICA 1: Consultas Agendadas para o Dia de Hoje
    $stmt_hoje = $pdo->prepare("
        SELECT COUNT(*) 
        FROM consultas 
        WHERE medico_id = ? AND data_consulta = ? AND status = 'Agendada'
    ");
    $stmt_hoje->execute([$medico_id, $hoje]);
    $consultas_hoje = $stmt_hoje->fetchColumn();

    // 5. MÉTRICA 2: Total de Pacientes Únicos Atendidos/Agendados por este médico
    $stmt_atendidos = $pdo->prepare("
        SELECT COUNT(DISTINCT paciente_id) 
        FROM consultas 
        WHERE medico_id = ?
    ");
    $stmt_atendidos->execute([$medico_id]);
    $pacientes_atendidos = $stmt_atendidos->fetchColumn();

    // 6. MÉTRICA 3: Total Geral de Consultas Ativas/Agendadas no sistema para ele
    $stmt_total_agendadas = $pdo->prepare("
        SELECT COUNT(*) 
        FROM consultas 
        WHERE medico_id = ? AND status = 'Agendada'
    ");
    $stmt_total_agendadas->execute([$medico_id]);
    $consultas_agendadas = $stmt_total_agendadas->fetchColumn();


    // ==========================================
    // NOVAS MÉTRICAS SOLICITADAS (FILTRADAS PELO PERFIL)
    // ==========================================

    // 7. MÉTRICA 4: Quantidade de receitas já solicitadas por este perfil médico
    $stmt_count_receitas = $pdo->prepare("
        SELECT COUNT(*) 
        FROM receitas 
        WHERE medico_id = ?
    ");
    $stmt_count_receitas->execute([$medico_id]);
    $total_receitas = $stmt_count_receitas->fetchColumn();

    // 8. MÉTRICA 5: Quantidade de exames que o perfil solicitou (Pendentes de resultado)
    $stmt_count_exames = $pdo->prepare("
        SELECT COUNT(*) 
        FROM exames 
        WHERE medico_id = ? AND status = 'Pendente'
    ");
    $stmt_count_exames->execute([$medico_id]);
    $total_exames_solicitados = $stmt_count_exames->fetchColumn();

    // 9. MÉTRICA 6: Quantidade de laudos emitidos (Exames que já foram concluídos por este médico)
    $stmt_count_laudos = $pdo->prepare("
        SELECT COUNT(*) 
        FROM exames 
        WHERE medico_id = ? AND (status = 'Concluído' OR status = 'Concluido')
    ");
    $stmt_count_laudos->execute([$medico_id]);
    $total_laudos_emitidos = $stmt_count_laudos->fetchColumn();


    // 10. LISTAGEM: Próximas 5 Consultas Cronológicas
    $stmt_proximas = $pdo->prepare("
        SELECT c.data_consulta, c.horario AS hora, u.nome AS paciente, c.tipo_consulta AS tipo, c.status
        FROM consultas c
        JOIN pacientes p ON c.paciente_id = p.id
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE c.medico_id = ?
        ORDER BY c.data_consulta ASC, c.horario ASC 
        LIMIT 5
    ");
    $stmt_proximas->execute([$medico_id]);
    $proximas_consultas = $stmt_proximas->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro ao carregar dados do painel: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-container">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="assets/img/logo.png" alt="SALUS Logo">
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item active">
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
            <a href="exames.php" class="menu-item">
                <i class="fa-solid fa-mobile-screen-button"></i> <span>Exames</span>
            </a>
            <a href="receitas.php" class="menu-item">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> <span>Receitas</span>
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
                <div class="notification-icon">
                    <i class="fa-regular fa-bell"></i>
                    <span class="badge"></span>
                </div>
                <div class="user-profile">
                    <div class="user-info text-end">
                        <span class="user-name"><?= htmlspecialchars($medico_nome) ?></span>
                        <span class="user-crm">CRM: <?= htmlspecialchars($medico_crm) ?></span>
                    </div>
                    <div class="user-avatar">
                        <i class="fa-solid fa-user"></i>
                    </div>
                </div>
            </div>
        </header>

        <div class="content-body">
            <div class="dashboard-header">
                <h1>Dashboard</h1>
                <p>Resumo geral da sua atividade.</p>

                <div class="date-filter">
                    <span>Hoje</span>
                    <i class="fa-regular fa-calendar"></i>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-12 col-md-4">
                    <div class="metric-card">
                        <h3>Consultas Hoje</h3>
                        <div class="metric-value green"><?= $consultas_hoje ?></div>
                        <a href="agenda.php" class="metric-link">Ver agenda <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="metric-card">
                        <h3>Pacientes Atendidos</h3>
                        <div class="metric-value dark"><?= $pacientes_atendidos ?></div>
                        <a href="pacientes.php" class="metric-link">Ver pacientes <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="metric-card">
                        <h3>Consultas Agendadas</h3>
                        <div class="metric-value dark"><?= $consultas_agendadas ?></div>
                        <a href="agenda.php" class="metric-link">Ver agenda <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>

            <div class="appointments-section">
                <div class="section-title-container">
                    <h2>Próximas Consultas</h2>
                    <a href="agenda.php" class="view-all">Ver todas</a>
                </div>
                <div class="table-responsive">
                    <table class="table appointments-table align-middle">
                        <tbody>
                            <?php if (empty($proximas_consultas)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Nenhuma consulta agendada de momento.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($proximas_consultas as $consulta): ?>
                                    <tr>
                                        <td class="time-col"><?= htmlspecialchars($consulta['hora']) ?> hs</td>
                                        <td class="patient-col"><strong><?= htmlspecialchars($consulta['paciente']) ?></strong></td>
                                        <td class="type-col"><span class="text-muted"><?= htmlspecialchars($consulta['tipo']) ?></span></td>
                                        <td class="status-col text-end">
                                            <span class="badge-status <?= strtolower($consulta['status']) == 'confirmada' || strtolower($consulta['status']) == 'agendada' ? 'status-confirmed' : 'status-pending' ?>">
                                                <?= htmlspecialchars($consulta['status']) ?>
                                            </span>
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