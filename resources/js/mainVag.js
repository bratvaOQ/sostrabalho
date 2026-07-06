document.addEventListener("DOMContentLoaded", () => {
    console.log("JS Vagas carregado");

    // ─── Botão "Ver detalhes" ──────────────────────────────
    document.querySelectorAll(".btn-detalhes").forEach((btn) => {
        btn.addEventListener("click", () => {
            const id = btn.dataset.id;
            const detalhes = document.getElementById(`detalhes-${id}`);

            if (
                detalhes.style.display === "none" ||
                detalhes.style.display === ""
            ) {
                detalhes.style.display = "block";
                btn.textContent = "Ocultar detalhes";
            } else {
                detalhes.style.display = "none";
                btn.textContent = "Ver detalhes";
            }
        });
    });

    // ─── Botão "Candidatar-se" ─────────────────────────────
    document.querySelectorAll(".btn-candidatar").forEach((btn) => {
        btn.addEventListener("click", () => {
            const vagaCard = btn.closest(".vaga-card");

            if (!vagaCard.querySelector(".status-candidatura")) {
                const status = document.createElement("span");
                status.className = "status-candidatura";
                status.textContent = "✓ Candidatura enviada!";
                vagaCard.querySelector(".vaga-actions").appendChild(status);

                btn.disabled = true;
                btn.style.opacity = "0.6";
                btn.style.cursor = "not-allowed";
            }
        });
    });
});
