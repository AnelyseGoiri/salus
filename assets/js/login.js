document.addEventListener("DOMContentLoaded", () => {

    // ==========================
    // MOSTRAR / OCULTAR SENHA
    // ==========================

    const botaoSenha = document.getElementById("mostrarSenha");
    const campoSenha = document.getElementById("senha");

    if (botaoSenha && campoSenha) {

        const icone = botaoSenha.querySelector("i");

        botaoSenha.addEventListener("click", () => {

            const mostrando = campoSenha.type === "text";

            campoSenha.type = mostrando ? "password" : "text";

            if (mostrando) {

                icone.classList.remove("fa-eye-slash");
                icone.classList.add("fa-eye");

            } else {

                icone.classList.remove("fa-eye");
                icone.classList.add("fa-eye-slash");

            }

        });

    }


    // ==========================
    // EFEITO DE FOCO NOS CAMPOS
    // ==========================

    const grupos = document.querySelectorAll(".input-group");

    grupos.forEach(grupo => {

        const input = grupo.querySelector(".form-control");

        if (!input) return;

        input.addEventListener("focus", () => {

            grupo.classList.add("focused");

        });

        input.addEventListener("blur", () => {

            grupo.classList.remove("focused");

        });

    });

});