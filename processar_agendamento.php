<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['medico_id'])) {
    $medico_id   = (int)$_POST['medico_id'];
    $paciente_id = (int)$_POST['paciente_id'];
    $dia         = $_POST['dia']; // Certifique-se que o input do HTML envia no formato YYYY-MM-DD
    $horario     = $_POST['horario'];

    try {
        // Correção aqui: Alterado de 'dia' para 'data_consulta' para bater com o seu banco de dados
        $stmt = $pdo->prepare("
            INSERT INTO consultas (medico_id, paciente_id, data_consulta, horario, status) 
            VALUES (?, ?, ?, ?, 'Agendada')
        ");
        $stmt->execute([$medico_id, $paciente_id, $dia, $horario]);

        header("Location: dashboard_paciente.php?sucesso=1");
        exit;
        
    } catch (PDOException $e) {
        die("Erro ao salvar o agendamento: " . $e->getMessage());
    }
}