<?php
session_start();
header('Content-Type: application/json');

// 1. Bloqueio de segurança essencial
if (!isset($_SESSION['usuario_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'erro' => 'Operação não autorizada.']);
    exit;
}

$exame_index = $_POST['exame_index'] ?? null;
$acao = $_POST['acao'] ?? 'upload';

// 2. Validação básica comum: precisa do índice do exame
if ($exame_index === null || !isset($_SESSION['lista_exames'][$exame_index])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Exame não encontrado ou índice inválido.']);
    exit;
}

// ==========================================
// ROTA 1: LÓGICA DE EXCLUSÃO
// ==========================================
if ($acao === 'excluir') {
    $caminho_arquivo = $_SESSION['lista_exames'][$exame_index]['arquivo'];
    
    // Remove o arquivo físico da pasta do servidor de forma segura
    if (!empty($caminho_arquivo) && file_exists($caminho_arquivo)) {
        unlink($caminho_arquivo);
    }
    
    // Limpa a referência na sessão para voltar a ser NULL
    $_SESSION['lista_exames'][$exame_index]['arquivo'] = null;
    
    echo json_encode(['sucesso' => true]);
    exit;
}

// ==========================================
// ROTA 2: LÓGICA DE UPLOAD
// ==========================================
if (!isset($_FILES['anexo_exame'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Nenhum arquivo foi enviado.']);
    exit;
}

$arquivo = $_FILES['anexo_exame'];
$extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
$formatos_validos = ['png', 'jpg', 'jpeg', 'pdf'];

if (!in_array($extensao, $formatos_validos)) {
    echo json_encode(['sucesso' => false, 'erro' => 'Extensão proibida! Envie apenas PNG, JPG ou PDF.']);
    exit;
}

$pasta_destino = 'uploads/resultados/';
if (!is_dir($pasta_destino)) {
    mkdir($pasta_destino, 0777, true);
}

$novo_nome_arquivo = uniqid('laudo_') . '.' . $extensao;
$caminho_final = $pasta_destino . $novo_nome_arquivo;

if (move_uploaded_file($arquivo['tmp_name'], $caminho_final)) {
    $_SESSION['lista_exames'][$exame_index]['arquivo'] = $caminho_final;
    echo json_encode(['sucesso' => true, 'caminho' => $caminho_final]);
    exit;
}

echo json_encode(['sucesso' => false, 'erro' => 'Erro interno ao mover arquivo no servidor.']);