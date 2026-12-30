const finite = (value) => typeof value === "number" && Number.isFinite(value);

const numberFormat = new Intl.NumberFormat("id-ID", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 6,
});

const axisNumberFormat = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 12,
});

const percentFormat = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 2,
});

const FONT = "Inter, system-ui, sans-serif";

const FALLBACK_COLORS = [
    "#2563EB",
    "#D97706",
    "#059669",
    "#7C3AED",
    "#0891B2",
    "#BE185D",
];

const LABEL_SIZE = 11;
const LABEL_STEP = 23;
const LABEL_OFFSET = 16;

let measureContext;

/* =====================================================
   NUMBER FORMATTING
   ===================================================== */

export const formatNumber = (value) =>
    finite(value) ? numberFormat.format(value) : "—";

export const optionsOf = (values) =>
    [...new Set(values)].map((value) => ({
        value: String(value),
        label: String(value),
    }));

/* =====================================================
   PREPARE FRAME
   ===================================================== */

export function prepareFrame(config, frame, from, to) {
    let labels = frame.labels.map(String);

    let series = frame.series.map((s) => ({
        name: s.name,
        values: [...s.values],
    }));

    /*
     * Pertahankan mekanisme filter tahun
     * yang sudah digunakan sebelumnya.
     */

    if (config.type === "line" && frame.year == null) {
        const indices = labels
            .map((label, i) => ({ label, i }))
            .filter(
                ({ label }) =>
                    Number(label) >= Number(from) &&
                    Number(label) <= Number(to),
            )
            .sort((a, b) => Number(a.label) - Number(b.label));

        labels = indices.map((x) => x.label);

        series = series.map((s) => ({
            ...s,

            values: indices.map((x) => s.values[x.i] ?? null),
        }));
    }

    /*
     * Pertahankan perhitungan 100% Stacked.
     */

    if (config.type === "stacked100") {
        const totals = labels.map((_, i) => {
            const values = series.map((s) => s.values[i]);

            return values.every((v) => finite(v) && v >= 0)
                ? values.reduce((a, b) => a + b, 0)
                : 0;
        });

        series = series.map((s) => ({
            ...s,

            values: s.values.map((v, i) =>
                totals[i] > 0 ? (v / totals[i]) * 100 : null,
            ),
        }));
    }

    return {
        ...frame,

        labels,

        series,

        unit: config.type === "stacked100" ? "%" : config.unit,
    };
}

/* =====================================================
   DATA BOUNDARIES
   ===================================================== */

function bounds(series) {
    let min = Infinity;
    let max = -Infinity;

    for (const s of series) {
        for (const v of s.values) {
            if (!finite(v)) {
                continue;
            }

            min = Math.min(min, v);
            max = Math.max(max, v);
        }
    }

    return min === Infinity
        ? {
              min: 0,
              max: 0,
              empty: true,
          }
        : {
              min,
              max,
              empty: false,
          };
}

/* =====================================================
   AXIS NUMBER FORMAT
   ===================================================== */

function axisFormat(value) {
    if (!finite(value)) {
        return "—";
    }

    if (value !== 0 && Math.abs(value) < 1e-6) {
        return value.toExponential(2).replace(".", ",");
    }

    return axisNumberFormat.format(value);
}

/* =====================================================
   NICE INTERVAL
   ===================================================== */

/*
 * Menghasilkan interval sumbu yang mudah dibaca.
 *
 * Contoh:
 * 0.01, 0.02, 0.05
 * 0.5, 1, 2, 2.5, 5
 * 1000, 2000, 5000
 */

function niceInterval(range, ticks = 5) {
    const rough = range / ticks;

    if (!finite(rough) || rough <= 0) {
        return 1;
    }

    const magnitude = 10 ** Math.floor(Math.log10(rough));

    if (!magnitude) {
        return rough;
    }

    const fraction = rough / magnitude;

    const factor = [1, 2, 2.5, 5, 10].find((x) => x >= fraction) ?? 10;

    return factor * magnitude;
}

/* =====================================================
   SMART LINE AXIS
   ===================================================== */

function buildLineAxis(series, axis) {
    const { min, max, empty } = bounds(series);

    const { min: zero, ...rest } = axis;

    /*
     * Menangani grafik kosong dan seluruh
     * nilai yang sama dengan nol.
     */

    if (empty || (min === 0 && max === 0)) {
        return {
            ...rest,

            min: 0,

            max: 1,

            interval: 0.2,

            scale: true,

            axisLabel: {
                ...axis.axisLabel,
                formatter: axisFormat,
            },
        };
    }

    const range = max - min;

    /*
     * Data dengan seluruh nilai identik tetap
     * mendapatkan rentang grafik yang valid.
     */

    const padding =
        range > 0 ? range * 0.12 : Math.max(Math.abs(max) * 0.05, 0.000001);

    const lo = min - padding;
    const hi = max + padding;

    const step = niceInterval(hi - lo);

    /*
     * Menghindari kesalahan representasi
     * floating point pada batas sumbu.
     */

    const tidy = (v) => Number(v.toPrecision(15));

    let lower = tidy(Math.floor(lo / step) * step);

    let upper = tidy(Math.ceil(hi / step) * step);

    /*
     * Jangan menampilkan skala negatif
     * apabila semua data bernilai positif.
     */

    if (min >= 0) {
        lower = Math.max(0, lower);
    }

    /*
     * Jangan menampilkan skala positif
     * apabila semua data bernilai negatif.
     */

    if (max <= 0) {
        upper = Math.min(0, upper);
    }

    /*
     * Pastikan seluruh nilai asli tetap
     * berada dalam rentang grafik.
     */

    if (lower > min) {
        lower = min;
    }

    if (upper < max) {
        upper = max;
    }

    if (!(upper > lower)) {
        return {
            ...rest,

            scale: true,

            splitNumber: 5,
        };
    }

    return {
        ...rest,

        min: lower,

        max: upper,

        interval: step,

        scale: true,

        axisLabel: {
            ...axis.axisLabel,

            formatter: axisFormat,
        },
    };
}

/* =====================================================
   MEASURE ACTUAL LABEL WIDTH
   ===================================================== */

function measure(text, size = LABEL_SIZE, weight = 600) {
    if (measureContext === undefined) {
        try {
            measureContext =
                typeof document === "undefined"
                    ? null
                    : document.createElement("canvas").getContext("2d");
        } catch {
            measureContext = null;
        }
    }

    /*
     * Fallback ketika Canvas API tidak tersedia.
     */

    if (!measureContext) {
        return String(text).length * size * 0.75;
    }

    measureContext.font = `${weight} ${size}px ${FONT}`;

    return measureContext.measureText(String(text)).width;
}

/* =====================================================
   SMART CHART METRICS
   ===================================================== */

function lineMetrics(frame, width, axis) {
    let widest = 0;
    let peak = 0;

    /*
     * Menghitung ukuran label terpanjang
     * dan jumlah seri terbanyak pada satu periode.
     */

    for (let i = 0; i < frame.labels.length; i++) {
        let count = 0;

        for (const s of frame.series) {
            if (!finite(s.values[i])) {
                continue;
            }

            count++;

            widest = Math.max(
                widest,

                measure(formatNumber(s.values[i])),
            );
        }

        peak = Math.max(peak, count);
    }

    /*
     * Ruang horizontal untuk angka sumbu Y.
     */

    const axisWidth = Math.max(
        58,

        measure(axisFormat(axis.min ?? 0), 11, 400) + 22,

        measure(axisFormat(axis.max ?? 0), 11, 400) + 22,
    );

    const right = 20;

    /*
     * Lebar minimum satu periode berdasarkan
     * ukuran angka yang benar-benar ditampilkan.
     */

    const band = Math.max(
        62,

        Math.ceil(widest + 20),
    );

    /*
     * Kapasitas periode ditentukan oleh
     * ukuran aktual area grafik.
     */

    const capacity = Math.max(
        1,

        Math.floor((width - axisWidth - right) / band),
    );

    return {
        peak,
        axisWidth,
        right,
        capacity,
    };
}

/* =====================================================
   DYNAMIC CHART HEIGHT
   ===================================================== */

export function recommendedChartHeight(config, frame, width, baseHeight) {
    if (config.type !== "line") {
        return baseHeight;
    }

    const axis = buildLineAxis(frame.series, {});

    const metrics = lineMetrics(frame, width, axis);

    /*
     * Grafik mendapatkan ruang tambahan
     * apabila jumlah seri cukup banyak.
     */

    return Math.max(
        baseHeight,

        170 + metrics.peak * LABEL_STEP,
    );
}

/* =====================================================
   SMART LABEL COLLISION DETECTION
   ===================================================== */

/*
 * Menentukan posisi vertikal label yang tidak
 * menimpa marker maupun label lainnya.
 *
 * Perhitungan menggunakan koordinat piksel,
 * bukan nilai statistik atau urutan seri.
 */

function markerFreeSlots(points, targets, top, bottom, gap) {
    const slots = [];

    const clearance = 14;

    /*
     * Cari seluruh posisi piksel yang tidak
     * terlalu dekat dengan marker.
     */

    for (let y = Math.ceil(top); y <= Math.floor(bottom); y++) {
        const available = points.every(
            (point) => Math.abs(point.y - y) >= clearance,
        );

        if (available) {
            slots.push(y);
        }
    }

    const n = points.length;
    const m = slots.length;

    if (m < n) {
        return null;
    }

    /*
     * Dynamic programming untuk memilih
     * posisi label dengan perpindahan minimum.
     */

    const parents = [];

    let previous = Float64Array.from(
        slots,

        (y) => Math.abs(y - targets[0]),
    );

    for (let i = 1; i < n; i++) {
        const next = new Float64Array(m).fill(Infinity);

        const parent = new Int32Array(m).fill(-1);

        let best = Infinity;
        let bestIndex = -1;
        let left = 0;

        for (let j = 0; j < m; j++) {
            while (left < j && slots[j] - slots[left] >= gap) {
                if (previous[left] < best) {
                    best = previous[left];
                    bestIndex = left;
                }

                left++;
            }

            if (bestIndex !== -1) {
                next[j] = best + Math.abs(slots[j] - targets[i]);

                parent[j] = bestIndex;
            }
        }

        parents.push(parent);

        previous = next;
    }

    /*
     * Temukan kombinasi posisi dengan
     * total perpindahan terkecil.
     */

    let last = -1;
    let cost = Infinity;

    for (let j = 0; j < m; j++) {
        if (previous[j] < cost) {
            cost = previous[j];
            last = j;
        }
    }

    if (last < 0) {
        return null;
    }

    const result = new Array(n);

    for (let i = n - 1; i >= 0; i--) {
        result[i] = slots[last];

        if (i > 0) {
            last = parents[i - 1][last];
        }
    }

    return result;
}

/* =====================================================
   SMART COLUMN LABEL LAYOUT
   ===================================================== */

export function layoutColumn(points, top, bottom, gap = LABEL_STEP) {
    /*
     * Urutkan berdasarkan posisi visual
     * dari atas ke bawah.
     */

    const sorted = [...points].sort((a, b) => a.y - b.y || a.index - b.index);

    const n = sorted.length;

    if (!n) {
        return [];
    }

    const spacing = Math.min(
        gap,

        Math.max(
            0,

            (bottom - top) / Math.max(1, n - 1),
        ),
    );

    const targets = [];

    /*
     * Kelompokkan titik yang berdekatan.
     */

    for (let i = 0; i < n; ) {
        let end = i + 1;

        while (
            end < n &&
            sorted[end].y - sorted[end - 1].y < gap + LABEL_OFFSET
        ) {
            end++;
        }

        const size = end - i;

        const upperCount = Math.ceil(size / 2);

        /*
         * Label pada kelompok yang berdekatan
         * dialokasikan ke atas dan ke bawah
         * berdasarkan posisi titik aktual.
         */

        for (let j = i; j < end; j++) {
            const rank = j - i;

            targets[j] =
                rank < upperCount
                    ? Math.min(
                          sorted[j].y - LABEL_OFFSET,

                          sorted[i].y -
                              LABEL_OFFSET -
                              (upperCount - rank - 1) * gap,
                      )
                    : Math.max(
                          sorted[j].y + LABEL_OFFSET,

                          sorted[end - 1].y +
                              LABEL_OFFSET +
                              (rank - upperCount) * gap,
                      );
        }

        i = end;
    }

    /*
     * Cari posisi label tanpa tabrakan.
     */

    let ys = markerFreeSlots(sorted, targets, top, bottom, spacing);

    /*
     * Fallback apabila ruang fisik tidak
     * mencukupi untuk seluruh posisi ideal.
     *
     * Prioritasnya adalah mempertahankan
     * seluruh label angka.
     */

    if (!ys) {
        ys = targets.map((value) =>
            Math.max(
                top,

                Math.min(bottom, value),
            ),
        );

        for (let i = 1; i < n; i++) {
            ys[i] = Math.max(
                ys[i],

                ys[i - 1] + spacing,
            );
        }

        ys[n - 1] = Math.min(ys[n - 1], bottom);

        for (let i = n - 2; i >= 0; i--) {
            ys[i] = Math.min(
                ys[i],

                ys[i + 1] - spacing,
            );
        }
    }

    return sorted.map((point, i) => ({
        ...point,

        labelY: ys[i],
    }));
}

/* =====================================================
   CUSTOM LABEL RENDERER
   ===================================================== */

/*
 * Label dibuat sebagai custom series ECharts.
 *
 * Dengan demikian, posisi label dapat ditentukan
 * secara independen tanpa mengubah titik data,
 * garis grafik, atau nilai statistik.
 */

function labelLayer(s, index, allSeries, color, layoutCache) {
    return {
        id: `smart-label-${index}`,

        /*
         * Nama sama dengan seri grafik asli,
         * agar legenda mengontrol keduanya.
         */

        name: s.name,

        type: "custom",

        coordinateSystem: "cartesian2d",

        encode: {
            x: 0,
            y: 1,
            tooltip: [],
        },

        data: s.values.map((value, i) => [i, finite(value) ? value : null]),

        silent: true,

        tooltip: {
            show: false,
            trigger: "none",
        },

        legendHoverLink: false,

        animation: false,

        z: 20,

        clip: true,

        renderItem(params, api) {
            const period = api.value(0);

            if (!finite(s.values[period])) {
                return;
            }

            const rect = params.coordSys;

            if (!rect || rect.height <= 0 || rect.width <= 0) {
                return;
            }

            /*
             * Ambil seri yang sedang aktif
             * berdasarkan pilihan legenda.
             */

            const active = api.currentSeriesIndices?.();

            const points = [];

            for (let i = 0; i < allSeries.length; i++) {
                if (Array.isArray(active) && !active.includes(i)) {
                    continue;
                }

                const value = allSeries[i].values[period];

                if (!finite(value)) {
                    continue;
                }

                const [x, y] = api.coord([period, value]);

                if (finite(x) && finite(y)) {
                    points.push({
                        index: i,
                        x,
                        y,
                    });
                }
            }

            /*
             * Cache posisi label agar tidak
             * menghitung ulang untuk setiap seri.
             */

            const key = [
                rect.x,

                rect.y,

                rect.width,

                rect.height,

                ...points.flatMap((point) => [point.index, point.x, point.y]),
            ].join(":");

            let cached = layoutCache.get(period);

            if (cached?.key !== key) {
                cached = {
                    key,

                    positions: layoutColumn(
                        points,

                        rect.y + 10,

                        rect.y + rect.height - 10,
                    ),
                };

                layoutCache.set(period, cached);
            }

            const point = cached.positions.find((item) => item.index === index);

            if (!point) {
                return;
            }

            const text = formatNumber(s.values[period]);

            const dy = point.labelY - point.y;

            const direction = dy < 0 ? -1 : 1;

            const children = [];

            /*
             * Tambahkan garis penghubung jika
             * label harus dipindahkan cukup jauh.
             */

            if (Math.abs(dy) > LABEL_OFFSET + 2) {
                const side = direction < 0 ? -1 : 1;

                const half = measure(text) / 2 + 3;

                const widestHalf = Math.max(
                    half,

                    ...points.map(
                        (item) =>
                            measure(
                                formatNumber(
                                    allSeries[item.index].values[period],
                                ),
                            ) /
                                2 +
                            3,
                    ),
                );

                const rail = Math.max(
                    rect.x + 1,

                    Math.min(
                        rect.x + rect.width - 1,

                        point.x + side * (widestHalf + 4),
                    ),
                );

                children.push({
                    type: "polyline",

                    silent: true,

                    shape: {
                        points: [
                            [point.x + side * 4, point.y],

                            [rail, point.y],

                            [rail, point.labelY],

                            [point.x + side * half, point.labelY],
                        ],
                    },

                    style: {
                        stroke: color,

                        lineWidth: 1,

                        opacity: 0.85,

                        fill: null,
                    },
                });
            }

            /*
             * Render nilai asli tanpa mengubah
             * data maupun posisi marker.
             */

            children.push({
                type: "text",

                silent: true,

                style: {
                    x: point.x,

                    y: point.labelY,

                    text,

                    font: `600 ${LABEL_SIZE}px ${FONT}`,

                    align: "center",

                    verticalAlign: "middle",

                    fill: color,

                    backgroundColor: "#fff",

                    padding: [2, 3],
                },
            });

            return {
                type: "group",

                children,
            };
        },
    };
}

/* =====================================================
   MAIN CHART BUILDER
   ===================================================== */

export function buildOption(config, frame, mobile, palette, viewport = null) {
    const { labels, series } = frame;

    const unit = frame.unit ?? config.unit ?? "";

    const fmt = (value) =>
        !finite(value) ? "—" : `${formatNumber(value)} ${unit}`.trim();

    /* =============================================
       CATEGORY AXIS
       ============================================= */

    const cat = {
        type: "category",

        data: labels,

        axisTick: {
            show: false,
        },

        axisLine: {
            lineStyle: {
                color: "#D9E3E4",
            },
        },

        axisLabel: {
            color: "#64777D",

            fontSize: 11,

            interval: 0,
        },
    };

    /* =============================================
       VALUE AXIS
       ============================================= */

    const val = {
        type: "value",

        min: bounds(series).min < 0 ? (extent) => Math.min(0, extent.min) : 0,

        name: unit,

        nameTextStyle: {
            color: "#64777D",
        },

        axisLabel: {
            color: "#64777D",

            fontSize: 11,

            formatter: axisFormat,
        },

        splitLine: {
            lineStyle: {
                color: "#E9EEEE",

                type: "dashed",
            },
        },
    };

    const colors = palette?.length ? palette : FALLBACK_COLORS;

    /* =============================================
       BASE CONFIGURATION
       ============================================= */

    const base = {
        color: colors,

        backgroundColor: "#fff",

        animationDuration: 350,

        aria: {
            enabled: true,
        },

        textStyle: {
            fontFamily: FONT,

            color: "#061E29",
        },

        tooltip: {
            trigger: "axis",

            renderMode: "richText",

            confine: true,

            backgroundColor: "#061E29",

            borderWidth: 0,

            textStyle: {
                color: "#fff",
            },

            valueFormatter: fmt,

            axisPointer: {
                type: "shadow",
            },
        },

        legend: {
            show: series.length > 1,

            bottom: 4,

            type: "scroll",

            textStyle: {
                color: "#586E76",
            },
        },

        grid: {
            left: mobile ? 8 : 26,

            right: mobile ? 15 : 32,

            top: 35,

            bottom: series.length > 1 ? 62 : 36,

            containLabel: true,
        },
    };

    /* =============================================
       BAR SERIES BUILDER
       ============================================= */

    const barSeries = (stack, percentage = false) =>
        series.map((s) => ({
            name: s.name,

            type: "bar",

            data: s.values,

            barMaxWidth: 48,

            ...(stack
                ? {
                      stack: "composition",
                  }
                : {
                      itemStyle: {
                          borderRadius: [5, 5, 0, 0],
                      },
                  }),

            emphasis: {
                focus: "series",
            },

            label: {
                show: percentage,

                position: "inside",

                color: "#fff",

                formatter: (p) =>
                    finite(p.value) && p.value >= 10
                        ? `${percentFormat.format(p.value)}%`
                        : "",
            },
        }));

    /* =============================================
       CHART TYPES
       ============================================= */

    switch (config.type) {
        /* =========================================
           LINE CHART
           ========================================= */

        case "line": {
            const axis = buildLineAxis(series, val);

            /*
             * Smart Label diaktifkan ketika
             * renderer menyediakan lebar grafik.
             *
             * Pemanggil lama dengan empat parameter
             * tetap dapat menggunakan buildOption().
             */

            const smart = finite(viewport?.width) && viewport.width > 0;

            const metrics = smart
                ? lineMetrics(frame, viewport.width, axis)
                : null;

            const zoom = smart && labels.length > metrics.capacity;

            /* =====================================
               ACTUAL LINE SERIES
               ===================================== */

            const lineSeries = series.map((s, i) => ({
                name: s.name,

                type: "line",

                data: s.values,

                connectNulls: false,

                smooth: false,

                symbol: "circle",

                showSymbol: true,

                symbolSize: mobile ? 7 : 8,

                lineStyle: {
                    width: 3,

                    color: colors[i % colors.length],
                },

                itemStyle: {
                    color: colors[i % colors.length],
                },

                emphasis: {
                    focus: "series",
                },

                areaStyle:
                    series.length === 1
                        ? {
                              opacity: 0.12,
                          }
                        : undefined,

                /*
                 * Label bawaan tetap tersedia
                 * untuk pemanggil lama.
                 */

                label: {
                    show: !smart,

                    position: "top",

                    distance: 8,

                    fontSize: mobile ? 9 : 10,

                    fontWeight: 600,

                    color: colors[i % colors.length],

                    textBorderColor: "#fff",

                    textBorderWidth: 3,

                    formatter: (p) =>
                        finite(p.value) ? formatNumber(p.value) : "",
                },

                ...(!smart
                    ? {
                          labelLayout: {
                              moveOverlap: "shiftY",

                              hideOverlap: false,
                          },
                      }
                    : {}),
            }));

            /* =====================================
               LINE CHART OPTION
               ===================================== */

            const option = {
                ...base,

                animation: !smart,

                animationDuration: smart ? 0 : 350,

                grid: smart
                    ? {
                          ...base.grid,

                          left: metrics.axisWidth,

                          right: metrics.right,

                          top: 48,

                          bottom: zoom ? 104 : 62,

                          containLabel: false,
                      }
                    : {
                          ...base.grid,

                          top: Math.max(
                              mobile ? 56 : 64,

                              30 + Math.min(series.length, 8) * 12,
                          ),
                      },

                tooltip: {
                    ...base.tooltip,

                    axisPointer: {
                        type: "line",
                    },
                },

                xAxis: {
                    ...cat,

                    boundaryGap: true,

                    axisLabel: {
                        ...cat.axisLabel,

                        interval: "auto",

                        hideOverlap: true,
                    },
                },

                yAxis: axis,

                series: lineSeries,
            };

            /* =====================================
               SMART LABEL LAYERS
               ===================================== */

            if (smart) {
                option.legend = {
                    ...base.legend,

                    data: [...new Set(series.map((s) => s.name))],
                };

                option.aria = {
                    enabled: true,

                    label: {
                        description:
                            `Grafik garis, ${labels.length} periode. ` +
                            `Seri: ${series.map((s) => s.name).join(", ")}. ` +
                            `Satuan: ${unit || "tidak ditentukan"}. ` +
                            "Nilai lengkap tersedia pada tabel data statistik.",
                    },
                };

                const layoutCache = new Map();

                option.series = [
                    ...lineSeries,

                    ...series.map((s, i) =>
                        labelLayer(
                            s,

                            i,

                            series,

                            colors[i % colors.length],

                            layoutCache,
                        ),
                    ),
                ];

                /* =============================
                   AUTOMATIC DATA ZOOM
                   ============================= */

                if (zoom) {
                    const start = Math.max(
                        0,

                        Math.min(
                            labels.length - metrics.capacity,

                            viewport.startIndex ?? 0,
                        ),
                    );

                    const end = Math.min(
                        labels.length - 1,

                        start + metrics.capacity - 1,
                    );

                    option.dataZoom = [
                        {
                            id: "smart-periods",

                            type: "slider",

                            xAxisIndex: 0,

                            filterMode: "filter",

                            bottom: 32,

                            height: 22,

                            startValue: start,

                            endValue: end,

                            maxValueSpan: metrics.capacity - 1,

                            minValueSpan: 0,

                            showDetail: true,

                            showDataShadow: false,

                            brushSelect: false,

                            zoomLock: metrics.capacity === 1,
                        },
                    ];
                }
            }

            return option;
        }

        /* =========================================
           HORIZONTAL BAR CHART
           ========================================= */

        case "horizontal":
            return {
                ...base,

                grid: {
                    ...base.grid,

                    right: mobile ? 35 : 60,
                },

                xAxis: val,

                yAxis: {
                    ...cat,

                    inverse: true,
                },

                series: series.map((s) => ({
                    name: s.name,

                    type: "bar",

                    data: s.values,

                    barMaxWidth: 30,

                    itemStyle: {
                        borderRadius: [0, 5, 5, 0],
                    },

                    label: {
                        show: true,

                        position: "right",

                        formatter: (p) => formatNumber(p.value),
                    },
                })),
            };

        /* =========================================
           BAR / GROUPED / STACKED CHART
           ========================================= */

        case "bar":
        case "grouped":
        case "stacked":
        case "stacked100":
            return {
                ...base,

                xAxis: {
                    ...cat,

                    axisLabel: {
                        ...cat.axisLabel,

                        rotate: mobile
                            ? 35
                            : labels.some((x) => x.length > 10)
                              ? 20
                              : 0,
                    },
                },

                yAxis: {
                    ...val,

                    max: config.type === "stacked100" ? 100 : undefined,
                },

                series: barSeries(
                    config.type.startsWith("stacked"),

                    config.type === "stacked100",
                ),
            };

        /* =========================================
           DONUT CHART
           ========================================= */

        case "donut":
            return {
                ...base,

                tooltip: {
                    ...base.tooltip,

                    trigger: "item",
                },

                legend: {
                    ...base.legend,

                    show: true,
                },

                series: [
                    {
                        name: series[0].name,

                        type: "pie",

                        radius: ["44%", "70%"],

                        center: ["50%", "46%"],

                        stillShowZeroSum: false,

                        itemStyle: {
                            borderColor: "#fff",

                            borderWidth: 3,

                            borderRadius: 6,
                        },

                        label: {
                            show: !mobile,

                            formatter: (p) =>
                                `${p.name}\n${percentFormat.format(
                                    p.percent,
                                )}%`,
                        },

                        data: labels.map((name, i) => ({
                            name,

                            value: series[0].values[i],
                        })),
                    },
                ],
            };

        /* =========================================
           POPULATION PYRAMID
           ========================================= */

        case "pyramid": {
            const { min, max } = bounds(series);

            const extent = Math.max(
                1,

                Math.abs(min),

                Math.abs(max),
            );

            const step = 10 ** Math.floor(Math.log10(extent)) / 5;

            const limit = Math.ceil(extent / step) * step;

            return {
                ...base,

                tooltip: {
                    ...base.tooltip,

                    valueFormatter: (v) => (v == null ? "—" : fmt(Math.abs(v))),
                },

                xAxis: {
                    ...val,

                    min: -limit,

                    max: limit,

                    axisLabel: {
                        ...val.axisLabel,

                        formatter: (v) => axisFormat(Math.abs(v)),
                    },
                },

                yAxis: {
                    ...cat,

                    axisLine: {
                        show: false,
                    },
                },

                series: series.map((s, i) => ({
                    name: s.name,

                    type: "bar",

                    stack: "population",

                    barMaxWidth: 25,

                    data: s.values.map((v) =>
                        v == null ? null : i === 0 ? -Math.abs(v) : Math.abs(v),
                    ),

                    itemStyle: {
                        borderRadius: i === 0 ? [5, 0, 0, 5] : [0, 5, 5, 0],
                    },
                })),
            };
        }

        /* =========================================
           UNSUPPORTED CHART
           ========================================= */

        default:
            throw new Error("Jenis grafik tidak didukung.");
    }
}
