<?php
// 1. Inicia a sessão
session_start();

// 2. Simula os dados que o seu arquivo 'autenticar.php' colocaria na sessão após o login
$_SESSION['usuario_id']  = 1;
$_SESSION['usuario_nome'] = 'Dr. Carlos';
$_SESSION['usuario_crm']  = 'CRM 123456';

// 3. Redireciona automaticamente para o dashboard logado
header("Location: dashboard.php");
exit;