import {
    optionsOf,
    prepareFrame,
    buildOption,
    formatNumber,
} from "../utils/chart-builder.js";

const supported = new Set([
    "line",
    "bar",
    "horizontal",
    "grouped",
    "stacked",
    "stacked100",
    "donut",
    "pyramid",
]);
const validFrame = (frame) =>
    frame &&
    Array.isArray(frame.labels) &&
    frame.labels.length &&
    Array.isArray(frame.series) &&
    frame.series.length &&
    frame.series.every(
        (s) =>
            Array.isArray(s.values) && s.values.length === frame.labels.length,
    );
export default function dashboardPage() {
    // Keep the ECharts instance outside Alpine's reactive proxy.
    let instance = null,
        observer = null,
        destroyed = false,
        previousWidth = 0;
    return {
        charts: [],
        category: "",
        chartId: "",
        region: "",
        year: "",
        from: "",
        to: "",
        tableOpen: false,
        loading: true,
        error: "",
        fullscreen: false,
        async init() {
            try {
                this.charts = JSON.parse(this.$el.dataset.dashboard)
                    .filter(
                        (c) =>
                            c.enabled !== false &&
                            supported.has(c.type) &&
                            Array.isArray(c.frames) &&
                            c.frames.some(validFrame),
                    )
                    .map((c) => ({
                        ...c,
                        frames: c.frames.filter(validFrame),
                    }));
                if (!this.charts.length) {
                    this.loading = false;
                    this.error = "Belum ada visualisasi yang tersedia.";
                    return;
                }
                this.category = this.charts[0].category;
                this.chartId = this.categoryCharts[0].id;
                this.resetFilters();
                await this.$nextTick();
                const echarts = await import("echarts");
                if (destroyed) return;
                this.loading = false;
                await this.$nextTick();
                instance = echarts.init(this.$refs.canvas);
                this.draw();
                observer = new ResizeObserver(() => {
                    if (!instance) return;
                    instance.resize();
                    const width = this.$refs.canvas.clientWidth;
                    if (width < 520 !== previousWidth < 520) this.draw();
                });
                observer.observe(this.$refs.canvas);
            } catch (error) {
                console.error("SINTESA Dashboard:", error);
                this.error =
                    "Visualisasi tidak dapat dimuat. Silakan muat ulang halaman.";
                this.loading = false;
            }
        },
        destroy() {
            destroyed = true;
            observer?.disconnect();
            instance?.dispose();
            instance = null;
        },
        get categoryOptions() {
            return optionsOf(this.charts.map((c) => c.category));
        },
        get categoryCharts() {
            return this.charts.filter((c) => c.category === this.category);
        },
        get chartOptions() {
            return this.categoryCharts.map((c) => ({
                value: c.id,
                label: c.title,
            }));
        },
        get active() {
            return this.charts.find((c) => c.id === this.chartId);
        },
        get regionOptions() {
            return optionsOf((this.active?.frames ?? []).map((f) => f.region));
        },
        get regionalFrames() {
            return (this.active?.frames ?? []).filter(
                (f) => f.region === this.region,
            );
        },
        get yearOptions() {
            return optionsOf(
                this.regionalFrames
                    .filter((f) => f.year != null)
                    .map((f) => Number(f.year))
                    .sort((a, b) => b - a),
            );
        },
        get frame() {
            return this.yearOptions.length
                ? this.regionalFrames.find((f) => String(f.year) === this.year)
                : this.regionalFrames.find((f) => f.year == null);
        },
        get isTrend() {
            return (
                this.active?.type === "line" &&
                this.frame?.year == null &&
                !!this.frame
            );
        },
        get periodOptions() {
            return this.isTrend
                ? optionsOf(
                      this.frame.labels
                          .map(Number)
                          .filter(Number.isFinite)
                          .sort((a, b) => a - b),
                  )
                : [];
        },
        get fromOptions() {
            return this.periodOptions;
        },
        get toOptions() {
            return [...this.periodOptions].reverse();
        },
        get prepared() {
            return this.active && this.frame
                ? prepareFrame(this.active, this.frame, this.from, this.to)
                : null;
        },
        get periodLabel() {
            return this.isTrend
                ? `${this.from}–${this.to}`
                : String(this.frame?.year ?? "");
        },
        get subtitle() {
            return [this.region, this.periodLabel, this.prepared?.unit]
                .filter(Boolean)
                .join(" · ");
        },
        get tableHeading() {
            return this.active?.type === "pyramid"
                ? "Kelompok umur"
                : this.isTrend
                  ? "Tahun"
                  : this.region === "Seluruh kabupaten"
                    ? "Kabupaten"
                    : "Kategori";
        },
        format: formatNumber,
        setCategory(value) {
            this.category = value;
            this.chartId = this.categoryCharts[0]?.id ?? "";
            this.resetFilters();
            this.draw();
        },
        setChart(value) {
            this.chartId = value;
            this.resetFilters();
            this.draw();
        },
        setRegion(value) {
            this.region = value;
            this.resetPeriods();
            this.draw();
        },
        setYear(value) {
            this.year = value;
            this.draw();
        },
        setFrom(value) {
            this.from = value;
            if (Number(this.from) > Number(this.to)) this.to = value;
            this.draw();
        },
        setTo(value) {
            this.to = value;
            if (Number(this.to) < Number(this.from)) this.from = value;
            this.draw();
        },
        resetPeriods() {
            this.year = this.yearOptions[0]?.value ?? "";
            this.from = this.fromOptions[0]?.value ?? "";
            this.to = this.toOptions[0]?.value ?? "";
        },
        resetFilters() {
            this.region = this.regionOptions[0]?.value ?? "";
            this.resetPeriods();
        },
        reset() {
            this.resetFilters();
            this.draw();
        },

        draw() {
            if (!instance) return;

            const frame = this.prepared;

            if (!frame || !frame.labels.length) {
                instance.clear();
                return;
            }

            previousWidth = this.$refs.canvas.clientWidth;

            try {
                const palette = JSON.parse(this.$el.dataset.chartColors);

                instance.setOption(
                    buildOption(
                        this.active,
                        frame,
                        previousWidth < 520,
                        palette,
                    ),
                    {
                        notMerge: true,
                    },
                );

                this.error = "";

                this.$nextTick(() => instance?.resize());
            } catch (error) {
                console.error(error);

                instance.clear();

                this.error =
                    "Grafik tidak dapat ditampilkan untuk pilihan ini.";
            }
        },

        async toggleFullscreen() {
            try {
                if (document.fullscreenElement === this.$refs.card)
                    await document.exitFullscreen();
                else if (this.$refs.card.requestFullscreen)
                    await this.$refs.card.requestFullscreen();
                else throw new Error("Fullscreen tidak tersedia");
            } catch (error) {
                alert("Mode layar penuh tidak tersedia pada browser ini.");
            }
        },
        fullscreenChanged() {
            this.fullscreen = document.fullscreenElement === this.$refs.card;
            this.$nextTick(() => instance?.resize());
        },
        download() {
            if (!instance || !this.prepared || this.error) return;
            const link = document.createElement("a");
            link.href = instance.getDataURL({
                type: "png",
                pixelRatio: 3,
                backgroundColor: "#fff",
            });
            const slug = String(this.region)
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, "-");
            link.download = `sintesa-${this.chartId}-${slug}-${this.periodLabel}.png`;
            document.body.appendChild(link);
            link.click();
            link.remove();
        },
    };
}
