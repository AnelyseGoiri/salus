<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');

// 1. CONEXÃO COM O BANCO DE DADOS
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';

if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Acesso não autorizado.");
}

$id_usuario_logado = $_SESSION['usuario_id'];

try {
    // 2. BUSCA O MEDICO_ID REAL COM BASE NO USUARIO_ID DA SESSÃO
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

    // 3. CAPTURA OS DADOS DO FORMULÁRIO
$paciente_id  = isset($_POST['paciente_id']) ? (int)$_POST['paciente_id'] : 0;    $tipo_receita = $_POST['tipo_receita'] ?? 'Receituário';
    $medicamentos = $_POST['medicamentos'] ?? '';

    // 4. BUSCA O PACIENTE NO BANCO DE DADOS
    $stmt_paciente = $pdo->prepare("
        SELECT u.nome, p.cpf, p.data_nascimento AS nascimento 
        FROM pacientes p
        JOIN usuarios u ON p.usuario_id = u.id
        WHERE p.id = ?
    ");
    $stmt_paciente->execute([$paciente_id]);
    $paciente = $stmt_paciente->fetch(PDO::FETCH_ASSOC);

    if (!$paciente) {
        die("Paciente não encontrado no sistema.");
    }

    // 5. CÁLCULO DA IDADE (Fica 100% limpo se não houver data válida no cadastro)
    $idade = ''; 
    if (!empty($paciente['nascimento']) && $paciente['nascimento'] !== '0000-00-00') {
        $data_nasc = new DateTime($paciente['nascimento']);
        $hoje = new DateTime();
        $calculo_idade = $data_nasc->diff($hoje)->y;
        
        if ($calculo_idade > 0) {
            $idade = $calculo_idade . ' anos';
        }
    }

    $data_receita_formatada = date('d/m/Y'); // Para exibição no HTML/PDF
    $data_banco = date('Y-m-d');            // Para salvar na tabela `data_receita`
    $validade_banco = date('Y-m-d', strtotime('+30 days')); // Validade padrão de 30 dias

    // Monta o texto descritivo unindo o Tipo e os Medicamentos para a coluna `descricao`
    $descricao_completa = "[" . $tipo_receita . "]\n" . $medicamentos;

    // 6. SALVA O REGISTRO NA SUA TABELA 'receitas' USANDO AS COLUNAS REAIS DA IMAGEM
    $stmt_salvar = $pdo->prepare("
        INSERT INTO receitas (paciente_id, medico_id, descricao, data_receita, validade) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt_salvar->execute([
        $paciente_id, 
        $medico_id, 
        $descricao_completa, 
        $data_banco, 
        $validade_banco
    ]);

} catch (PDOException $e) {
    die("Erro crítico ao processar e salvar a receita: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Receita Médica - <?= htmlspecialchars($paciente['nome']) ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 40px;
            background-color: #f1f5f9;
        }
        .sheet {
            background: white;
            min-width: 600px;
            max-width: 800px;
            margin: 0 auto;
            padding: 50px;
            border-radius: 8px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #198754;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #198754;
        }
        .logo-sub {
            font-size: 11px;
            color: #64748b;
            text-transform: uppercase;
        }
        .title-receita {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 30px;
            text-transform: uppercase;
        }
        .paciente-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 40px;
            font-size: 15px;
        }
        .prescription-box {
            min-height: 300px;
            font-size: 16px;
            line-height: 1.6;
            white-space: pre-line;
            color: #334155;
            margin-bottom: 40px;
        }
        .date-section {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 6px;
        }
        .footer-signature {
            text-align: center;
            margin-top: 50px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 20px;
            width: 300px;
            margin-left: auto;
        }
        .medico-nome {
            font-size: 16px;
            font-weight: bold;
        }
        .medico-crm {
            font-size: 13px;
            color: #64748b;
        }
        
        @media print {
            body { background: white; padding: 0; }
            .sheet { box-shadow: none; padding: 0; width: 100%; max-width: 100%; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="text-center mb-4" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" class="btn-print" style="padding: 10px 20px; background: #198754; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; display: inline-flex; align-items: center; gap: 8px; margin: 0 auto;">
            <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='white' class='bi bi-printer' viewBox='0 0 16 16'>
                <path d='M2.5 8a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z'/>
                <path d='M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zM4 3a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2H4V3zm1 5a2 2 0 0 0-2 2v1H2a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1v-1a2 2 0 0 0-2-2H5zm7 2v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-3h8z'/>
            </svg>
            Imprimir / Guardar em PDF
        </button>
    </div>

    <div class="sheet">
        <div class="header">
            <div class="logo">SALUS</div>
            <div class="logo-sub">Plataforma de Saúde Integrada</div>
        </div>

        <div class="title-receita"><?= htmlspecialchars($tipo_receita) ?></div>

        <div class="paciente-box">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td><strong>Nome:</strong> <?= htmlspecialchars($paciente['nome']) ?></td>
                    <td>
                        <?php if (!empty($idade)): ?>
                            <strong>Idade:</strong> <?= $idade ?>
                        <?php endif; ?>
                    </td>
                    <td style="text-align: right;"><strong>CPF:</strong> <?= htmlspecialchars($paciente['cpf'] ?? '---') ?></td>
                </tr>
            </table>
        </div>

        <div class="prescription-box"><?= htmlspecialchars($medicamentos) ?></div>

        <div class="date-section">
            Emissão: <?= $data_receita_formatada ?>
        </div>

        <div class="footer-signature">
            <div class="medico-nome"><?= htmlspecialchars($medico_nome) ?></div>
            <div class="medico-crm"><?= htmlspecialchars($medico_crm) ?></div>
        </div>
    </div>

    <script>
        window.onload = function() { window.print(); }
    </script>
</body>
</html>