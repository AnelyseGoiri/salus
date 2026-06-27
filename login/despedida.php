<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="3;url=index.php">
    <title>SALUS | Até Breve</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8fafc;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }
        .logout-card {
            background: #ffffff;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.02);
            border: 1px solid #eef2f6;
            max-width: 450px;
            width: 100%;
        }
        .icon-box {
            width: 80px;
            height: 80px;
            background-color: #eef8f3;
            color: #198754;
            font-size: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        h1 {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
        }
        p {
            color: #64748b;
            font-size: 15px;
        }
        .loader-bar {
            height: 4px;
            width: 100%;
            background-color: #e2e8f0;
            border-radius: 2px;
            overflow: hidden;
        }
        .loader-progress {
            height: 100%;
            width: 0;
            background-color: #198754;
            animation: loading 3s linear forwards;
        }
        @keyframes loading {
            to { width: 100%; }
        }
    </style>
</head>
<body>

<div class="logout-card text-center">
    <div class="icon-box mx-auto mb-4 animate__animated animate__zoomIn">
        <i class="fa-solid fa-right-from-bracket"></i>
    </div>
    
    <h1 class="mb-2">Sessão Encerrada</h1>
    <p class="mb-4">Obrigado por utilizar o SALUS.<br><strong class="text-dark">Até breve!</strong></p>
    
    <div class="loader-bar mb-2">
        <div class="loader-progress"></div>
    </div>
    <span class="text-muted" style="font-size: 12px;">Redirecionando para a tela de login...</span>
</div>

<script>
    // Garantia via JS caso o meta refresh falhe no navegador
    setTimeout(function() {
        window.location.href = 'index.php';
    }, 3000);
</script>

</body>
</html>