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

    // Definição das variáveis com fallback (evita o erro de Undefined Variable)
    $medico_id   = $dados_medico['medico_id'] ?? 0;
    $medico_nome = $dados_medico['medico_nome'] ?? 'Médico';
    $medico_crm  = $dados_medico['crm'] ?? 'CRM não informado';

    // 3. BUSCA OS PACIENTES CADASTRADOS (Corrigido para p.cpf e usando a variável garantida)
    $stmt_pacientes = $pdo->prepare("
        SELECT p.id AS paciente_id, u.nome, p.cpf, p.telefone, MAX(c.data_consulta) AS ultima_consulta
        FROM consultas c
        JOIN pacientes p ON c.paciente_id = p.id
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE c.medico_id = ?
        GROUP BY p.id
        ORDER BY u.nome ASC
    ");
    $stmt_pacientes->execute([$medico_id]);
    $pacientes = $stmt_pacientes->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro crítico ao carregar pacientes: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Pacientes</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/pacientes.css">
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
            <a href="pacientes.php" class="menu-item active">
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
                <h1>Pacientes</h1>
                <p>Consulte e gerencie seus pacientes.</p>
            </div>

            <div class="action-bar mb-4">
                <div class="search-wrapper">
                    <input type="text" id="inputBusca" class="form-control search-input" placeholder="Buscar paciente...">
                    <i class="fa-solid fa-magnifying-glass search-icon"></i>
                </div>
            </div>

            <div class="patients-table-container">
                <div class="table-responsive">
                    <table class="table patients-table align-middle">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>CPF</th>
                                <th>Telefone</th>
                                <th>Última Consulta</th>
                                <th class="text-end">Ações</th>
                            </tr>
                        </thead>
                        
                        <tbody id="tabelaPacientes">
                            <?php if (count($pacientes) > 0): ?>
                                <?php foreach ($pacientes as $paciente): 
                                    $data_formatada = $paciente['ultima_consulta'] ? date('d/m/Y', strtotime($paciente['ultima_consulta'])) : 'Sem consultas';
                                    $telefone_limpo = $paciente['telefone'] ?? 'Não informado';
                                ?>
                                    <tr>
                                        <td class="patient-name-cell"><?= htmlspecialchars($paciente['nome']) ?></td>
                                        <td><?= htmlspecialchars($paciente['cpf'] ?? '---') ?></td>
                                        <td><?= htmlspecialchars($telefone_limpo) ?></td>
                                        <td><?= $data_formatada ?></td>
                                        <td class="text-end action-buttons-cell">
                                            <a href="prontuario.php?paciente_id=<?= $paciente['paciente_id'] ?>" class="btn btn-sm btn-light text-primary" style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 12px;" title="Ver Prontuário">
                                                <i class="fa-regular fa-eye" style="font-size: 16px;"></i> Ver Prontuário
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center p-5 text-muted">
                                        <i class="fa-solid fa-user-slash d-block mb-3" style="font-size: 35px; color: #cbd5e1;"></i>
                                        Nenhum paciente vinculado ao seu histórico de consultas.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="pagination-container mt-4">
                    <nav>
                        <ul class="pagination justify-content-center align-items-center">
                            <li class="page-item disabled">
                                <a class="page-link" href="#"><i class="fa-solid fa-chevron-left"></i></a>
                            </li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item disabled">
                                <a class="page-link" href="#"><i class="fa-solid fa-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>

        </div>
    </main>
</div>

<script>
    // Toggle para mobile menu
    document.querySelector('.toggle-sidebar')?.addEventListener('click', () => {
        document.querySelector('.sidebar').classList.toggle('active');
    });

    // Sistema básico de filtragem dinâmica por digitação na tabela
    document.getElementById('inputBusca')?.addEventListener('keyup', function() {
        let busca = this.value.toLowerCase();
        let linhas = document.querySelectorAll('#tabelaPacientes tr');
        
        linhas.forEach(linha => {
            let nomeCell = linha.querySelector('.patient-name-cell');
            if(nomeCell) {
                let nome = nomeCell.textContent.toLowerCase();
                linha.style.display = nome.includes(busca) ? '' : 'none';
            }
        });
    });
</script>
</body>
</html>