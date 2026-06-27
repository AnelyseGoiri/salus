<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SALUS | Solicitar Acesso</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; padding: 20px; }
        .register-card { background: #fff; padding: 40px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.02); border: 1px solid #eef2f6; max-width: 500px; width: 100%; }
        .input-box { display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 12px; height: 48px; padding: 0 16px; margin-bottom: 16px; background: #fff; }
        .input-box input, .input-box select { border: none; background: transparent; flex: 1; outline: none; font-size: 14px; color: #333; width: 100%; }
        .form-label-custom { font-size: 13px; font-weight: 600; color: #1e293b; display: block; margin-bottom: 6px; }
        .btn-register { background-color: #198754; color: white; height: 48px; border-radius: 12px; font-weight: 500; border: none; width: 100%; transition: background 0.2s; cursor: pointer; }
        .btn-register:hover { background-color: #136940; }
        
        /* Efeito de transição suave ao esconder/mostrar os blocos */
        .fade-toggle { transition: all 0.3s ease; }
    </style>
</head>
<body>

<div class="register-card">
    <div class="text-center mb-4">
        <div style="color: #198754; font-size: 32px; margin-bottom: 10px;"><i class="fa-solid fa-user-doctor"></i></div>
        <h2 style="font-weight: 700; color: #1e293b; font-size: 22px;">Solicitar Cadastro</h2>
        <p style="color: #64748b; font-size: 14px;">Selecione seu perfil de acesso para continuar com o cadastro na plataforma.</p>
    </div>

    <form action="salvar_cadastro.php" method="POST">
        
        <label class="form-label-custom">Quem é você?</label>
        <div class="input-group-custom input-box" style="border: 2px solid #198754;">
            <i class="fa-solid fa-users" style="color: #198754; margin-right: 12px;"></i>
            <select id="tipo_usuario" name="tipo_usuario" onchange="verificarPerfil()" style="font-weight: 600; color: #198754;">
                <option value="medico">Sou Médico / Profissional de Saúde</option>
                <option value="paciente">Sou Paciente</option>
            </select>
        </div>

        <div id="bloco_paciente" class="alert alert-warning p-4 d-none text-center fade-toggle" style="border-radius: 12px; background-color: #fffbeb; border: 1px solid #fef3c7;">
            <div style="font-size: 36px; color: #d97706;" class="mb-2"><i class="fa-solid fa-circle-info"></i></div>
            <h4 style="font-size: 16px; font-weight: 700; color: #92400e;">Aviso aos Pacientes</h4>
            <p class="m-0 mt-2" style="font-size: 14px; color: #b45309; line-height: 1.5;">
                O cadastro direto na plataforma é exclusivo para profissionais de saúde. <br>
                <strong style="color: #92400e;">Por favor, contate seu plano de saúde para cadastro e liberação de acessos.</strong>
            </p>
        </div>

        <div id="campos_medico" class="fade-toggle">
            <label class="form-label-custom">Nome Completo</label>
            <div class="input-group-custom input-box">
                <i class="fa-regular fa-user" style="color: #64748b; margin-right: 12px;"></i>
                <input type="text" name="nome" id="nome" placeholder="Dr. ou Dra. Nome Completo" required>
            </div>

            <label class="form-label-custom">Número do CRM</label>
            <div class="input-group-custom input-box">
                <i class="fa-solid fa-id-card" style="color: #64748b; margin-right: 12px;"></i>
                <input type="text" name="crm" id="crm" placeholder="Ex: CRM 123456" required>
            </div>

            <label class="form-label-custom">E-mail de Contato</label>
            <div class="input-group-custom input-box">
                <i class="fa-regular fa-envelope" style="color: #64748b; margin-right: 12px;"></i>
                <input type="email" name="email" id="email" placeholder="nome@exemplo.com" required>
            </div>

            <label class="form-label-custom">Especialidade Principal</label>
            <div class="input-group-custom input-box">
                <i class="fa-solid fa-stethoscope" style="color: #64748b; margin-right: 12px;"></i>
                <input type="text" name="especialidade" id="especialidade" placeholder="Ex: Clínica Médica" required>
            </div>

            <label class="form-label-custom">Defina sua Senha</label>
            <div class="input-group-custom input-box">
                <i class="fa-solid fa-lock" style="color: #64748b; margin-right: 12px;"></i>
                <input type="password" name="senha" id="senha" placeholder="Mínimo 6 caracteres" required>
            </div>

            <button type="submit" id="btn_enviar" class="btn-register mb-3">Enviar para Análise</button>
        </div>

        <a href="index.php" style="color: #64748b; font-size: 14px; text-decoration: none; display: block; text-align: center;" class="mt-2">Voltar para o login</a>
    </form>
</div>

<script>
function verificarPerfil() {
    const seletor = document.getElementById('tipo_usuario').value;
    const camposMedico = document.getElementById('campos_medico');
    const blocoPaciente = document.getElementById('bloco_paciente');
    
    // Inputs que precisam ter o atributo 'required' removido dinamicamente para o formulário não travar
    const inputsMedicos = ['nome', 'crm', 'email', 'especialidade', 'senha'];

    if (seletor === 'paciente') {
        // Esconde campos médicos e o botão, mostra aviso do plano de saúde
        camposMedico.classList.add('d-none');
        blocoPaciente.classList.remove('d-none');
        
        // Remove obrigatoriedade para conseguir navegar sem travar validações HTML5
        inputsMedicos.forEach(id => document.getElementById(id).removeAttribute('required'));
    } else {
        // Volta ao fluxo padrão do médico
        camposMedico.classList.remove('d-none');
        blocoPaciente.classList.add('d-none');
        
        // Devolve os campos obrigatórios
        inputsMedicos.forEach(id => document.getElementById(id).setAttribute('required', ''));
    }
}
</script>

</body>
</html>