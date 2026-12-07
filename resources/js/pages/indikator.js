/* ==================================================
   SINTESA - INDICATOR MODULE
================================================== */

const normalize = (text) =>
    String(text ?? "")
        .toLocaleLowerCase("id-ID")
        .trim();

/* ==================================================
   YEAR HELPERS
================================================== */

const normalizeYears = (years = []) =>
    [...new Set(years.map(Number))]
        .filter(
            (year) => Number.isInteger(year) && year >= 1900 && year <= 2100,
        )
        .sort((a, b) => b - a);

const yearOptions = (years = []) =>
    normalizeYears(years).map((year) => ({
        value: String(year),
        label: String(year),
        note: "",
    }));

/* ==================================================
   INDICATOR PAGE
================================================== */

export default function indicatorPage() {
    return {
        query: "",

        globalYear: "",

        globalOptions: [],

        catalog: [],

        syncFeedback: false,

        syncTimer: null,

        /* Initialization */

        init() {
            const data = JSON.parse(this.$el.dataset.indicatorPage);

            this.globalOptions = yearOptions(data.years);

            this.globalYear = this.globalOptions[0]?.value ?? "";

            this.catalog = data.catalog ?? [];
        },

        /* Search */

        matches(text) {
            return normalize(this.query)
                .split(/\s+/)
                .every((word) => normalize(text).includes(word));
        },

        /* Indicator count */

        get count() {
            return this.catalog.filter((text) => this.matches(text)).length;
        },

        /* Global year */

        setGlobalYear(value) {
            const year = String(value);

            const exists = this.globalOptions.some(
                (option) => option.value === year,
            );

            if (!exists) {
                return;
            }

            this.globalYear = year;

            this.synchronize();
        },

        /* Synchronization */

        synchronize() {
            if (!this.globalYear) {
                return;
            }

            this.$dispatch("indicator-year", this.globalYear);
        },

        /* Synchronization feedback */

        synchronizeWithFeedback() {
            this.synchronize();

            clearTimeout(this.syncTimer);

            this.syncFeedback = true;

            this.syncTimer = setTimeout(() => {
                this.syncFeedback = false;

                this.syncTimer = null;
            }, 2000);
        },

        /* Cleanup */

        destroy() {
            clearTimeout(this.syncTimer);
        },
    };
}

/* ==================================================
   SHARED INDICATOR CARD
================================================== */

export function indicatorCard() {
    return {
        selectedYear: "",

        displayYear: "",

        available: [],

        /* Initialization */

        init() {
            const data = JSON.parse(this.$el.dataset.indicatorCard);

            this.available = normalizeYears(data.available ?? []).map(String);

            const initialYear = String(data.latest ?? "");

            this.selectedYear = this.available.includes(initialYear)
                ? initialYear
                : (this.available[0] ?? "");

            this.displayYear = this.selectedYear;
        },

        /* Year options */

        get cardOptions() {
            const years = [...this.available];

            if (this.selectedYear && !years.includes(this.selectedYear)) {
                years.push(this.selectedYear);
            }

            return yearOptions(years).map((option) => ({
                ...option,

                note: this.available.includes(option.value)
                    ? ""
                    : "Data tidak tersedia",
            }));
        },

        /* Individual year */

        setYear(value) {
            const year = String(value);

            if (!this.available.includes(year)) {
                return;
            }

            this.selectedYear = year;

            this.displayYear = year;
        },

        /* Global year synchronization */

        syncYear(value) {
            const year = String(value);

            if (!/^\d{4}$/.test(year)) {
                return;
            }

            this.selectedYear = year;

            if (this.available.includes(year)) {
                this.displayYear = year;
            }
        },

        /* Data availability */

        get hasData() {
            return this.available.includes(this.selectedYear);
        },
    };
}
