document.addEventListener("DOMContentLoaded", () => {
    // ─── Preview da foto ao selecionar ────────────────────
    const inputFoto = document.getElementById("perfil-imagem");
    const avatarImg = document.querySelector(".perfil-avatar");
    const avatarIniciais = document.querySelector(".perfil-avatar-iniciais");

    if (inputFoto) {
        inputFoto.addEventListener("change", (e) => {
            const file = e.target.files[0];

            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    // Se já tem <img>, só troca o src
                    if (avatarImg) {
                        avatarImg.src = event.target.result;
                    } else if (avatarIniciais) {
                        // Se tinha só iniciais, substitui por img
                        const novaImg = document.createElement("img");
                        novaImg.className = "perfil-avatar";
                        novaImg.src = event.target.result;
                        novaImg.alt = "Foto do perfil";
                        avatarIniciais.replaceWith(novaImg);
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
