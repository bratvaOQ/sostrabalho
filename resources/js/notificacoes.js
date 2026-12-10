document.addEventListener("DOMContentLoaded", () => {
    const btnNotif = document.getElementById("btn-notificacoes");
    const dropdown = document.getElementById("dropdown-notif");
    const badge = document.getElementById("badge-notif");
    const body = document.getElementById("dropdown-notif-body");

    if (!btnNotif) return;

    // Atualiza contador
    function atualizarContador() {
        fetch("/notificacoes/contador")
            .then((r) => r.json())
            .then((data) => {
                if (data.count > 0) {
                    badge.textContent = data.count > 99 ? "99+" : data.count;
                    badge.style.display = "inline-block";
                } else {
                    badge.style.display = "none";
                }
            })
            .catch(() => {});
    }

    // Carrega últimas notificações
    function carregarUltimas() {
        fetch("/notificacoes/ultimas")
            .then((r) => r.json())
            .then((notificacoes) => {
                if (!notificacoes || notificacoes.length === 0) {
                    const vazio = document.createElement("p");
                    vazio.className = "dropdown-vazio";
                    vazio.textContent = "Nenhuma notificação";
                    body.replaceChildren(vazio);
                    return;
                }

                const items = notificacoes.map((n) => {
                    const link = document.createElement("a");
                    let safeHref = "#";
                    try {
                        const parsed = new URL(n.link || "#", location.href);
                        if (
                            parsed.origin === location.origin &&
                            ["http:", "https:"].includes(parsed.protocol)
                        ) {
                            safeHref = parsed.href;
                        }
                    } catch (_) {}

                    link.href = safeHref;
                    link.className = `notif-item ${Number(n.lida) === 0 ? "nao-lida" : ""}`;
                    link.dataset.id = String(Number(n.id) || 0);

                    const icon = document.createElement("span");
                    icon.className = "notif-icone";
                    icon.textContent = String(n.icone || "🔔");
                    const content = document.createElement("div");
                    content.className = "notif-conteudo";
                    const message = document.createElement("p");
                    message.className = "notif-mensagem";
                    message.textContent = String(n.mensagem || "");
                    const time = document.createElement("span");
                    time.className = "notif-tempo";
                    time.textContent = String(n.tempo || "");
                    content.append(message, time);
                    link.append(icon, content);
                    return link;
                });
                body.replaceChildren(...items);
            })
            .catch(() => {
                const erro = document.createElement("p");
                erro.className = "dropdown-vazio";
                erro.textContent = "Erro ao carregar";
                body.replaceChildren(erro);
            });
    }

    // ✨ Marca todas como lidas ao ABRIR o dropdown
    function marcarTodasComoLidas() {
        fetch("/notificacoes/marcar-todas-lidas", {
            method: "POST",
            headers: {
                "X-CSRF-TOKEN": document.querySelector(
                    'meta[name="csrf-token"]',
                )?.content,
                Accept: "application/json",
            },
        })
            .then(() => {
                atualizarContador();
            })
            .catch(() => {});
    }

    // Toggle dropdown
    btnNotif.addEventListener("click", (e) => {
        e.preventDefault();
        dropdown.classList.toggle("show");

        if (dropdown.classList.contains("show")) {
            carregarUltimas();

            // ✨ Marca como lidas depois de 1 segundo
            setTimeout(() => {
                marcarTodasComoLidas();
            }, 1000);
        }
    });

    // Fechar ao clicar fora
    document.addEventListener("click", (e) => {
        if (!btnNotif.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove("show");
        }
    });

    // Atualiza contador inicial e a cada 30 segundos
    atualizarContador();
    setInterval(atualizarContador, 30000);
});
