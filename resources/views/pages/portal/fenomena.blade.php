@extends('pages.layout.app')

@section('title', 'Fenomena')

@section('content')

<section class="si-page ph-page" x-data="{
    items: [],
    regions: [],
    categories: [],
    years: [],
    months: {},

    query: '',
    region: '',
    category: '',
    year: '',
    selectedMonths: [],

    opened: null,

    init() {
        const data = JSON.parse(
            this.$el.dataset.phenomena
        );

        this.items = data.items;
        this.regions = data.regions;
        this.categories = data.categories;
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

    get categoryOptions() {
        return this.options(
            this.categories,
            'Semua Kategori'
        );
    },

    get yearOptions() {
        return this.options(
            this.years,
            'Semua Tahun'
        );
    },

    get monthOptions() {
        return Object.entries(this.months).map(
            ([value, label]) => ({
                value: Number(value),
                label
            })
        );
    },

    get monthLabel() {
        const count = this.selectedMonths.length;

        if (count === 0 || count === this.monthOptions.length) {
            return 'Semua Bulan';
        }

        if (count === 1) {
            return this.months[this.selectedMonths[0]];
        }

        return `${count} Bulan Dipilih`;
    },

    get filtered() {
        const words = this.query
            .toLocaleLowerCase('id-ID')
            .trim()
            .split(/\s+/)
            .filter(Boolean);

        return this.items.filter(item => {
            const text = [
                item.title,
                item.description,
                item.period,

                ...item.regions,
                ...item.categories,

                ...item.relevances.map(
                    relevance =>
                        `${relevance.indicator_name} ${relevance.direction}`
                ),

                ...item.sources.map(
                    source => source.name
                )
            ].join(' ').toLocaleLowerCase('id-ID');

            return words.every(word => text.includes(word))

                && (
                    !this.region ||
                    item.regions.includes(this.region)
                )

                && (
                    !this.category ||
                    item.categories.includes(this.category)
                )

                && (
                    !this.year ||
                    String(item.year) === this.year
                )

                && (
                    this.selectedMonths.length === 0 ||
                    item.months.some(month =>
                        this.selectedMonths.includes(Number(month))
                    )
                );
        });
    },

    get count() {
        return this.filtered.length;
    },

    directionLabel(direction) {
        return {
            naik: 'Naik',
            turun: 'Turun',
            tetap: 'Tetap'
        }[direction] ?? direction;
    },

    directionArrow(direction) {
        return {
            naik: '↑',
            turun: '↓',
            tetap: '→'
        }[direction] ?? '';
    },

    setRegion(value) {
        this.region = value;
        this.opened = null;
    },

    setCategory(value) {
        this.category = value;
        this.opened = null;
    },

    setYear(value) {
        this.year = value;
        this.opened = null;
    },

    toggleMonth(value) {
        const month = Number(value);

        if (this.selectedMonths.includes(month)) {
            this.selectedMonths = this.selectedMonths.filter(
                item => item !== month
            );
        } else {
            this.selectedMonths = [
                ...this.selectedMonths,
                month
            ].sort((a, b) => a - b);
        }

        this.opened = null;
    },

    selectAllMonths() {
        this.selectedMonths = this.monthOptions.map(
            option => option.value
        );

        this.opened = null;
    },

    clearMonths() {
        this.selectedMonths = [];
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
        this.category = '';
        this.year = '';
        this.selectedMonths = [];
        this.opened = null;
    }

}" data-phenomena="{{ json_encode([
    'items' => $phenomena,
    'regions' => $regions,
    'categories' => $categories,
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

                <x-stat-dropdown options="categoryOptions" value="category" select="setCategory" label="Pilih kategori"
                    initial="Semua Kategori" />

            </div>

            <div class="ph-filter ph-filter-year">

                <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Pilih tahun"
                    :initial="$defaultYear" :calendar="true" />

            </div>

            <div class="ph-filter ph-filter-month">

                <div class="st-dropdown ph-month-dropdown" x-data="dropdown" x-id="['ph-month-menu']"
                    x-bind:data-open="open ? 'true' : 'false'" x-on:click.outside="closeOptions()"
                    x-on:focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) closeOptions()"
                    x-on:keydown.escape.stop="if (open) closeOptions(true)">

                    <button type="button" class="st-trigger" x-ref="trigger" aria-label="Pilih bulan"
                        x-bind:aria-expanded="open.toString()" x-bind:aria-controls="$id('ph-month-menu')"
                        x-on:click="toggleOptions()" x-on:keydown.arrow-down.prevent="showOptions()">

                        <x-icon name="calendar" />

                        <span class="st-value" x-text="monthLabel" x-bind:title="monthLabel">

                            Semua Bulan

                        </span>

                        <x-icon name="chevron-down" class="st-chevron" />

                    </button>

                    <div class="st-menu ph-month-menu" x-ref="options" x-bind:id="$id('ph-month-menu')" x-show="open"
                        x-cloak role="group" aria-label="Pilihan bulan">

                        <div class="ph-month-heading">

                            <strong>Pilih Bulan</strong>

                            <button type="button" class="ph-month-reset" x-on:click="clearMonths()">

                                Reset

                            </button>

                        </div>

                        <div class="ph-month-actions">

                            <button type="button" class="ph-month-all" x-on:click="selectAllMonths()">

                                Pilih Semua

                            </button>

                        </div>

                        <div class="ph-month-options">

                            <template x-for="option in monthOptions" x-bind:key="option.value">

                                <button type="button" class="ph-month-option"
                                    x-bind:aria-pressed="selectedMonths.includes(option.value).toString()" x-bind:class="{
                                        'is-selected': selectedMonths.includes(option.value)
                                    }" x-on:click="toggleMonth(option.value)">

                                    <span class="ph-month-check">

                                        <x-icon name="check" />

                                    </span>

                                    <span x-text="option.label"></span>

                                </button>

                            </template>

                        </div>

                        <div class="ph-month-footer">

                            <span x-text="selectedMonths.length
                                ? `${selectedMonths.length} bulan dipilih`
                                : 'Semua bulan ditampilkan'">
                            </span>

                            <button type="button" class="ph-month-done" x-on:click="closeOptions(true)">

                                Selesai

                            </button>

                        </div>

                    </div>

                </div>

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

        <button type="button" class="ph-reset" x-show="query || region || category || year || selectedMonths.length"
            x-on:click="resetFilters()" x-cloak>

            <x-icon name="refresh" />

            Reset Filter

        </button>

    </div>

    <div class="ph-list" x-cloak>

        <template x-for="item in filtered" x-bind:key="item.id">

            <article class="ph-card" x-bind:class="{
                    'is-open': opened === item.id
                }">

                <div class="ph-card-header">

                    <div class="ph-card-meta">

                        <template x-for="categoryName in item.categories" x-bind:key="categoryName">

                            <span class="ph-topic" x-text="categoryName">
                            </span>

                        </template>

                        <span class="ph-meta-divider"></span>

                        <span class="ph-period">

                            <x-icon name="calendar" />

                            <span x-text="item.period"></span>

                        </span>

                    </div>

                    <span class="ph-region">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                            aria-hidden="true">

                            <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" />

                            <circle cx="12" cy="10" r="2.5" />

                        </svg>

                        <span x-text="item.regions.join(', ')">
                        </span>

                    </span>

                </div>

                <h3 class="ph-title" x-text="item.title">
                </h3>

                <p class="ph-description" x-bind:class="{
                        'is-expanded': opened === item.id
                    }" x-text="item.description">
                </p>

                <div class="ph-detail" x-bind:id="'phenomenon-detail-' + item.id" x-show="opened === item.id" x-cloak>

                    <div class="ph-related" x-show="item.relevances.length > 0">

                        <h4>
                            Relevansi terhadap Statistik
                        </h4>

                        <ul class="ph-related-list">

                            <template x-for="(relevance, index) in item.relevances" x-bind:key="index">

                                <li class="ph-related-item">

                                    <span class="ph-indicator-name" x-text="relevance.indicator_name">
                                    </span>

                                    <span class="ph-direction" x-bind:data-direction="relevance.direction">

                                        <span class="ph-direction-arrow" aria-hidden="true"
                                            x-text="directionArrow(relevance.direction)">
                                        </span>

                                        <span class="ph-direction-label" x-text="directionLabel(relevance.direction)">
                                        </span>

                                    </span>

                                </li>

                            </template>

                        </ul>

                    </div>

                    <div class="ph-detail-section">

                        <h4>Sumber Informasi</h4>

                        <ul class="ph-source-list">

                            <template x-for="(source, index) in item.sources" x-bind:key="index">

                                <li>

                                    <a class="ph-link" x-bind:href="source.url" target="_blank"
                                        rel="noopener noreferrer">

                                        <span x-text="source.name">
                                        </span>

                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                                            <path d="M14 4h6v6M20 4l-9 9" />

                                            <path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5" />

                                        </svg>

                                    </a>

                                </li>

                            </template>

                        </ul>

                    </div>

                </div>

                <footer class="ph-card-footer">

                    <span class="ph-source">

                        <span x-text="item.sources.length">
                        </span>

                        sumber informasi

                    </span>

                    <button type="button" class="ph-detail-btn" x-on:click="toggleDetail(item.id)"
                        x-bind:aria-expanded="opened === item.id" x-bind:aria-controls="'phenomenon-detail-' + item.id">

                        <span x-text="
                            opened === item.id
                                ? 'Tutup Detail'
                                : 'Lihat Detail'
                        ">
                        </span>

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

        <p>
            Coba gunakan kata kunci atau filter lainnya.
        </p>

        <button type="button" x-on:click="resetFilters()">

            Hapus Filter

        </button>

    </div>

    <noscript>

        <p>
            Aktifkan JavaScript untuk menggunakan fitur Fenomena.
        </p>

    </noscript>

</section>

@endsection