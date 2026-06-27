<?php
session_start();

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

    // 3. TRATAMENTO DA DATA SELECIONADA (Dinâmica via GET ou assume o dia de Hoje)
    $data_banco = isset($_GET['data']) ? trim($_GET['data']) : date('Y-m-d');
    
    // Converte a data para exibir no topo da lista (padrão brasileiro DD/MM/AAAA)
    $data_selecionada = date('d/m/Y', strtotime($data_banco));

    // 4. BUSCA AS CONSULTAS REAIS DO DIA PARA ESTE MÉDICO
    $stmt_agenda = $pdo->prepare("
        SELECT c.horario AS hora, u.nome AS paciente, c.tipo_consulta AS tipo, c.status
        FROM consultas c
        JOIN pacientes p ON c.paciente_id = p.id
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE c.medico_id = ? AND c.data_consulta = ?
        ORDER BY c.horario ASC
    ");
    $stmt_agenda->execute([$medico_id, $data_banco]);
    $consultas_agenda = $stmt_agenda->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro crítico ao carregar a agenda: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Agenda de Consultas</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/agenda.css">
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
            <a href="agenda.php" class="menu-item active">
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
                        <span class="user-crm"><?= htmlspecialchars($medico_crm) ?></span>
                    </div>
                    <div class="user-avatar">
                        <i class="fa-solid fa-user"></i>
                    </div>
                </div>
            </div>
        </header>

        <div class="content-body">
            <div class="dashboard-header mb-4">
                <h1>Agenda de Consultas</h1>
                <p>Visualize e gerencie sua agenda.</p>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-4 col-xl-35">
                    <div class="calendar-wrapper">
                        <div class="calendar-header">
                            <button class="calendar-btn"><i class="fa-solid fa-chevron-left"></i></button>
                            <span class="calendar-month-year"><?= date('F Y', strtotime($data_banco)) ?></span>
                            <button class="calendar-btn"><i class="fa-solid fa-chevron-right"></i></button>
                        </div>
                        
                        <div class="calendar-weekdays">
                            <div>D</div><div>S</div><div>T</div><div>Q</div><div>Q</div><div>S</div><div>S</div>
                        </div>
                        
                        <div class="calendar-days">
                            <div class="day-num">1</div><div class="day-num">2</div><div class="day-num">3</div><div class="day-num">4</div><div class="day-num">5</div><div class="day-num">6</div><div class="day-num">7</div>
                            <div class="day-num">8</div><div class="day-num">9</div><div class="day-num">10</div><div class="day-num">11</div><div class="day-num">12</div><div class="day-num">13</div><div class="day-num">14</div>
                            <div class="day-num active"><?= date('d', strtotime($data_banco)) ?></div><div class="day-num">16</div><div class="day-num">17</div><div class="day-num">18</div><div class="day-num">19</div><div class="day-num">20</div><div class="day-num">21</div>
                            <div class="day-num">22</div><div class="day-num">23</div><div class="day-num">24</div><div class="day-num">25</div><div class="day-num">26</div><div class="day-num">27</div><div class="day-num">28</div>
                            <div class="day-num">29</div><div class="day-num">30</div>
                        </div>
                    </div>
                    
                    <a href="agenda.php" class="btn btn-light w-100 mt-3" style="border: 1px solid #e2e8f0; border-radius: 10px; font-weight: 500; padding: 10px;">
                        Voltar para Hoje
                    </a>
                </div>

                <div class="col-12 col-lg-8 col-xl-85">
                    <div class="agenda-list-header mb-3">
                        <h2>Consultas do dia <span><?= $data_selecionada ?></span></h2>
                        </div>

                    <div class="agenda-cards-container">
                        <?php if (count($consultas_agenda) > 0): ?>
                            <?php foreach ($consultas_agenda as $consulta): 
                                $hora_formatada = date('H:i', strtotime($consulta['hora']));
                                $status_classe = (mb_strtolower($consulta['status']) === 'confirmada' || mb_strtolower($consulta['status']) === 'aprovada') ? 'status-confirmed' : 'status-pending';
                            ?>
                                <div class="appointment-strip-card">
                                    <div class="time-box"><?= $hora_formatada ?></div>
                                    
                                    <div class="patient-details">
                                        <div class="patient-name"><?= htmlspecialchars($consulta['paciente']) ?></div>
                                        <div class="appointment-type"><?= htmlspecialchars($consulta['tipo']) ?></div>
                                    </div>
                                    
                                    <div class="card-actions-wrapper">
                                        <span class="badge-status <?= $status_classe ?>">
                                            <?= htmlspecialchars($consulta['status']) ?>
                                        </span>
                                        
                                        <button class="btn-action-trigger">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center p-5 text-muted bg-white rounded-3 border" style="box-shadow: 0 4px 12px rgba(0,0,0,0.01);">
                                <i class="fa-regular fa-calendar-xmark d-block mb-3" style="font-size: 40px; color: #cbd5e1;"></i>
                                Nenhuma consulta marcada para este dia.
                            </div>
                        <?php endif; ?>
                    </div>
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
