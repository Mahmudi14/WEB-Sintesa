export default function calendarPage() {
    let pending = null;
    let sequence = 0;

    return {
        url: "",

        year: "",
        month: "",

        yearOptions: [],
        monthOptions: [],

        query: "",
        items: [],

        loading: false,
        error: "",
        hasMore: false,
        lastQuery: "",

        init() {
            const data = JSON.parse(this.$el.dataset.calendarPage);

            this.url = data.url;

            this.year = String(data.year);
            this.month = String(data.month);

            this.yearOptions = Array.from({ length: 201 }, (_, index) => {
                const year = String(2100 - index);

                return {
                    value: year,
                    label: year,
                };
            });

            this.monthOptions = data.months.map((label, index) => ({
                value: String(index + 1).padStart(2, "0"),
                label,
            }));

            this.query = data.query ?? "";

            if (this.query.trim()) {
                this.search();
            }
        },

        setYear(value) {
            this.year = String(value);

            this.navigate();
        },

        setMonth(value) {
            this.month = String(value);

            this.navigate();
        },

        navigate() {
            const url = new URL(this.url);

            url.searchParams.set("month", `${this.year}-${this.month}`);

            window.location.assign(url.toString());
        },

        get searching() {
            return this.loading || this.lastQuery !== this.query.trim();
        },

        async search() {
            const query = this.query.trim();

            const current = ++sequence;

            pending?.abort();

            this.items = [];
            this.error = "";
            this.hasMore = false;

            if (!query) {
                this.loading = false;
                this.lastQuery = "";

                return;
            }

            pending = new AbortController();

            this.loading = true;

            try {
                const url = new URL(this.url);

                url.searchParams.set("q", query);

                const response = await fetch(url, {
                    headers: {
                        Accept: "application/json",
                    },

                    signal: pending.signal,
                });

                if (!response.ok) {
                    throw new Error("Search request failed");
                }

                const data = await response.json();

                if (current !== sequence || query !== this.query.trim()) {
                    return;
                }

                this.items = data.items ?? [];

                this.hasMore = Boolean(data.hasMore);
            } catch (error) {
                if (
                    error.name === "AbortError" ||
                    current !== sequence ||
                    query !== this.query.trim()
                ) {
                    return;
                }

                this.error = "Pencarian gagal. Silakan coba kembali.";
            } finally {
                if (current === sequence) {
                    this.loading = false;
                    this.lastQuery = query;
                }
            }
        },

        clearSearch() {
            this.query = "";

            this.search();
        },

        destroy() {
            sequence++;

            pending?.abort();
        },
    };
}
