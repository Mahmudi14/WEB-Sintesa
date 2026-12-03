const normalize = text => String(text ?? '').toLocaleLowerCase('id-ID').trim();
const yearOptions = (years, available = null) => [...new Set(years.map(Number))]
    .filter(Number.isFinite).sort((a,b) => b-a)
    .map(year => ({value: String(year), label: String(year), note: available && !available.includes(year) ? 'Belum tersedia' : ''}));

export default function indicatorPage() {
    return {
        query: '', globalYear: '', globalOptions: [], catalog: [],
        init() {
            const data = JSON.parse(this.$el.dataset.indicatorPage);
            this.globalYear = String(data.latestYear);
            this.globalOptions = yearOptions(data.years);
            this.catalog = data.catalog;
        },
        matches(text) {
            return normalize(this.query).split(/\s+/).every(word => normalize(text).includes(word));
        },
        get count() { return this.catalog.filter(text => this.matches(text)).length; },
        setGlobalYear(value) { this.globalYear = String(value); this.synchronize(); },
        synchronize() { this.$dispatch('indicator-year', this.globalYear); },
    };
}

export function indicatorCard() {
    return {
        selectedYear: '', available: [], cardOptions: [],
        init() {
            const data = JSON.parse(this.$el.dataset.indicatorCard);
            this.selectedYear = String(data.latest);
            this.available = data.available.map(String);
            this.cardOptions = yearOptions(data.years, data.available.map(Number));
        },
        setYear(value) { this.selectedYear = String(value); },
        get hasData() { return this.available.includes(this.selectedYear); },
    };
}
