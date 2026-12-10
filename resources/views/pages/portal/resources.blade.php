@extends('pages.layout.app')

@section('title', 'Data & Resources')

@section('content')

@php
$categories = [
'Publikasi' => [
'icon' => 'phenomenon',
'color' => 'blue',
],
'Dataset' => [
'icon' => 'table',
'color' => 'green',
],
'Metadata' => [
'icon' => 'phenomenon',
'color' => 'purple',
],
'Dokumen' => [
'icon' => 'folder',
'color' => 'amber',
],
];

$resources = [
[
'id' => 1,
'title' => 'Statistik Kesejahteraan Rakyat',
'category' => 'Publikasi',
'year' => 2026,
'description' => 'Ringkasan kondisi sosial dan kesejahteraan masyarakat Sulawesi Barat.',
'url' => 'https://example.com',
],
[
'id' => 2,
'title' => 'Keadaan Angkatan Kerja',
'category' => 'Publikasi',
'year' => 2026,
'description' => 'Informasi mengenai angkatan kerja, pengangguran, dan karakteristik penduduk bekerja.',
'url' => 'https://example.com',
],
[
'id' => 3,
'title' => 'Data Kemiskinan Kabupaten',
'category' => 'Dataset',
'year' => 2026,
'description' => 'Data persentase penduduk miskin menurut kabupaten di Sulawesi Barat.',
'url' => 'https://example.com',
],
[
'id' => 4,
'title' => 'Metadata Indikator Sosial',
'category' => 'Metadata',
'year' => 2026,
'description' => 'Informasi konsep, definisi, satuan, dan metode penghitungan indikator statistik sosial.',
'url' => 'https://example.com',
],
[
'id' => 5,
'title' => 'Dataset Indeks Pembangunan Manusia',
'category' => 'Dataset',
'year' => 2026,
'description' => 'Data Indeks Pembangunan Manusia menurut kabupaten di Sulawesi Barat.',
'url' => 'https://example.com',
],
[
'id' => 6,
'title' => 'Pedoman Analisis Statistik Sosial',
'category' => 'Dokumen',
'year' => 2026,
'description' => 'Panduan membaca, membandingkan, dan menginterpretasikan indikator statistik sosial.',
'url' => 'https://example.com',
],
[
'id' => 7,
'title' => 'Konsep dan Definisi Statistik Sosial',
'category' => 'Metadata',
'year' => 2026,
'description' => 'Kumpulan konsep, definisi, dan istilah yang digunakan dalam statistik sosial.',
'url' => 'https://example.com',
],
[
'id' => 8,
'title' => 'Profil Kesehatan Masyarakat',
'category' => 'Publikasi',
'year' => 2025,
'description' => 'Ringkasan kondisi kesehatan masyarakat dan akses pelayanan kesehatan.',
'url' => 'https://example.com',
],
];

$years = collect($resources)
->pluck('year')
->unique()
->sortDesc()
->values()
->all();

$sources = [
[
'name' => 'Badan Pusat Statistik',
'description' => 'Publikasi dan data statistik resmi',
'type' => 'API / Publikasi',
'icon' => 'phenomenon',
],
[
'name' => 'Google Sheets',
'description' => 'Sumber data dan tabel kerja',
'type' => 'Dataset',
'icon' => 'table',
],
[
'name' => 'Dokumen Statistik',
'description' => 'Pedoman, metadata, dan bahan rujukan',
'type' => 'Dokumen',
'icon' => 'folder',
],
];
@endphp

<section class="si-page rs-page" x-data="{
        items: [],
        years: [],

        query: '',
        category: '',
        year: '',

        opened: null,

        init() {
            const data = JSON.parse(this.$el.dataset.resources);

            this.items = data.items;
            this.years = data.years;
        },

        get yearOptions() {
            return [
                {
                    value: '',
                    label: 'Semua Tahun'
                },
                ...this.years.map(year => ({
                    value: String(year),
                    label: String(year)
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
                    item.category,
                    item.description,
                    item.year
                ].join(' ').toLocaleLowerCase('id-ID');

                return words.every(word => text.includes(word))
                    && (!this.category || item.category === this.category)
                    && (!this.year || String(item.year) === this.year);
            });
        },

        get visibleIds() {
            return this.filtered.map(item => item.id);
        },

        get count() {
            return this.filtered.length;
        },

        get hasFilters() {
            return Boolean(
                this.query.trim()
                || this.category
                || this.year
            );
        },

        setCategory(value) {
            this.category = value;
            this.opened = null;
        },

        setYear(value) {
            this.year = value;
            this.opened = null;
        },

        toggleDetail(id) {
            this.opened = this.opened === id ? null : id;
        },

        resetFilters() {
            this.query = '';
            this.category = '';
            this.year = '';
            this.opened = null;
        }
    }" data-resources="{{ json_encode([
        'items' => $resources,
        'years' => $years,
    ], JSON_THROW_ON_ERROR) }}">

    <header class="si-heading">

        <div class="si-heading-content">

            <p class="si-kicker">
                <span></span>
                Statistik sosial / Sulawesi Barat
            </p>

            <h1>Data &amp; Resources<span>.</span></h1>

            <p class="si-intro">
                Katalog sumber data, publikasi, metadata,
                dan bahan rujukan statistik sosial.
            </p>

        </div>

        <div class="si-heading-summary">

            <div class="si-summary-icon">
                <x-icon name="folder" />
            </div>

            <div class="si-summary-content">

                <strong x-text="String(count).padStart(2, '0')">
                    {{ str_pad(count($resources), 2, '0', STR_PAD_LEFT) }}
                </strong>

                <span>Resource ditampilkan</span>

            </div>

        </div>

    </header>

    <nav class="rs-tabs" aria-label="Kategori resource">

        <button type="button" class="rs-tab" x-bind:class="{ 'is-active': category === '' }"
            x-bind:aria-pressed="category === ''" x-on:click="setCategory('')">

            Semua Resources

        </button>

        @foreach ($categories as $name => $config)

        <button type="button" class="rs-tab" x-bind:class="{ 'is-active': category === @js($name) }"
            x-bind:aria-pressed="category === @js($name)" x-on:click="setCategory(@js($name))">

            {{ $name }}

        </button>

        @endforeach

    </nav>

    <section class="rs-panel">

        <div class="rs-panel-heading">

            <div>

                <h2>Katalog Sumber</h2>

                <p>
                    Daftar sumber data dan referensi statistik sosial.
                </p>

            </div>

            <x-icon name="folder" />

        </div>

        <div class="si-toolbar rs-toolbar">

            <label class="si-search">

                <x-icon name="search" />

                <input type="search" x-model="query" x-on:input="opened = null" placeholder="Cari resource..."
                    aria-label="Cari resource" autocomplete="off" maxlength="255">

            </label>

            <div class="rs-year-filter">

                <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Pilih tahun"
                    initial="Semua Tahun" :calendar="true" />

            </div>

        </div>

        <div class="rs-table-scroll">

            <table class="rs-table">

                <colgroup>
                    <col style="width: 52%">
                    <col style="width: 18%">
                    <col style="width: 14%">
                    <col style="width: 16%">
                </colgroup>

                <thead>

                    <tr>

                        <th scope="col">Nama Resource</th>

                        <th scope="col">Kategori</th>

                        <th scope="col">Periode</th>

                        <th scope="col" class="rs-center">Aksi</th>

                    </tr>

                </thead>

                <tbody x-cloak>

                    @foreach ($resources as $item)

                    @php
                    $config = $categories[$item['category']];
                    @endphp

                    <tr class="rs-data-row" data-color="{{ $config['color'] }}"
                        x-show="visibleIds.includes({{ $item['id'] }})" x-bind:class="{
                            'is-open': opened === {{ $item['id'] }}
                        }">

                        <td>

                            <button type="button" class="rs-resource" x-on:click="toggleDetail({{ $item['id'] }})"
                                x-bind:aria-expanded="opened === {{ $item['id'] }}"
                                aria-controls="resource-detail-{{ $item['id'] }}">

                                <span class="rs-file-icon">

                                    <x-icon :name="$config['icon']" />

                                </span>

                                <span class="rs-resource-copy">

                                    <strong>{{ $item['title'] }}</strong>

                                    <small>{{ $item['description'] }}</small>

                                </span>

                            </button>

                        </td>

                        <td>

                            <span class="rs-category">
                                {{ $item['category'] }}
                            </span>

                        </td>

                        <td class="rs-nowrap">

                            {{ $item['year'] }}

                        </td>

                        <td>

                            <div class="rs-actions">

                                <a class="rs-visit" href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer"
                                    aria-label="Kunjungi {{ $item['title'] }} (tab baru)">

                                    Kunjungi

                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                                        <path d="M7 17 17 7M7 7h10v10" />

                                    </svg>

                                </a>

                            </div>

                        </td>

                    </tr>

                    <tr class="rs-detail-row" id="resource-detail-{{ $item['id'] }}" x-show="
                            opened === {{ $item['id'] }}
                            && visibleIds.includes({{ $item['id'] }})
                        " x-cloak>

                        <td colspan="4">

                            <div class="rs-detail">

                                <div class="rs-detail-heading">

                                    <h3>Informasi Resource</h3>

                                    <button type="button" class="rs-detail-close" aria-label="Tutup detail"
                                        x-on:click="opened = null">

                                        <x-icon name="close" />

                                    </button>

                                </div>

                                <dl class="rs-detail-grid">

                                    <div class="rs-detail-span">

                                        <dt>Nama Resource</dt>

                                        <dd>{{ $item['title'] }}</dd>

                                    </div>

                                    <div>

                                        <dt>Kategori</dt>

                                        <dd>{{ $item['category'] }}</dd>

                                    </div>

                                    <div>

                                        <dt>Periode</dt>

                                        <dd>{{ $item['year'] }}</dd>

                                    </div>

                                    <div class="rs-detail-span">

                                        <dt>Deskripsi</dt>

                                        <dd>{{ $item['description'] }}</dd>

                                    </div>

                                    <div class="rs-detail-span">

                                        <dt>Sumber</dt>

                                        <dd>Data simulasi SINTESA</dd>

                                    </div>

                                </dl>

                            </div>

                        </td>

                    </tr>

                    @endforeach

                    <tr x-show="count === 0">

                        <td colspan="4">

                            <div class="rs-empty">

                                <x-icon name="folder" />

                                <strong>
                                    Resource tidak ditemukan
                                </strong>

                                <p>
                                    Coba gunakan kata kunci atau filter lainnya.
                                </p>

                                <button type="button" class="rs-reset" x-on:click="resetFilters()">

                                    Reset Filter

                                </button>

                            </div>

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

        <div class="rs-table-footer" x-cloak>

            <span role="status" aria-live="polite">

                Menampilkan

                <strong x-text="count"></strong>

                dari

                <strong x-text="items.length"></strong>

                resource

            </span>

            <button type="button" class="rs-reset" x-show="hasFilters" x-on:click="resetFilters()">

                <x-icon name="refresh" />

                Reset Filter

            </button>

        </div>

    </section>

    <div class="rs-support-grid">

        <section class="rs-panel">

            <div class="rs-panel-heading">

                <div>

                    <h2>Sumber Data</h2>

                    <p>
                        Sumber yang dapat diintegrasikan ke SINTESA.
                    </p>

                </div>

                <x-icon name="folder" />

            </div>

            <div class="rs-source-list">

                @foreach ($sources as $source)

                <div class="rs-source-item">

                    <span class="rs-source-icon">

                        <x-icon :name="$source['icon']" />

                    </span>

                    <div class="rs-source-copy">

                        <strong>{{ $source['name'] }}</strong>

                        <small>{{ $source['description'] }}</small>

                    </div>

                    <span class="rs-source-type">

                        {{ $source['type'] }}

                    </span>

                </div>

                @endforeach

            </div>

        </section>

        <section class="rs-panel">

            <div class="rs-panel-heading">

                <div>

                    <h2>Catatan Penggunaan</h2>

                    <p>
                        Informasi pendukung pemanfaatan data.
                    </p>

                </div>

                <x-icon name="phenomenon" />

            </div>

            <div class="rs-note">

                <p>
                    Perhatikan periode, cakupan wilayah,
                    sumber data, satuan, serta metodologi
                    sebelum menggunakan resource dalam
                    analisis statistik.
                </p>

                <div class="rs-note-divider"></div>

                <strong>Informasi Simulasi</strong>

                <p>
                    Seluruh resource pada halaman ini
                    merupakan data dummy untuk pengujian
                    SINTESA, bukan informasi resmi BPS.
                </p>

            </div>

        </section>

    </div>

    <noscript>

        <p>
            Aktifkan JavaScript untuk menggunakan
            pencarian dan filter resource.
        </p>

    </noscript>

</section>

@endsection

@push('styles')

<style>
    .rs-page {
        display: grid;
        gap: 14px;

        min-width: 0;
    }

    .rs-page .si-heading {
        margin-bottom: 0;
    }

    .rs-tabs {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        gap: 8px;

        min-width: 0;
    }

    .rs-tab {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        min-height: 35px;

        padding: 7px 16px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 20px;

        color: var(--si-muted);

        font-size: 12px;
        font-weight: 500;

        white-space: nowrap;

        cursor: pointer;

        transition:
            background 0.15s ease,
            border-color 0.15s ease,
            color 0.15s ease;
    }

    .rs-tab:hover {
        background: #edf4f4;

        border-color: var(--si-teal);

        color: var(--si-blue);
    }

    .rs-tab.is-active {
        background: var(--si-blue);

        border-color: var(--si-blue);

        color: #fff;
    }

    .rs-panel {
        min-width: 0;

        padding: 18px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 12px;
    }

    .rs-panel-heading {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;

        gap: 12px;

        margin-bottom: 16px;
    }

    .rs-panel-heading h2 {
        margin: 0;

        color: var(--si-navy);

        font-size: 16px;
        font-weight: 700;
    }

    .rs-panel-heading p {
        margin: 5px 0 0;

        color: var(--si-muted);

        font-size: 11px;

        line-height: 1.6;
    }

    .rs-panel-heading>svg {
        flex-shrink: 0;

        width: 20px;
        height: 20px;

        color: var(--si-teal);
    }

    .rs-toolbar {
        gap: 10px;

        padding: 0;
        margin-bottom: 16px;

        background: transparent;

        border: 0;
        border-radius: 0;
    }

    .rs-toolbar .si-search {
        flex: 1 1 auto;

        height: 40px;
    }

    .rs-year-filter {
        flex: 0 0 170px;

        min-width: 0;
    }

    .rs-year-filter .st-trigger {
        min-height: 40px;
    }

    .rs-table-scroll {
        min-width: 0;

        overflow-x: auto;

        scrollbar-width: thin;
        scrollbar-color: #cbd9de transparent;
    }

    .rs-table {
        width: 100%;
        min-width: 640px;

        border-collapse: collapse;

        table-layout: fixed;

        text-align: left;
    }

    .rs-table thead {
        background: #f5f8f8;
    }

    .rs-table th {
        padding: 11px 12px;

        border-bottom: 1px solid #dce5e7;

        color: var(--si-muted);

        font-size: 10px;
        font-weight: 700;

        letter-spacing: 0.3px;

        text-transform: uppercase;
        white-space: nowrap;
    }

    .rs-table th:first-child {
        border-top-left-radius: 6px;
    }

    .rs-table th:last-child {
        border-top-right-radius: 6px;
    }

    .rs-table td {
        padding: 12px;

        border-bottom: 1px solid #edf1f2;

        color: var(--si-muted);

        font-size: 12px;

        vertical-align: middle;
    }

    .rs-data-row {
        transition: background 0.15s ease;
    }

    .rs-data-row:hover {
        background: #f7fafa;
    }

    .rs-data-row.is-open {
        background: #edf4f4;
    }

    .rs-resource {
        display: flex;
        align-items: center;

        gap: 11px;

        width: 100%;
        min-width: 0;

        padding: 0;

        background: transparent;

        border: 0;

        color: var(--si-navy);

        text-align: left;

        cursor: pointer;
    }

    .rs-file-icon {
        display: grid;
        place-items: center;

        flex: 0 0 34px;

        width: 34px;
        height: 34px;

        background: var(--rs-soft, #edf4f4);

        border-radius: 7px;

        color: var(--rs-color, var(--si-blue));
    }

    .rs-file-icon svg {
        width: 19px;
        height: 19px;
    }

    .rs-resource-copy {
        display: grid;

        flex: 1;

        gap: 3px;

        min-width: 0;
    }

    .rs-resource-copy strong {
        color: var(--si-navy);

        font-size: 12px;
        font-weight: 650;

        line-height: 1.5;

        overflow-wrap: anywhere;
    }

    .rs-resource:hover strong {
        color: var(--si-blue);
    }

    .rs-resource-copy small {
        overflow: hidden;

        color: var(--si-muted);

        font-size: 10px;

        line-height: 1.5;

        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .rs-page [data-color="blue"] {
        --rs-color: #28568b;
        --rs-soft: #e4eef7;
    }

    .rs-page [data-color="green"] {
        --rs-color: #286044;
        --rs-soft: #e0efe6;
    }

    .rs-page [data-color="purple"] {
        --rs-color: #63428b;
        --rs-soft: #eae2f5;
    }

    .rs-page [data-color="amber"] {
        --rs-color: #80550b;
        --rs-soft: #f8eccd;
    }

    .rs-category {
        display: inline-flex;
        align-items: center;

        padding: 4px 9px;

        background: var(--rs-soft);

        border-radius: 5px;

        color: var(--rs-color);

        font-size: 10px;
        font-weight: 600;

        white-space: nowrap;
    }

    .rs-center {
        text-align: center;
    }

    .rs-nowrap {
        white-space: nowrap;
    }

    .rs-actions {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .rs-visit {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 6px;

        min-height: 32px;

        padding: 6px 11px;

        background: #fff;

        border: 1px solid #cbd9de;
        border-radius: 6px;

        color: var(--si-blue);

        font-size: 11px;
        font-weight: 600;

        text-decoration: none;
        white-space: nowrap;

        transition:
            background 0.15s ease,
            border-color 0.15s ease,
            color 0.15s ease;
    }

    .rs-visit svg {
        flex-shrink: 0;

        width: 13px;
        height: 13px;
    }

    .rs-visit:hover {
        background: var(--si-blue);

        border-color: var(--si-blue);

        color: #fff;
    }

    .rs-detail-row>td {
        padding: 0 12px 12px;

        background: #edf4f4;
    }

    .rs-detail {
        display: grid;

        gap: 14px;

        min-width: 0;

        padding: 16px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 8px;
    }

    .rs-detail-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;

        gap: 10px;
    }

    .rs-detail-heading h3 {
        margin: 0;

        color: var(--si-blue);

        font-size: 13px;
        font-weight: 700;
    }

    .rs-detail-close {
        display: grid;
        place-items: center;

        flex-shrink: 0;

        width: 28px;
        height: 28px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 6px;

        color: var(--si-blue);

        cursor: pointer;
    }

    .rs-detail-close:hover {
        background: #edf4f4;

        border-color: var(--si-teal);
    }

    .rs-detail-close svg {
        width: 14px;
        height: 14px;
    }

    .rs-detail-grid {
        display: grid;

        grid-template-columns: repeat(2, minmax(0, 1fr));

        gap: 14px;

        margin: 0;
    }

    .rs-detail-grid>div {
        min-width: 0;
    }

    .rs-detail-grid dt {
        color: var(--si-muted);

        font-size: 11px;
        font-weight: 500;
    }

    .rs-detail-grid dd {
        margin: 5px 0 0;

        color: var(--si-navy);

        font-size: 12px;
        font-weight: 500;

        line-height: 1.6;

        overflow-wrap: anywhere;
    }

    .rs-detail-span {
        grid-column: 1 / -1;
    }

    .rs-table-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 10px;

        padding-top: 14px;

        color: var(--si-muted);

        font-size: 11px;
    }

    .rs-table-footer strong {
        color: var(--si-blue);

        font-weight: 650;
    }

    .rs-reset {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        padding: 6px 10px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 6px;

        color: var(--si-blue);

        font-size: 11px;
        font-weight: 600;

        cursor: pointer;
    }

    .rs-reset:hover {
        background: #edf4f4;

        border-color: var(--si-teal);
    }

    .rs-reset svg {
        width: 13px;
        height: 13px;
    }

    .rs-empty {
        display: grid;
        justify-items: center;

        gap: 8px;

        padding: 35px 15px;

        text-align: center;
    }

    .rs-empty>svg {
        width: 32px;
        height: 32px;

        color: var(--si-teal);
    }

    .rs-empty strong {
        color: var(--si-navy);

        font-size: 13px;
        font-weight: 650;
    }

    .rs-empty p {
        margin: 0;

        color: var(--si-muted);

        font-size: 12px;
    }

    .rs-support-grid {
        display: grid;

        grid-template-columns:
            minmax(0, 1.5fr) minmax(0, 1fr);

        gap: 14px;
    }

    .rs-source-list {
        display: grid;
    }

    .rs-source-item {
        display: flex;
        align-items: center;

        gap: 10px;

        min-width: 0;

        padding: 10px 0;

        border-bottom: 1px solid #edf1f2;
    }

    .rs-source-item:first-child {
        padding-top: 0;
    }

    .rs-source-item:last-child {
        padding-bottom: 0;

        border-bottom: 0;
    }

    .rs-source-icon {
        display: grid;
        place-items: center;

        flex: 0 0 32px;

        width: 32px;
        height: 32px;

        background: #edf4f4;

        border-radius: 7px;

        color: var(--si-blue);
    }

    .rs-source-icon svg {
        width: 17px;
        height: 17px;
    }

    .rs-source-copy {
        display: grid;

        flex: 1;

        gap: 3px;

        min-width: 0;
    }

    .rs-source-copy strong {
        color: var(--si-navy);

        font-size: 12px;
        font-weight: 650;
    }

    .rs-source-copy small {
        color: var(--si-muted);

        font-size: 10px;

        line-height: 1.5;
    }

    .rs-source-type {
        color: var(--si-muted);

        font-size: 10px;

        white-space: nowrap;
    }

    .rs-note {
        display: grid;

        gap: 8px;
    }

    .rs-note p {
        margin: 0;

        color: var(--si-muted);

        font-size: 12px;

        line-height: 1.8;
    }

    .rs-note strong {
        color: var(--si-blue);

        font-size: 12px;
        font-weight: 650;
    }

    .rs-note-divider {
        height: 1px;

        margin: 5px 0;

        background: var(--si-line);
    }

    .rs-page button:focus-visible,
    .rs-page a:focus-visible {
        outline: 2px solid var(--si-teal);
        outline-offset: 2px;
    }

    @media (max-width: 900px) {
        .rs-support-grid {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 640px) {
        .rs-page {
            gap: 10px;
        }

        .rs-panel {
            padding: 12px;
        }

        .rs-tabs {
            flex-wrap: nowrap;

            gap: 6px;

            padding-bottom: 3px;

            overflow-x: auto;

            scrollbar-width: thin;
        }

        .rs-tab {
            flex-shrink: 0;

            min-height: 32px;

            padding: 6px 12px;

            font-size: 11px;
        }

        .rs-panel-heading {
            margin-bottom: 12px;
        }

        .rs-panel-heading h2 {
            font-size: 14px;
        }

        .rs-toolbar {
            flex-wrap: wrap;
        }

        .rs-toolbar .si-search {
            flex: 1 1 100%;
        }

        .rs-year-filter {
            flex: 1 1 100%;
        }

        .rs-table th,
        .rs-table td {
            padding: 9px;
        }

        .rs-support-grid {
            gap: 10px;
        }

        .rs-source-type {
            font-size: 9px;
        }
    }
</style>

@endpush