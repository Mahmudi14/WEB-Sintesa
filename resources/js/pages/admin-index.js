const normalize = (value) =>
    String(value ?? "")
        .toLocaleLowerCase("id-ID")
        .trim();

const pad = (value) => String(value).padStart(2, "0");

const validYear = (year) =>
    Number.isInteger(Number(year)) &&
    Number(year) >= 1900 &&
    Number(year) <= 2100;

const validMonth = (month) =>
    Number.isInteger(Number(month)) &&
    Number(month) >= 1 &&
    Number(month) <= 12;

const monthRange = (year, month) => {
    if (!validYear(year) || !validMonth(month)) {
        return null;
    }

    const lastDay = new Date(
        Date.UTC(Number(year), Number(month), 0),
    ).getUTCDate();

    return [
        `${year}-${pad(month)}-01`,
        `${year}-${pad(month)}-${pad(lastDay)}`,
    ];
};

const yearRange = (year) =>
    validYear(year) ? [`${year}-01-01`, `${year}-12-31`] : null;

const exactDate = (year, month, day) => {
    const range = monthRange(year, month);

    if (!range || Number(day) < 1 || Number(day) > Number(range[1].slice(-2))) {
        return null;
    }

    const date = `${year}-${pad(month)}-${pad(day)}`;

    return [date, date];
};

const overlaps = (item, range) =>
    !range || (item.startDate <= range[1] && item.endDate >= range[0]);

const calendarRange = (value, months) => {
    const query = normalize(value);

    let match;

    match = query.match(/^(\d{4})$/);

    if (match) {
        return yearRange(match[1]);
    }

    match = query.match(/^(\d{4})-(\d{1,2})$/);

    if (match) {
        return monthRange(match[1], match[2]);
    }

    match = query.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);

    if (match) {
        return exactDate(match[1], match[2], match[3]);
    }

    match = query.match(/^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/);

    if (match) {
        return exactDate(match[3], match[2], match[1]);
    }

    match = query.match(/^(?:(\d{1,2})\s+)?(\p{L}+)\s+(\d{4})$/u);

    if (!match) {
        return null;
    }

    const month = months.find(
        (item) => item.value && normalize(item.label) === match[2],
    );

    if (!month) {
        return null;
    }

    return match[1]
        ? exactDate(match[3], month.value, match[1])
        : monthRange(match[3], month.value);
};

export default function adminIndex() {
    return {
        catalog: [],

        regionOptions: [],
        categoryOptions: [],
        statusOptions: [],
        yearOptions: [],
        allMonthOptions: [],

        calendar: false,
        phenomenon: false,
        resource: false,

        query: "",
        region: "",
        category: "",
        status: "",
        year: "",
        month: "",
        selectedMonths: [],

        opened: null,

        page: 1,
        perPage: 20,

        init() {
            const data = JSON.parse(this.$el.dataset.adminIndex);

            this.catalog = data.catalog ?? [];

            this.calendar = data.calendar === true;
            this.phenomenon = data.phenomenon === true;
            this.resource = data.resource === true;

            this.regionOptions = data.regions ?? [];
            this.categoryOptions = data.categories ?? [];
            this.statusOptions = data.statuses ?? [];
            this.yearOptions = data.years ?? [];
            this.allMonthOptions = data.months ?? [];

            this.query = data.filters?.q ?? "";

            this.region = this.resolveOption(
                this.regionOptions,
                data.filters?.region,
            );

            this.category = this.resolveOption(
                this.categoryOptions,
                data.filters?.category,
            );

            this.status = this.resolveOption(
                this.statusOptions,
                data.filters?.status,
            );

            this.year = this.resolveOption(
                this.yearOptions,
                data.filters?.year,
            );

            if (this.phenomenon) {
                const month = this.resolveOption(
                    this.monthOptions,
                    data.filters?.month,
                );

                this.selectedMonths = month ? [month] : [];
            } else {
                this.month = this.resolveOption(
                    this.monthOptions,
                    data.filters?.month,
                );
            }

            this.$watch("query", () => {
                this.page = 1;
                this.opened = null;
            });
        },

        resolveOption(options, value) {
            const selected = String(value ?? "");

            return options.some((option) => option.value === selected)
                ? selected
                : "";
        },

        get monthOptions() {
            if (this.phenomenon || this.year) {
                return this.allMonthOptions;
            }

            return this.allMonthOptions.filter((option) => option.value === "");
        },

        get selectableMonths() {
            return this.allMonthOptions.filter((option) => option.value !== "");
        },

        get monthLabel() {
            const count = this.selectedMonths.length;

            if (count === 0 || count === this.selectableMonths.length) {
                return "Semua Bulan";
            }

            if (count === 1) {
                return (
                    this.selectableMonths.find(
                        (option) => option.value === this.selectedMonths[0],
                    )?.label ?? "Semua Bulan"
                );
            }

            return `${count} Bulan Dipilih`;
        },

        matches(text) {
            const normalized = normalize(text);

            return normalize(this.query)
                .split(/\s+/)
                .every((word) => normalized.includes(word));
        },

        matchesPhenomenon(item) {
            const monthNames = (item.months ?? []).map(
                (month) =>
                    this.selectableMonths.find(
                        (option) => option.value === String(month),
                    )?.label ?? "",
            );

            const text = [
                item.name,
                item.description,
                item.period,
                item.year,
                ...(item.regions ?? []),
                ...(item.categories ?? []),
                ...monthNames,
            ].join(" ");

            const matchesQuery = this.matches(text);

            const matchesRegion =
                !this.region ||
                (item.region_ids ?? []).some(
                    (id) => String(id) === this.region,
                );

            const matchesCategory =
                !this.category ||
                (item.categories ?? []).includes(this.category);

            const matchesYear = !this.year || String(item.year) === this.year;

            const matchesMonth =
                this.selectedMonths.length === 0 ||
                (item.months ?? []).some((month) =>
                    this.selectedMonths.includes(String(month)),
                );

            return (
                matchesQuery &&
                matchesRegion &&
                matchesCategory &&
                matchesYear &&
                matchesMonth
            );
        },

        matchesResource(item) {
            const text = [
                item.name,
                item.description,
                item.category,
                item.source_name,
                item.year,
                item.url,
            ].join(" ");

            const matchesQuery = this.matches(text);

            const matchesCategory =
                !this.category || item.category === this.category;

            const matchesYear = !this.year || String(item.year) === this.year;

            return matchesQuery && matchesCategory && matchesYear;
        },

        get filtered() {
            const periodRange =
                this.calendar && this.year
                    ? this.month
                        ? monthRange(this.year, this.month)
                        : yearRange(this.year)
                    : null;

            const searchRange = this.calendar
                ? calendarRange(this.query, this.allMonthOptions)
                : null;

            return this.catalog.filter((item) => {
                if (this.resource) {
                    return this.matchesResource(item);
                }

                if (this.phenomenon) {
                    return this.matchesPhenomenon(item);
                }

                if (this.calendar) {
                    const matchesQuery = searchRange
                        ? overlaps(item, searchRange)
                        : this.matches(
                              `${item.name} ${item.location ?? ""} ${item.period ?? ""}`,
                          );

                    return matchesQuery && overlaps(item, periodRange);
                }

                const matchesQuery = this.matches(
                    `${item.name} ${item.short ?? ""} ${item.category ?? ""}`,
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
            return Boolean(
                this.query.trim() ||
                this.region ||
                this.category ||
                this.status ||
                this.year ||
                this.month ||
                this.selectedMonths.length,
            );
        },

        setRegion(value) {
            this.region = this.resolveOption(this.regionOptions, value);

            this.page = 1;
        },

        setCategory(value) {
            this.category = this.resolveOption(this.categoryOptions, value);

            this.page = 1;
            this.opened = null;
        },

        setStatus(value) {
            this.status = this.resolveOption(this.statusOptions, value);

            this.page = 1;
        },

        setYear(value) {
            this.year = this.resolveOption(this.yearOptions, value);

            if (!this.phenomenon) {
                this.month = this.resolveOption(this.monthOptions, this.month);
            }

            this.page = 1;
            this.opened = null;
        },

        setMonth(value) {
            this.month = this.resolveOption(this.monthOptions, value);

            this.page = 1;
        },

        toggleMonth(value) {
            const month = this.resolveOption(this.selectableMonths, value);

            if (!month) {
                return;
            }

            if (this.selectedMonths.includes(month)) {
                this.selectedMonths = this.selectedMonths.filter(
                    (item) => item !== month,
                );
            } else {
                this.selectedMonths = [...this.selectedMonths, month].sort(
                    (a, b) => Number(a) - Number(b),
                );
            }

            this.page = 1;
        },

        selectAllMonths() {
            this.selectedMonths = this.selectableMonths.map(
                (option) => option.value,
            );

            this.page = 1;
        },

        clearMonths() {
            this.selectedMonths = [];
            this.page = 1;
        },

        toggleDetail(id) {
            this.opened = this.opened === id ? null : id;
        },

        resetFilters() {
            this.query = "";
            this.region = "";
            this.category = "";
            this.status = "";
            this.year = "";
            this.month = "";
            this.selectedMonths = [];

            this.opened = null;
            this.page = 1;
        },

        setPage(value) {
            this.page = Math.max(1, Math.min(Number(value), this.totalPages));

            this.opened = null;
        },
    };
}
