const normalize = (value) =>
    String(value ?? "")
        .toLocaleLowerCase("id-ID")
        .trim();

export default function adminIndex() {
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
            const data = JSON.parse(this.$el.dataset.adminIndex);

            this.catalog = data.catalog ?? [];
            this.categoryOptions = data.categories ?? [];
            this.statusOptions = data.statuses ?? [];

            this.query = data.filters?.q ?? "";

            const category = data.filters?.category ?? "";
            const status = data.filters?.status ?? "";

            this.category = this.categoryOptions.some(
                (option) => option.value === category,
            )
                ? category
                : "";

            this.status = this.statusOptions.some(
                (option) => option.value === status,
            )
                ? status
                : "";

            this.$watch("query", () => {
                this.page = 1;
            });
        },

        matches(text) {
            const normalized = normalize(text);

            return normalize(this.query)
                .split(/\s+/)
                .every((word) => normalized.includes(word));
        },

        get filtered() {
            return this.catalog.filter((item) => {
                const matchesQuery = this.matches(
                    `${item.name} ${item.short ?? ""} ${item.category}`,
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
