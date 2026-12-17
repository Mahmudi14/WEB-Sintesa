import { buildOption } from "../utils/chart-builder.js";

/* =====================================================
   CONSTANTS & HELPERS
   ===================================================== */

const LIMITS = {
    featured: 4,
    charts: 2,
};

const clone = (value) => JSON.parse(JSON.stringify(value));

const same = (a, b) => String(a ?? "") === String(b ?? "");

const option = (value, label) => ({
    value: String(value),
    label: String(label),
});

const formatNumber = (value) =>
    value == null
        ? "—"
        : new Intl.NumberFormat("id-ID", {
              maximumFractionDigits: 6,
          }).format(value);

async function readResponse(response) {
    if (
        response.redirected ||
        !response.headers.get("content-type")?.includes("application/json")
    ) {
        throw new Error(
            "Respons server tidak valid. Silakan muat ulang halaman.",
        );
    }

    const result = await response.json();

    if (!response.ok) {
        const error = new Error(
            result.message || "Permintaan tidak dapat diproses.",
        );

        error.errors = result.errors ?? {};

        throw error;
    }

    return result;
}

/* =====================================================
   ECHARTS RENDERER
   ===================================================== */

function chartRenderer() {
    let instance = null;
    let observer = null;
    let element = null;
    let currentItem = null;
    let revision = 0;
    let destroyed = false;
    let needsRender = false;
    let reportError = () => {};

    async function render() {
        const current = revision;

        if (
            destroyed ||
            !element ||
            !currentItem ||
            !element.clientWidth ||
            !element.clientHeight
        ) {
            return;
        }

        if (!instance) {
            const echarts = await import("echarts");

            if (
                destroyed ||
                current !== revision ||
                !element.clientWidth ||
                !element.clientHeight
            ) {
                return;
            }

            instance ??= echarts.init(element);
        }

        if (destroyed || current !== revision) {
            return;
        }

        const item = currentItem;

        if (
            !item.config ||
            !Array.isArray(item.frame?.labels) ||
            !Array.isArray(item.frame?.series)
        ) {
            throw new Error("Struktur data grafik tidak valid.");
        }

        const chartOption = buildOption(
            item.config,
            item.frame,
            element.clientWidth < 520,
            item.palette?.length ? item.palette : ["#5F9598"],
        );

        /*
         * Menghindari label periode yang bertumpuk
         * pada grafik dengan rentang panjang.
         */

        chartOption.xAxis.axisLabel.interval = "auto";

        chartOption.xAxis.axisLabel.hideOverlap = true;

        /*
         * Mendukung data dengan nilai negatif.
         */

        const hasNegativeValue = item.frame.series.some((series) =>
            series.values.some((value) => Number.isFinite(value) && value < 0),
        );

        if (hasNegativeValue) {
            delete chartOption.yAxis.min;
        }

        chartOption.yAxis.axisLabel.formatter = formatNumber;

        chartOption.tooltip.valueFormatter = (value) =>
            value == null
                ? "—"
                : `${formatNumber(value)} ${item.unit ?? ""}`.trim();

        /*
         * Menyesuaikan label nilai seluruh seri.
         */

        for (const series of chartOption.series) {
            if (series.label) {
                series.label.formatter = (point) => formatNumber(point.value);
            }
        }

        instance.setOption(chartOption, {
            notMerge: true,
        });

        instance.resize();

        needsRender = false;

        reportError("");
    }

    async function safeRender() {
        const current = revision;

        try {
            await render();
        } catch (error) {
            if (destroyed || current !== revision) {
                return;
            }

            console.error(error);

            needsRender = false;

            reportError("Grafik tidak dapat ditampilkan.");
        }
    }

    return {
        async draw(target, item, onError = () => {}) {
            if (destroyed || !target) {
                return;
            }

            revision++;

            reportError = onError;

            /*
             * Menangani canvas yang berubah
             * ketika modal atau tab dirender ulang.
             */

            if (element !== target) {
                observer?.disconnect();

                instance?.dispose();

                observer = null;

                instance = null;

                element = target;
            }

            currentItem = item;

            if (!observer) {
                observer = new ResizeObserver(() => {
                    if (
                        destroyed ||
                        !element?.clientWidth ||
                        !element?.clientHeight
                    ) {
                        return;
                    }

                    if (needsRender || (!instance && currentItem)) {
                        safeRender();
                    } else {
                        instance?.resize();
                    }
                });

                observer.observe(element);
            }

            if (!item) {
                needsRender = false;

                instance?.clear();

                reportError("");

                return;
            }

            needsRender = true;

            await safeRender();
        },

        destroy() {
            destroyed = true;

            revision++;

            observer?.disconnect();

            instance?.dispose();

            observer = null;

            instance = null;

            element = null;

            currentItem = null;

            needsRender = false;
        },
    };
}

/* =====================================================
   ADMIN HOME SETTINGS
   ===================================================== */

export function homeSettings() {
    let nextKey = 0;

    let editorRevision = 0;

    let previewController = null;

    let destroyed = false;

    return {
        /* =============================================
           STATE
           ============================================= */

        activeTab: "featured",

        updateUrl: "",

        previewUrl: "",

        csrf: "",

        catalog: [],

        dashboardCatalog: [],

        featured: [],

        charts: [],

        settings: {},

        saved: {
            featured: [],
            charts: [],
        },

        pending: {
            featured: false,
            charts: false,
        },

        messages: {
            featured: null,
            charts: null,
        },

        errors: {
            featured: {},
            charts: {},
        },

        editor: null,

        dragItem: null,

        leaveHandler: null,

        ready: false,

        /* =============================================
           INITIALIZATION
           ============================================= */

        init() {
            this.updateUrl = this.$el.dataset.updateUrl;

            this.previewUrl = this.$el.dataset.previewUrl;

            this.csrf = this.$el.dataset.csrf;

            const data = JSON.parse(this.$el.dataset.homeSettings);

            this.catalog = data.catalog ?? [];

            this.dashboardCatalog = data.dashboardCatalog ?? [];

            this.settings = data.settings ?? {};

            this.featured = this.normalize("featured", data.featured);

            this.charts = this.normalize("charts", data.charts);

            this.saved.featured = clone(this.payload("featured"));

            this.saved.charts = clone(this.payload("charts"));

            this.ready = true;

            /*
             * Peringatan ketika halaman ditutup
             * sebelum perubahan disimpan.
             */

            this.leaveHandler = (event) => {
                if (
                    this.isDirty("featured") ||
                    this.isDirty("charts") ||
                    this.pending.featured ||
                    this.pending.charts ||
                    this.editor
                ) {
                    event.preventDefault();

                    event.returnValue = "";
                }
            };

            window.addEventListener("beforeunload", this.leaveHandler);

            this.refreshCharts();
        },

        destroy() {
            destroyed = true;

            editorRevision++;

            previewController?.abort();

            window.removeEventListener("beforeunload", this.leaveHandler);
        },

        /* =============================================
           NORMALIZE DATA
           ============================================= */

        normalize(type, rows = []) {
            return (Array.isArray(rows) ? rows : [])
                .slice(0, LIMITS[type])
                .map((row) => {
                    if (type === "featured") {
                        const item = this.findSeries(row.series_id);

                        return {
                            key: ++nextKey,

                            indicator_id: String(item?.indicator_id ?? ""),

                            series_id: String(row.series_id ?? ""),

                            label: row.label ?? "",
                        };
                    }

                    return {
                        key: ++nextKey,

                        dataset_id: String(row.dataset_id ?? ""),

                        dimension_key: row.dimension_key ?? "",

                        region_id: String(row.region_id ?? ""),

                        start_year: String(row.start_year ?? ""),

                        end_year: String(row.end_year ?? ""),

                        label: row.label ?? "",

                        preview: null,

                        loading: false,

                        error: "",
                    };
                });
        },

        /* =============================================
           TAB NAVIGATION
           ============================================= */

        limit(type) {
            return LIMITS[type];
        },

        switchTab(type) {
            if (!Object.hasOwn(LIMITS, type) || this.editor) {
                return;
            }

            this.activeTab = type;
        },

        /* =============================================
           DATA HELPERS
           ============================================= */

        findSeries(id) {
            return this.catalog.find((item) => same(item.id, id));
        },

        findDataset(id) {
            return this.dashboardCatalog.find((item) => same(item.id, id));
        },

        featuredTitle(row) {
            return (
                row.label?.trim() ||
                this.findSeries(row.series_id)?.name ||
                "Indikator tidak tersedia"
            );
        },

        chartTitle(row) {
            return (
                row.label?.trim() ||
                this.findDataset(row.dataset_id)?.name ||
                "Dataset tidak tersedia"
            );
        },

        yearRangeLabel(row) {
            const start = row.start_year;

            const end = row.end_year;

            if (!start || !end) {
                return "Rentang belum tersedia";
            }

            return same(start, end) ? String(start) : `${start}–${end}`;
        },

        /* =============================================
           FEATURED INDICATOR OPTIONS
           ============================================= */

        get indicatorOptions() {
            const indicators = new Map();

            for (const item of this.catalog) {
                const id = String(item.indicator_id);

                if (!indicators.has(id)) {
                    indicators.set(id, {
                        value: id,

                        label: item.name,

                        note: item.short,
                    });
                }
            }

            return [...indicators.values()];
        },

        get editorSeriesOptions() {
            if (!this.editor || this.editor.type !== "featured") {
                return [];
            }

            const row = this.editor.row;

            return this.catalog
                .filter(
                    (item) =>
                        same(item.indicator_id, row.indicator_id) &&
                        !this.featured.some(
                            (other) =>
                                other.key !== row.key &&
                                same(other.series_id, item.id),
                        ),
                )
                .map((item) => ({
                    value: String(item.id),

                    label: item.series_name,

                    note: `Data terbaru ${item.latest_year}`,
                }));
        },

        setIndicator(value) {
            if (!this.editor || this.editor.type !== "featured") {
                return;
            }

            const row = this.editor.row;

            row.indicator_id = String(value);

            row.series_id = "";

            row.label = "";

            const options = this.editorSeriesOptions;

            const total = options.find(
                (item) => String(item.label).toLowerCase() === "total",
            );

            row.series_id = total?.value ?? options[0]?.value ?? "";

            this.editor.error = "";
        },

        setSeries(value) {
            if (!this.editor) {
                return;
            }

            const valid = this.editorSeriesOptions.some((item) =>
                same(item.value, value),
            );

            if (!valid) {
                return;
            }

            this.editor.row.series_id = String(value);

            this.editor.error = "";
        },

        /* =============================================
           DASHBOARD OPTIONS
           ============================================= */

        get categoryOptions() {
            const categories = [
                ...new Set(
                    this.dashboardCatalog
                        .map((item) => item.category)
                        .filter(Boolean),
                ),
            ];

            return categories.map((category) => option(category, category));
        },

        get datasetOptions() {
            const category = this.editor?.category;

            return this.dashboardCatalog
                .filter((item) => item.category === category)
                .map((item) => ({
                    value: String(item.id),

                    label: item.name,

                    note: item.unit,
                }));
        },

        setCategory(value) {
            if (!this.editor) {
                return;
            }

            this.editor.category = String(value);

            this.setDataset(this.datasetOptions[0]?.value ?? "");
        },

        setDataset(value) {
            if (!this.editor) {
                return;
            }

            const row = this.editor.row;

            row.dataset_id = String(value);

            row.dimension_key = "";

            row.region_id = "";

            row.start_year = "";

            row.end_year = "";

            row.label = "";

            this.editor.dimensions = [];

            this.editor.regions = [];

            this.editor.years = [];

            this.editor.preview = null;

            this.editor.error = "";

            this.loadEditorPreview();
        },

        setDimension(value) {
            if (!this.editor) {
                return;
            }

            this.editor.row.dimension_key = String(value);

            this.editor.row.region_id = "";

            this.editor.row.start_year = "";

            this.editor.row.end_year = "";

            this.editor.regions = [];

            this.editor.years = [];

            this.loadEditorPreview();
        },

        setRegion(value) {
            if (!this.editor) {
                return;
            }

            this.editor.row.region_id = String(value);

            this.editor.row.start_year = "";

            this.editor.row.end_year = "";

            this.editor.years = [];

            this.loadEditorPreview();
        },

        /* =============================================
           DYNAMIC YEAR RANGE
           ============================================= */

        get startYearOptions() {
            if (!this.editor || this.editor.type !== "charts") {
                return [];
            }

            const end = Number(this.editor.row.end_year);

            return this.editor.years.filter(
                (item) => !end || Number(item.value) <= end,
            );
        },

        get endYearOptions() {
            if (!this.editor || this.editor.type !== "charts") {
                return [];
            }

            const start = Number(this.editor.row.start_year);

            return this.editor.years.filter(
                (item) => !start || Number(item.value) >= start,
            );
        },

        get availableYearRange() {
            const years = this.editor?.years ?? [];

            if (!years.length) {
                return "";
            }

            const first = years[0].value;

            const last = years[years.length - 1].value;

            return same(first, last) ? String(first) : `${first}–${last}`;
        },

        setStartYear(value) {
            if (!this.editor || this.editor.loading) {
                return;
            }

            const valid = this.startYearOptions.some((item) =>
                same(item.value, value),
            );

            if (!valid) {
                return;
            }

            this.editor.row.start_year = String(value);

            this.loadEditorPreview();
        },

        setEndYear(value) {
            if (!this.editor || this.editor.loading) {
                return;
            }

            const valid = this.endYearOptions.some((item) =>
                same(item.value, value),
            );

            if (!valid) {
                return;
            }

            this.editor.row.end_year = String(value);

            this.loadEditorPreview();
        },

        useAllYears() {
            if (
                !this.editor ||
                this.editor.loading ||
                !this.editor.years.length
            ) {
                return;
            }

            const years = this.editor.years;

            this.editor.row.start_year = String(years[0].value);

            this.editor.row.end_year = String(years[years.length - 1].value);

            this.loadEditorPreview();
        },

        /* =============================================
           DASHBOARD PREVIEW REQUEST
           ============================================= */

        async requestPreview(row, signal = undefined) {
            const url = new URL(this.previewUrl, window.location.origin);

            url.searchParams.set("preview", "1");

            url.searchParams.set("dataset_id", row.dataset_id);

            if (row.dimension_key) {
                url.searchParams.set("dimension_key", row.dimension_key);
            }

            if (row.region_id) {
                url.searchParams.set("region_id", row.region_id);
            }

            if (row.start_year) {
                url.searchParams.set("start_year", row.start_year);
            }

            if (row.end_year) {
                url.searchParams.set("end_year", row.end_year);
            }

            if (row.label) {
                url.searchParams.set("label", row.label);
            }

            const response = await fetch(url, {
                method: "GET",

                credentials: "same-origin",

                cache: "no-store",

                signal,

                headers: {
                    Accept: "application/json",
                },
            });

            return readResponse(response);
        },

        /* =============================================
           LOAD EDITOR PREVIEW
           ============================================= */

        async loadEditorPreview() {
            if (!this.editor || this.editor.type !== "charts") {
                return;
            }

            /*
             * Batalkan request sebelumnya agar respons
             * lama tidak menimpa pilihan terbaru.
             */

            previewController?.abort();

            const current = ++editorRevision;

            const editor = this.editor;

            editor.loading = true;

            editor.preview = null;

            editor.error = "";

            if (!editor.row.dataset_id) {
                editor.loading = false;

                return;
            }

            const controller = new AbortController();

            previewController = controller;

            try {
                const result = await this.requestPreview(
                    editor.row,
                    controller.signal,
                );

                if (destroyed || current !== editorRevision || !this.editor) {
                    return;
                }

                if (!result.selection) {
                    throw new Error("Konfigurasi grafik tidak valid.");
                }

                editor.dimensions = result.dimensions ?? [];

                editor.regions = result.regions ?? [];

                /*
                 * Daftar tahun berasal dari backend,
                 * bukan tahun yang ditentukan manual.
                 */

                editor.years = (result.years ?? [])
                    .map((item) => ({
                        value: String(item.value),

                        label: String(item.label ?? item.value),
                    }))
                    .sort((a, b) => Number(a.value) - Number(b.value));

                editor.row.dimension_key = String(
                    result.selection.dimension_key ?? "",
                );

                editor.row.region_id = String(result.selection.region_id ?? "");

                editor.row.start_year = String(
                    result.selection.start_year ?? "",
                );

                editor.row.end_year = String(result.selection.end_year ?? "");

                editor.preview = result.chart ?? null;

                editor.error = result.message ?? "";
            } catch (error) {
                if (error.name === "AbortError") {
                    return;
                }

                if (!destroyed && current === editorRevision && this.editor) {
                    editor.error = error.message || "Data grafik gagal dimuat.";
                }
            } finally {
                if (!destroyed && current === editorRevision && this.editor) {
                    editor.loading = false;
                }

                if (previewController === controller) {
                    previewController = null;
                }
            }
        },

        /* =============================================
           REFRESH SAVED CHARTS
           ============================================= */

        async refreshChart(row) {
            row.loading = true;

            row.error = "";

            row.preview = null;

            try {
                const result = await this.requestPreview(row);

                if (destroyed) {
                    return;
                }

                const selection = result.selection ?? {};

                /*
                 * Jangan mengubah konfigurasi grafik
                 * tersimpan secara diam-diam apabila
                 * data aslinya sudah tidak tersedia.
                 */

                if (
                    !same(selection.dimension_key, row.dimension_key) ||
                    !same(selection.region_id, row.region_id) ||
                    !same(selection.start_year, row.start_year) ||
                    !same(selection.end_year, row.end_year)
                ) {
                    row.error =
                        "Konfigurasi tidak lagi tersedia. Silakan edit grafik.";

                    return;
                }

                row.preview = result.chart
                    ? {
                          ...result.chart,

                          label: this.chartTitle(row),
                      }
                    : null;

                row.error = result.message ?? "";
            } catch (error) {
                if (!destroyed) {
                    row.error = error.message || "Grafik gagal dimuat.";
                }
            } finally {
                if (!destroyed) {
                    row.loading = false;
                }
            }
        },

        refreshCharts() {
            return Promise.all(
                this.charts.map((row) => this.refreshChart(row)),
            );
        },

        /* =============================================
           OPEN EDITOR MODAL
           ============================================= */

        openEditor(type, index = null) {
            if (
                !Object.hasOwn(LIMITS, type) ||
                this.editor ||
                this.pending[type]
            ) {
                return;
            }

            const isNew = index === null;

            if (isNew && this[type].length >= LIMITS[type]) {
                return;
            }

            if (!isNew && !this[type][index]) {
                return;
            }

            let row;

            if (isNew) {
                row =
                    type === "featured"
                        ? {
                              key: ++nextKey,

                              indicator_id: "",

                              series_id: "",

                              label: "",
                          }
                        : {
                              key: ++nextKey,

                              dataset_id: "",

                              dimension_key: "",

                              region_id: "",

                              start_year: "",

                              end_year: "",

                              label: "",

                              preview: null,

                              loading: false,

                              error: "",
                          };
            } else {
                row = clone(this[type][index]);
            }

            /*
             * Modal menggunakan salinan data.
             * Perubahan tidak memengaruhi card
             * sebelum tombol Terapkan ditekan.
             */

            this.editor = {
                type,

                index,

                isNew,

                row,

                category: this.findDataset(row.dataset_id)?.category ?? "",

                dimensions: [],

                regions: [],

                years: [],

                preview: null,

                loading: false,

                error: "",
            };

            if (type === "charts" && row.dataset_id) {
                this.loadEditorPreview();
            }

            this.$nextTick(() => {
                const dialog = this.$refs.editorDialog;

                if (this.editor && dialog && !dialog.open) {
                    dialog.showModal();
                }
            });
        },

        /* =============================================
           CLOSE EDITOR
           ============================================= */

        closeEditor() {
            editorRevision++;

            previewController?.abort();

            previewController = null;

            this.$refs.editorDialog?.close();

            this.editor = null;
        },

        /* =============================================
           APPLY EDITOR
           ============================================= */

        applyEditor() {
            if (!this.editor || this.editor.loading) {
                return;
            }

            const { type, row, isNew, index, preview } = this.editor;

            row.label = String(row.label ?? "").trim();

            if (row.label.length > 255) {
                this.editor.error = "Judul maksimal 255 karakter.";

                return;
            }

            /*
             * Validasi batas jumlah pilihan.
             */

            if (isNew && this[type].length >= LIMITS[type]) {
                this.editor.error = `Maksimal ${LIMITS[type]} pilihan.`;

                return;
            }

            /*
             * Validasi indikator unggulan.
             */

            if (type === "featured") {
                if (
                    !row.indicator_id ||
                    !row.series_id ||
                    !this.findSeries(row.series_id)
                ) {
                    this.editor.error = "Pilih indikator dan seri data.";

                    return;
                }

                const duplicate = this.featured.some(
                    (other) =>
                        other.key !== row.key &&
                        same(other.series_id, row.series_id),
                );

                if (duplicate) {
                    this.editor.error = "Seri indikator sudah dipilih.";

                    return;
                }
            }

            /*
             * Validasi grafik dashboard.
             */

            if (type === "charts") {
                if (!row.dataset_id || !row.dimension_key || !row.region_id) {
                    this.editor.error = "Pilih dataset, dimensi, dan wilayah.";

                    return;
                }

                if (!row.start_year || !row.end_year) {
                    this.editor.error = "Pilih tahun awal dan tahun akhir.";

                    return;
                }

                if (Number(row.start_year) > Number(row.end_year)) {
                    this.editor.error =
                        "Tahun akhir tidak boleh lebih kecil dari tahun awal.";

                    return;
                }

                const years = this.editor.years;

                const validStart = years.some((item) =>
                    same(item.value, row.start_year),
                );

                const validEnd = years.some((item) =>
                    same(item.value, row.end_year),
                );

                if (!validStart || !validEnd) {
                    this.editor.error =
                        "Rentang tahun tidak tersedia pada dataset ini.";

                    return;
                }

                if (!preview) {
                    this.editor.error =
                        "Rentang pilihan belum memiliki data tren yang memadai.";

                    return;
                }

                row.preview = {
                    ...clone(preview),

                    label: this.chartTitle(row),
                };

                row.loading = false;

                row.error = "";
            }

            /*
             * Terapkan perubahan pada draft tab.
             * Belum melakukan penyimpanan database.
             */

            if (isNew) {
                this[type].push(clone(row));
            } else {
                this[type].splice(index, 1, clone(row));
            }

            this.messages[type] = null;

            this.errors[type] = {};

            this.closeEditor();
        },

        /* =============================================
           REMOVE ROW
           ============================================= */

        removeRow(type, index) {
            if (this.pending[type] || this.editor || !this[type][index]) {
                return;
            }

            const row = this[type][index];

            const title =
                type === "featured"
                    ? this.featuredTitle(row)
                    : this.chartTitle(row);

            if (!window.confirm(`Hapus "${title}" dari beranda?`)) {
                return;
            }

            this[type].splice(index, 1);

            this.messages[type] = null;

            this.errors[type] = {};
        },

        /* =============================================
           REORDER ROW
           ============================================= */

        moveRow(type, index, direction) {
            if (this.pending[type] || this.editor) {
                return;
            }

            const rows = this[type];

            const target = index + direction;

            if (
                index < 0 ||
                index >= rows.length ||
                target < 0 ||
                target >= rows.length
            ) {
                return;
            }

            const [row] = rows.splice(index, 1);

            rows.splice(target, 0, row);

            this.messages[type] = null;

            this.errors[type] = {};
        },

        /* =============================================
           DRAG AND DROP
           ============================================= */

        startDrag(type, index, event) {
            if (
                this.pending[type] ||
                this.editor ||
                !this[type][index] ||
                !event.dataTransfer
            ) {
                event.preventDefault();

                return;
            }

            this.dragItem = {
                type,

                index,

                key: this[type][index].key,
            };

            event.dataTransfer.effectAllowed = "move";

            event.dataTransfer.setData("text/plain", String(index));
        },

        dropRow(type, index) {
            const drag = this.dragItem;

            this.dragItem = null;

            if (
                !drag ||
                drag.type !== type ||
                this.pending[type] ||
                this.editor
            ) {
                return;
            }

            const rows = this[type];

            const source = rows.findIndex((row) => row.key === drag.key);

            if (
                source < 0 ||
                index < 0 ||
                index >= rows.length ||
                source === index
            ) {
                return;
            }

            const [row] = rows.splice(source, 1);

            rows.splice(index, 0, row);

            this.messages[type] = null;

            this.errors[type] = {};
        },

        /* =============================================
           BUILD PAYLOAD
           ============================================= */

        payload(type) {
            if (type === "featured") {
                return this.featured.map((row) => ({
                    series_id: String(row.series_id ?? ""),

                    label: String(row.label ?? "").trim(),
                }));
            }

            return this.charts.map((row) => ({
                dataset_id: String(row.dataset_id ?? ""),

                dimension_key: row.dimension_key ?? "",

                region_id: String(row.region_id ?? ""),

                start_year: row.start_year ? Number(row.start_year) : null,

                end_year: row.end_year ? Number(row.end_year) : null,

                label: String(row.label ?? "").trim(),
            }));
        },

        /* =============================================
           DIRTY STATE
           ============================================= */

        isDirty(type) {
            if (!this.ready) {
                return false;
            }

            return (
                JSON.stringify(this.payload(type)) !==
                JSON.stringify(this.saved[type])
            );
        },

        /* =============================================
           RESET TAB
           ============================================= */

        resetTab(type) {
            if (!this.isDirty(type) || this.pending[type] || this.editor) {
                return;
            }

            if (!window.confirm("Batalkan seluruh perubahan pada tab ini?")) {
                return;
            }

            this[type] = this.normalize(type, clone(this.saved[type]));

            this.messages[type] = null;

            this.errors[type] = {};

            this.dragItem = null;

            if (type === "charts") {
                this.refreshCharts();
            }
        },

        /* =============================================
           INDEPENDENT SAVE
           ============================================= */

        async saveTab(type) {
            if (
                !Object.hasOwn(LIMITS, type) ||
                !this.isDirty(type) ||
                this.pending[type] ||
                this.editor
            ) {
                return;
            }

            const snapshot = clone(this.payload(type));

            this.pending[type] = true;

            this.messages[type] = null;

            this.errors[type] = {};

            try {
                const response = await fetch(this.updateUrl, {
                    method: "PATCH",

                    credentials: "same-origin",

                    headers: {
                        Accept: "application/json",

                        "Content-Type": "application/json",

                        "X-CSRF-TOKEN": this.csrf,
                    },

                    body: JSON.stringify({
                        _section: type,

                        [type]: snapshot,
                    }),
                });

                const result = await readResponse(response);

                if (result.ok !== true) {
                    throw new Error("Pengaturan gagal disimpan.");
                }

                /*
                 * Hanya memperbarui snapshot tab
                 * yang berhasil disimpan.
                 */

                this.saved[type] = snapshot;

                this.messages[type] = {
                    kind: "success",

                    text: result.message || "Pengaturan berhasil disimpan.",
                };
            } catch (error) {
                this.errors[type] = error.errors ?? {};

                this.messages[type] = {
                    kind: "error",

                    text: error.message || "Pengaturan gagal disimpan.",
                };
            } finally {
                this.pending[type] = false;
            }
        },
    };
}

/* =====================================================
   PUBLIC & ADMIN HOME TREND COMPONENT
   ===================================================== */

export default function homeTrend() {
    const renderer = chartRenderer();

    let destroyed = false;

    return {
        error: "",

        /* =============================================
           INITIALIZATION
           ============================================= */

        init() {
            const data = this.$el.dataset.homeTrend;

            if (!data) {
                return;
            }

            try {
                const item = JSON.parse(data);

                this.draw(item);
            } catch (error) {
                console.error(error);

                this.error = "Data grafik tidak valid.";
            }
        },

        /* =============================================
           DRAW CHART
           ============================================= */

        draw(item) {
            this.$nextTick(async () => {
                if (destroyed) {
                    return;
                }

                try {
                    await renderer.draw(this.$refs.canvas, item, (message) => {
                        if (!destroyed) {
                            this.error = message;
                        }
                    });
                } catch (error) {
                    console.error(error);

                    if (!destroyed) {
                        this.error = "Grafik tidak dapat ditampilkan.";
                    }
                }
            });
        },

        /* =============================================
           FORMAT NUMBER
           ============================================= */

        format(value) {
            return formatNumber(value);
        },

        /* =============================================
           CLEANUP
           ============================================= */

        destroy() {
            destroyed = true;

            renderer.destroy();
        },
    };
}
