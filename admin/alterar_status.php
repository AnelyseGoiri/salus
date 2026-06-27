<?php
session_start();

if (isset($_GET['id']) && isset($_GET['acao'])) {
    $id = (int)$_GET['id'];
    $acao = $_GET['acao'];

    if (isset($_SESSION['solicitacoes_medicos'])) {
        foreach ($_SESSION['solicitacoes_medicos'] as &$medico) {
            if ($medico['id'] === $id) {
                if ($acao === 'aprovar') {
                    $medico['status'] = 'Aprovado';
                } elseif ($acao === 'recusar') {
                    $medico['status'] = 'Recusado';
                }
                break;
            }
        }
    }
}

header("Location: dashboard.php");
exit;