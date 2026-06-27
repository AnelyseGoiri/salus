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

    // 3. CAPTURA O PACIENTE VIA URL (Sem travar a página caso não exista)
    $paciente_id = isset($_GET['paciente_id']) ? (int)$_GET['paciente_id'] : null;
    $paciente = null; // Inicializa como nulo

    // 4. SÓ BUSCA OS DADOS SE UM ID FOI PASSADO
    if ($paciente_id) {
        $stmt_paciente = $pdo->prepare("
            SELECT p.id AS paciente_id, u.nome, u.email, p.cpf, p.telefone, 
                   p.sexo AS genero, p.data_nascimento, p.alergias, p.doencas, p.medicacoes, p.observacoes
            FROM pacientes p
            JOIN usuarios u ON p.usuario_id = u.id
            WHERE p.id = ?
        ");
        $stmt_paciente->execute([$paciente_id]);
        $dados_paciente = $stmt_paciente->fetch(PDO::FETCH_ASSOC);

        if ($dados_paciente) {
            // Processa idade e dados de exibição
            $nascimento_cru = $dados_paciente['data_nascimento'];
            $idade = $nascimento_cru ? date_diff(date_create($nascimento_cru), date_create('today'))->y . ' anos' : 'Não informada';
            $data_nascimento_formatada = $nascimento_cru ? date('d/m/Y', strtotime($nascimento_cru)) : 'Não informado';

            // Gera iniciais para o avatar
            $nomes = explode(' ', trim($dados_paciente['nome']));
            $iniciais = strtoupper(substr($nomes[0], 0, 1) . (count($nomes) > 1 ? substr(end($nomes), 0, 1) : ''));

            // 5. BUSCA A ÚLTIMA CONSULTA
            $stmt_ultima = $pdo->prepare("
                SELECT data_consulta, tipo_consulta AS queixa, status AS diagnostico 
                FROM consultas 
                WHERE paciente_id = ? AND medico_id = ?
                ORDER BY data_consulta DESC, horario DESC 
                LIMIT 1
            ");
            $stmt_ultima->execute([$paciente_id, $medico_id]);
            $ultima_consulta = $stmt_ultima->fetch(PDO::FETCH_ASSOC);

            // Monta o array do paciente ativo
            $paciente = [
                "nome" => $dados_paciente['nome'],
                "id_codigo" => str_pad($dados_paciente['paciente_id'], 5, '0', STR_PAD_LEFT),
                "cpf" => $dados_paciente['cpf'] ?? '---',
                "idade" => $idade,
                "genero" => $dados_paciente['genero'] ?? 'Não informado',
                "iniciais" => $iniciais,
                "nascimento" => $data_nascimento_formatada,
                "telefone" => $dados_paciente['telefone'] ?? 'Não informado',
                "email" => $dados_paciente['email'],
                "endereco" => "Cadastrado no Perfil",
                "alergias" => !empty($dados_paciente['alergias']) ? $dados_paciente['alergias'] : 'Nenhuma declarada',
                "doencas" => !empty($dados_paciente['doencas']) ? $dados_paciente['doencas'] : 'Nenhuma declarada',
                "medicacoes" => !empty($dados_paciente['medicacoes']) ? $dados_paciente['medicacoes'] : 'Nenhuma declarada',
                "observacoes" => !empty($dados_paciente['observacoes']) ? $dados_paciente['observacoes'] : 'Sem observações adicionais.',
                "ultima_data" => $ultima_consulta ? date('d/m/Y', strtotime($ultima_consulta['data_consulta'])) : 'Sem histórico',
                "queixa" => $ultima_consulta['queixa'] ?? 'Nenhum registro anterior',
                "diagnostico" => $ultima_consulta['diagnostico'] ?? 'Nenhum registro anterior',
                "conduta" => "Acompanhamento clínico padrão"
            ];
        }
    }

} catch (PDOException $e) {
    die("Erro crítico ao carregar prontuário: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Prontuário</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/prontuarios.css">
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
            <a href="prontuario.php" class="menu-item active">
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
            
            <div class="mb-3">
                <a href="pacientes.php" class="btn-back-link">
                    <i class="fa-solid fa-arrow-left-long"></i> Voltar para pacientes
                </a>
            </div>

            <?php if ($paciente): ?>
                <div class="patient-profile-header mb-4">
                    <div class="patient-avatar-circle">
                        <?= htmlspecialchars($paciente['iniciais']) ?>
                    </div>
                    <div class="patient-headline-info">
                        <h2><?= htmlspecialchars($paciente['nome']) ?></h2>
                        <p>
                            <span>ID: <?= htmlspecialchars($paciente['id_codigo']) ?></span>
                            <span class="divider">|</span>
                            <span>CPF: <?= htmlspecialchars($paciente['cpf']) ?></span>
                            <span class="divider">|</span>
                            <span><?= htmlspecialchars($paciente['idade']) ?></span>
                            <span class="divider">|</span>
                            <span>Gênero: <?= htmlspecialchars($paciente['genero']) ?></span>
                        </p>
                    </div>
                </div>

                <div class="records-tabs mb-4">
                    <button class="tab-item active">Resumo</button>
                    <button class="tab-item">Histórico</button>
                    <button class="tab-item">Consultas</button>
                    <button class="tab-item">Exames</button>
                    <button class="tab-item">Receitas</button>
                    <button class="tab-item">Anexos</button>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-12 col-md-6">
                        <div class="info-block-card">
                            <h3>Informações Pessoais</h3>
                            <div class="info-row">
                                <span class="info-label">Data de nascimento:</span>
                                <span class="info-value"><?= htmlspecialchars($paciente['nascimento']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Telefone:</span>
                                <span class="info-value"><?= htmlspecialchars($paciente['telefone']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">E-mail:</span>
                                <span class="info-value"><?= htmlspecialchars($paciente['email']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Endereço:</span>
                                <span class="info-value text-wrap-address"><?= htmlspecialchars($paciente['endereco']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="info-block-card">
                            <h3>Informações Clínicas</h3>
                            <div class="info-row">
                                <span class="info-label">Alergias:</span>
                                <span class="info-value"><?= htmlspecialchars($paciente['alergias']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Doenças pré-existentes:</span>
                                <span class="info-value"><?= htmlspecialchars($paciente['doencas']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Medicações em uso:</span>
                                <span class="info-value"><?= htmlspecialchars($paciente['medicacoes']) ?></span>
                            </div>
                            <div class="info-row">
                                <span class="info-label">Observações:</span>
                                <span class="info-value"><?= htmlspecialchars($paciente['observacoes']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="info-block-card last-appointment-card mb-4">
                    <h3>Última Consulta</h3>
                    <div class="info-row inline-row mb-3">
                        <div>
                            <span class="info-label">Data:</span>
                            <span class="info-value"><?= htmlspecialchars($paciente['ultima_data']) ?></span>
                        </div>
                        <div class="ms-md-4">
                            <span class="info-label">Tipo/Queixa:</span>
                            <span class="info-value"><?= htmlspecialchars($paciente['queixa']) ?></span>
                        </div>
                    </div>
                    <div class="info-row mb-2">
                        <span class="info-label block-label">Status do Atendimento:</span>
                        <span class="info-value"><?= htmlspecialchars($paciente['diagnostico']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label block-label">Conduta médica recomendada:</span>
                        <span class="info-value"><?= htmlspecialchars($paciente['conduta']) ?></span>
                    </div>
                </div>

                <button class="btn btn-success btn-action-bottom w-100">
                    <i class="fa-solid fa-plus"></i> Iniciar Nova Consulta
                </button>

            <?php else: ?>
                <div class="text-center p-5 bg-white rounded-3 border" style="box-shadow: 0 4px 12px rgba(0,0,0,0.02); margin-top: 20px;">
                    <i class="fa-solid fa-folder-open d-block mb-3" style="font-size: 50px; color: #94a3b8;"></i>
                    <h4 style="font-weight: 600; color: #334155;">Nenhum prontuário selecionado</h4>
                    <p class="text-muted mb-4">Para visualizar os históricos médicos, acesse a listagem de pacientes e selecione o prontuário desejado.</p>
                    <a href="pacientes.php" class="btn btn-primary" style="border-radius: 8px; font-weight: 500; padding: 10px 20px; background-color: #0d6efd; border: none;">
                        <i class="fa-solid fa-user-group me-2"></i> Ir para Lista de Pacientes
                    </a>
                </div>
            <?php endif; ?>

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