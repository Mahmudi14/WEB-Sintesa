export const formatNumber = (value) =>
    typeof value === "number" && Number.isFinite(value)
        ? new Intl.NumberFormat("id-ID", {
              maximumFractionDigits: 2,
          }).format(value)
        : "—";

export const optionsOf = (values) =>
    [...new Set(values)].map((value) => ({
        value: String(value),
        label: String(value),
    }));

export function prepareFrame(config, frame, from, to) {
    let labels = frame.labels.map(String);

    let series = frame.series.map((s) => ({
        name: s.name,
        values: [...s.values],
    }));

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

    if (config.type === "stacked100") {
        const totals = labels.map((_, i) => {
            const vals = series.map((s) => s.values[i]);

            return vals.every((v) => Number.isFinite(v) && v >= 0)
                ? vals.reduce((a, b) => a + b, 0)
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

/*
|--------------------------------------------------------------------------
| NICE NUMBER INTERVAL
|--------------------------------------------------------------------------
| Menghasilkan interval sumbu Y yang mudah dibaca.
| Contoh: 1, 2, 5, 10, 20, 50, 100, dan seterusnya.
*/

function niceInterval(range, targetTicks = 5) {
    const safeRange = Math.max(range, Number.EPSILON);

    const rough = safeRange / targetTicks;

    const magnitude = 10 ** Math.floor(Math.log10(rough));

    const fraction = rough / magnitude;

    const factor =
        fraction <= 1 ? 1 : fraction <= 2 ? 2 : fraction <= 5 ? 5 : 10;

    return factor * magnitude;
}

/*
|--------------------------------------------------------------------------
| DYNAMIC LINE Y AXIS
|--------------------------------------------------------------------------
| Sumbu mengikuti rentang aktual seluruh seri.
| Tidak menggunakan skala nol secara paksa.
*/

function buildLineAxis(series, unit) {
    const values = series
        .flatMap((s) => s.values)
        .filter((value) => typeof value === "number" && Number.isFinite(value));

    if (!values.length) {
        return {
            type: "value",
            name: unit,
            scale: true,
        };
    }

    const dataMin = Math.min(...values);
    const dataMax = Math.max(...values);

    const range = dataMax - dataMin;

    const effectiveRange =
        range > 0 ? range : Math.max(Math.abs(dataMax), 1) * 0.1;

    const interval = niceInterval(effectiveRange);

    const padding = interval * 0.35;

    const min = Math.floor((dataMin - padding) / interval) * interval;

    const max = Math.ceil((dataMax + padding) / interval) * interval;

    return {
        type: "value",

        name: unit,

        min,
        max,
        interval,

        scale: true,

        nameTextStyle: {
            color: "#64777D",
        },

        axisLabel: {
            color: "#64777D",
            fontSize: 11,
            formatter: formatNumber,
        },

        splitLine: {
            lineStyle: {
                color: "#E9EEEE",
                type: "dashed",
            },
        },
    };
}

export function buildOption(config, frame, mobile, palette) {
    const { labels, series, unit } = frame;

    const fmt = (v) => (v == null ? "—" : `${formatNumber(v)} ${unit}`);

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

    const val = {
        type: "value",

        min: 0,

        name: unit,

        nameTextStyle: {
            color: "#64777D",
        },

        axisLabel: {
            color: "#64777D",
            fontSize: 11,
            formatter: formatNumber,
        },

        splitLine: {
            lineStyle: {
                color: "#E9EEEE",
                type: "dashed",
            },
        },
    };

    const base = {
        color: palette,

        backgroundColor: "#fff",

        animationDuration: 350,

        aria: {
            enabled: true,
        },

        textStyle: {
            fontFamily: "Inter, system-ui, sans-serif",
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

    const barSeries = (stack, percentage = false) =>
        series.map((s) => ({
            name: s.name,

            type: "bar",

            data: s.values,

            barMaxWidth: 48,

            ...(stack
                ? { stack: "composition" }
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
                    Number.isFinite(p.value) && p.value >= 10
                        ? `${formatNumber(p.value)}%`
                        : "",
            },
        }));

    switch (config.type) {
        /*
        |--------------------------------------------------------------------------
        | LINE CHART
        |--------------------------------------------------------------------------
        | Dynamic label collision handling.
        | Tidak bergantung pada urutan atau nilai seri tertentu.
        */

        case "line": {
            const lineValueAxis = buildLineAxis(series, unit);

            /*
             * Ruang tambahan untuk label berdasarkan
             * jumlah seri yang sedang ditampilkan.
             */

            const visibleSeries = Math.min(series.length, 8);

            const lineGridTop = Math.max(
                mobile ? 56 : 64,
                30 + visibleSeries * (mobile ? 10 : 12),
            );

            /*
             * Ukuran label menyesuaikan kepadatan data.
             */

            const labelFontSize = mobile
                ? labels.length > 10 || series.length > 5
                    ? 8
                    : 9
                : labels.length > 16 || series.length > 7
                  ? 8
                  : labels.length > 10 || series.length > 4
                    ? 9
                    : 10;

            return {
                ...base,

                grid: {
                    ...base.grid,

                    top: lineGridTop,
                },

                tooltip: {
                    ...base.tooltip,

                    axisPointer: {
                        type: "line",
                    },
                },

                xAxis: cat,

                yAxis: lineValueAxis,

                series: series.map((s, index) => ({
                    name: s.name,

                    type: "line",

                    data: s.values,

                    connectNulls: false,

                    smooth: false,

                    symbol: "circle",

                    symbolSize: mobile ? 7 : 8,

                    lineStyle: {
                        width: 3,
                    },

                    emphasis: {
                        focus: "series",
                    },

                    areaStyle:
                        series.length === 1 ? { opacity: 0.12 } : undefined,

                    /*
                     * SEMUA LABEL TETAP DITAMPILKAN.
                     * Posisi awal di atas titik.
                     */

                    label: {
                        show: true,

                        position: "top",

                        distance: 8,

                        fontSize: labelFontSize,

                        fontWeight: 600,

                        color: palette?.[index] ?? "#061E29",

                        textBorderColor: "#FFFFFF",

                        textBorderWidth: 3,

                        formatter: (p) =>
                            p.value != null && Number.isFinite(Number(p.value))
                                ? formatNumber(Number(p.value))
                                : "",
                    },

                    /*
                     * INTI PERBAIKAN
                     *
                     * ECharts akan mendeteksi kotak label
                     * yang bertabrakan dan menggesernya
                     * secara otomatis pada sumbu vertikal.
                     *
                     * hideOverlap false:
                     * Jangan menyembunyikan label.
                     */

                    labelLayout: {
                        moveOverlap: "shiftY",

                        hideOverlap: false,
                    },
                })),
            };
        }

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
                                `${p.name}\n${formatNumber(p.percent)}%`,
                        },

                        data: labels.map((name, i) => ({
                            name,
                            value: series[0].values[i],
                        })),
                    },
                ],
            };

        case "pyramid": {
            const max = Math.max(
                1,
                ...series.flatMap((s) => s.values).filter(Number.isFinite),
            );

            const step = 10 ** Math.floor(Math.log10(max)) / 5;

            const limit = Math.ceil(max / step) * step;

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

                        formatter: (v) => formatNumber(Math.abs(v)),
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

        default:
            throw new Error("Jenis grafik tidak didukung.");
    }
}
