<?php
session_start();
// Conecta ao banco de dados usando o caminho absoluto do projeto
require_once $_SERVER['DOCUMENT_ROOT'] . '/salus/conexao.php';

// 1. Segurança: Garante que apenas o Admin logado pode rodar esse script
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] !== 'admin') {
    header("Location: ../login/index.php");
    exit;
}

// 2. Captura os parâmetros enviados pela URL (ex: ?acao=aprovar&id=5)
$acao = $_GET['acao'] ?? null;
$usuario_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if ($acao && $usuario_id) {
    try {
        if ($acao === 'aprovar') {
            // Mudar ativo para 1 significa permitir que o médico faça login
            $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 1 WHERE id = ? AND tipo = 'medico'");
            $stmt->execute([$usuario_id]);
        } 
        elseif ($acao === 'recusar') {
            // Mudar ativo para 2 (ou outro número) para marcar como recusado/bloqueado
            $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 2 WHERE id = ? AND tipo = 'medico'");
            $stmt->execute([$usuario_id]);
        }

        // Redireciona de volta para o dashboard com uma flag de sucesso
        header("Location: dashboard.php?sucesso=1");
        exit;

    } catch (Exception $e) {
        die("Erro ao processar a solicitação: " . $e->getMessage());
    }
} else {
    // Se tentarem acessar o arquivo sem passar os dados, joga de volta pro painel
    header("Location: dashboard.php");
    exit;
}