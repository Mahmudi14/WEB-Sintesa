export const formatNumber = (value) =>
    typeof value === "number" && Number.isFinite(value)
        ? new Intl.NumberFormat("id-ID", { maximumFractionDigits: 2 }).format(
              value,
          )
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
export function buildOption(config, frame, mobile, palette) {
    const { labels, series, unit } = frame;
    const fmt = (v) => (v == null ? "—" : `${formatNumber(v)} ${unit}`);
    const cat = {
        type: "category",
        data: labels,
        axisTick: { show: false },
        axisLine: { lineStyle: { color: "#D9E3E4" } },
        axisLabel: { color: "#64777D", fontSize: 11, interval: 0 },
    };
    const val = {
        type: "value",
        min: 0,
        name: unit,
        nameTextStyle: { color: "#64777D" },
        axisLabel: { color: "#64777D", fontSize: 11, formatter: formatNumber },
        splitLine: { lineStyle: { color: "#E9EEEE", type: "dashed" } },
    };
    const base = {
        color: palette,
        backgroundColor: "#fff",
        animationDuration: 350,
        aria: { enabled: true },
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
            textStyle: { color: "#fff" },
            valueFormatter: fmt,
            axisPointer: { type: "shadow" },
        },
        legend: {
            show: series.length > 1,
            bottom: 4,
            type: "scroll",
            textStyle: { color: "#586E76" },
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
                : { itemStyle: { borderRadius: [5, 5, 0, 0] } }),
            emphasis: { focus: "series" },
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
        case "line":
            return {
                ...base,
                tooltip: { ...base.tooltip, axisPointer: { type: "line" } },
                xAxis: cat,
                yAxis: val,
                series: series.map((s) => ({
                    name: s.name,
                    type: "line",
                    data: s.values,
                    connectNulls: false,
                    smooth: false,
                    symbol: "circle",
                    symbolSize: 8,
                    lineStyle: { width: 3 },
                    areaStyle:
                        series.length === 1 ? { opacity: 0.12 } : undefined,
                    label: {
                        show: labels.length <= 8,
                        position: "top",
                        formatter: (p) => formatNumber(p.value),
                    },
                })),
            };
        case "horizontal":
            return {
                ...base,
                grid: { ...base.grid, right: mobile ? 35 : 60 },
                xAxis: val,
                yAxis: { ...cat, inverse: true },
                series: series.map((s) => ({
                    name: s.name,
                    type: "bar",
                    data: s.values,
                    barMaxWidth: 30,
                    itemStyle: { borderRadius: [0, 5, 5, 0] },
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
                tooltip: { ...base.tooltip, trigger: "item" },
                legend: { ...base.legend, show: true },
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
                yAxis: { ...cat, axisLine: { show: false } },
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
