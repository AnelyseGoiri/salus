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

    // 3. BUSCA TODOS OS PACIENTES PARA O DROPDOWN DE FILTRO/SOLICITAÇÃO
    $stmt_dropdown = $pdo->query("
        SELECT p.id, u.nome 
        FROM pacientes p
        JOIN usuarios u ON p.usuario_id = u.id
        ORDER BY u.nome ASC
    ");
    $pacientes_dropdown = $stmt_dropdown->fetchAll(PDO::FETCH_ASSOC);

    // 4. TRATAMENTO DE FILTRO POR PACIENTE (Via formulário GET)
    $filtro_paciente = isset($_GET['paciente_id']) && $_GET['paciente_id'] !== '' ? (int)$_GET['paciente_id'] : null;

    // 5. BUSCA OS EXAMES REAIS FILTRADOS OBRIGATORIAMENTE PELO PERFIL LOGADO
    $sql_exames = "
        SELECT 
            e.id, 
            e.paciente_id, 
            u.nome AS paciente_nome, 
            e.nome_exame AS nome, 
            e.data_solicitacao AS data, 
            e.status, 
            e.arquivo_path AS arquivo
        FROM exames e
        JOIN pacientes p ON e.paciente_id = p.id
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE e.medico_id = ?
    ";
    
    $params = [$medico_id]; // Primeiro parâmetro obrigatório é o ID do médico logado

    if ($filtro_paciente) {
        $sql_exames .= " AND e.paciente_id = ? ";
        $params[] = $filtro_paciente;
    }

    $sql_exames .= " ORDER BY e.data_solicitacao DESC, e.id DESC";
    
    $stmt_exames = $pdo->prepare($sql_exames);
    $stmt_exames->execute($params);
    $dados_exames = $stmt_exames->fetchAll(PDO::FETCH_ASSOC);

    // 6. FORMATAÇÃO DOS EXAMES E LAUDOS PARA O SEU HTML
    $exames = [];
    foreach ($dados_exames as $item) {
        // Define dinamicamente a classe CSS do badge baseado no status do banco
        $badge_class = 'status-pending';
        $status_atual = mb_strtolower($item['status'] ?? '');

        if ($status_atual === 'concluído' || $status_atual === 'concluido') {
            $badge_class = 'status-completed'; // Trata visualmente como Laudo Concluído
        } elseif ($status_atual === 'cancelado') {
            $badge_class = 'status-canceled'; 
        }

        $exames[] = [
            "id" => $item['id'],
            "paciente_id" => $item['paciente_id'],
            "paciente_nome" => $item['paciente_nome'], 
            "nome" => $item['nome'],
            "data" => !empty($item['data']) ? date('d/m/Y', strtotime($item['data'])) : '---',
            "status" => $item['status'] ?? 'Pendente',
            "badge_class" => $badge_class,
            "arquivo" => $item['arquivo']
        ];
    }

} catch (PDOException $e) {
    // Tratamento seguro para evitar tela branca caso a tabela possua alguma divergência momentânea
    $exames = [];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Exames</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/exames.css">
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
            <a href="exames.php" class="menu-item active"><i class="fa-solid fa-mobile-screen-button"></i> <span>Exames</span></a>
            <a href="receitas.php" class="menu-item"><i class="fa-solid fa-arrow-right-from-bracket"></i> <span>Receitas</span></a>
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
                <h1>Exames</h1>
                <p>Solicite e acompanhe exames dos seus pacientes.</p>
            </div>

            <div class="filter-action-bar mb-4">
                <div class="dropdown-wrapper">
                    <label for="selectPaciente" class="form-label-custom">Paciente</label>
                    <select id="selectPaciente" class="form-select custom-select">
                        <?php foreach ($pacientes_dropdown as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= (isset($_GET['paciente_id']) && (int)$_GET['paciente_id'] === (int)$p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <a href="novo_exame.php" class="btn btn-success btn-new-exam align-self-end">
                    <i class="fa-solid fa-plus"></i> Novo exame
                </a>
            </div>

            <div class="exams-tabs mb-4">
                <button class="tab-item active" id="tabPendentes" onclick="mudarAba('Pendente')">Pendentes</button>
                <button class="tab-item" id="tabConcluidos" onclick="mudarAba('Concluído')">Concluídos</button>
            </div>

            <div class="exams-table-container">
                <div class="table-responsive">
                    <table class="table exams-table align-middle">
                        <thead>
                            <tr>
                                <th>Exame</th>
                                <th>Data Solicitação</th>
                                <th>Status</th>
                                <th class="text-end" style="padding-right: 20px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tabelaExames">
                            <?php if (empty($exames)): ?>
                                <tr class="sem-dados-row">
                                    <td colspan="4" class="text-center text-muted p-4">Nenhum exame encontrado para os critérios selecionados.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($exames as $exame): ?>
                                    <tr data-paciente="<?= $exame['paciente_id'] ?>" data-status="<?= htmlspecialchars($exame['status']) ?>">
                                        <td class="exam-name-cell"><?= htmlspecialchars($exame['nome']) ?></td>
                                        <td><?= htmlspecialchars($exame['data']) ?></td>
                                        <td>
                                            <span class="status-badge <?= $exame['badge_class'] ?>">
                                                <?php if (trim(mb_strtolower($exame['status'])) === 'pendente'): ?>
                                                    <i class="fa-regular fa-clock me-1"></i>
                                                <?php else: ?>
                                                    <i class="fa-solid fa-check me-1"></i>
                                                <?php endif; ?>
                                                <?= htmlspecialchars($exame['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-2 justify-content-end w-100" style="padding-right: 12px;">
                                                <?php if (trim(mb_strtolower($exame['status'])) === 'pendente'): ?>
                                                    <span class="btn-table-action-disabled" title="Aguardando Resultado (Pendente)">
                                                        <i class="fa-solid fa-hourglass-half fa-spin text-warning"></i>
                                                    </span>
                                                <?php else: ?>
                                                    
                                                    <?php if (!empty($exame['arquivo'])): ?>
                                                        <a href="<?= htmlspecialchars($exame['arquivo']) ?>" target="_blank" class="btn-table-action btn-view" title="Visualizar Resultado do Exame">
                                                            <i class="fa-regular fa-eye"></i>
                                                        </a>
                                                        <button type="button" class="btn-table-action btn-delete-file border-0 bg-transparent" title="Excluir Arquivo Anexado" onclick="excluirAnexo(<?= $exame['id'] ?>)">
                                                            <i class="fa-regular fa-trash-can"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <form action="upload_anexo.php" method="POST" enctype="multipart/form-data" class="m-0 upload-ajax-form">
                                                            <input type="hidden" name="exame_id" value="<?= $exame['id'] ?>">
                                                            <label class="btn-table-action btn-upload" title="Anexar Arquivo (PNG, JPG, PDF)">
                                                                <input type="file" name="anexo_exame" accept=".png, .jpg, .jpeg, .pdf" onchange="processarUploadAutomatico(this)" style="display: none;">
                                                                <i class="fa-solid fa-paperclip"></i>
                                                            </label>
                                                        </form>
                                                    <?php endif; ?>

                                                <?php endif; ?>
                                            </div>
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

    let abaSelecionada = 'Pendente';

    function mudarAba(status) {
        abaSelecionada = status;
        document.getElementById('tabPendentes').classList.toggle('active', status === 'Pendente');
        document.getElementById('tabConcluidos').classList.toggle('active', status === 'Concluído');
        filtrarDadosExame();
    }

    function filtrarDadosExame() {
        const idPaciente = document.getElementById('selectPaciente').value;
        const linhasTabela = document.querySelectorAll('#tabelaExames tr:not(.sem-dados-row)');
        let visiveis = 0;

        linhasTabela.forEach(linha => {
            const linhaPacienteID = linha.getAttribute('data-paciente');
            const linhaStatus = linha.getAttribute('data-status');

            // Ignora diferenças de caixa alta/baixa na comparação do status javascript
            if (linhaPacienteID == idPaciente && linhaStatus.toLowerCase() === abaSelecionada.toLowerCase()) {
                linha.style.display = "";
                visiveis++;
            } else {
                linha.style.display = "none";
            }
        });

        // Trata exibição visual caso não filtre nenhuma linha correspondente
        const linhaSemDados = document.querySelector('.sem-dados-row');
        if (linhaSemDados) {
            linhaSemDados.style.display = visiveis === 0 ? "" : "none";
        }
    }

    document.getElementById('selectPaciente').addEventListener('change', filtrarDadosExame);
    document.addEventListener('DOMContentLoaded', filtrarDadosExame);

    function processarUploadAutomatico(inputElement) {
        if (!inputElement.files || inputElement.files.length === 0) return;

        const formulario = inputElement.closest('form');
        const dadosForm = new FormData(formulario);

        fetch('upload_anexo.php', {
            method: 'POST',
            body: dadosForm
        })
        .then(res => res.json())
        .then(resultado => {
            if (resultado.sucesso) {
                window.location.reload();
            } else {
                alert(resultado.erro || "Falha ao realizar o upload do arquivo.");
            }
        })
        .catch(err => {
            console.error("Erro no Upload:", err);
            alert("Ocorreu um erro ao enviar seu anexo.");
        });
    }

    function excluirAnexo(exameId) {
        if (!confirm("Tem certeza que deseja excluir o arquivo anexado a este exame?")) return;

        const formData = new FormData();
        formData.append('exame_id', exameId);
        formData.append('acao', 'excluir');

        fetch('upload_anexo.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(resultado => {
            if (resultado.sucesso) {
                window.location.reload();
            } else {
                alert(resultado.erro || "Falha ao excluir o arquivo.");
            }
        })
        .catch(err => {
            console.error("Erro na exclusão:", err);
            alert("Ocorreu um erro ao excluir o anexo.");
        });
    }
</script>
</body>
</html>