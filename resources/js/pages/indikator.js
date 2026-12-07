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
   MASONRY LAYOUT
================================================== */

function mountMasonry(grid) {
    if (!grid || typeof ResizeObserver === "undefined") {
        return () => {};
    }

    // Hanya card utama, bukan card di dalam popup.

    const cards = Array.from(grid.children).filter((element) =>
        element.classList.contains("sic-card"),
    );

    if (!cards.length) {
        return () => {};
    }

    let frame = null;

    /*
    |--------------------------------------------------------------------------
    | MEASURE CARDS
    |--------------------------------------------------------------------------
    */

    const layout = () => {
        frame = null;

        const style = getComputedStyle(grid);

        const rowHeight =
            parseFloat(style.getPropertyValue("--si-masonry-step")) || 8;

        const gap =
            parseFloat(style.getPropertyValue("--si-masonry-gap")) || 14;

        // Baca seluruh ukuran sebelum menulis style.

        const measurements = cards.map((card) => ({
            card,

            height: card.getClientRects().length
                ? card.getBoundingClientRect().height
                : 0,
        }));

        // Atur jumlah grid row setiap card.

        measurements.forEach(({ card, height }) => {
            if (!height) {
                card.style.gridRowEnd = "";

                return;
            }

            const span = Math.max(
                1,

                Math.ceil((height + gap) / rowHeight),
            );

            const nextValue = `span ${span}`;

            if (card.style.gridRowEnd !== nextValue) {
                card.style.gridRowEnd = nextValue;
            }
        });

        grid.dataset.masonryReady = "true";
    };

    /*
    |--------------------------------------------------------------------------
    | SCHEDULE LAYOUT
    |--------------------------------------------------------------------------
    */

    const schedule = () => {
        if (frame !== null) {
            return;
        }

        frame = requestAnimationFrame(layout);
    };

    /*
    |--------------------------------------------------------------------------
    | OBSERVE CARD SIZE
    |--------------------------------------------------------------------------
    */

    const observer = new ResizeObserver(schedule);

    cards.forEach((card) => {
        observer.observe(card, {
            box: "border-box",
        });
    });

    // Initial layout.

    schedule();

    /*
    |--------------------------------------------------------------------------
    | CLEANUP
    |--------------------------------------------------------------------------
    */

    return () => {
        observer.disconnect();

        if (frame !== null) {
            cancelAnimationFrame(frame);

            frame = null;
        }

        cards.forEach((card) => {
            card.style.gridRowEnd = "";
        });

        delete grid.dataset.masonryReady;
    };
}

/* ==================================================
   INDICATOR PAGE
================================================== */

export default function indicatorPage() {
    let cleanupMasonry = null;

    let destroyed = false;

    return {
        query: "",

        globalYear: "",

        globalOptions: [],

        catalog: [],

        syncFeedback: false,

        syncTimer: null,

        /*
        |--------------------------------------------------------------------------
        | INITIALIZATION
        |--------------------------------------------------------------------------
        */

        init() {
            const data = JSON.parse(this.$el.dataset.indicatorPage);

            this.globalOptions = yearOptions(data.years);

            this.globalYear = this.globalOptions[0]?.value ?? "";

            this.catalog = data.catalog ?? [];

            // Tunggu Alpine selesai menginisialisasi card.

            this.$nextTick(() => {
                if (destroyed) {
                    return;
                }

                cleanupMasonry = mountMasonry(this.$refs.masonryGrid);
            });
        },

        /*
        |--------------------------------------------------------------------------
        | SEARCH
        |--------------------------------------------------------------------------
        */

        matches(text) {
            return normalize(this.query)
                .split(/\s+/)
                .every((word) => normalize(text).includes(word));
        },

        /*
        |--------------------------------------------------------------------------
        | VISIBLE INDICATOR COUNT
        |--------------------------------------------------------------------------
        */

        get count() {
            return this.catalog.filter((text) => this.matches(text)).length;
        },

        /*
        |--------------------------------------------------------------------------
        | GLOBAL YEAR
        |--------------------------------------------------------------------------
        */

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

        /*
        |--------------------------------------------------------------------------
        | SYNCHRONIZATION
        |--------------------------------------------------------------------------
        */

        synchronize() {
            if (!this.globalYear) {
                return;
            }

            this.$dispatch("indicator-year", this.globalYear);
        },

        /*
        |--------------------------------------------------------------------------
        | SYNCHRONIZATION FEEDBACK
        |--------------------------------------------------------------------------
        */

        synchronizeWithFeedback() {
            this.synchronize();

            clearTimeout(this.syncTimer);

            this.syncFeedback = true;

            this.syncTimer = setTimeout(() => {
                this.syncFeedback = false;

                this.syncTimer = null;
            }, 2000);
        },

        /*
        |--------------------------------------------------------------------------
        | CLEANUP
        |--------------------------------------------------------------------------
        */

        destroy() {
            destroyed = true;

            clearTimeout(this.syncTimer);

            cleanupMasonry?.();
        },
    };
}

/* ==================================================
   SHARED INDICATOR CARD
================================================== */

export function indicatorCard() {
    return {
        selectedYear: "",

        available: [],

        cardOptions: [],

        unavailableYear: "",

        /*
        |--------------------------------------------------------------------------
        | INITIALIZATION
        |--------------------------------------------------------------------------
        */

        init() {
            const data = JSON.parse(this.$el.dataset.indicatorCard);

            this.available = normalizeYears(data.available ?? []).map(String);

            this.cardOptions = yearOptions(this.available);

            const initialYear = String(data.latest ?? "");

            this.selectedYear = this.available.includes(initialYear)
                ? initialYear
                : (this.available[0] ?? "");
        },

        /*
        |--------------------------------------------------------------------------
        | INDIVIDUAL YEAR
        |--------------------------------------------------------------------------
        */

        setYear(value) {
            const year = String(value);

            if (!this.available.includes(year)) {
                return;
            }

            this.selectedYear = year;

            this.unavailableYear = "";
        },

        /*
        |--------------------------------------------------------------------------
        | GLOBAL YEAR SYNCHRONIZATION
        |--------------------------------------------------------------------------
        */

        syncYear(value) {
            const year = String(value);

            if (!this.available.includes(year)) {
                this.unavailableYear = year;

                return;
            }

            this.setYear(year);
        },

        /*
        |--------------------------------------------------------------------------
        | DATA AVAILABILITY
        |--------------------------------------------------------------------------
        */

        get hasData() {
            return this.available.includes(this.selectedYear);
        },
    };
}
