@extends('pages.layout.app')

@section('title', 'Fenomena')

@section('content')

@php
$months = [
'Januari',
'Februari',
'Maret',
'April',
'Mei',
'Juni',
'Juli',
'Agustus',
'September',
'Oktober',
'November',
'Desember',
];

$phenomena = [
[
'id' => 1,
'title' => 'Peningkatan aktivitas pekerja musiman pada sektor pertanian',
'region' => 'Polewali Mandar',
'topic' => 'Ketenagakerjaan',
'year' => 2026,
'month' => 12,
'description' => 'Aktivitas panen pada sejumlah wilayah pertanian meningkatkan kebutuhan tenaga kerja harian, terutama
pada kegiatan pemanenan dan pengangkutan hasil pertanian.',
'relevance' => 'Fenomena ini dapat menjadi bahan pendukung analisis perubahan jumlah penduduk bekerja dan pekerja
informal pada sektor pertanian.',
'indicators' => [
'Tingkat Pengangguran Terbuka (TPT)',
'Tingkat Partisipasi Angkatan Kerja (TPAK)',
],
],
[
'id' => 2,
'title' => 'Perubahan pengeluaran rumah tangga menjelang akhir tahun',
'region' => 'Mamuju',
'topic' => 'Kemiskinan',
'year' => 2026,
'month' => 12,
'description' => 'Kebutuhan konsumsi rumah tangga mengalami perubahan menjelang akhir tahun, terutama pada pengeluaran
makanan, transportasi, dan kebutuhan lainnya.',
'relevance' => 'Perubahan pola konsumsi dapat menjadi bahan pendukung dalam analisis pengeluaran dan kondisi
kesejahteraan rumah tangga.',
'indicators' => [
'Persentase Penduduk Miskin',
'Pengeluaran per Kapita',
],
],
[
'id' => 3,
'title' => 'Gangguan akses pendidikan akibat kondisi cuaca',
'region' => 'Mamasa',
'topic' => 'Pendidikan',
'year' => 2026,
'month' => 12,
'description' => 'Kondisi cuaca dan akses jalan di wilayah pegunungan berpotensi menghambat perjalanan siswa menuju
fasilitas pendidikan.',
'relevance' => 'Kondisi aksesibilitas perlu diperhatikan dalam analisis partisipasi sekolah dan pemerataan layanan
pendidikan.',
'indicators' => [
'Angka Partisipasi Sekolah (APS)',
'Rata-rata Lama Sekolah (RLS)',
],
],
[
'id' => 4,
'title' => 'Perluasan pelayanan kesehatan masyarakat',
'region' => 'Majene',
'topic' => 'Kesehatan',
'year' => 2026,
'month' => 11,
'description' => 'Pelayanan kesehatan masyarakat melalui kegiatan pemeriksaan dan edukasi kesehatan menjangkau beberapa
wilayah dengan akses pelayanan terbatas.',
'relevance' => 'Perluasan akses pelayanan dapat menjadi informasi pendukung dalam analisis pemanfaatan fasilitas
kesehatan.',
'indicators' => [
'Umur Harapan Hidup (UHH)',
'Akses Pelayanan Kesehatan',
],
],
[
'id' => 5,
'title' => 'Perubahan aktivitas ekonomi pada kawasan perkebunan',
'region' => 'Pasangkayu',
'topic' => 'Ketenagakerjaan',
'year' => 2026,
'month' => 11,
'description' => 'Perubahan aktivitas produksi perkebunan memengaruhi kebutuhan tenaga kerja serta kegiatan ekonomi
masyarakat di sekitar kawasan perkebunan.',
'relevance' => 'Fenomena ini dapat digunakan sebagai konteks dalam analisis struktur lapangan pekerjaan dan kesempatan
kerja.',
'indicators' => [
'Tingkat Pengangguran Terbuka (TPT)',
],
],
[
'id' => 6,
'title' => 'Peningkatan akses terhadap fasilitas sanitasi rumah tangga',
'region' => 'Mamuju Tengah',
'topic' => 'Perumahan',
'year' => 2026,
'month' => 10,
'description' => 'Kegiatan pembangunan fasilitas sanitasi rumah tangga menjadi salah satu upaya peningkatan kualitas
lingkungan permukiman.',
'relevance' => 'Informasi ini dapat menjadi konteks pendukung analisis kualitas perumahan dan akses sanitasi layak.',
'indicators' => [
'Akses Sanitasi Layak',
],
],
[
'id' => 7,
'title' => 'Perubahan mobilitas penduduk antarwilayah',
'region' => 'Sulawesi Barat',
'topic' => 'Kependudukan',
'year' => 2026,
'month' => 9,
'description' => 'Mobilitas penduduk antarwilayah berkaitan dengan aktivitas pekerjaan, pendidikan, serta kebutuhan
pelayanan masyarakat.',
'relevance' => 'Fenomena mobilitas dapat memberikan konteks tambahan terhadap perubahan distribusi dan karakteristik
penduduk.',
'indicators' => [
'Jumlah Penduduk',
],
],
[
'id' => 8,
'title' => 'Perubahan pola konsumsi masyarakat',
'region' => 'Mamuju',
'topic' => 'Konsumsi',
'year' => 2025,
'month' => 12,
'description' => 'Rumah tangga melakukan penyesuaian pola konsumsi berdasarkan kebutuhan dan kemampuan ekonomi
masing-masing.',
'relevance' => 'Informasi ini dapat menjadi konteks dalam analisis struktur pengeluaran rumah tangga.',
'indicators' => [
'Pengeluaran per Kapita',
],
],
];

$regions = [
'Sulawesi Barat',
'Majene',
'Polewali Mandar',
'Mamasa',
'Mamuju',
'Pasangkayu',
'Mamuju Tengah',
];

$topics = collect($phenomena)
->pluck('topic')
->unique()
->sort()
->values()
->all();

$years = collect($phenomena)
->pluck('year')
->unique()
->sortDesc()
->values()
->all();

$currentYear = now('Asia/Makassar')->year;

$defaultYear = in_array($currentYear, $years)
? $currentYear
: max($years);
@endphp

<section class="si-page ph-page" x-data="{
        items: [],
        regions: [],
        topics: [],
        years: [],
        months: [],

        query: '',
        region: '',
        topic: '',
        year: '',
        month: '',

        opened: null,

        init() {
            const data = JSON.parse(
                this.$el.dataset.phenomena
            );

            this.items = data.items;
            this.regions = data.regions;
            this.topics = data.topics;
            this.years = data.years;
            this.months = data.months;

            this.year = String(data.defaultYear);
        },

        options(values, label) {
            return [
                { value: '', label },
                ...values.map(value => ({
                    value: String(value),
                    label: String(value)
                }))
            ];
        },

        get regionOptions() {
            return this.options(
                this.regions,
                'Semua Wilayah'
            );
        },

        get topicOptions() {
            return this.options(
                this.topics,
                'Semua Topik'
            );
        },

        get yearOptions() {
            return this.options(
                this.years,
                'Semua Tahun'
            );
        },

        get monthOptions() {
            return [
                {
                    value: '',
                    label: 'Semua Bulan'
                },
                ...this.months.map((label, index) => ({
                    value: String(index + 1),
                    label
                }))
            ];
        },

        get filtered() {
            const words = this.query
                .toLocaleLowerCase('id-ID')
                .trim()
                .split(/\s+/);

            return this.items.filter(item => {
                const text = [
                    item.title,
                    item.region,
                    item.topic,
                    item.description,
                    item.relevance,
                    this.periodLabel(item),
                    ...item.indicators
                ].join(' ').toLocaleLowerCase('id-ID');

                return words.every(word => text.includes(word))
                    && (!this.region || item.region === this.region)
                    && (!this.topic || item.topic === this.topic)
                    && (!this.year || String(item.year) === this.year)
                    && (!this.month || String(item.month) === this.month);
            });
        },

        get count() {
            return this.filtered.length;
        },

        get regionCount() {
            return new Set(
                this.filtered.map(item => item.region)
            ).size;
        },

        get topicCount() {
            return new Set(
                this.filtered.map(item => item.topic)
            ).size;
        },

        periodLabel(item) {
            return this.months[item.month - 1]
                + ' '
                + item.year;
        },

        setRegion(value) {
            this.region = value;
            this.opened = null;
        },

        setTopic(value) {
            this.topic = value;
            this.opened = null;
        },

        setYear(value) {
            this.year = value;
            this.opened = null;
        },

        setMonth(value) {
            this.month = value;
            this.opened = null;
        },

        toggleDetail(id) {
            this.opened = this.opened === id
                ? null
                : id;
        },

        resetFilters() {
            this.query = '';
            this.region = '';
            this.topic = '';
            this.year = '';
            this.month = '';
            this.opened = null;
        }
    }" data-phenomena="{{ json_encode([
        'items' => $phenomena,
        'regions' => $regions,
        'topics' => $topics,
        'years' => $years,
        'months' => $months,
        'defaultYear' => $defaultYear,
    ], JSON_THROW_ON_ERROR) }}">

    <header class="si-heading">

        <div class="si-heading-content">

            <p class="si-kicker">
                <span></span>
                Statistik sosial / Sulawesi Barat
            </p>

            <h1>Fenomena Sosial<span>.</span></h1>

            <p class="si-intro">
                Telusuri kejadian dan konteks perubahan sosial
                sebagai informasi pendukung analisis statistik.
            </p>

        </div>

        <div class="si-heading-summary">

            <div class="si-summary-icon">
                <x-icon name="phenomenon" />
            </div>

            <div class="si-summary-content">

                <strong x-text="String(count).padStart(2, '0')">
                    00
                </strong>

                <span>Fenomena ditampilkan</span>

            </div>

        </div>

    </header>

    <div class="ph-summary" x-cloak>

        <article class="ph-summary-card">

            <div class="ph-summary-icon">
                <x-icon name="phenomenon" />
            </div>

            <div class="ph-summary-copy">

                <span>Jumlah Fenomena</span>

                <strong x-text="String(count).padStart(2, '0')">
                    00
                </strong>

                <small>Catatan sesuai filter</small>

            </div>

        </article>

        <article class="ph-summary-card">

            <div class="ph-summary-icon">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">

                    <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" />

                    <circle cx="12" cy="10" r="2.5" />

                </svg>

            </div>

            <div class="ph-summary-copy">

                <span>Wilayah Tercakup</span>

                <strong x-text="String(regionCount).padStart(2, '0')">
                    00
                </strong>

                <small>Wilayah dengan catatan</small>

            </div>

        </article>

        <article class="ph-summary-card">

            <div class="ph-summary-icon">
                <x-icon name="indicator" />
            </div>

            <div class="ph-summary-copy">

                <span>Topik Statistik</span>

                <strong x-text="String(topicCount).padStart(2, '0')">
                    00
                </strong>

                <small>Topik yang tercatat</small>

            </div>

        </article>

    </div>

    <div class="si-toolbar ph-toolbar">

        <label class="si-search">

            <x-icon name="search" />

            <input type="search" x-model="query" x-on:input="opened = null"
                placeholder="Cari fenomena, wilayah, atau kata kunci..." aria-label="Cari fenomena" autocomplete="off"
                maxlength="255">

        </label>

        <div class="ph-filters">

            <div class="ph-filter">

                <x-stat-dropdown options="regionOptions" value="region" select="setRegion" label="Pilih wilayah"
                    initial="Semua Wilayah" />

            </div>

            <div class="ph-filter">

                <x-stat-dropdown options="topicOptions" value="topic" select="setTopic" label="Pilih topik"
                    initial="Semua Topik" />

            </div>

            <div class="ph-filter ph-filter-year">

                <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Pilih tahun"
                    :initial="$defaultYear" :calendar="true" />

            </div>

            <div class="ph-filter">

                <x-stat-dropdown options="monthOptions" value="month" select="setMonth" label="Pilih bulan"
                    initial="Semua Bulan" :calendar="true" />

            </div>

        </div>

    </div>

    <div class="ph-list-heading">

        <div>

            <h2>Daftar Fenomena</h2>

            <p role="status" aria-live="polite">

                <span x-text="count">0</span>
                fenomena ditemukan

            </p>

        </div>

        <button class="ph-reset" type="button" x-show="query || region || topic || year || month"
            x-on:click="resetFilters()" x-cloak>

            <x-icon name="refresh" />

            Reset Filter

        </button>

    </div>

    <div class="ph-list" x-cloak>

        <template x-for="item in filtered" x-bind:key="item.id">

            <article class="ph-card" x-bind:class="{ 'is-open': opened === item.id }">

                <div class="ph-card-header">

                    <div class="ph-card-meta">

                        <span class="ph-topic" x-text="item.topic">
                        </span>

                        <span class="ph-meta-divider"></span>

                        <span class="ph-period">

                            <x-icon name="calendar" />

                            <span x-text="periodLabel(item)"></span>

                        </span>

                    </div>

                    <span class="ph-region">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                            aria-hidden="true">

                            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" />

                            <circle cx="12" cy="10" r="2.5" />

                        </svg>

                        <span x-text="item.region"></span>

                    </span>

                </div>

                <h3 class="ph-title" x-text="item.title"></h3>

                <p class="ph-description" x-bind:class="{
                        'is-expanded': opened === item.id
                    }" x-text="item.description">

                </p>

                <div class="ph-detail" x-bind:id="'phenomenon-detail-' + item.id" x-show="opened === item.id" x-cloak>

                    <div class="ph-detail-section">

                        <h4>Relevansi terhadap Statistik</h4>

                        <p x-text="item.relevance"></p>

                    </div>

                    <div class="ph-related" x-show="item.indicators.length">

                        <h4>Indikator Terkait</h4>

                        <div class="ph-related-list">

                            <template x-for="indicator in item.indicators" x-bind:key="indicator">

                                <div class="ph-related-item">

                                    <x-icon name="indicator" />

                                    <span x-text="indicator"></span>

                                </div>

                            </template>

                        </div>

                        <a class="ph-link" href="{{ route('indikator') }}">

                            Jelajahi Indikator Strategis

                            <x-icon name="chevron-right" />

                        </a>

                    </div>

                    <div class="ph-detail-section">

                        <h4>Sumber Informasi</h4>

                        <p>Catatan simulasi untuk pengujian SINTESA.</p>

                    </div>

                </div>

                <footer class="ph-card-footer">

                    <span class="ph-source">
                        Data simulasi
                    </span>

                    <button type="button" class="ph-detail-btn" x-on:click="toggleDetail(item.id)"
                        x-bind:aria-expanded="opened === item.id" x-bind:aria-controls="'phenomenon-detail-' + item.id">

                        <span x-text="
                            opened === item.id
                                ? 'Tutup Detail'
                                : 'Lihat Detail'
                        "></span>

                        <span class="ph-detail-arrow" x-bind:class="{
                                'is-open': opened === item.id
                            }">

                            <x-icon name="chevron-down" />

                        </span>

                    </button>

                </footer>

            </article>

        </template>

    </div>

    <div class="si-empty" x-show="count === 0" x-cloak>

        <div class="si-empty-icon">
            <x-icon name="search" />
        </div>

        <strong>Fenomena tidak ditemukan</strong>

        <p>Coba gunakan kata kunci atau filter lainnya.</p>

        <button type="button" x-on:click="resetFilters()">
            Hapus Filter
        </button>

    </div>

    <div class="ph-notice">

        <strong>Informasi simulasi</strong>

        <p>
            Seluruh catatan pada halaman ini merupakan data dummy
            untuk pengujian tampilan, bukan informasi resmi BPS.
        </p>

    </div>

    <noscript>
        <p>Aktifkan JavaScript untuk menggunakan fitur Fenomena.</p>
    </noscript>

</section>

@endsection

@push('styles')

<style>
    .ph-page {
        display: grid;
        gap: 14px;

        min-width: 0;
    }

    .ph-page .si-heading {
        margin-bottom: 0;
    }

    .ph-summary {
        display: grid;

        grid-template-columns: repeat(3, minmax(0, 1fr));

        gap: 12px;
    }

    .ph-summary-card {
        display: flex;
        align-items: center;

        gap: 14px;

        min-width: 0;

        padding: 18px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 12px;
    }

    .ph-summary-icon {
        display: grid;
        place-items: center;

        flex: 0 0 44px;

        width: 44px;
        height: 44px;

        background: #edf4f4;

        border-radius: 10px;

        color: var(--si-blue);
    }

    .ph-summary-icon svg {
        width: 22px;
        height: 22px;
    }

    .ph-summary-copy {
        display: grid;

        gap: 3px;

        min-width: 0;
    }

    .ph-summary-copy>span {
        color: var(--si-muted);

        font-size: 12px;
        font-weight: 500;
    }

    .ph-summary-copy strong {
        color: var(--si-navy);

        font-size: 25px;
        font-weight: 700;

        line-height: 1.2;
    }

    .ph-summary-copy small {
        color: var(--si-muted);

        font-size: 10px;
    }

    .ph-toolbar {
        flex-wrap: wrap;

        gap: 10px;
    }

    .ph-toolbar .si-search {
        flex: 1 1 240px;
    }

    .ph-filters {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        flex: 1 1 auto;

        gap: 8px;
    }

    .ph-filter {
        flex: 1 1 145px;

        min-width: 0;
    }

    .ph-filter-year {
        flex-basis: 100px;
    }

    .ph-filter .st-trigger {
        min-height: 46px;

        padding: 8px 12px;
    }

    .ph-filter .st-value {
        font-size: 12px;
    }

    .ph-list-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 10px;

        padding: 3px 0;
    }

    .ph-list-heading h2 {
        margin: 0;

        color: var(--si-navy);

        font-size: 16px;
        font-weight: 700;
    }

    .ph-list-heading p {
        margin: 4px 0 0;

        color: var(--si-muted);

        font-size: 12px;
    }

    .ph-reset {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        padding: 7px 10px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 7px;

        color: var(--si-blue);

        font-size: 11px;
        font-weight: 600;

        cursor: pointer;
    }

    .ph-reset:hover {
        background: #edf4f4;

        border-color: var(--si-teal);
    }

    .ph-reset svg {
        width: 14px;
        height: 14px;
    }

    .ph-list {
        display: grid;

        gap: 12px;

        min-width: 0;
    }

    .ph-card {
        position: relative;

        min-width: 0;

        padding: 17px 20px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 12px;

        transition:
            border-color 0.15s ease,
            box-shadow 0.15s ease;
    }

    .ph-card:hover {
        border-color: #b7ced1;
    }

    .ph-card.is-open {
        border-color: var(--si-teal);

        box-shadow: 0 3px 14px #061e2908;
    }

    .ph-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 10px;

        margin-bottom: 12px;
    }

    .ph-card-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        gap: 10px;
    }

    .ph-topic {
        display: inline-flex;
        align-items: center;

        padding: 5px 9px;

        background: #edf4f4;

        border: 1px solid #deeaeb;
        border-radius: 5px;

        color: var(--si-blue);

        font-size: 11px;
        font-weight: 600;
    }

    .ph-meta-divider {
        width: 3px;
        height: 3px;

        background: #a3b6bc;

        border-radius: 50%;
    }

    .ph-period,
    .ph-region {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        color: var(--si-muted);

        font-size: 11px;
        font-weight: 500;
    }

    .ph-period svg,
    .ph-region svg {
        flex-shrink: 0;

        width: 15px;
        height: 15px;

        color: var(--si-teal);
    }

    .ph-title {
        margin: 0 0 9px;

        color: var(--si-navy);

        font-size: 17px;
        font-weight: 700;

        line-height: 1.5;

        overflow-wrap: anywhere;
    }

    .ph-description {
        display: -webkit-box;

        margin: 0;

        color: var(--si-muted);

        font-size: 13px;

        line-height: 1.8;

        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;

        overflow: hidden;
    }

    .ph-description.is-expanded {
        display: block;

        overflow: visible;
    }

    .ph-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 10px;

        margin-top: 15px;
        padding-top: 11px;

        border-top: 1px solid #edf1f2;
    }

    .ph-source {
        color: var(--si-muted);

        font-size: 11px;
    }

    .ph-detail-btn,
    .ph-link {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        color: var(--si-blue);

        font-size: 12px;
        font-weight: 650;

        text-decoration: none;

        cursor: pointer;
    }

    .ph-detail-btn:hover,
    .ph-link:hover {
        color: var(--si-navy);
    }

    .ph-detail-btn svg,
    .ph-link svg {
        width: 14px;
        height: 14px;
    }

    .ph-detail-arrow {
        display: inline-flex;

        transition: transform 0.2s ease;
    }

    .ph-detail-arrow.is-open {
        transform: rotate(180deg);
    }

    .ph-detail {
        display: grid;

        gap: 17px;

        margin-top: 16px;
        padding-top: 16px;

        border-top: 1px solid var(--si-line);
    }

    .ph-detail h4 {
        margin: 0 0 7px;

        color: var(--si-navy);

        font-size: 13px;
        font-weight: 700;
    }

    .ph-detail-section p {
        margin: 0;

        color: var(--si-muted);

        font-size: 13px;

        line-height: 1.8;
    }

    .ph-related {
        padding: 14px 16px;

        background: #f4f8f8;

        border: 1px solid #e0eaea;
        border-radius: 8px;
    }

    .ph-related h4 {
        color: var(--si-blue);
    }

    .ph-related-list {
        display: grid;

        gap: 8px;

        margin: 10px 0;
    }

    .ph-related-item {
        display: flex;
        align-items: center;

        gap: 8px;

        color: var(--si-muted);

        font-size: 12px;
    }

    .ph-related-item svg {
        flex-shrink: 0;

        width: 15px;
        height: 15px;

        color: var(--si-teal);
    }

    .ph-related .ph-link {
        margin-top: 4px;
    }

    .ph-notice {
        padding: 12px 15px;

        background: #edf4f4;

        border: 1px solid #dce8e9;
        border-radius: 8px;

        color: var(--si-blue);

        font-size: 11px;
        line-height: 1.6;
    }

    .ph-notice strong {
        font-weight: 650;
    }

    .ph-notice p {
        margin: 3px 0 0;
    }

    @media (max-width: 900px) {
        .ph-summary-card {
            align-items: flex-start;

            gap: 10px;

            padding: 14px;
        }

        .ph-summary-icon {
            flex-basis: 36px;

            width: 36px;
            height: 36px;
        }

        .ph-summary-icon svg {
            width: 18px;
            height: 18px;
        }

        .ph-toolbar .si-search {
            flex-basis: 100%;
        }
    }

    @media (max-width: 640px) {
        .ph-page {
            gap: 10px;
        }

        .ph-summary {
            gap: 8px;
        }

        .ph-summary-card {
            flex-direction: column;

            gap: 8px;

            padding: 12px;
        }

        .ph-summary-copy>span {
            font-size: 10px;
        }

        .ph-summary-copy strong {
            font-size: 22px;
        }

        .ph-summary-copy small {
            display: none;
        }

        .ph-filters {
            display: grid;

            grid-template-columns: repeat(2, minmax(0, 1fr));

            width: 100%;
        }

        .ph-filter .st-trigger {
            min-height: 40px;
        }

        .ph-card {
            padding: 14px;
        }

        .ph-title {
            font-size: 15px;
        }

        .ph-description {
            font-size: 12px;
        }

        .ph-card-meta {
            gap: 7px;
        }

        .ph-card-header {
            gap: 8px;
        }

        .ph-detail-section p {
            font-size: 12px;
        }
    }
</style>

@endpush