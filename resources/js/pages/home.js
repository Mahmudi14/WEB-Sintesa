import { buildOption } from "../utils/chart-builder.js";

const LIMITS = {
    featured: 4,
    charts: 2,
};

const YEAR_OPTIONS = [
    { value: "5", label: "5 tahun terakhir" },
    { value: "10", label: "10 tahun terakhir" },
    { value: "0", label: "Semua tahun" },
];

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
    let revision = 0;
    let destroyed = false;
    let currentItem = null;
    let element = null;

    async function render() {
        const current = ++revision;

        if (destroyed || !element || !element.clientWidth) {
            return;
        }

        if (!currentItem) {
            instance?.clear();
            return;
        }

        if (!instance) {
            const echarts = await import("echarts");

            if (destroyed || current !== revision) {
                return;
            }

            instance = echarts.init(element);
        }

        if (destroyed || current !== revision) {
            return;
        }

        const item = currentItem;

        const chartOption = buildOption(
            item.config,
            item.frame,
            element.clientWidth < 520,
            item.palette?.length ? item.palette : ["#5F9598"],
        );

        chartOption.xAxis.axisLabel.interval = "auto";
        chartOption.xAxis.axisLabel.hideOverlap = true;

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

        instance.setOption(chartOption, {
            notMerge: true,
        });

        instance.resize();
    }

    return {
        async draw(target, item) {
            if (destroyed || !target) return;

            currentItem = item;
            element = target;

            if (!observer) {
                observer = new ResizeObserver(() => {
                    if (!element?.clientWidth) return;

                    if (instance) {
                        instance.resize();
                    } else if (currentItem) {
                        render().catch(console.error);
                    }
                });

                observer.observe(element);
            }

            if (!item) {
                revision++;
                instance?.clear();
                return;
            }

            await render();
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
        },
    };
}

/* =====================================================
   ADMIN HOME SETTINGS
   ===================================================== */

export function homeSettings() {
    let nextKey = 0;
    let editorRevision = 0;

    return {
        activeTab: "featured",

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
            const data = JSON.parse(this.$el.dataset.homeSettings);

            this.catalog = data.catalog ?? [];

            this.dashboardCatalog = data.dashboardCatalog ?? [];

            this.settings = data.settings ?? {};

            this.featured = this.normalize("featured", data.featured);

            this.charts = this.normalize("charts", data.charts);

            this.saved.featured = clone(this.payload("featured"));

            this.saved.charts = clone(this.payload("charts"));

            this.ready = true;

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
            editorRevision++;

            window.removeEventListener("beforeunload", this.leaveHandler);
        },

        normalize(type, rows = []) {
            return (Array.isArray(rows) ? rows : [])
                .slice(0, LIMITS[type])
                .map((row) => {
                    if (type === "featured") {
                        const item = this.findSeries(row.series_id);

                        return {
                            key: ++nextKey,

                            indicator_id: item?.indicator_id ?? "",

                            series_id: String(row.series_id ?? ""),

                            label: row.label ?? "",
                        };
                    }

                    return {
                        key: ++nextKey,

                        dataset_id: String(row.dataset_id ?? ""),

                        dimension_key: row.dimension_key ?? "",

                        region_id: String(row.region_id ?? ""),

                        chart_years: String(row.chart_years ?? 5),

                        label: row.label ?? "",

                        preview: null,

                        loading: false,

                        error: "",
                    };
                });
        },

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

        yearLabel(value) {
            return (
                YEAR_OPTIONS.find((item) => same(item.value, value))?.label ??
                "Semua tahun"
            );
        },

        get chartYearOptions() {
            return YEAR_OPTIONS;
        },

        /* =============================================
           INDICATOR OPTIONS
           ============================================= */

        get indicatorOptions() {
            const indicators = new Map();

            for (const item of this.catalog) {
                if (!indicators.has(item.indicator_id)) {
                    indicators.set(item.indicator_id, {
                        value: String(item.indicator_id),
                        label: item.name,
                        note: item.short,
                    });
                }
            }

            return [...indicators.values()];
        },

        get editorSeriesOptions() {
            if (!this.editor) return [];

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
            if (!this.editor) return;

            const row = this.editor.row;

            row.indicator_id = String(value);

            row.label = "";

            const options = this.editorSeriesOptions;

            const total = options.find(
                (item) => item.label.toLowerCase() === "total",
            );

            row.series_id = total?.value ?? options[0]?.value ?? "";

            this.editor.error = "";
        },

        setSeries(value) {
            if (!this.editor) return;

            const valid = this.editorSeriesOptions.some((item) =>
                same(item.value, value),
            );

            if (valid) {
                this.editor.row.series_id = String(value);
            }
        },

        /* =============================================
           DASHBOARD OPTIONS
           ============================================= */

        get categoryOptions() {
            return [
                ...new Set(this.dashboardCatalog.map((item) => item.category)),
            ].map((category) => option(category, category));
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
            if (!this.editor) return;

            this.editor.category = value;

            this.setDataset(this.datasetOptions[0]?.value ?? "");
        },

        setDataset(value) {
            if (!this.editor) return;

            const row = this.editor.row;

            row.dataset_id = String(value);

            row.dimension_key = "";

            row.region_id = "";

            row.label = "";

            this.editor.dimensions = [];

            this.editor.regions = [];

            this.loadEditorPreview();
        },

        setDimension(value) {
            if (!this.editor) return;

            this.editor.row.dimension_key = String(value);

            this.editor.row.region_id = "";

            this.loadEditorPreview();
        },

        setRegion(value) {
            if (!this.editor) return;

            this.editor.row.region_id = String(value);

            this.loadEditorPreview();
        },

        setChartYears(value) {
            if (!this.editor) return;

            this.editor.row.chart_years = String(value);

            this.loadEditorPreview();
        },

        /* =============================================
           PREVIEW REQUEST
           ============================================= */

        async requestPreview(row) {
            const url = new URL(
                this.$root.dataset.previewUrl,
                window.location.origin,
            );

            url.searchParams.set("preview", "1");

            url.searchParams.set("dataset_id", row.dataset_id);

            url.searchParams.set("chart_years", row.chart_years);

            if (row.dimension_key) {
                url.searchParams.set("dimension_key", row.dimension_key);
            }

            if (row.region_id) {
                url.searchParams.set("region_id", row.region_id);
            }

            const response = await fetch(url, {
                credentials: "same-origin",

                headers: {
                    Accept: "application/json",
                },
            });

            return readResponse(response);
        },

        async loadEditorPreview() {
            if (!this.editor || this.editor.type !== "charts") {
                return;
            }

            const current = ++editorRevision;

            const editor = this.editor;

            editor.loading = true;

            editor.preview = null;

            editor.error = "";

            if (!editor.row.dataset_id) {
                editor.loading = false;
                return;
            }

            try {
                const result = await this.requestPreview(editor.row);

                if (current !== editorRevision || !this.editor) {
                    return;
                }

                editor.dimensions = result.dimensions ?? [];

                editor.regions = result.regions ?? [];

                editor.row.dimension_key = result.selection.dimension_key;

                editor.row.region_id = result.selection.region_id;

                editor.preview = result.chart ?? null;

                editor.error = result.message ?? "";
            } catch (error) {
                if (current === editorRevision && this.editor) {
                    editor.error = error.message;
                }
            } finally {
                if (current === editorRevision && this.editor) {
                    editor.loading = false;
                }
            }
        },

        async refreshChart(row) {
            row.loading = true;

            row.error = "";

            row.preview = null;

            try {
                const result = await this.requestPreview(row);

                if (
                    !same(result.selection.dimension_key, row.dimension_key) ||
                    !same(result.selection.region_id, row.region_id)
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
                row.error = error.message;
            } finally {
                row.loading = false;
            }
        },

        refreshCharts() {
            return Promise.all(
                this.charts.map((row) => this.refreshChart(row)),
            );
        },

        /* =============================================
           MODAL
           ============================================= */

        openEditor(type, index = null) {
            if (this.editor || this.pending[type]) {
                return;
            }

            const isNew = index === null;

            if (isNew && this[type].length >= LIMITS[type]) {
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
                              chart_years: "5",
                              label: "",
                          };
            } else {
                row = clone(this[type][index]);
            }

            this.editor = {
                type,
                index,
                isNew,
                row,

                category: this.findDataset(row.dataset_id)?.category ?? "",

                dimensions: [],

                regions: [],

                preview: null,

                loading: false,

                error: "",
            };

            if (type === "charts") {
                if (row.dataset_id) {
                    this.loadEditorPreview();
                }
            }

            this.$nextTick(() => {
                if (!this.$refs.editorDialog.open) {
                    this.$refs.editorDialog.showModal();
                }
            });
        },

        closeEditor() {
            editorRevision++;

            this.$refs.editorDialog?.close();

            this.editor = null;
        },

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

            if (type === "charts") {
                if (
                    !row.dataset_id ||
                    !row.dimension_key ||
                    !row.region_id ||
                    !preview
                ) {
                    this.editor.error =
                        "Pilih dataset, dimensi, dan wilayah yang memiliki data tren.";

                    return;
                }

                row.preview = {
                    ...clone(preview),

                    label: this.chartTitle(row),
                };

                row.loading = false;

                row.error = "";
            }

            if (isNew) {
                this[type].push(row);
            } else {
                this[type].splice(index, 1, row);
            }

            this.messages[type] = null;

            this.errors[type] = {};

            this.closeEditor();
        },

        /* =============================================
           REMOVE & REORDER
           ============================================= */

        removeRow(type, index) {
            if (this.pending[type] || this.editor) {
                return;
            }

            if (!window.confirm("Hapus pilihan ini?")) {
                return;
            }

            this[type].splice(index, 1);

            this.messages[type] = null;

            this.errors[type] = {};
        },

        moveRow(type, index, direction) {
            if (this.pending[type] || this.editor) {
                return;
            }

            const rows = this[type];

            const target = index + direction;

            if (target < 0 || target >= rows.length) {
                return;
            }

            const [row] = rows.splice(index, 1);

            rows.splice(target, 0, row);

            this.messages[type] = null;
        },

        startDrag(type, index, event) {
            if (this.pending[type] || this.editor) {
                event.preventDefault();
                return;
            }

            this.dragItem = { type, index };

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

            if (
                drag.index < 0 ||
                drag.index >= this[type].length ||
                index < 0 ||
                index >= this[type].length
            ) {
                return;
            }

            const [row] = this[type].splice(drag.index, 1);

            this[type].splice(index, 0, row);

            this.messages[type] = null;
        },

        /* =============================================
           PAYLOAD & DIRTY STATE
           ============================================= */

        payload(type) {
            if (type === "featured") {
                return this.featured.map((row) => ({
                    series_id: String(row.series_id ?? ""),

                    label: String(row.label ?? "").trim(),
                }));
            }

            return this.charts.map((row) => ({
                dataset_id: String(row.dataset_id),

                dimension_key: row.dimension_key,

                region_id: String(row.region_id),

                chart_years: Number(row.chart_years),

                label: String(row.label ?? "").trim(),
            }));
        },

        isDirty(type) {
            return (
                this.ready &&
                JSON.stringify(this.payload(type)) !==
                    JSON.stringify(this.saved[type])
            );
        },

        resetTab(type) {
            if (!this.isDirty(type) || this.pending[type] || this.editor) {
                return;
            }

            if (!window.confirm("Batalkan perubahan pada tab ini?")) {
                return;
            }

            this[type] = this.normalize(type, clone(this.saved[type]));

            this.messages[type] = null;

            this.errors[type] = {};

            if (type === "charts") {
                this.refreshCharts();
            }
        },

        /* =============================================
           INDEPENDENT SAVE
           ============================================= */

        async saveTab(type) {
            if (!this.isDirty(type) || this.pending[type] || this.editor) {
                return;
            }

            const snapshot = clone(this.payload(type));

            this.pending[type] = true;

            this.messages[type] = null;

            this.errors[type] = {};

            try {
                const response = await fetch(this.$root.dataset.updateUrl, {
                    method: "PATCH",

                    credentials: "same-origin",

                    headers: {
                        Accept: "application/json",

                        "Content-Type": "application/json",

                        "X-CSRF-TOKEN": this.$root.dataset.csrf,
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
   PUBLIC & ADMIN CHART COMPONENT
   ===================================================== */

export default function homeTrend() {
    const renderer = chartRenderer();

    return {
        error: "",

        init() {
            const data = this.$el.dataset.homeTrend;

            if (data) {
                try {
                    this.draw(JSON.parse(data));
                } catch {
                    this.error = "Data grafik tidak valid.";
                }
            }
        },

        draw(item) {
            this.$nextTick(async () => {
                try {
                    await renderer.draw(this.$refs.canvas, item);

                    this.error = "";
                } catch (error) {
                    console.error(error);

                    this.error = "Grafik tidak dapat ditampilkan.";
                }
            });
        },

        format(value) {
            return formatNumber(value);
        },

        destroy() {
            renderer.destroy();
        },
    };
}
