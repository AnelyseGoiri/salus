<?php
session_start();

// 1. Conexão real com o banco de dados
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';
$admin_email = "admin@salus.com.br";
$admin_senha = "admin123";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $senha = trim($_POST['senha']);

    // ==========================================
    // 1. LOGIN DO ADMINISTRADOR (Fixo por código)
    // ==========================================
    if ($email === $admin_email && $senha === $admin_senha) {
        $_SESSION['usuario_id'] = 999;
        $_SESSION['usuario_nome'] = "Administrador Central";
        $_SESSION['usuario_nivel'] = "admin";
        $_SESSION['usuario_tipo'] = "admin";
        header("Location: ../admin/dashboard.php");
        exit;
    }

    // ==========================================
    // 2. CONSULTA REAL NO BANCO DE DADOS (Pacientes e Médicos)
    // ==========================================
    $stmt = $pdo->prepare("SELECT id, nome, email, senha, tipo, ativo FROM usuarios WHERE email = ? AND ativo = 1");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    // Se o usuário existir e a senha criptografada for matematicamente compatível:
    if ($usuario && password_verify($senha, $usuario['senha'])) {
        
        // Configura as variáveis globais de sessão baseadas no banco de dados
        $_SESSION['usuario_id']    = $usuario['id'];
        $_SESSION['usuario_nome']  = $usuario['nome'];
        $_SESSION['usuario_nivel'] = $usuario['tipo']; 
        $_SESSION['usuario_tipo']  = $usuario['tipo']; 

        // ------------------------------------------
        // FLUXO DO PACIENTE
        // ------------------------------------------
        if ($usuario['tipo'] === 'paciente') {
            // Busca dados específicos adicionais da tabela 'pacientes'
            $stmt_paciente = $pdo->prepare("SELECT id, cpf FROM pacientes WHERE usuario_id = ?");
            $stmt_paciente->execute([$usuario['id']]);
            $dados_paciente = $stmt_paciente->fetch(PDO::FETCH_ASSOC);

            // COMPATIBILIDADE: Define tanto a chave geral quanto a chave que o dashboard do paciente exige
            $_SESSION['paciente_id'] = $dados_paciente['id'] ?? $usuario['id'];
            $_SESSION['usuario_cpf'] = $dados_paciente['cpf'] ?? '';
            
            header("Location: ../dashboard_paciente.php");
            exit;
        }
        
        // ------------------------------------------
        // FLUXO DO MÉDICO
        // ------------------------------------------
        if ($usuario['tipo'] === 'medico') {
            // Busca dados adicionais específicos da tabela 'medicos' e 'especialidades'
            $stmt_medico = $pdo->prepare("
                SELECT m.id, m.crm, esp.nome AS especialidade 
                FROM medicos m
                JOIN especialidades esp ON m.especialidade_id = esp.id
                WHERE m.usuario_id = ?
            ");
            $stmt_medico->execute([$usuario['id']]);
            $dados_medico = $stmt_medico->fetch(PDO::FETCH_ASSOC);

            $_SESSION['medico_id'] = $dados_medico['id'] ?? $usuario['id'];
            $_SESSION['usuario_crm'] = $dados_medico['crm'] ?? '';
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_especialidade'] = $dados_medico['especialidade'] ?? '';
            
            header("Location: ../dashboard.php"); 
            exit;
        }
    }

    // Se não encontrou o e-mail, se a conta está inativa ou se a senha está errada
    header("Location: index.php?erro=1");
    exit;
}
?>