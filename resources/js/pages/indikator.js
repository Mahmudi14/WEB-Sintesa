/* =========================================
   SINTESA - INDICATOR MODULE
========================================= */

const normalize = (text) =>
    String(text ?? "")
        .toLocaleLowerCase("id-ID")
        .trim();

const yearOptions = (years, available = null) =>
    [...new Set(years.map(Number))]
        .filter(Number.isFinite)
        .sort((a, b) => b - a)
        .map((year) => ({
            value: String(year),
            label: String(year),
            note:
                available && !available.includes(year) ? "Belum tersedia" : "",
        }));

/* =========================================
   INDICATOR PAGE
========================================= */

export default function indicatorPage() {
    return {
        query: "",
        globalYear: "",
        globalOptions: [],
        catalog: [],

        // Synchronization feedback
        syncFeedback: false,
        syncTimer: null,

        /* Initialization */

        init() {
            const data = JSON.parse(this.$el.dataset.indicatorPage);

            this.globalYear = String(data.latestYear);

            this.globalOptions = yearOptions(data.years);

            this.catalog = data.catalog;
        },

        /* Search */

        matches(text) {
            return normalize(this.query)
                .split(/\s+/)
                .every((word) => normalize(text).includes(word));
        },

        /* Visible Indicator Count */

        get count() {
            return this.catalog.filter((text) => this.matches(text)).length;
        },

        /* Global Year */

        setGlobalYear(value) {
            this.globalYear = String(value);

            this.synchronize();
        },

        /* Synchronize All Indicators */

        synchronize() {
            this.$dispatch("indicator-year", this.globalYear);
        },

        /* Synchronize With Visual Feedback */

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

/* =========================================
   INDICATOR CARD
========================================= */

export function indicatorCard() {
    return {
        selectedYear: "",
        available: [],
        cardOptions: [],

        /* Initialization */

        init() {
            const data = JSON.parse(this.$el.dataset.indicatorCard);

            this.selectedYear = String(data.latest);

            this.available = data.available.map(String);

            this.cardOptions = yearOptions(
                data.years,
                data.available.map(Number),
            );
        },

        /* Individual Year */

        setYear(value) {
            this.selectedYear = String(value);
        },

        /* Availability */

        get hasData() {
            return this.available.includes(this.selectedYear);
        },
    };
}
