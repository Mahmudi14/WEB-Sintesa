import { buildOption } from "../utils/chart-builder.js";

const formatNumber = (value) =>
    value == null
        ? "—"
        : new Intl.NumberFormat("id-ID", {
              maximumFractionDigits: 6,
          }).format(value);

const emptyOption = (label) => ({
    value: "",
    label,
});

const trendData = (item, years) => {
    if (!item) return null;

    const length = Number(years);

    return {
        ...item,
        years: length > 0 ? item.years.slice(-length) : item.years,
        values: length > 0 ? item.values.slice(-length) : item.values,
    };
};

function chartRenderer() {
    let instance = null;
    let observer = null;
    let revision = 0;
    let destroyed = false;

    return {
        async draw(element, item) {
            const current = ++revision;

            if (destroyed || !element) return;

            if (!item) {
                instance?.clear();
                return;
            }

            if (!instance) {
                const echarts = await import("echarts");

                if (destroyed || current !== revision) {
                    return;
                }

                instance = echarts.init(element);

                observer = new ResizeObserver(() => {
                    if (element.clientWidth > 0) {
                        instance?.resize();
                    }
                });

                observer.observe(element);
            }

            if (destroyed || current !== revision) {
                return;
            }

            const frame = {
                labels: item.years.map(String),
                unit: item.unit,
                series: [
                    {
                        name: item.series_name,
                        values: item.values,
                    },
                ],
            };

            const option = buildOption(
                {
                    type: "line",
                    unit: item.unit,
                },
                frame,
                element.clientWidth < 520,
                [item.color || "#5F9598"],
            );

            option.xAxis.axisLabel.interval = "auto";
            option.xAxis.axisLabel.hideOverlap = true;

            option.tooltip.valueFormatter = (value) =>
                value == null
                    ? "—"
                    : `${formatNumber(value)} ${item.unit ?? ""}`.trim();

            option.series[0].label.formatter = (point) =>
                formatNumber(point.value);

            option.yAxis.axisLabel.formatter = formatNumber;

            instance.setOption(option, {
                notMerge: true,
            });

            instance.resize();
        },

        destroy() {
            destroyed = true;
            revision++;

            observer?.disconnect();
            instance?.dispose();

            instance = null;
            observer = null;
        },
    };
}

export function homeSettings() {
    const renderer = chartRenderer();

    let nextKey = 0;

    return {
        catalog: [],

        featured: [],
        charts: [],

        defaultSeries: "",
        chartYears: "5",

        showFeatured: true,
        showChart: true,
        showModules: true,
        showCalendar: true,
        showPhenomena: true,
        showResources: true,

        chartError: "",

        init() {
            const data = JSON.parse(this.$el.dataset.homeSettings);

            this.catalog = data.catalog ?? [];

            const settings = data.settings;

            this.showFeatured = Boolean(settings.show_featured);
            this.showChart = Boolean(settings.show_chart);
            this.showModules = Boolean(settings.show_modules);
            this.showCalendar = Boolean(settings.show_calendar);
            this.showPhenomena = Boolean(settings.show_phenomena);
            this.showResources = Boolean(settings.show_resources);

            this.chartYears = String(settings.chart_years);

            this.featured = this.normalizeRows(data.featured, 4);

            this.charts = this.normalizeRows(data.charts, 12);

            this.defaultSeries = String(data.defaultSeries ?? "");

            this.ensureDefault();
        },

        destroy() {
            renderer.destroy();
        },

        normalizeRows(rows, limit) {
            return (Array.isArray(rows) ? rows : [])
                .slice(0, limit)
                .map((row) => {
                    const id = String(row?.series_id ?? "");

                    const item = this.findSeries(id);

                    return {
                        key: ++nextKey,
                        indicator_id: item?.indicator_id ?? "",
                        series_id: item?.id ?? "",
                        label: typeof row?.label === "string" ? row.label : "",
                    };
                });
        },

        findSeries(id) {
            return this.catalog.find((item) => item.id === String(id));
        },

        get groups() {
            return [
                {
                    type: "featured",
                    title: "Indikator Unggulan",
                    description:
                        "Tentukan indikator, seri, dan urutan card pada beranda.",
                    limit: 4,
                    rows: this.featured,
                    enabled: this.showFeatured,
                },
                {
                    type: "charts",
                    title: "Grafik Tren Indikator",
                    description:
                        "Tentukan indikator yang dapat dipilih oleh pengguna portal.",
                    limit: 12,
                    rows: this.charts,
                    enabled: this.showChart,
                },
            ];
        },

        get indicatorOptions() {
            const indicators = new Map();

            for (const item of this.catalog) {
                if (!indicators.has(item.indicator_id)) {
                    indicators.set(item.indicator_id, {
                        value: item.indicator_id,
                        label: item.name,
                        note: item.short,
                    });
                }
            }

            return [emptyOption("Pilih indikator"), ...indicators.values()];
        },

        seriesOptions(type, row) {
            const rows = this[type];

            return [
                emptyOption("Pilih seri data"),

                ...this.catalog
                    .filter(
                        (item) =>
                            item.indicator_id === row.indicator_id &&
                            !rows.some(
                                (other) =>
                                    other.key !== row.key &&
                                    other.series_id === item.id,
                            ),
                    )
                    .map((item) => ({
                        value: item.id,
                        label: item.series_name,
                        note: `Data terbaru ${item.latest_year}`,
                    })),
            ];
        },

        setIndicator(type, row, value) {
            row.indicator_id = value;
            row.series_id = "";
            row.label = "";

            const options = this.seriesOptions(type, row).filter(
                (option) => option.value,
            );

            const total = options.find(
                (option) => option.label.toLowerCase() === "total",
            );

            row.series_id = total?.value ?? options[0]?.value ?? "";

            this.ensureDefault();
        },

        setSeries(type, row, value) {
            const valid = this.seriesOptions(type, row).some(
                (option) => option.value === value,
            );

            if (!valid) return;

            row.series_id = value;

            this.ensureDefault();
        },

        addRow(type) {
            const limit = type === "featured" ? 4 : 12;

            if (this[type].length >= limit) return;

            this[type].push({
                key: ++nextKey,
                indicator_id: "",
                series_id: "",
                label: "",
            });
        },

        removeRow(type, index) {
            this[type].splice(index, 1);

            this.ensureDefault();
        },

        moveRow(type, index, direction) {
            const rows = this[type];
            const target = index + direction;

            if (target < 0 || target >= rows.length) {
                return;
            }

            const [row] = rows.splice(index, 1);

            rows.splice(target, 0, row);
        },

        ensureDefault() {
            const ids = this.charts.map((row) => row.series_id).filter(Boolean);

            if (!ids.includes(this.defaultSeries)) {
                this.defaultSeries = ids[0] ?? "";
            }
        },

        get chartYearOptions() {
            return [
                { value: "5", label: "5 tahun terakhir" },
                { value: "10", label: "10 tahun terakhir" },
                { value: "0", label: "Semua tahun" },
            ];
        },

        setChartYears(value) {
            if (
                this.chartYearOptions.some((option) => option.value === value)
            ) {
                this.chartYears = value;
            }
        },

        get defaultOptions() {
            return [
                emptyOption("Pilih grafik default"),

                ...this.charts
                    .filter((row) => this.findSeries(row.series_id))
                    .map((row) => {
                        const item = this.findSeries(row.series_id);

                        return {
                            value: item.id,
                            label: row.label.trim() || item.name,
                            note: item.series_name,
                        };
                    }),
            ];
        },

        setDefault(value) {
            this.defaultSeries = value;

            this.ensureDefault();
        },

        get previewFeatured() {
            if (!this.showFeatured) return [];

            return this.featured
                .map((row) => {
                    const item = this.findSeries(row.series_id);

                    return item
                        ? {
                              ...item,
                              label: row.label.trim() || item.name,
                          }
                        : null;
                })
                .filter(Boolean);
        },

        get previewTrend() {
            if (!this.showChart) return null;

            const row = this.charts.find(
                (row) => row.series_id === this.defaultSeries,
            );

            if (!row) return null;

            const item = this.findSeries(row.series_id);

            return item
                ? trendData(
                      {
                          ...item,
                          label: row.label.trim() || item.name,
                      },
                      this.chartYears,
                  )
                : null;
        },

        renderPreview(item) {
            this.$nextTick(async () => {
                try {
                    await renderer.draw(this.$refs.canvas, item);

                    this.chartError = "";
                } catch (error) {
                    console.error(error);

                    this.chartError = "Preview grafik tidak dapat dimuat.";
                }
            });
        },
    };
}

export default function homeTrend() {
    const renderer = chartRenderer();

    return {
        charts: [],
        selected: "",
        chartYears: 5,

        error: "",

        init() {
            const data = JSON.parse(this.$el.dataset.homeTrend);

            this.charts = data.charts ?? [];
            this.chartYears = Number(data.chartYears);

            this.selected = this.charts.some(
                (item) => item.id === data.defaultSeries,
            )
                ? data.defaultSeries
                : (this.charts[0]?.id ?? "");

            this.draw();
        },

        destroy() {
            renderer.destroy();
        },

        get chartOptions() {
            return this.charts.map((item) => ({
                value: item.id,
                label: item.label,
                note: item.series_name,
            }));
        },

        get active() {
            const item = this.charts.find((item) => item.id === this.selected);

            return trendData(item, this.chartYears);
        },

        setChart(value) {
            if (!this.charts.some((item) => item.id === value)) {
                return;
            }

            this.selected = value;

            this.draw();
        },

        format: formatNumber,

        draw() {
            this.$nextTick(async () => {
                try {
                    await renderer.draw(this.$refs.canvas, this.active);

                    this.error = "";
                } catch (error) {
                    console.error(error);

                    this.error = "Grafik tidak dapat dimuat.";
                }
            });
        },
    };
}
