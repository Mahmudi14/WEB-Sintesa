export function withHomeSettingsTabs(base) {
    const originalInit = base.init;
    const originalDestroy = base.destroy;

    const trendGetter = Object.getOwnPropertyDescriptor(
        base,
        "previewTrend",
    )?.get;

    const clone = (value) => JSON.parse(JSON.stringify(value));

    const same = (a, b) => String(a ?? "") === String(b ?? "");

    const types = ["featured", "charts"];

    return Object.defineProperties(
        base,
        Object.getOwnPropertyDescriptors({
            /* =========================================
               STATE
               ========================================= */

            activeTab: "featured",

            previewKey: null,

            editor: null,

            saved: {
                featured: null,
                charts: null,
            },

            pending: {
                featured: false,
                charts: false,
            },

            messages: {
                featured: null,
                charts: null,
            },

            fieldErrors: {
                featured: {},
                charts: {},
            },

            ready: false,

            leaveHandler: null,

            dragItem: null,

            /* =========================================
               INITIALIZATION
               ========================================= */

            init() {
                const finish = () =>
                    this.$nextTick(() => {
                        for (const type of types) {
                            this.saved[type] = this.snapshot(type);
                        }

                        this.ready = true;

                        this.leaveHandler = (event) => {
                            if (
                                types.some((type) => this.isDirty(type)) ||
                                this.editor
                            ) {
                                event.preventDefault();
                                event.returnValue = "";
                            }
                        };

                        window.addEventListener(
                            "beforeunload",
                            this.leaveHandler,
                        );
                    });

                const result = originalInit?.call(this);

                if (result?.then) {
                    return result.then(finish);
                }

                finish();
            },

            destroy() {
                if (this.leaveHandler) {
                    window.removeEventListener(
                        "beforeunload",
                        this.leaveHandler,
                    );
                }

                originalDestroy?.call(this);
            },

            /* =========================================
               GROUP HELPERS
               ========================================= */

            groupFor(type) {
                return this.groups.find((group) => group.type === type);
            },

            snapshot(type) {
                const rows = clone(this.groupFor(type)?.rows ?? []);

                if (type === "featured") {
                    return { rows };
                }

                return {
                    rows,
                    defaultSeries: this.defaultSeries,
                    chartYears: this.chartYears,
                };
            },

            payload(type, snapshot = this.snapshot(type)) {
                const data = {
                    _section: type,

                    [type]: snapshot.rows.map((row) => ({
                        series_id: row.series_id || null,
                        label: row.label ?? "",
                    })),
                };

                if (type === "charts") {
                    data.default_series_id = snapshot.rows.length
                        ? snapshot.defaultSeries || null
                        : null;

                    data.chart_years = snapshot.chartYears;
                }

                return data;
            },

            /* =========================================
               DIRTY STATE
               ========================================= */

            isDirty(type) {
                return (
                    this.ready &&
                    this.saved[type] !== null &&
                    JSON.stringify(this.payload(type)) !==
                        JSON.stringify(this.payload(type, this.saved[type]))
                );
            },

            restore(type, snapshot) {
                const rows = this.groupFor(type).rows;

                rows.splice(0, rows.length, ...clone(snapshot.rows));

                if (type === "charts") {
                    this.defaultSeries = snapshot.defaultSeries;
                    this.chartYears = snapshot.chartYears;

                    if (!rows.some((row) => same(row.key, this.previewKey))) {
                        this.previewKey = null;
                    }
                }
            },

            /* =========================================
               TAB NAVIGATION
               ========================================= */

            switchTab(type) {
                if (!types.includes(type) || this.editor) {
                    return;
                }

                this.activeTab = type;
            },

            /* =========================================
               RESET TAB
               ========================================= */

            resetTab(type) {
                if (!this.isDirty(type) || this.pending[type] || this.editor) {
                    return;
                }

                if (!window.confirm("Batalkan perubahan pada tab ini?")) {
                    return;
                }

                this.restore(type, this.saved[type]);

                this.messages[type] = null;

                this.fieldErrors[type] = {};
            },

            /* =========================================
               DISPLAY TITLE
               ========================================= */

            rowTitle(row) {
                const series = this.findSeries(row.series_id);

                const indicator = Array.isArray(this.indicatorOptions)
                    ? this.indicatorOptions.find((item) =>
                          same(item.value ?? item.id, row.indicator_id),
                      )
                    : null;

                return (
                    row.label?.trim() ||
                    indicator?.label ||
                    indicator?.name ||
                    series?.indicator_name ||
                    series?.series_name ||
                    "Indikator belum dipilih"
                );
            },

            /* =========================================
               OPEN MODAL
               ========================================= */

            openEditor(type, index = null) {
                if (this.pending[type] || this.editor) {
                    return;
                }

                const group = this.groupFor(type);

                const before = this.snapshot(type);

                const isNew = index === null;

                if (isNew) {
                    if (
                        group.rows.length >= group.limit ||
                        !this.catalog.length
                    ) {
                        return;
                    }

                    this.addRow(type);

                    if (group.rows.length <= before.rows.length) {
                        return;
                    }

                    index = group.rows.length - 1;
                }

                const row = this.groupFor(type).rows[index];

                if (!row) {
                    return;
                }

                this.editor = {
                    type,
                    key: row.key,
                    isNew,
                    before,
                    error: "",
                };

                this.$nextTick(() => {
                    this.$refs.editorTitle?.focus();
                });
            },

            /* =========================================
               CURRENT EDITOR ROW
               ========================================= */

            get editorRow() {
                if (!this.editor) {
                    return null;
                }

                return (
                    this.groupFor(this.editor.type)?.rows.find((row) =>
                        same(row.key, this.editor.key),
                    ) ?? null
                );
            },

            /* =========================================
               CANCEL MODAL
               ========================================= */

            cancelEditor() {
                if (!this.editor) {
                    return;
                }

                const { type, before } = this.editor;

                this.restore(type, before);

                this.editor = null;

                this.$nextTick(() => {
                    this.$refs[type + "Tab"]?.focus();
                });
            },

            /* =========================================
               APPLY MODAL CHANGES
               ========================================= */

            applyEditor() {
                const row = this.editorRow;

                if (
                    !row?.indicator_id ||
                    !row?.series_id ||
                    !this.findSeries(row.series_id)
                ) {
                    this.editor.error =
                        "Pilih indikator dan seri data terlebih dahulu.";

                    return;
                }

                const type = this.editor.type;

                const duplicate = this.groupFor(type).rows.some(
                    (item) =>
                        !same(item.key, row.key) &&
                        same(item.series_id, row.series_id),
                );

                if (duplicate) {
                    this.editor.error =
                        "Seri data ini sudah dipilih pada tab ini.";

                    return;
                }

                if (type === "charts") {
                    this.previewKey = row.key;
                }

                this.editor = null;

                this.messages[type] = null;

                this.fieldErrors[type] = {};

                this.$nextTick(() => {
                    this.$refs[type + "Tab"]?.focus();
                });
            },

            /* =========================================
               DELETE ITEM
               ========================================= */

            deleteItem(type, index) {
                if (
                    this.pending[type] ||
                    this.editor ||
                    !window.confirm("Hapus pilihan ini?")
                ) {
                    return;
                }

                this.removeRow(type, index);

                if (
                    type === "charts" &&
                    !this.groupFor(type).rows.some((row) =>
                        same(row.key, this.previewKey),
                    )
                ) {
                    this.previewKey = null;
                }

                this.messages[type] = null;
            },

            /* =========================================
               REORDER ITEM
               ========================================= */

            reorderItem(type, index, delta) {
                if (this.pending[type] || this.editor) {
                    return;
                }

                this.moveRow(type, index, delta);

                this.messages[type] = null;
            },

            /* =========================================
               DRAG AND DROP
               ========================================= */

            startDrag(type, index, event) {
                if (this.pending[type] || this.editor) {
                    event.preventDefault();

                    return;
                }

                this.dragItem = {
                    type,
                    index,
                };

                event.dataTransfer.effectAllowed = "move";

                event.dataTransfer.setData("text/plain", String(index));
            },

            dropItem(type, index) {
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

                const step = index > drag.index ? 1 : -1;

                for (let i = drag.index; i !== index; i += step) {
                    this.reorderItem(type, i, step);
                }
            },

            /* =========================================
               SELECTED CHART PREVIEW
               ========================================= */

            get previewRow() {
                const rows = this.groupFor("charts")?.rows ?? [];

                return (
                    rows.find((row) => same(row.key, this.previewKey)) ||
                    rows.find((row) =>
                        same(row.series_id, this.defaultSeries),
                    ) ||
                    rows[0] ||
                    null
                );
            },

            get tabTrend() {
                if (
                    this.activeTab !== "charts" ||
                    !this.previewRow?.series_id
                ) {
                    return null;
                }

                if (!trendGetter) {
                    return this.previewTrend;
                }

                const id = this.previewRow.series_id;

                return trendGetter.call(
                    new Proxy(this, {
                        get(target, key, receiver) {
                            if (key === "defaultSeries") {
                                return id;
                            }

                            if (key === "showChart") {
                                return true;
                            }

                            return Reflect.get(target, key, receiver);
                        },
                    }),
                );
            },

            /* =========================================
               SAVE TAB
               ========================================= */

            async saveTab(type) {
                if (!this.isDirty(type) || this.pending[type] || this.editor) {
                    return;
                }

                const snapshot = this.snapshot(type);

                const data = this.payload(type, snapshot);

                this.messages[type] = null;

                this.fieldErrors[type] = {};

                if (data[type].some((row) => !row.series_id)) {
                    this.messages[type] = {
                        kind: "error",
                        text: "Lengkapi seluruh seri data sebelum menyimpan.",
                    };

                    return;
                }

                this.pending[type] = true;

                try {
                    const response = await fetch(this.$root.dataset.updateUrl, {
                        method: "PATCH",

                        credentials: "same-origin",

                        headers: {
                            Accept: "application/json",

                            "Content-Type": "application/json",

                            "X-CSRF-TOKEN": this.$root.dataset.csrf,
                        },

                        body: JSON.stringify(data),
                    });

                    if (
                        response.redirected ||
                        !response.headers
                            .get("content-type")
                            ?.includes("application/json")
                    ) {
                        throw new Error(
                            "Server harus mengembalikan JSON untuk penyimpanan per tab.",
                        );
                    }

                    const result = await response.json();

                    if (response.status === 422) {
                        this.fieldErrors[type] = result.errors ?? {};

                        this.messages[type] = {
                            kind: "error",
                            text: "Periksa kembali pilihan Anda.",
                        };

                        return;
                    }

                    if (!response.ok || result.ok !== true) {
                        throw new Error(
                            "Pengaturan gagal disimpan. Silakan coba lagi.",
                        );
                    }

                    this.saved[type] = snapshot;

                    this.messages[type] = {
                        kind: "success",

                        text: result.message || "Pengaturan berhasil disimpan.",
                    };
                } catch (error) {
                    this.messages[type] = {
                        kind: "error",

                        text:
                            error.message || "Tidak dapat menghubungi server.",
                    };
                } finally {
                    this.pending[type] = false;
                }
            },
        }),
    );
}
