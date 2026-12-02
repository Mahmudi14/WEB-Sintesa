import * as echarts from "echarts";

const root = document.getElementById("sintesa-dashboard");

if (root) {
    initializeDashboard(root);
}

function initializeDashboard(root) {
    const charts = JSON.parse(root.querySelector("#db-data").textContent);

    if (!charts.length) return;

    const canvas = root.querySelector("#db-chart");
    const card = root.querySelector("#db-chart-card");

    const chart = echarts.init(canvas);

    const colors = [
        "#1D546D",
        "#5F9598",
        "#061E29",
        "#93B9BB",
        "#7895AA",
        "#C0D4D5",
        "#A59C80",
    ];

    const state = {
        category: "",
        chart: "",
        region: "",
        year: "",
        from: "",
        to: "",
    };

    let activeChart = null;
    let activeFrame = null;

    const numberFormat = new Intl.NumberFormat("id-ID", {
        maximumFractionDigits: 2,
    });

    const unique = (values) => [...new Set(values)];

    const format = (value) => {
        if (value === null || value === undefined) {
            return "—";
        }

        return numberFormat.format(value);
    };

    const setText = (selector, value) => {
        const element = root.querySelector(selector);

        if (element) {
            element.textContent = value;
        }
    };

    /* =====================================
       CUSTOM DROPDOWN
    ===================================== */

    function closeDropdowns(except = null) {
        root.querySelectorAll("[data-filter]").forEach((filter) => {
            if (filter === except) return;

            filter.querySelector("[data-options]").hidden = true;

            filter
                .querySelector("[data-trigger]")
                .setAttribute("aria-expanded", "false");
        });
    }

    function openDropdown(filter) {
        closeDropdowns(filter);

        const menu = filter.querySelector("[data-options]");
        const trigger = filter.querySelector("[data-trigger]");

        menu.hidden = false;

        trigger.setAttribute("aria-expanded", "true");

        const selected = menu.querySelector('[aria-pressed="true"]');

        (selected || menu.querySelector("button"))?.focus();
    }

    function bindDropdowns() {
        root.querySelectorAll("[data-filter]").forEach((filter) => {
            const trigger = filter.querySelector("[data-trigger]");
            const menu = filter.querySelector("[data-options]");

            trigger.addEventListener("click", () => {
                if (menu.hidden) {
                    openDropdown(filter);
                } else {
                    closeDropdowns();
                }
            });

            trigger.addEventListener("keydown", (event) => {
                if (["ArrowDown", "ArrowUp"].includes(event.key)) {
                    event.preventDefault();
                    openDropdown(filter);
                }
            });

            filter.addEventListener("focusout", (event) => {
                if (!filter.contains(event.relatedTarget)) {
                    menu.hidden = true;
                    trigger.setAttribute("aria-expanded", "false");
                }
            });

            menu.addEventListener("keydown", (event) => {
                const buttons = [...menu.querySelectorAll("button")];

                if (!buttons.length) return;

                const index = buttons.indexOf(document.activeElement);

                let nextIndex;

                switch (event.key) {
                    case "ArrowDown":
                        nextIndex = (index + 1) % buttons.length;
                        break;

                    case "ArrowUp":
                        nextIndex =
                            (index - 1 + buttons.length) % buttons.length;
                        break;

                    case "Home":
                        nextIndex = 0;
                        break;

                    case "End":
                        nextIndex = buttons.length - 1;
                        break;

                    case "Escape":
                        event.preventDefault();
                        closeDropdowns();
                        trigger.focus();
                        return;

                    default:
                        return;
                }

                event.preventDefault();

                buttons[nextIndex]?.focus();
            });
        });

        document.addEventListener("click", (event) => {
            if (!event.target.closest(".db-dropdown")) {
                closeDropdowns();
            }
        });
    }

    function setFilter(key, options, visible = true) {
        const filter = root.querySelector(`[data-filter="${key}"]`);

        const menu = filter.querySelector("[data-options]");
        const trigger = filter.querySelector("[data-trigger]");

        filter.hidden = !visible;

        menu.hidden = true;

        trigger.setAttribute("aria-expanded", "false");

        menu.replaceChildren();

        if (!visible || options.length === 0) {
            state[key] = "";
            return;
        }

        if (!options.some((option) => option.value === state[key])) {
            state[key] = options[0].value;
        }

        const selected = options.find((option) => option.value === state[key]);

        filter.querySelector("[data-value]").textContent = selected.label;

        options.forEach((option) => {
            const button = document.createElement("button");

            button.type = "button";
            button.className = "db-option";

            const isSelected = option.value === state[key];

            button.setAttribute("aria-pressed", String(isSelected));

            const text = document.createElement("span");

            text.textContent = option.label;

            button.appendChild(text);

            if (isSelected) {
                const check = document.createElement("span");

                check.className = "db-option-check";
                check.textContent = "✓";
                check.setAttribute("aria-hidden", "true");

                button.appendChild(check);
            }

            button.addEventListener("click", () => {
                // Pindahkan fokus sebelum menu dirender ulang.
                trigger.focus();

                state[key] = option.value;

                if (key === "category") {
                    state.chart = "";
                    resetDataFilters();
                }

                if (key === "chart") {
                    resetDataFilters();
                }

                if (key === "from" && Number(state.from) > Number(state.to)) {
                    state.to = state.from;
                }

                if (key === "to" && Number(state.to) < Number(state.from)) {
                    state.from = state.to;
                }

                render();

                trigger.focus();
            });

            menu.appendChild(button);
        });
    }

    function simpleOptions(values) {
        return values.map((value) => ({
            value: String(value),
            label: String(value),
        }));
    }

    function resetDataFilters() {
        state.region = "";
        state.year = "";
        state.from = "";
        state.to = "";
    }

    /* =====================================
       FILTER & DATA MANAGEMENT
    ===================================== */

    function render() {
        // Kategori hanya berasal dari grafik aktif.
        const categories = unique(charts.map((item) => item.category));

        setFilter("category", simpleOptions(categories));

        const availableCharts = charts.filter(
            (item) => item.category === state.category,
        );

        setFilter(
            "chart",
            availableCharts.map((item) => ({
                value: item.id,
                label: item.title,
            })),
        );

        activeChart = availableCharts.find((item) => item.id === state.chart);

        const regions = unique(activeChart.frames.map((frame) => frame.region));

        setFilter("region", simpleOptions(regions));

        const regionalFrames = activeChart.frames.filter(
            (frame) => frame.region === state.region,
        );

        const years = unique(
            regionalFrames
                .map((frame) => frame.year)
                .filter((year) => year !== null),
        ).sort((a, b) => b - a);

        setFilter("year", simpleOptions(years), years.length > 0);

        const frame = years.length
            ? regionalFrames.find((item) => String(item.year) === state.year)
            : regionalFrames.find((item) => item.year === null);

        if (!frame) {
            showEmpty();
            return;
        }

        const isTrend = activeChart.type === "line" && frame.year === null;

        if (isTrend) {
            setFilter("from", simpleOptions(frame.labels));

            setFilter("to", simpleOptions([...frame.labels].reverse()));
        } else {
            setFilter("from", [], false);
            setFilter("to", [], false);
        }

        activeFrame = prepareFrame(activeChart, frame, isTrend);

        setText("[data-chart-count]", charts.length);

        setText("[data-chart-category]", activeChart.category);

        setText("[data-chart-title]", activeChart.title);

        const period = isTrend ? `${state.from}–${state.to}` : frame.year;

        setText(
            "[data-chart-subtitle]",
            `${frame.region} · ${period} · ${activeFrame.unit}`,
        );

        setText("[data-chart-unit]", `Satuan: ${activeFrame.unit}`);

        setText("[data-chart-period]", `Periode: ${activeChart.period}`);

        root.querySelector("[data-chart-empty]").hidden = true;

        chart.setOption(buildChartOption(activeChart, activeFrame), {
            notMerge: true,
        });

        renderTable(activeFrame);

        chart.resize();
    }

    function showEmpty() {
        activeFrame = null;

        chart.clear();

        root.querySelector("[data-chart-empty]").hidden = false;

        root.querySelector(".db-table thead").replaceChildren();

        root.querySelector(".db-table tbody").replaceChildren();

        setText("[data-chart-title]", activeChart?.title || "");
        setText("[data-chart-subtitle]", "");
        setText("[data-chart-unit]", "");
        setText("[data-chart-period]", "");
    }

    function prepareFrame(config, original, isTrend) {
        let labels = [...original.labels];

        let series = original.series.map((item) => ({
            name: item.name,
            values: [...item.values],
        }));

        if (isTrend) {
            const start = labels.findIndex(
                (label) => String(label) === state.from,
            );

            const end = labels.findIndex((label) => String(label) === state.to);

            labels = labels.slice(start, end + 1);

            series = series.map((item) => ({
                ...item,
                values: item.values.slice(start, end + 1),
            }));
        }

        let unit = config.unit;

        // Normalisasi untuk 100% stacked bar.
        if (config.type === "stacked100") {
            const totals = labels.map((_, index) => {
                const values = series.map((item) => item.values[index]);

                if (
                    values.some(
                        (value) => typeof value !== "number" || value < 0,
                    )
                ) {
                    return null;
                }

                return values.reduce((sum, value) => sum + value, 0);
            });

            series = series.map((item) => ({
                ...item,

                values: item.values.map((value, index) => {
                    const total = totals[index];

                    return total > 0 ? (value / total) * 100 : null;
                }),
            }));

            unit = "%";
        }

        return {
            labels,
            series,
            unit,
            region: original.region,
            year: original.year,
        };
    }

    /* =====================================
       ECHARTS BASE CONFIGURATION
    ===================================== */

    function baseOption(config, frame) {
        return {
            color: colors,

            animationDuration: 450,
            animationDurationUpdate: 300,

            backgroundColor: "#FFFFFF",

            textStyle: {
                fontFamily: "Inter, system-ui, sans-serif",
                color: "#061E29",
            },

            aria: {
                enabled: true,
            },

            tooltip: {
                trigger: "axis",
                renderMode: "richText",
                confine: true,

                backgroundColor: "#061E29",
                borderWidth: 0,

                textStyle: {
                    color: "#FFFFFF",
                    fontSize: 12,
                },

                valueFormatter: (value) => `${format(value)} ${frame.unit}`,

                axisPointer: {
                    type: "shadow",
                },
            },

            legend: {
                show: frame.series.length > 1,
                bottom: 8,
                itemWidth: 10,
                itemHeight: 10,
                itemGap: 24,

                textStyle: {
                    fontSize: 12,
                    color: "#586E76",
                },
            },

            grid: {
                left: 25,
                right: 35,
                top: 35,
                bottom: 65,
                containLabel: true,
            },
        };
    }

    function categoryAxis(labels) {
        return {
            type: "category",

            data: labels.map(String),

            axisLine: {
                lineStyle: {
                    color: "#D9E3E4",
                },
            },

            axisTick: {
                show: false,
            },

            axisLabel: {
                color: "#64777D",
                fontSize: 11,
                interval: 0,
            },
        };
    }

    function valueAxis(unit) {
        return {
            type: "value",
            name: unit,
            min: 0,

            nameTextStyle: {
                color: "#64777D",
                fontSize: 11,
            },

            axisLabel: {
                color: "#64777D",
                fontSize: 11,
                formatter: (value) => format(value),
            },

            splitLine: {
                lineStyle: {
                    color: "#E9EEEE",
                    type: "dashed",
                },
            },
        };
    }

    /* =====================================
       CHART BUILDER
    ===================================== */

    function buildChartOption(config, frame) {
        const base = baseOption(config, frame);

        switch (config.type) {
            case "line":
                return lineOption(base, frame);

            case "bar":
            case "grouped":
                return barOption(base, frame);

            case "horizontal":
                return horizontalOption(base, frame);

            case "stacked":
            case "stacked100":
                return stackedOption(base, frame, config.type === "stacked100");

            case "donut":
                return donutOption(base, frame);

            case "pyramid":
                return pyramidOption(base, frame);

            default:
                return base;
        }
    }

    /* =====================================
       01 - LINE CHART
    ===================================== */

    function lineOption(base, frame) {
        return {
            ...base,

            tooltip: {
                ...base.tooltip,

                axisPointer: {
                    type: "line",
                },
            },

            xAxis: categoryAxis(frame.labels),

            yAxis: valueAxis(frame.unit),

            series: frame.series.map((item, index) => ({
                name: item.name,
                type: "line",

                data: item.values,

                smooth: false,
                connectNulls: false,

                symbol: "circle",
                symbolSize: 9,

                lineStyle: {
                    width: 3,
                },

                itemStyle: {
                    color: colors[index % colors.length],
                    borderColor: "#FFFFFF",
                    borderWidth: 2,
                },

                areaStyle:
                    frame.series.length === 1
                        ? {
                              color: new echarts.graphic.LinearGradient(
                                  0,
                                  0,
                                  0,
                                  1,
                                  [
                                      {
                                          offset: 0,
                                          color: "rgba(95,149,152,0.25)",
                                      },
                                      {
                                          offset: 1,
                                          color: "rgba(95,149,152,0.02)",
                                      },
                                  ],
                              ),
                          }
                        : undefined,

                label: {
                    show: frame.labels.length <= 12,
                    position: "top",
                    color: "#061E29",
                    fontWeight: 600,
                    formatter: (params) => format(params.value),
                },
            })),
        };
    }

    /* =====================================
       02 & 03 - BAR / GROUPED BAR
    ===================================== */

    function barOption(base, frame) {
        return {
            ...base,

            xAxis: {
                ...categoryAxis(frame.labels),

                axisLabel: {
                    ...categoryAxis(frame.labels).axisLabel,

                    rotate: frame.labels.some(
                        (label) => String(label).length > 10,
                    )
                        ? 20
                        : 0,
                },
            },

            yAxis: valueAxis(frame.unit),

            series: frame.series.map((item) => ({
                name: item.name,
                type: "bar",

                data: item.values,

                barMaxWidth: 45,

                itemStyle: {
                    borderRadius: [5, 5, 0, 0],
                },

                emphasis: {
                    focus: "series",
                },
            })),
        };
    }

    /* =====================================
       04 - HORIZONTAL BAR
    ===================================== */

    function horizontalOption(base, frame) {
        return {
            ...base,

            grid: {
                ...base.grid,
                left: 15,
                right: 55,
            },

            xAxis: valueAxis(frame.unit),

            yAxis: {
                ...categoryAxis(frame.labels),
                inverse: true,
            },

            series: frame.series.map((item) => ({
                name: item.name,
                type: "bar",

                data: item.values,

                barMaxWidth: 30,

                itemStyle: {
                    borderRadius: [0, 5, 5, 0],
                },

                label: {
                    show: true,
                    position: "right",
                    color: "#061E29",
                    fontWeight: 600,

                    formatter: (params) => format(params.value),
                },
            })),
        };
    }

    /* =====================================
       05 & 06 - STACKED BAR
    ===================================== */

    function stackedOption(base, frame, percentage) {
        return {
            ...base,

            xAxis: categoryAxis(frame.labels),

            yAxis: {
                ...valueAxis(frame.unit),
                max: percentage ? 100 : undefined,
            },

            series: frame.series.map((item) => ({
                name: item.name,

                type: "bar",

                stack: "composition",

                data: item.values,

                barMaxWidth: 55,

                emphasis: {
                    focus: "series",
                },

                label: {
                    show: percentage,
                    position: "inside",
                    color: "#FFFFFF",
                    fontSize: 11,

                    formatter: (params) =>
                        typeof params.value === "number" && params.value >= 8
                            ? `${format(params.value)}%`
                            : "",
                },
            })),
        };
    }

    /* =====================================
       07 - DONUT CHART
    ===================================== */

    function donutOption(base, frame) {
        const values = frame.series[0].values;

        return {
            ...base,

            tooltip: {
                ...base.tooltip,
                trigger: "item",
            },

            legend: {
                ...base.legend,
                show: true,
                bottom: 12,
            },

            series: [
                {
                    name: frame.series[0].name,
                    type: "pie",

                    radius: ["44%", "72%"],
                    center: ["50%", "46%"],

                    avoidLabelOverlap: true,

                    stillShowZeroSum: false,

                    itemStyle: {
                        borderColor: "#FFFFFF",
                        borderWidth: 4,
                        borderRadius: 7,
                    },

                    label: {
                        show: true,
                        color: "#1D546D",

                        formatter: (params) =>
                            `${params.name}\n${format(params.percent)}%`,
                    },

                    data: frame.labels.map((label, index) => ({
                        name: String(label),
                        value: values[index],
                    })),
                },
            ],
        };
    }

    /* =====================================
       08 - POPULATION PYRAMID
    ===================================== */

    function pyramidOption(base, frame) {
        const maximum = Math.max(
            1,
            ...frame.series
                .flatMap((item) => item.values)
                .filter((value) => typeof value === "number"),
        );

        const step = Math.pow(10, Math.floor(Math.log10(maximum))) / 5;

        const limit = Math.ceil(maximum / step) * step;

        return {
            ...base,

            grid: {
                left: 35,
                right: 35,
                top: 35,
                bottom: 65,
                containLabel: true,
            },

            tooltip: {
                ...base.tooltip,

                valueFormatter: (value) =>
                    value === null
                        ? "—"
                        : `${format(Math.abs(value))} ${frame.unit}`,
            },

            xAxis: {
                ...valueAxis(frame.unit),

                min: -limit,
                max: limit,
                nameLocation: "middle",
                nameGap: 32,

                axisLabel: {
                    color: "#64777D",
                    formatter: (value) => format(Math.abs(value)),
                },
            },

            yAxis: {
                ...categoryAxis(frame.labels),

                axisLabel: {
                    color: "#64777D",
                    fontSize: 11,
                },

                axisLine: {
                    show: false,
                },
            },

            series: frame.series.map((item, index) => ({
                name: item.name,
                type: "bar",

                stack: "population",

                barMaxWidth: 25,

                data: item.values.map((value) =>
                    value === null
                        ? null
                        : index === 0
                          ? -Math.abs(value)
                          : Math.abs(value),
                ),

                itemStyle: {
                    borderRadius: index === 0 ? [5, 0, 0, 5] : [0, 5, 5, 0],
                },

                emphasis: {
                    focus: "series",
                },
            })),
        };
    }

    /* =====================================
       DATA TABLE
    ===================================== */

    function renderTable(frame) {
        const table = root.querySelector(".db-table");

        const thead = table.querySelector("thead");
        const tbody = table.querySelector("tbody");

        tbody.replaceChildren();

        const heading =
            activeChart.type === "pyramid"
                ? "Kelompok umur"
                : activeChart.type === "line" && frame.year === null
                  ? "Tahun"
                  : frame.region === "Seluruh kabupaten"
                    ? "Kabupaten"
                    : "Kategori";

        const headerRow = document.createElement("tr");

        const headers = [
            heading,
            ...frame.series.map((item) => `${item.name} (${frame.unit})`),
        ];

        headers.forEach((label) => {
            const th = document.createElement("th");

            th.scope = "col";
            th.textContent = label;

            headerRow.appendChild(th);
        });

        thead.appendChild(headerRow);

        // Membuat isi tabel.

        frame.labels.forEach((label, index) => {
            const row = document.createElement("tr");

            const name = document.createElement("th");

            name.scope = "row";
            name.textContent = String(label);

            row.appendChild(name);

            frame.series.forEach((item) => {
                const cell = document.createElement("td");

                cell.textContent = format(item.values[index]);

                row.appendChild(cell);
            });

            tbody.appendChild(row);
        });
    }

    /* =====================================
       CHART ACTIONS
    ===================================== */

    function bindActions() {
        const tablePanel = root.querySelector("#db-table-panel");

        const tableButton = root.querySelector('[data-action="table"]');

        const fullscreenButton = root.querySelector(
            '[data-action="fullscreen"]',
        );

        /* =================================
           RESET FILTER
        ================================= */

        root.querySelector('[data-action="reset"]').addEventListener(
            "click",
            () => {
                resetDataFilters();

                render();
            },
        );

        /* =================================
           SHOW / HIDE DATA TABLE
        ================================= */

        tableButton.addEventListener("click", () => {
            const visible = tablePanel.hidden;

            tablePanel.hidden = !visible;

            tableButton.setAttribute("aria-expanded", String(visible));

            setText(
                "[data-table-label]",
                visible ? "Sembunyikan tabel data" : "Lihat tabel data",
            );
        });

        /* =================================
           FULLSCREEN CHART
        ================================= */

        fullscreenButton.addEventListener("click", async () => {
            try {
                if (document.fullscreenElement === card) {
                    await document.exitFullscreen();
                } else if (card.requestFullscreen) {
                    await card.requestFullscreen();
                } else {
                    alert("Mode layar penuh tidak didukung oleh browser ini.");
                }
            } catch (error) {
                console.error("Fullscreen gagal:", error);

                alert("Grafik tidak dapat ditampilkan dalam mode layar penuh.");
            }
        });

        document.addEventListener("fullscreenchange", () => {
            const full = document.fullscreenElement === card;

            const label = full ? "Keluar dari layar penuh" : "Perbesar grafik";

            fullscreenButton.title = label;

            fullscreenButton.setAttribute("aria-label", label);

            requestAnimationFrame(() => {
                chart.resize();
            });
        });

        /* =================================
           DOWNLOAD CHART AS PNG
        ================================= */

        root.querySelector('[data-action="download"]').addEventListener(
            "click",
            () => {
                if (!activeChart || !activeFrame) {
                    return;
                }

                const period = activeFrame.year ?? `${state.from}-${state.to}`;

                const region = activeFrame.region
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, "-");

                const url = chart.getDataURL({
                    type: "png",

                    pixelRatio: 3,

                    backgroundColor: "#FFFFFF",
                });

                const link = document.createElement("a");

                link.href = url;

                link.download = `sintesa-${activeChart.id}-${region}-${period}.png`;

                document.body.appendChild(link);

                link.click();

                link.remove();
            },
        );
    }

    /* =====================================
       INITIALIZE DASHBOARD
    ===================================== */

    bindDropdowns();

    bindActions();

    render();

    /* =====================================
       RESPONSIVE CHART
    ===================================== */

    if ("ResizeObserver" in window) {
        const observer = new ResizeObserver(() => {
            chart.resize();
        });

        observer.observe(canvas);
    } else {
        window.addEventListener("resize", () => {
            chart.resize();
        });
    }
}
