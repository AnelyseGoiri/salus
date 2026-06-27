<?php
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';

// 1. Garante que apenas o Administrador acessa esta página
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] !== 'admin') {
    header("Location: ../login/index.php");
    exit;
}

// 2. BUSCA TODOS OS MÉDICOS DO BANCO QUE ESTÃO PENDENTES OU ANALISADOS
// Ajustado de 'Room_or_Especialidades' para 'especialidades'
$stmt_solicitacoes = $pdo->query("
    SELECT u.id AS usuario_id, u.nome, u.email, u.ativo, m.crm, esp.nome AS especialidade
    FROM usuarios u
    JOIN medicos m ON m.usuario_id = u.id
    JOIN especialidades esp ON m.especialidade_id = esp.id
    WHERE u.tipo = 'medico'
    ORDER BY u.id DESC
");
$solicitacoes = $stmt_solicitacoes->fetchAll(PDO::FETCH_ASSOC);

// 3. CONTAGENS REAIS PARA OS CARDS DO PAINEL

// Conta o total de Pacientes cadastrados no banco
$stmt_count_pacientes = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'paciente'");
$total_pacientes = $stmt_count_pacientes->fetchColumn();

// Conta o total de Médicos Pendentes (tipo médico e ativo = 0)
$stmt_count_pendentes = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'medico' AND ativo = 0");
$total_pendentes = $stmt_count_pendentes->fetchColumn();

// Conta o total de Médicos Ativos/Aprovados (tipo médico e ativo = 1)
$stmt_count_ativos = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'medico' AND ativo = 1");
$total_ativos = $stmt_count_ativos->fetchColumn();

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Painel do Administrador</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; color: #333; }
        .admin-container { display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: #fff; border-right: 1px solid #eef2f6; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; }
        .sidebar-brand { padding: 24px; font-weight: 700; color: #117947; font-size: 24px; display: flex; align-items: center; gap: 10px; }
        .sidebar-menu { display: flex; flex-direction: column; padding: 10px 14px; gap: 4px; }
        .menu-item { display: flex; align-items: center; padding: 12px 16px; color: #64748b; text-decoration: none; font-weight: 500; font-size: 15px; border-radius: 12px; }
        .menu-item i { width: 24px; font-size: 18px; margin-right: 12px; }
        .menu-item.active, .menu-item:hover { background-color: #eef8f3; color: #117947; }
        .menu-item.logout:hover { background-color: #fef2f2; color: #dc2626; }
        .main-content { flex: 1; margin-left: 260px; display: flex; flex-direction: column; }
        .topbar { height: 75px; background: #fff; padding: 0 40px; display: flex; align-items: center; border-bottom: 1px solid #eef2f6; justify-content: space-between; }
        .content-body { padding: 40px; }
        .stat-card { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #eef2f6; display: flex; align-items: center; gap: 20px; height: 100%; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
        .icon-pending { background-color: #fff7ed; color: #f97316; }
        .icon-approved { background-color: #f0fdf4; color: #16a34a; }
        .icon-patients { background-color: #e6f4ea; color: #117947; }
        .stat-info h3 { font-size: 24px; font-weight: 700; color: #1e293b; margin: 0; }
        .stat-info p { color: #64748b; margin: 0; font-size: 14px; }
        .stat-info .stat-link { font-size: 12px; color: #117947; text-decoration: none; font-weight: 500; display: inline-block; margin-top: 4px; }
        .table-container { background: #ffffff; border-radius: 16px; padding: 24px; border: 1px solid #eef2f6; }
        .custom-table { width: 100%; }
        .custom-table thead th { font-size: 14px; font-weight: 600; color: #1e293b; border-bottom: 2px solid #f1f5f9; padding: 16px 12px; }
        .custom-table tbody td { padding: 20px 12px; font-size: 15px; color: #475569; vertical-align: middle; }
        .status-badge { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 6px 16px; font-size: 13px; font-weight: 500; border-radius: 30px; }
        .status-pending { background-color: #fff7ed; color: #f97316; border: 1px solid #ffedd5; }
        .status-approved { background-color: #f0fdf4; color: #16a34a; border: 1px solid #dcfce7; }
        .status-rejected { background-color: #fef2f2; color: #dc2626; border: 1px solid #fee2e2; }
        .btn-action { padding: 8px 16px; font-size: 13px; font-weight: 500; border-radius: 8px; border: none; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>

<div class="admin-container">
    <aside class="sidebar">
    <div class="sidebar-brand"><i class="fa-solid fa-shield-halved"></i> <span>SALUS Admin</span></div>
    <nav class="sidebar-menu">
        <a href="dashboard.php" class="menu-item active"><i class="fa-solid fa-users-gear"></i> <span>Análise de Médicos</span></a>
        
        <a href="lista_pacientes.php" class="menu-item"><i class="fa-solid fa-user-injured"></i> <span>Pacientes</span></a>
        
        <a href="cadastrar_paciente.php" class="menu-item"><i class="fa-solid fa-user-plus"></i> <span>Cadastrar Paciente</span></a>
        <div style="height: 1px; background-color: #e2e8f0; margin: 15px 16px;"></div>
        <a href="../login/index.php" class="menu-item logout"><i class="fa-solid fa-right-from-bracket"></i> <span>Sair do Painel</span></a>
    </nav>
</aside>

    <main class="main-content">
        <header class="topbar">
            <h2 style="font-size: 20px; font-weight: 600; color: #1e293b; margin: 0;">Gestão de Acessos Profissionais</h2>
            <div style="font-size: 14px; color: #64748b; font-weight: 500;">Painel de Controle Real</div>
        </header>

        <div class="content-body">
            <div class="mb-4">
                <h1 style="font-size: 28px; font-weight: 700; color: #1e293b;">Solicitações de Cadastro</h1>
                <p style="color: #64748b; margin: 0;">Aprove ou recuse a entrada dos médicos que se cadastraram no sistema.</p>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-12 col-sm-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon icon-patients"><i class="fa-solid fa-user-injured"></i></div>
                        <div class="stat-info">
                            <h3><?= $total_pacientes ?></h3>
                            <p>Pacientes Cadastrados</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon icon-pending"><i class="fa-solid fa-hourglass-half"></i></div>
                        <div class="stat-info">
                            <h3><?= $total_pendentes ?></h3>
                            <p>Cadastros Pendentes</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon icon-approved"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="stat-info">
                            <h3><?= $total_ativos ?></h3>
                            <p>Médicos Ativos</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-container">
                <?php if (empty($solicitacoes)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-folder-open mb-3" style="font-size: 40px;"></i>
                        <p class="m-0">Nenhuma solicitação de médico realizada até o momento.</p>
                    </div>
                <?php else: ?>
                    <table class="table custom-table m-0">
    <thead>
        <tr>
            <th>Médico</th>
            <th>CRM</th>
            <th>Especialidade</th>
            <th>Status</th>
            <th class="text-end">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($solicitacoes as $medico): ?>
        <tr>
            <td>
                <strong style="color: #1e293b; display: block;"><?= htmlspecialchars($medico['nome']) ?></strong>
                <span style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($medico['email']) ?></span>
            </td>
            <td><?= htmlspecialchars($medico['crm']) ?></td>
            <td><?= htmlspecialchars($medico['especialidade']) ?></td>
            <td>
                <?php if ($medico['ativo'] == 1): ?>
                    <span class="badge bg-success-subtle text-success p-2" style="border-radius: 20px;">✓ Aprovado</span>
                <?php elseif ($medico['ativo'] == 2): // Exemplo se você usar 2 para recusado ?>
                    <span class="badge bg-danger-subtle text-danger p-2" style="border-radius: 20px;">✕ Recusado</span>
                <?php else: ?>
                    <span class="badge bg-warning-subtle text-warning p-2" style="border-radius: 20px;">⟳ Pendente</span>
                <?php endif; ?>
            </td>
            <td class="text-end">
                <?php if ($medico['ativo'] == 0): // SÓ MOSTRA OS BOTÕES SE ESTIVER PENDENTE ?>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="processar_medico.php?acao=aprovar&id=<?= $medico['usuario_id'] ?>" class="btn btn-sm btn-success" style="border-radius: 8px; font-weight: 500;">
                            <i class="fa-solid fa-check me-1"></i> Aceitar
                        </a>
                        <a href="processar_medico.php?acao=recusar&id=<?= $medico['usuario_id'] ?>" class="btn btn-sm btn-outline-danger" style="border-radius: 8px; font-weight: 500;">
                            <i class="fa-solid fa-xmark me-1"></i> Recusar
                        </a>
                    </div>
                <?php else: ?>
                    <span class="text-muted" style="font-size: 14px;">Concluído</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

</body>
</html>