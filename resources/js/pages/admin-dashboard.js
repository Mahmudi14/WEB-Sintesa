const normalize = (value) =>
    String(value ?? "")
        .toLocaleLowerCase("id-ID")
        .trim();

export default function adminDashboard() {
    return {
        catalog: [],
        categoryOptions: [],
        statusOptions: [],

        query: "",
        category: "",
        status: "",

        page: 1,
        perPage: 20,

        init() {
            const data = JSON.parse(this.$el.dataset.dashboardIndex);

            this.catalog = data.catalog ?? [];
            this.categoryOptions = data.categories ?? [];
            this.statusOptions = data.statuses ?? [];

            this.query = data.filters?.q ?? "";
            this.category = data.filters?.category ?? "";
            this.status = data.filters?.status ?? "";

            this.$watch("query", () => {
                this.page = 1;
            });
        },

        matches(text) {
            return normalize(this.query)
                .split(/\s+/)
                .every((word) => normalize(text).includes(word));
        },

        get filtered() {
            return this.catalog.filter((item) => {
                const matchesQuery = this.matches(
                    `${item.name} ${item.category}`,
                );

                const matchesCategory =
                    !this.category || item.category === this.category;

                const matchesStatus =
                    !this.status || item.status === this.status;

                return matchesQuery && matchesCategory && matchesStatus;
            });
        },

        get count() {
            return this.filtered.length;
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.count / this.perPage));
        },

        get offset() {
            return (this.page - 1) * this.perPage;
        },

        get rows() {
            return this.filtered.slice(this.offset, this.offset + this.perPage);
        },

        get firstItem() {
            return this.count ? this.offset + 1 : 0;
        },

        get lastItem() {
            return Math.min(this.offset + this.perPage, this.count);
        },

        get hasFilters() {
            return Boolean(this.query.trim() || this.category || this.status);
        },

        setCategory(value) {
            this.category = String(value);
            this.page = 1;
        },

        setStatus(value) {
            this.status = String(value);
            this.page = 1;
        },

        setPage(value) {
            this.page = Math.max(1, Math.min(Number(value), this.totalPages));
        },
    };
}
