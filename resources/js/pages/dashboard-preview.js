import { buildOption, recommendedChartHeight } from "../utils/chart-builder.js";

export default function dashboardPreview() {
    let instance = null;

    let observer = null;

    let destroyed = false;

    let chartType = "";

    let canvas = null;

    let originalMinHeight = "";

    let lastWidth = 0;

    let lastHeight = 0;

    return {
        /* =============================================
           STATE
           ============================================= */

        loading: true,

        error: "",

        downloadError: "",

        /* =============================================
           INITIALIZATION
           ============================================= */

        async init() {
            try {
                const { config, frame, palette } = JSON.parse(
                    this.$el.dataset.chart,
                );

                chartType = config.type;

                /*
                 * Lazy loading ECharts.
                 */

                const echarts = await import("echarts");

                await this.$nextTick();

                if (destroyed || !this.$refs.canvas) {
                    return;
                }

                canvas = this.$refs.canvas;

                originalMinHeight = canvas.style.minHeight;

                /* =====================================
                   DRAW CHART
                   ===================================== */

                const draw = () => {
                    if (
                        destroyed ||
                        !canvas.clientWidth ||
                        !canvas.clientHeight
                    ) {
                        return;
                    }

                    const width = canvas.clientWidth;

                    const mobile = width < 520;

                    /*
                     * Pertahankan pilihan legenda
                     * dan rentang zoom sebelumnya.
                     */

                    const previous = instance?.getOption();

                    const selected = previous?.legend?.[0]?.selected;

                    const oldStart = previous?.dataZoom?.[0]?.startValue;

                    let startIndex = 0;

                    if (typeof oldStart === "number") {
                        startIndex = oldStart;
                    } else if (typeof oldStart === "string") {
                        startIndex = Math.max(
                            0,

                            frame.labels.map(String).indexOf(oldStart),
                        );
                    }

                    /* =================================
                       SMART CHART HEIGHT
                       ================================= */

                    /*
                     * Kembalikan tinggi asli sebelum
                     * menentukan ukuran yang baru.
                     *
                     * Jenis grafik selain Line Chart
                     * tetap menggunakan layout asli.
                     */

                    canvas.style.minHeight = originalMinHeight;

                    if (chartType === "line") {
                        const height = recommendedChartHeight(
                            config,

                            frame,

                            width,

                            canvas.clientHeight,
                        );

                        canvas.style.minHeight = `${height}px`;
                    }

                    lastWidth = canvas.clientWidth;

                    lastHeight = canvas.clientHeight;

                    /* =================================
                       INITIALIZE ECHARTS
                       ================================= */

                    if (!instance) {
                        instance = echarts.init(canvas);
                    } else {
                        instance.resize();
                    }

                    /* =================================
                       BUILD ADAPTIVE CHART OPTION
                       ================================= */

                    const option = buildOption(
                        config,

                        frame,

                        mobile,

                        palette,

                        {
                            width: lastWidth,

                            startIndex,
                        },
                    );

                    /*
                     * Pertahankan seri yang dipilih
                     * atau disembunyikan melalui legenda.
                     */

                    if (selected && option.legend) {
                        option.legend.selected = selected;
                    }

                    instance.setOption(
                        option,

                        {
                            notMerge: true,
                        },
                    );

                    this.error = "";
                };

                /* =====================================
                   SAFE CHART RENDERING
                   ===================================== */

                const safeDraw = () => {
                    try {
                        draw();
                    } catch (error) {
                        if (destroyed) {
                            return;
                        }

                        console.error(
                            "SINTESA Dashboard Preview:",

                            error,
                        );

                        this.error = "Grafik tidak dapat ditampilkan.";

                        instance?.clear();
                    }
                };

                /*
                 * Render grafik pertama kali.
                 */

                safeDraw();

                /* =====================================
                   RESPONSIVE RESIZE OBSERVER
                   ===================================== */

                observer = new ResizeObserver(() => {
                    if (
                        destroyed ||
                        !canvas?.clientWidth ||
                        !canvas?.clientHeight
                    ) {
                        return;
                    }

                    /*
                     * Ketika lebar berubah,
                     * hitung kembali kapasitas
                     * periode dan posisi label.
                     */

                    if (!instance || canvas.clientWidth !== lastWidth) {
                        safeDraw();
                    } else if (canvas.clientHeight !== lastHeight) {
                        /*
                         * Jika hanya tinggi berubah,
                         * cukup resize ECharts.
                         */

                        lastHeight = canvas.clientHeight;

                        instance.resize();
                    }
                });

                observer.observe(canvas);

                /* =====================================
                   FONT LOADING
                   ===================================== */

                /*
                 * Ukuran label dapat berubah setelah
                 * font website selesai dimuat.
                 *
                 * Hitung ulang grafik setelah
                 * seluruh font siap digunakan.
                 */

                document.fonts?.ready?.then(() => {
                    if (!destroyed && !this.error) {
                        safeDraw();
                    }
                });
            } catch (error) {
                if (!destroyed) {
                    console.error(
                        "SINTESA Dashboard Preview:",

                        error,
                    );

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

        /* =============================================
           DOWNLOAD CHART
           ============================================= */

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
                /*
                 * Membentuk nama file yang aman.
                 */

                const filename = String(name || "grafik")
                    .toLowerCase()

                    .normalize("NFKD")

                    .replace(/[\u0300-\u036f]/g, "")

                    .replace(/[^a-z0-9]+/g, "-")

                    .replace(/^-+|-+$/g, "")

                    .slice(0, 120);

                /*
                 * Unduh grafik dengan kualitas
                 * gambar yang lebih tinggi.
                 */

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
                console.error(
                    "SINTESA Download Chart:",

                    error,
                );

                this.downloadError =
                    "Grafik gagal diunduh. Silakan coba kembali.";
            } finally {
                link?.remove();
            }
        },

        /* =============================================
           CLEANUP
           ============================================= */

        destroy() {
            destroyed = true;

            observer?.disconnect();

            instance?.dispose();

            /*
             * Kembalikan ukuran elemen seperti
             * sebelum grafik diinisialisasi.
             */

            if (canvas) {
                canvas.style.minHeight = originalMinHeight;
            }

            instance = null;

            observer = null;

            canvas = null;
        },
    };
}
