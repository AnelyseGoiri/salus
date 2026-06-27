<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login/index.php");
    exit;
}

$medico_nome  = $_SESSION['usuario_nome'] ?? 'Dr. Carlos';
$medico_crm   = $_SESSION['usuario_crm'] ?? 'CRM 123456';
$medico_email = $_SESSION['usuario_email'] ?? 'carlos.medico@salus.com.br';
$medico_esp   = $_SESSION['usuario_especialidade'] ?? 'Clínica Médica';

// Mensagem de sucesso fake caso o formulário seja enviado
$mensagem_sucesso = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensagem_sucesso = true;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Meu Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/perfil.css">
</head>
<body>

<div class="dashboard-container">
    
    <aside class="sidebar">
        <div class="sidebar-brand"><img src="assets/img/logo.png" alt="SALUS Logo"></div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><i class="fa-solid fa-house"></i> <span>Início</span></a>
            <a href="agenda.php" class="menu-item"><i class="fa-regular fa-calendar-days"></i> <span>Agenda</span></a>
            <a href="pacientes.php" class="menu-item"><i class="fa-solid fa-user-group"></i> <span>Pacientes</span></a>
            <a href="prontuarios.php" class="menu-item"><i class="fa-regular fa-file-lines"></i> <span>Prontuários</span></a>
            <a href="exames.php" class="menu-item"><i class="fa-solid fa-mobile-screen-button"></i> <span>Exames</span></a>
            <a href="receitas.php" class="menu-item"><i class="fa-solid fa-prescription-bottle-medical"></i> <span>Receitas</span></a>
            <a href="relatorios.php" class="menu-item"><i class="fa-regular fa-file-lines"></i> <span>Relatórios</span></a>
            <a href="perfil.php" class="menu-item active"><i class="fa-regular fa-user"></i> <span>Perfil</span></a>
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
                <h1>Meu Perfil</h1>
                <p>Gerencie suas credenciais profissionais e informações de contato.</p>
            </div>

            <?php if ($mensagem_sucesso): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 mb-4" role="alert" style="border-radius: 12px; background-color: #dcfce7; color: #16a34a; font-weight: 500;">
                    <i class="fa-solid fa-circle-check me-2"></i> Perfil atualizado com sucesso! (Modo de Demonstração)
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-12 col-lg-4">
                    <div class="profile-card text-center p-4">
                        <div class="profile-avatar-giant mx-auto mb-3">
                            <i class="fa-solid fa-user-doctor"></i>
                        </div>
                        <h2 class="profile-name-title"><?= htmlspecialchars($medico_nome) ?></h2>
                        <span class="badge badge-esp mb-3"><?= htmlspecialchars($medico_esp) ?></span>
                        <hr class="my-3" style="border-color: #e2e8f0;">
                        <div class="text-start profile-mini-details">
                            <p><strong><i class="fa-solid fa-id-card me-2 text-secondary"></i> Registro:</strong> <?= htmlspecialchars($medico_crm) ?></p>
                            <p class="m-0"><strong><i class="fa-solid fa-building me-2 text-secondary"></i> Clínica:</strong> Unidade Central SALUS</p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-8">
                    <div class="profile-settings-box p-4">
                        <h3 class="box-title mb-4">Informações Profissionais</h3>
                        
                        <form action="perfil.php" method="POST">
                            <div class="row g-3">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label-custom">Nome Completo</label>
                                    <input type="text" class="form-control custom-input" value="<?= htmlspecialchars($medico_nome) ?>" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label-custom">E-mail de Contato</label>
                                    <input type="email" class="form-control custom-input" value="<?= htmlspecialchars($medico_email) ?>" required>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label-custom">Número do CRM</label>
                                    <input type="text" class="form-control custom-input" value="<?= htmlspecialchars($medico_crm) ?>" disabled style="background-color: #f1f5f9; cursor: not-allowed;">
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label-custom">Especialidade Principal</label>
                                    <input type="text" class="form-control custom-input" value="<?= htmlspecialchars($medico_esp) ?>" required>
                                </div>
                                <div class="col-12">
                                    <hr class="my-3" style="border-color: #e2e8f0;">
                                    <h3 class="box-title mb-3" style="font-size: 16px;">Segurança</h3>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label-custom">Nova Senha</label>
                                    <input type="password" class="form-control custom-input" placeholder="••••••••">
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label-custom">Confirmar Nova Senha</label>
                                    <input type="password" class="form-control custom-input" placeholder="••••••••">
                                </div>
                            </div>

                            <div class="text-end mt-4">
                                <button type="submit" class="btn btn-success btn-save-profile">
                                    <i class="fa-solid fa-floppy-disk me-2"></i> Salvar Alterações
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelector('.toggle-sidebar')?.addEventListener('click', () => {
        document.querySelector('.sidebar').classList.toggle('active');
    });
</script>
</body>
</html>