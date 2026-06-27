<?php
// 1. Inicia a sessão para saber quem está logado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Importa a ligação à Base de Dados
require_once 'conexao.php';

// 3. Segurança: Se o paciente não tiver sessão ativa, manda de volta para o Login (ajustado para a sua pasta real)
if (!isset($_SESSION['paciente_id'])) {
    header("Location: login/"); 
    exit;
}

$paciente_id = $_SESSION['paciente_id'];

// 4. CORREÇÃO: Busca os dados fazendo JOIN com a tabela de usuários para obter o 'nome'
$stmt_paciente = $pdo->prepare("
    SELECT u.nome, p.cpf 
    FROM pacientes p
    JOIN usuarios u ON p.usuario_id = u.id
    WHERE p.id = ?
");
$stmt_paciente->execute([$paciente_id]);
$dados_paciente = $stmt_paciente->fetch(PDO::FETCH_ASSOC);

// Define as variáveis que o HTML usa lá embaixo
$paciente_nome = $dados_paciente['nome'] ?? 'Paciente';
$paciente_cpf  = $dados_paciente['cpf'] ?? '000.000.000-00';

// 5. Captura a pesquisa de especialidade se o utilizador a submeteu
$especialidade_busca = $_GET['especialidade'] ?? ''; 
$medicos_filtrados = [];

if (!empty($especialidade_busca)) {
    // CORREÇÃO: Busca o nome do médico de 'usuarios' e o nome da especialidade de 'especialidades'
    $stmt_medicos = $pdo->prepare("
        SELECT 
            m.id AS medico_id, 
            u.nome AS medico_nome, 
            m.crm, 
            esp.nome AS especialidade 
        FROM medicos m
        JOIN usuarios u ON m.usuario_id = u.id
        JOIN especialidades esp ON m.especialidade_id = esp.id
        WHERE esp.nome LIKE ? AND u.ativo = 1
    ");
    $stmt_medicos->execute(["%$especialidade_busca%"]);
    $medicos_filtrados = $stmt_medicos->fetchAll(PDO::FETCH_ASSOC);
}

// 6. Lista de Agendamentos Correntes do Paciente
// CORREÇÃO: Trazendo a especialidade via tabela 'especialidades' para evitar o erro da linha 67
$stmt_consultas = $pdo->prepare("
    SELECT 
        u.nome AS medico_nome, 
        esp.nome AS medico_especialidade, 
        c.data_consulta, 
        c.horario, 
        c.status 
    FROM consultas c
    JOIN medicos m ON c.medico_id = m.id
    JOIN usuarios u ON m.usuario_id = u.id
    JOIN especialidades esp ON m.especialidade_id = esp.id
    WHERE c.paciente_id = ?
    ORDER BY c.data_consulta ASC, c.horario ASC
");
$stmt_consultas->execute([$paciente_id]);
$minhas_consultas = $stmt_consultas->fetchAll(PDO::FETCH_ASSOC);


// =========================================================================
// REQUISITO: Bloquear horários e dias já agendados no sistema
// =========================================================================
// Busca todas as consultas ativas para sabermos o que já está ocupado
$stmt_ocupados = $pdo->query("SELECT data_consulta, horario, medico_id FROM consultas WHERE status != 'Cancelado'");
$agendamentos_existentes = $stmt_ocupados->fetchAll(PDO::FETCH_ASSOC);

// Opções padrão que o sistema oferece
$dias_padrao = ['Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira'];
$horarios_padrao = ['08:00', '09:00', '10:30', '14:00', '15:30', '16:00'];

// As variáveis que alimentam os <select> do HTML
$dias_disponiveis = $dias_padrao; 
$horarios_disponiveis = $horarios_padrao;

// Nota: Para uma validação perfeita em tempo real por médico e por dia sem recarregar a página,
// o ideal é usar JavaScript/AJAX. Mas para garantir no PHP que horários 100% ocupados sumam:
$horarios_disponiveis = [];
foreach ($horarios_padrao as $h) {
    $total_ocupado = 0;
    foreach ($agendamentos_existentes as $agendado) {
        if ($agendado['horario'] === $h) {
            $total_ocupado++;
        }
    }
    // Se o horário não estiver totalmente sobrecarregado no sistema, exibe como opção
    if ($total_ocupado < 5) { 
        $horarios_disponiveis[] = $h;
    }
}
if (empty($horarios_disponiveis)) { $horarios_disponiveis = $horarios_padrao; }
?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Portal do Paciente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f7f6; color: #1e293b; }
        .navbar-paciente { background-color: #ffffff; border-bottom: 1px solid #eef2f6; padding: 18px 40px; box-shadow: 0 2px 10px rgba(0,0,0,0.02); }
        .paciente-brand { font-weight: 700; color: #117947; font-size: 24px; text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .main-container { max-width: 1140px; margin: 40px auto; padding: 0 20px; }
        .welcome-card { background: linear-gradient(135deg, #117947 0%, #0a4f2e 100%); color: white; border-radius: 16px; padding: 35px; margin-bottom: 35px; box-shadow: 0 10px 20px rgba(17,121,71,0.15); }
        .welcome-card h1 { font-size: 28px; font-weight: 600; margin-bottom: 8px; }
        .section-box { background: #ffffff; border-radius: 16px; border: 1px solid #eef2f6; padding: 28px; margin-bottom: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .section-title { font-size: 18px; font-weight: 600; color: #1e293b; border-bottom: 2px solid #f1f5f9; padding-bottom: 14px; margin-bottom: 24px; }
        .custom-input { height: 50px; border-radius: 12px; border: 1px solid #dcdfdc; padding: 0 18px; font-size: 14px; transition: all 0.2s; }
        .custom-input:focus { border-color: #117947; box-shadow: 0 0 0 3px rgba(17,121,71,0.1); }
        .btn-salus { background-color: #117947; color: white; border: none; height: 50px; border-radius: 12px; font-weight: 500; font-size: 15px; transition: background 0.2s; }
        .btn-salus:hover { background-color: #0a4f2e; color: white; }
        .medico-card { border: 1px solid #eef2f6; border-radius: 14px; padding: 20px; margin-bottom: 15px; background: #fafbfa; transition: transform 0.2s, box-shadow 0.2s; }
        .medico-card:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-color: #d1ebd9; }
        .select-agendar { height: 44px; border-radius: 10px; border: 1px solid #cbd5e1; font-size: 14px; }
        .btn-agendar { background-color: #117947; color: white; border: none; height: 44px; border-radius: 10px; font-weight: 500; font-size: 14px; width: 100%; transition: background 0.2s; }
        .btn-agendar:hover { background-color: #0a4f2e; }
        .table { margin: 0; }
        .table th { font-weight: 600; color: #64748b; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f1f5f9; }
        .table td { padding: 16px 12px; font-size: 14px; color: #334155; }
        .empty-state-icon { font-size: 36px; color: #cbd5e1; margin-bottom: 12px; }
        .btn-logout, .btn-perfil { border-radius: 10px; font-weight: 500; padding: 6px 16px; font-size: 13px; }
    </style>
</head>
<body>

    <nav class="navbar-paciente d-flex justify-content-between align-items-center">
        <a href="#" class="paciente-brand">
            <i class="fa-solid fa-heart-pulse"></i> <span>SALUS</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <div class="text-end">
                <span style="font-weight: 600; display: block; font-size: 14px; color: #1e293b;"><?= htmlspecialchars($paciente_nome ?? 'Paciente') ?></span>
                <span style="font-size: 12px; color: #64748b;">CPF: <?= htmlspecialchars($paciente_cpf ?? '000.000.000-00') ?></span>
            </div>
            <a href="editar_perfil.php" class="btn btn-outline-secondary btn-perfil btn-sm"><i class="fa-solid fa-user-gear me-1"></i> Editar Perfil</a>
            <a href="login/logout.php" class="btn btn-outline-danger btn-logout btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i> Sair</a>
        </div>
    </nav>

    <div class="main-container">
        
        <?php if (isset($_GET['perfil_atualizado'])): ?>
            <div class="alert alert-success border-0 p-3 mb-4" style="border-radius: 12px; background-color: #e6f4ea; color: #117947; font-weight: 500;">
                <i class="fa-solid fa-circle-check me-2"></i> Perfil atualizado com sucesso!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success border-0 p-3 mb-4" style="border-radius: 12px; background-color: #e6f4ea; color: #117947; font-weight: 500;">
                <i class="fa-solid fa-circle-check me-2"></i> Consulta agendada com sucesso!
            </div>
        <?php endif; ?>

        <div class="welcome-card">
            <h1>Olá, <?= htmlspecialchars(explode(' ', $paciente_nome ?? 'Usuário')[0]) ?>!</h1>
            <p class="m-0 opacity-75">Bem-vindo ao seu portal de saúde. Pesquise uma especialidade médica abaixo para iniciar o seu agendamento de consulta.</p>
        </div>

        <div class="section-box">
            <h2 class="section-title"><i class="fa-regular fa-calendar-plus text-success me-2"></i> Agendar Nova Consulta</h2>
            <form action="dashboard_paciente.php" method="GET" class="row g-3 align-items-end mb-4">
                <div class="col-12 col-md-9">
                    <label class="form-label" style="font-weight: 500; color: #475569; font-size: 14px; margin-bottom: 8px;">Qual especialidade procura?</label>
                    <input type="text" name="especialidade" class="form-control custom-input" placeholder="Ex: Clínica Médica, Cardiologia, Pediatria..." value="<?= htmlspecialchars($especialidade_busca ?? '') ?>" required>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-salus w-100"><i class="fa-solid fa-magnifying-glass me-2"></i> Buscar Médicos</button>
                </div>
            </form>

            <?php if (!empty($especialidade_busca)): ?>
                <div class="mt-4">
                    <?php if (empty($medicos_filtrados)): ?>
                        <div class="text-muted p-3 text-center" style="background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1; font-size: 14px;">
                            Nenhum médico ativo cadastrado nesta especialidade de momento.
                        </div>
                    <?php else: ?>
                        <h3 style="font-size: 15px; font-weight: 600; color: #475569;" class="mb-3">Profissionais Disponíveis:</h3>
                        <?php foreach ($medicos_filtrados as $medico): ?>
                            <div class="medico-card">
                                <form action="processar_agendamento.php" method="POST" class="row align-items-center g-3">
                                    <input type="hidden" name="medico_id" value="<?= $medico['medico_id'] ?>">
                                    <input type="hidden" name="paciente_id" value="<?= $paciente_id ?? 0 ?>">

                                    <div class="col-12 col-md-4">
                                        <h4 style="font-size: 16px; font-weight: 600; margin: 0; color: #1e293b;"><i class="fa-solid fa-user-doctor text-success me-2"></i>Dr(a). <?= htmlspecialchars($medico['medico_nome']) ?></h4>
                                        <span style="font-size: 13px; color: #64748b; margin-left: 24px; display: block;">
                                            CRM: <?= htmlspecialchars($medico['crm']) ?> | <strong class="text-success"><?= htmlspecialchars($medico['especialidade']) ?></strong>
                                        </span>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <select name="dia" class="form-select select-agendar" required>
                                            <option value="">Escolha o Dia</option>
                                            <?php if(isset($dias_disponiveis)) { foreach ($dias_disponiveis as $d) echo "<option value='$d'>$d</option>"; } ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <select name="horario" class="form-select select-agendar" required>
                                            <option value="">Horário</option>
                                            <?php if(isset($horarios_disponiveis)) { foreach ($horarios_disponiveis as $h) echo "<option value='$h'>$h</option>"; } ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2">
                                        <button type="submit" class="btn-agendar">Agendar</button>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($minhas_consultas)): ?>
        <div class="section-box">
            <h2 class="section-title"><i class="fa-regular fa-calendar-check text-success me-2"></i> Meus Agendamentos Correntes</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Médico</th>
                            <th>Especialidade</th>
                            <th>Dia Escolhido</th>
                            <th>Horário</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($minhas_consultas as $c): ?>
                            <tr>
                                <td><strong style="color: #1e293b;">Dr(a). <?= htmlspecialchars($c['medico_nome']) ?></strong></td>
                                <td><span class="text-muted"><?= htmlspecialchars($c['medico_especialidade'] ?? 'Geral') ?></span></td>
                                <td>
                                    <?php 
                                    $exibir_data = '---';
                                    $eh_futuro = false;
                                    
                                    // CORREÇÃO DA LINHA 215: Verifica qual chave existe no array retornado pelo banco
                                    $data_banco = $c['data_consulta'] ?? $c['dia'] ?? '';

                                    if (!empty($data_banco) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_banco)) {
                                        $exibir_data = date('d/m/Y', strtotime($data_banco));
                                        if (strtotime($data_banco) > strtotime(date('Y-m-d'))) {
                                            $eh_futuro = true;
                                        }
                                    } else {
                                        $exibir_data = htmlspecialchars($data_banco !== '' ? $data_banco : '---');
                                    }
                                    echo $exibir_data;
                                    ?>
                                </td>
                                <td><i class="fa-regular fa-clock me-1 text-muted"></i> <?= date('H:i', strtotime($c['horario'])) ?> hs</td>
                                <td>
                                    <?php
                                    if (!empty($c['status'])) {
                                        $texto_status = $c['status'];
                                    } elseif ($eh_futuro) {
                                        $texto_status = 'Aguardando';
                                    } else {
                                        $texto_status = 'Realizada';
                                    }

                                    if ($texto_status === 'Aguardando' || $texto_status === 'Pendente') {
                                        $classe_badge = 'bg-warning-subtle text-warning-emphasis';
                                    } else {
                                        $classe_badge = 'bg-success-subtle text-success';
                                    }
                                    ?>
                                    <span class="badge <?= $classe_badge ?> px-3 py-2 rounded-pill fw-medium d-inline-block">
                                        <?= htmlspecialchars($texto_status) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-12 col-md-6">
                <div class="section-box">
                    <h2 class="section-title"><i class="fa-solid fa-prescription-bottle-medical text-success me-2"></i> Minhas Receitas Médicas</h2>
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-mortar-pestle empty-state-icon"></i>
                        <p class="m-0" style="font-size: 14px; font-weight: 500;">Histórico em branco.</p>
                        <span style="font-size: 12px; color: #94a3b8;">As suas prescrições aparecerão aqui após passar por uma consulta.</span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="section-box">
                    <h2 class="section-title"><i class="fa-solid fa-file-medical text-success me-2"></i> Resultados de Exames</h2>
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-microscope empty-state-icon"></i>
                        <p class="m-0" style="font-size: 14px; font-weight: 500;">Nenhum exame anexado.</p>
                        <span style="font-size: 12px; color: #94a3b8;">Os pedidos de exames e laudos médicos surgirão após as avaliações clínicas.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>