import { buildOption } from "../utils/chart-builder.js";

export default function dashboardPreview() {
    let instance = null;
    let observer = null;
    let destroyed = false;

    return {
        loading: true,
        error: "",

        async init() {
            try {
                const { config, frame, palette } = JSON.parse(
                    this.$el.dataset.chart,
                );
                const echarts = await import("echarts");

                if (destroyed) return;

                await this.$nextTick();

                instance = echarts.init(this.$refs.canvas);

                const draw = () => {
                    const option = buildOption(
                        config,
                        frame,
                        this.$refs.canvas.clientWidth < 520,
                        palette,
                    );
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

                    // Tampilkan nilai negatif apabila tersedia.
                    if (minimum < 0) {
                        const axis =
                            config.type === "horizontal"
                                ? option.xAxis
                                : option.yAxis;
                        if (axis) axis.min = minimum;
                    }

                    instance.setOption(option, { notMerge: true });
                };

                draw();

                observer = new ResizeObserver(() => instance?.resize());
                observer.observe(this.$refs.canvas);
            } catch (error) {
                console.error("SINTESA Dashboard Preview:", error);
                this.error = "Grafik tidak dapat ditampilkan.";
            } finally {
                this.loading = false;
            }
        },

        destroy() {
            destroyed = true;
            observer?.disconnect();
            instance?.dispose();
            instance = null;
        },
    };
}
