export default function dashboardCard() {
    let request = null;
    let destroyed = false;

    return {
        refreshing: false,
        refreshError: "",

        async refreshCard(event) {
            const form = event.target;

            if (
                destroyed ||
                this.refreshing ||
                !form.matches(".db-card-filters")
            ) {
                return;
            }

            const content = this.$refs.content;

            const url = new URL(form.action, window.location.href);

            url.search = new URLSearchParams(new FormData(form)).toString();

            const fragmentUrl = new URL(url.href);

            fragmentUrl.searchParams.set("_fragment", "card");

            const tableOpen =
                content.querySelector(".db-table-panel")?.open ?? false;

            request = new AbortController();

            this.refreshing = true;
            this.refreshError = "";

            try {
                const response = await fetch(fragmentUrl, {
                    signal: request.signal,

                    headers: {
                        Accept: "text/html",
                    },

                    credentials: "same-origin",
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const html = await response.text();

                if (destroyed) return;

                const template = document.createElement("template");

                template.innerHTML = html.trim();

                const card = template.content.firstElementChild;

                if (!card?.matches(".db-dashboard-card")) {
                    throw new Error("Respons card tidak valid.");
                }

                const table = card.querySelector(".db-table-panel");

                if (table) {
                    table.open = tableOpen;
                }

                content.replaceChildren(card);

                window.history.replaceState(window.history.state, "", url.href);
            } catch (error) {
                if (!destroyed && error.name !== "AbortError") {
                    console.error("SINTESA Dashboard Card:", error);

                    this.refreshError =
                        "Filter gagal diperbarui. Silakan coba kembali.";
                }
            } finally {
                request = null;

                if (!destroyed) {
                    this.refreshing = false;
                }
            }
        },

        destroy() {
            destroyed = true;
            request?.abort();
        },
    };
}
