import { buildOption } from "../utils/chart-builder.js";

export default function dashboardPreview() {
    let instance = null;
    let observer = null;
    let destroyed = false;
    let chartType = "";

    return {
        loading: true,
        error: "",
        downloadError: "",

        async init() {
            try {
                const { config, frame, palette } = JSON.parse(
                    this.$el.dataset.chart,
                );

                chartType = config.type;

                const echarts = await import("echarts");

                await this.$nextTick();

                if (destroyed || !this.$refs.canvas) return;

                const canvas = this.$refs.canvas;

                instance = echarts.init(canvas);

                const minimum = frame.series.reduce(
                    (min, series) =>
                        series.values.reduce(
                            (value, item) =>
                                Number.isFinite(item)
                                    ? Math.min(value, item)
                                    : value,
                            min,
                        ),
                    0,
                );

                let mobile = canvas.clientWidth < 520;

                const draw = () => {
                    const option = buildOption(config, frame, mobile, palette);

                    if (minimum < 0) {
                        const axis =
                            config.type === "horizontal"
                                ? option.xAxis
                                : option.yAxis;

                        if (axis) axis.min = minimum;
                    }

                    instance?.setOption(option, {
                        notMerge: true,
                    });
                };

                draw();

                observer = new ResizeObserver(() => {
                    if (destroyed || !instance) return;

                    const nextMobile = canvas.clientWidth < 520;

                    if (mobile !== nextMobile) {
                        mobile = nextMobile;

                        draw();
                    }

                    instance.resize();
                });

                observer.observe(canvas);
            } catch (error) {
                if (!destroyed) {
                    console.error("SINTESA Dashboard Preview:", error);

                    this.error = "Grafik tidak dapat ditampilkan.";

                    observer?.disconnect();
                    instance?.dispose();

                    instance = null;
                }
            } finally {
                if (!destroyed) {
                    this.loading = false;
                }
            }
        },

        downloadChart(name) {
            if (
                destroyed ||
                !instance ||
                instance.isDisposed() ||
                this.loading ||
                this.error
            ) {
                return;
            }

            this.downloadError = "";

            let link = null;

            try {
                const filename = String(name || "grafik")
                    .toLowerCase()
                    .normalize("NFKD")
                    .replace(/[\u0300-\u036f]/g, "")
                    .replace(/[^a-z0-9]+/g, "-")
                    .replace(/^-+|-+$/g, "")
                    .slice(0, 120);

                const image = instance.getDataURL({
                    type: "png",
                    pixelRatio: 2,
                    backgroundColor: "#ffffff",
                    excludeComponents: ["toolbox"],
                });

                link = document.createElement("a");

                link.href = image;

                link.download = `sintesa-${filename || "grafik"}-${chartType || "grafik"}.png`;

                document.body.appendChild(link);

                link.click();
            } catch (error) {
                console.error("SINTESA Download Chart:", error);

                this.downloadError =
                    "Grafik gagal diunduh. Silakan coba kembali.";
            } finally {
                link?.remove();
            }
        },

        destroy() {
            destroyed = true;

            observer?.disconnect();
            instance?.dispose();

            instance = null;
            observer = null;
        },
    };
}
