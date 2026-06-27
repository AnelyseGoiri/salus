<?php
session_start();
require_once '../conexao.php';

// Segurança: Garante que apenas administradores acessem
$tipo_usuario = $_SESSION['usuario_tipo'] ?? $_SESSION['usuario_nivel'] ?? $_SESSION['tipo'] ?? '';
if (!isset($_SESSION['usuario_id']) || ($tipo_usuario !== 'admin' && $tipo_usuario !== 'administrador')) {
    header("Location: ../login/index.php");
    exit;
}

// BUSCA REAL: Pega todos os pacientes cadastrados trazendo Nome e Email da tabela usuarios
$stmt = $pdo->prepare("
    SELECT p.id, u.nome, u.email, p.cpf, p.telefone 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    ORDER BY u.nome ASC
");
$stmt->execute();
$pacientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Pacientes Cadastrados</title>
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
        .table-container { background: #ffffff; border-radius: 16px; padding: 24px; border: 1px solid #eef2f6; }
        .custom-table { width: 100%; }
        .custom-table thead th { font-size: 14px; font-weight: 600; color: #1e293b; border-bottom: 2px solid #f1f5f9; padding: 16px 12px; }
        .custom-table tbody td { padding: 16px 12px; font-size: 15px; color: #475569; vertical-align: middle; }
    </style>
</head>
<body>

<div class="admin-container">
    <aside class="sidebar">
        <div class="sidebar-brand"><i class="fa-solid fa-shield-halved"></i> <span>SALUS Admin</span></div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fa-solid fa-users-gear"></i> <span>Análise de Médicos</span></a>
            <a href="lista_pacientes.php" class="menu-item active"><i class="fa-solid fa-user-injured"></i> <span>Pacientes</span></a>
            <a href="cadastrar_paciente.php" class="menu-item"><i class="fa-solid fa-user-plus"></i> <span>Cadastrar Paciente</span></a>
            <div style="height: 1px; background-color: #e2e8f0; margin: 15px 16px;"></div>
            <a href="../login/index.php" class="menu-item logout"><i class="fa-solid fa-right-from-bracket"></i> <span>Sair do Painel</span></a>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <h2 style="font-size: 20px; font-weight: 600; color: #1e293b; margin: 0;">Base de Dados do Sistema</h2>
            <div style="font-size: 14px; color: #64748b; font-weight: 500;">Painel de Controle Real</div>
        </header>

        <div class="content-body">
            <div class="mb-4">
                <h1 style="font-size: 28px; font-weight: 700; color: #1e293b;">Pacientes Cadastrados</h1>
                <p style="color: #64748b; margin: 0;">Lista de todos os utilizadores registados como pacientes no sistema SALUS.</p>
            </div>

            <div class="table-container">
                <?php if (empty($pacientes)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-users-slash mb-3" style="font-size: 40px;"></i>
                        <p class="m-0">Nenhum paciente cadastrado no sistema até o momento.</p>
                    </div>
                <?php else: ?>
                   <table class="table custom-table m-0">
    <thead>
        <tr>
            <th>Paciente</th>
            <th>CPF</th>
            <th>Telefone</th>
            <th class="text-end">Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($pacientes as $paciente): ?>
        <tr>
            <td>
                <strong style="color: #1e293b; display: block;"><?= htmlspecialchars($paciente['nome']) ?></strong>
                <span style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($paciente['email']) ?></span>
            </td>
            <td><?= htmlspecialchars($paciente['cpf']) ?></td>
            <td><?= htmlspecialchars($paciente['telefone'] ?? 'Não informado') ?></td>
            <td class="text-end">
                <a href="editar_paciente.php?id=<?= $paciente['id'] ?>" class="btn btn-sm btn-outline-success" style="border-radius: 8px;">
                    <i class="fa-solid fa-user-pen me-1"></i> Editar
                </a>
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