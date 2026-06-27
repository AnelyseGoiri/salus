<?php
session_start();

// Define o fuso horário para o Brasil
date_default_timezone_set('America/Sao_Paulo');

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login/index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paciente_id = $_POST['paciente_id'] ?? '';
    $nome_exame  = trim($_POST['nome_exame'] ?? '');
    
    if (!empty($paciente_id) && !empty($nome_exame)) {
        
        // Se a sessão não existir, inicializa
        if (!isset($_SESSION['lista_exames'])) {
            $_SESSION['lista_exames'] = [];
        }

        // Cria o novo exame com a data atual (26/06/2026)
        $novo_exame = [
            "paciente_id" => (int)$paciente_id,
            "nome"        => $nome_exame,
            "data"        => date('d/m/Y'), // Gera dinamicamente a data de hoje
            "status"      => "Pendente",
            "badge_class" => "status-pending",
            "acao"        => "view"
        ];

        array_unshift($_SESSION['lista_exames'], $novo_exame);
    }
}

header("Location: exames.php");
exit;