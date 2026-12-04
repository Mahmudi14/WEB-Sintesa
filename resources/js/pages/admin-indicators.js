const copy = value => JSON.parse(JSON.stringify(value));
const normalize = value => String(value ?? '').trim().toLocaleLowerCase('id-ID');
const parseValue = value => {
    const text = String(value ?? '').trim();
    if (!text) return null;
    if (!/^-?\d+(?:[.,]\d+)?$/.test(text)) return NaN;
    return Number(text.replace(',', '.'));
};

export function adminIndicatorIndex(tables) {
    return {
        tables, query: '', category: '', status: '',
        get filtered() {
            const q = normalize(this.query);
            return this.tables.filter(t => normalize(`${t.name} ${t.short} ${t.category}`).includes(q)
                && (!this.category || t.category === this.category)
                && (!this.status || t.status === this.status));
        },
        matches(id) { return this.filtered.some(t => t.id === id); },
        number(id) { return this.filtered.findIndex(t => t.id === id) + 1; },
    };
}

export function adminIndicatorDemo() {
    return {
        notice: '',
        notify(message, type = 'info') {
            this.notice = message;
            this.$store?.ui?.[type]?.(message);
        },
    };
}

export function adminIndicatorDetail(indicator, regions, periods, palette) {
    const meta = Object.fromEntries(['name','short','category','unit','source','description'].map(k => [k, indicator[k]]));
    return {
        ...adminIndicatorDemo(),
        tab: 'data', year: String(Math.max(...Object.keys(periods).map(Number))),
        periods: copy(periods), regions, palette, meta, metaDraft: copy(meta),
        editing: false, draft: [], metadataEditing: false, importOpen: false, fileName: '',
        get rows() { return this.periods[this.year]; },
        get changeCount() { return this.draft.reduce((n, row, r) => n + row.filter((_,c) => this.changed(r,c)).length, 0); },
        get allValid() { return this.draft.every(row => row.every(v => this.valid(v))); },
        valid(value) { const n = parseValue(value); return n === null || (Number.isFinite(n) && n >= 0 && (this.meta.unit !== '%' || n <= 100)); },
        changed(r,c) { return parseValue(this.draft[r]?.[c]) !== this.rows[r][c]; },
        format(value) { return value === null || value === undefined ? '—' : Number(value).toLocaleString('id-ID', {minimumFractionDigits:2,maximumFractionDigits:2}); },
        get chartMax() { return Math.max(1, ...Object.values(this.periods).flat(2).filter(Number.isFinite)); },
        barWidth(value) { return value == null ? 0 : Math.max(0, Math.min(100, value / this.chartMax * 100)); },
        switchTab(tab) {
            if (tab === this.tab) return;
            if (this.editing || this.metadataEditing) {
                this.notify('Simpan atau batalkan perubahan terlebih dahulu.');
                return;
            }
            this.tab = tab;
        },
        beginEdit() {
            this.draft = this.rows.map(row => row.map(v => v == null ? '' : String(v).replace('.', ',')));
            this.importOpen = false;
            this.editing = true;
        },
        cancelEdit() { this.editing = false; this.draft = []; },
        saveEdit() {
            if (!this.allValid || !this.changeCount) return;
            const count = this.changeCount;
            this.draft.forEach((row,r) => row.forEach((v,c) => {
                if (this.changed(r,c)) this.periods[this.year][r][c] = parseValue(v);
            }));
            this.cancelEdit();
            this.notify(`${count} nilai diperbarui pada pratinjau. Belum tersimpan ke database.`);
        },
        beginMetadata() { this.metaDraft = copy(this.meta); this.metadataEditing = true; },
        saveMetadata() {
            this.meta = copy(this.metaDraft);
            this.metadataEditing = false;
            this.notify('Metadata diperbarui pada pratinjau. Belum tersimpan ke database.');
        },
        selectFile(file) {
            if (!file) { this.fileName = ''; return; }
            if (!/\.xlsx$/i.test(file.name)) { this.fileName = ''; this.notify('Gunakan file berformat .xlsx.', 'warning'); return; }
            this.fileName = file.name;
        },
        requestAction(action) {
            const actions = {
                publish: {type:'info', title:'Publikasikan data?', message:'Data periode terpilih akan tersedia pada portal publik.', confirmText:'Publikasikan'},
                archive: {type:'warning', title:'Arsipkan tabel?', message:'Tabel tidak akan ditampilkan pada portal publik.', confirmText:'Arsipkan'},
                delete: {type:'danger', title:'Hapus tabel?', message:'Penghapusan tabel merupakan tindakan permanen.', confirmText:'Hapus'},
            };
            const ui = this.$store?.ui;
            if (!ui?.ask) { this.notify('Aktifkan UI Feedback SINTESA untuk mencoba konfirmasi.'); return; }
            ui.ask({...actions[action], onConfirm: () => this.notify('Konfirmasi diterima dalam mode pratinjau. Tidak ada perubahan pada database.')});
        },
    };
}
