@extends('pages.layout.app')

@section('title', 'Data & Resources')

@section('content')

@php
$types = [
'Publikasi' => [
'icon' => 'phenomenon',
'color' => 'blue',
],
'Dataset' => [
'icon' => 'table',
'color' => 'green',
],
'Pedoman' => [
'icon' => 'phenomenon',
'color' => 'amber',
],
'Referensi' => [
'icon' => 'folder',
'color' => 'purple',
],
];

$resources = [
[
'id' => 1,
'title' => 'Statistik Kesejahteraan Rakyat Sulawesi Barat',
'type' => 'Publikasi',
'topic' => 'Kesejahteraan',
'year' => 2026,
'format' => 'TXT',
'description' => 'Ringkasan kondisi sosial dan kesejahteraan masyarakat Sulawesi Barat, mencakup pendidikan, kesehatan,
perumahan, dan konsumsi rumah tangga.',
],
[
'id' => 2,
'title' => 'Dataset Kemiskinan Kabupaten',
'type' => 'Dataset',
'topic' => 'Kemiskinan',
'year' => 2026,
'format' => 'CSV',
'description' => 'Contoh dataset persentase penduduk miskin menurut kabupaten di Provinsi Sulawesi Barat.',
'content' => implode("\n", [
'Wilayah,Tahun,Persentase Penduduk Miskin',
'Majene,2026,12.50',
'Polewali Mandar,2026,14.20',
'Mamasa,2026,13.40',
'Mamuju,2026,6.80',
'Pasangkayu,2026,5.90',
'Mamuju Tengah,2026,7.30',
]),
],
[
'id' => 3,
'title' => 'Statistik Ketenagakerjaan Sulawesi Barat',
'type' => 'Publikasi',
'topic' => 'Ketenagakerjaan',
'year' => 2026,
'format' => 'TXT',
'description' => 'Gambaran kondisi angkatan kerja, pengangguran, dan karakteristik penduduk bekerja di Sulawesi Barat.',
],
[
'id' => 4,
'title' => 'Pedoman Analisis Indikator Sosial',
'type' => 'Pedoman',
'topic' => 'Umum',
'year' => 2026,
'format' => 'TXT',
'description' => 'Panduan membaca, membandingkan, dan menginterpretasikan indikator statistik sosial dalam kegiatan
analisis.',
],
[
'id' => 5,
'title' => 'Dataset Indeks Pembangunan Manusia',
'type' => 'Dataset',
'topic' => 'Pembangunan Manusia',
'year' => 2026,
'format' => 'CSV',
'description' => 'Contoh data perkembangan Indeks Pembangunan Manusia menurut kabupaten di Sulawesi Barat.',
'content' => implode("\n", [
'Wilayah,Tahun,IPM',
'Majene,2026,72.10',
'Polewali Mandar,2026,70.20',
'Mamasa,2026,68.50',
'Mamuju,2026,74.80',
'Pasangkayu,2026,72.40',
'Mamuju Tengah,2026,69.70',
]),
],
[
'id' => 6,
'title' => 'Konsep dan Definisi Statistik Sosial',
'type' => 'Referensi',
'topic' => 'Umum',
'year' => 2026,
'format' => 'TXT',
'description' => 'Kumpulan konsep, definisi, satuan, dan istilah yang digunakan dalam statistik sosial.',
],
[
'id' => 7,
'title' => 'Indikator Pendidikan Sulawesi Barat',
'type' => 'Dataset',
'topic' => 'Pendidikan',
'year' => 2026,
'format' => 'CSV',
'description' => 'Contoh data rata-rata lama sekolah dan harapan lama sekolah menurut kabupaten.',
'content' => implode("\n", [
'Wilayah,Tahun,RLS,HLS',
'Majene,2026,8.50,13.20',
'Polewali Mandar,2026,8.10,12.90',
'Mamasa,2026,7.80,12.60',
'Mamuju,2026,9.20,13.80',
'Pasangkayu,2026,8.90,13.10',
'Mamuju Tengah,2026,8.30,12.70',
]),
],
[
'id' => 8,
'title' => 'Profil Kesehatan Masyarakat',
'type' => 'Publikasi',
'topic' => 'Kesehatan',
'year' => 2025,
'format' => 'TXT',
'description' => 'Ringkasan informasi kondisi kesehatan masyarakat dan akses terhadap fasilitas pelayanan kesehatan.',
],
];

$topics = collect($resources)
->pluck('topic')
->unique()
->sort()
->values()
->all();

$years = collect($resources)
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

<section class="si-page rs-page" x-data="{
        items: [],
        types: [],
        topics: [],
        years: [],

        query: '',
        type: '',
        topic: '',
        year: '',

        opened: null,

        init() {
            const data = JSON.parse(
                this.$el.dataset.resources
            );

            this.items = data.items;
            this.types = data.types;
            this.topics = data.topics;
            this.years = data.years;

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

        get typeOptions() {
            return this.options(
                this.types,
                'Semua Jenis'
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

        matches(item) {
            const words = this.query
                .toLocaleLowerCase('id-ID')
                .trim()
                .split(/\s+/);

            const text = [
                item.title,
                item.description,
                item.type,
                item.topic,
                item.year,
                item.format
            ].join(' ').toLocaleLowerCase('id-ID');

            return words.every(word => text.includes(word))
                && (!this.type || item.type === this.type)
                && (!this.topic || item.topic === this.topic)
                && (!this.year || String(item.year) === this.year);
        },

        get filtered() {
            return this.items.filter(
                item => this.matches(item)
            );
        },

        get visibleIds() {
            return this.filtered.map(
                item => item.id
            );
        },

        get count() {
            return this.filtered.length;
        },

        countType(type) {
            return this.items.filter(item =>
                item.type === type
                && (!this.year || String(item.year) === this.year)
            ).length;
        },

        setType(value) {
            this.type = value;
            this.opened = null;
        },

        toggleType(value) {
            this.setType(
                this.type === value ? '' : value
            );
        },

        setTopic(value) {
            this.topic = value;
            this.opened = null;
        },

        setYear(value) {
            this.year = value;
            this.opened = null;
        },

        toggleDetail(id) {
            this.opened = this.opened === id
                ? null
                : id;
        },

        resetFilters() {
            this.query = '';
            this.type = '';
            this.topic = '';
            this.year = '';
            this.opened = null;
        }
    }" data-resources="{{ json_encode([
        'items' => collect($resources)->map(
            fn ($item) => collect($item)->except('content')->all()
        )->values()->all(),
        'types' => array_keys($types),
        'topics' => $topics,
        'years' => $years,
        'defaultYear' => $defaultYear,
    ], JSON_THROW_ON_ERROR) }}">

    <header class="si-heading">

        <div class="si-heading-content">

            <p class="si-kicker">
                <span></span>
                Statistik sosial / Sulawesi Barat
            </p>

            <h1>Data & Resources<span>.</span></h1>

            <p class="si-intro">
                Akses publikasi, dataset, dan referensi
                pendukung statistik sosial dalam satu tempat.
            </p>

        </div>

        <div class="si-heading-summary">

            <div class="si-summary-icon">
                <x-icon name="folder" />
            </div>

            <div class="si-summary-content">

                <strong x-text="String(count).padStart(2, '0')">

                    {{ str_pad(
                    count(array_filter(
                    $resources,
                    fn ($item) => $item['year'] === $defaultYear
                    )),
                    2,
                    '0',
                    STR_PAD_LEFT
                    ) }}

                </strong>

                <span>Resource ditampilkan</span>

            </div>

        </div>

    </header>

    <div class="rs-categories">

        @foreach ($types as $name => $config)

        <button type="button" class="rs-category" data-color="{{ $config['color'] }}"
            x-bind:class="{ 'is-active': type === @js($name) }" x-bind:aria-pressed="type === @js($name)"
            x-on:click="toggleType(@js($name))">

            <span class="rs-category-icon">

                <x-icon :name="$config['icon']" />

            </span>

            <span class="rs-category-copy">

                <span>{{ $name }}</span>

                <strong x-text="
                    String(countType(@js($name))).padStart(2, '0')
                ">
                    00
                </strong>

            </span>

            <x-icon name="chevron-right" class="rs-category-arrow" />

        </button>

        @endforeach

    </div>

    <div class="si-toolbar rs-toolbar">

        <label class="si-search">

            <x-icon name="search" />

            <input type="search" x-model="query" x-on:input="opened = null"
                placeholder="Cari publikasi, dataset, atau referensi..." aria-label="Cari resource" autocomplete="off"
                maxlength="255">

        </label>

        <div class="rs-filters">

            <div class="rs-filter">

                <x-stat-dropdown options="typeOptions" value="type" select="setType" label="Jenis resource"
                    initial="Semua Jenis" />

            </div>

            <div class="rs-filter">

                <x-stat-dropdown options="topicOptions" value="topic" select="setTopic" label="Topik statistik"
                    initial="Semua Topik" />

            </div>

            <div class="rs-filter rs-filter-year">

                <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Tahun resource"
                    :initial="$defaultYear" :calendar="true" />

            </div>

        </div>

    </div>

    <div class="rs-list-heading">

        <div>

            <h2>Daftar Resource</h2>

            <p role="status" aria-live="polite">

                <span x-text="count">0</span>
                resource ditemukan

            </p>

        </div>

        <button type="button" class="rs-reset" x-show="query || type || topic || year" x-on:click="resetFilters()"
            x-cloak>

            <x-icon name="refresh" />

            Reset Filter

        </button>

    </div>

    <div class="rs-grid" x-cloak>

        @foreach ($resources as $item)

        @php
        $config = $types[$item['type']];

        $filename = 'dummy-' .
        \Illuminate\Support\Str::slug($item['title']) .
        '-' . $item['year'] .
        '.' . strtolower($item['format']);

        $content = $item['content'] ?? implode("\n\n", [
        'DOKUMEN SIMULASI SINTESA',
        $item['title'],
        'Jenis: ' . $item['type'],
        'Topik: ' . $item['topic'],
        'Tahun: ' . $item['year'],
        $item['description'],
        'Dokumen ini hanya untuk pengujian aplikasi dan bukan publikasi resmi BPS.',
        ]);

        if ($item['format'] === 'CSV') {
        $mime = 'text/csv';

        $downloadContent =
        "DATA DUMMY - BUKAN DATA RESMI BPS\n"
        . $content;
        } else {
        $mime = 'text/plain';

        $downloadContent = $content;
        }

        $downloadUrl = 'data:' . $mime
        . ';charset=utf-8;base64,'
        . base64_encode($downloadContent);
        @endphp

        <article class="rs-card" data-color="{{ $config['color'] }}" x-show="visibleIds.includes({{ $item['id'] }})"
            x-bind:class="{ 'is-open': opened === {{ $item['id'] }} }">

            <div class="rs-card-header">

                <div class="rs-file-icon">

                    <x-icon :name="$config['icon']" />

                    <small>{{ $item['format'] }}</small>

                </div>

                <span class="rs-file-meta">

                    {{ $item['format'] }}

                    <i></i>

                    {{ $item['year'] }}

                </span>

            </div>

            <div class="rs-card-content">

                <div class="rs-card-meta">

                    <span class="rs-type">

                        {{ $item['type'] }}

                    </span>

                    <span class="rs-meta-dot"></span>

                    <span class="rs-topic">

                        {{ $item['topic'] }}

                    </span>

                </div>

                <h3>{{ $item['title'] }}</h3>

                <p class="rs-description">

                    {{ $item['description'] }}

                </p>

            </div>

            <div class="rs-detail" id="resource-detail-{{ $item['id'] }}" x-show="opened === {{ $item['id'] }}" x-cloak>

                <h4>Informasi Resource</h4>

                <dl class="rs-detail-grid">

                    <div>

                        <dt>Jenis</dt>

                        <dd>{{ $item['type'] }}</dd>

                    </div>

                    <div>

                        <dt>Topik</dt>

                        <dd>{{ $item['topic'] }}</dd>

                    </div>

                    <div>

                        <dt>Tahun</dt>

                        <dd>{{ $item['year'] }}</dd>

                    </div>

                    <div>

                        <dt>Format Contoh</dt>

                        <dd>{{ $item['format'] }}</dd>

                    </div>

                    <div class="rs-detail-span">

                        <dt>Sumber</dt>

                        <dd>Data simulasi SINTESA</dd>

                    </div>

                </dl>

                @if ($item['format'] === 'CSV')

                <div class="rs-preview">

                    <h4>Preview Data Dummy</h4>

                    <pre>{{ $content }}</pre>

                </div>

                @endif

            </div>

            <footer class="rs-card-footer">

                <button type="button" class="rs-detail-btn" x-on:click="toggleDetail({{ $item['id'] }})"
                    x-bind:aria-expanded="opened === {{ $item['id'] }}"
                    aria-controls="resource-detail-{{ $item['id'] }}">

                    <span x-text="
                        opened === {{ $item['id'] }}
                            ? 'Tutup Detail'
                            : 'Lihat Detail'
                    "></span>

                    <span class="rs-detail-arrow" x-bind:class="{
                            'is-open': opened === {{ $item['id'] }}
                        }">

                        <x-icon name="chevron-down" />

                    </span>

                </button>

                <a class="rs-download" href="{{ $downloadUrl }}" download="{{ $filename }}"
                    aria-label="Unduh contoh {{ $item['title'] }}">

                    <x-icon name="download" />

                    Unduh Contoh

                </a>

            </footer>

        </article>

        @endforeach

    </div>

    <div class="si-empty" x-show="count === 0" x-cloak>

        <div class="si-empty-icon">

            <x-icon name="folder" />

        </div>

        <strong>Resource tidak ditemukan</strong>

        <p>
            Coba gunakan kata kunci atau filter lainnya.
        </p>

        <button type="button" x-on:click="resetFilters()">

            Hapus Filter

        </button>

    </div>

    <div class="rs-notice">

        <x-icon name="phenomenon" />

        <div>

            <strong>Informasi simulasi</strong>

            <p>
                Seluruh publikasi, dataset, dan referensi pada halaman
                ini merupakan data dummy untuk pengujian aplikasi,
                bukan informasi resmi BPS.
            </p>

        </div>

    </div>

    <noscript>

        <p>
            Aktifkan JavaScript untuk menggunakan
            pencarian dan filter Data & Resources.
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

    .rs-page [data-color="blue"] {
        --rs-color: #28568b;
        --rs-soft: #e1ebf5;
        --rs-accent: #568ac4;
    }

    .rs-page [data-color="green"] {
        --rs-color: #286044;
        --rs-soft: #e0efe6;
        --rs-accent: #5d9c78;
    }

    .rs-page [data-color="amber"] {
        --rs-color: #80550b;
        --rs-soft: #f8eccd;
        --rs-accent: #c99736;
    }

    .rs-page [data-color="purple"] {
        --rs-color: #63428b;
        --rs-soft: #eae2f5;
        --rs-accent: #9473bf;
    }

    .rs-categories {
        display: grid;

        grid-template-columns: repeat(4, minmax(0, 1fr));

        gap: 12px;
    }

    .rs-category {
        display: flex;
        align-items: center;

        gap: 12px;

        min-width: 0;

        padding: 16px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 12px;

        text-align: left;

        cursor: pointer;

        transition:
            background 0.15s ease,
            border-color 0.15s ease,
            box-shadow 0.15s ease;
    }

    .rs-category:hover {
        border-color: var(--rs-accent);
    }

    .rs-category.is-active {
        background: var(--rs-soft);

        border-color: var(--rs-accent);

        box-shadow: inset 0 0 0 1px var(--rs-accent);
    }

    .rs-category-icon {
        display: grid;
        place-items: center;

        flex: 0 0 42px;

        width: 42px;
        height: 42px;

        background: var(--rs-soft);

        border-radius: 10px;

        color: var(--rs-color);
    }

    .rs-category-icon svg {
        width: 21px;
        height: 21px;
    }

    .rs-category-copy {
        display: grid;

        flex: 1;

        gap: 3px;

        min-width: 0;
    }

    .rs-category-copy>span {
        color: var(--si-muted);

        font-size: 12px;
        font-weight: 550;
    }

    .rs-category-copy strong {
        color: var(--si-navy);

        font-size: 25px;
        font-weight: 700;

        line-height: 1.2;
    }

    .rs-category-arrow {
        flex-shrink: 0;

        width: 14px;
        height: 14px;

        color: #8ca5ad;
    }

    .rs-toolbar {
        flex-wrap: wrap;

        gap: 10px;
    }

    .rs-toolbar .si-search {
        flex: 1 1 240px;
    }

    .rs-filters {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        flex: 1 1 auto;

        gap: 8px;

        min-width: 0;
    }

    .rs-filter {
        flex: 1 1 150px;

        min-width: 0;
    }

    .rs-filter-year {
        flex: 0 1 125px;
    }

    .rs-filter .st-trigger {
        min-height: 46px;

        padding: 8px 12px;
    }

    .rs-filter .st-value {
        font-size: 12px;
    }

    .rs-list-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 10px;

        padding: 3px 0;
    }

    .rs-list-heading h2 {
        margin: 0;

        color: var(--si-navy);

        font-size: 16px;
        font-weight: 700;
    }

    .rs-list-heading p {
        margin: 4px 0 0;

        color: var(--si-muted);

        font-size: 12px;
    }

    .rs-reset {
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

    .rs-reset:hover {
        background: #edf4f4;

        border-color: var(--si-teal);
    }

    .rs-reset svg {
        width: 14px;
        height: 14px;
    }

    .rs-grid {
        display: grid;

        grid-template-columns: repeat(2, minmax(0, 1fr));

        align-items: start;

        gap: 12px;

        min-width: 0;
    }

    .rs-card {
        display: flex;
        flex-direction: column;

        gap: 14px;

        min-width: 0;

        min-height: 240px;

        padding: 18px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 12px;

        transition:
            border-color 0.15s ease,
            box-shadow 0.15s ease;
    }

    .rs-card:hover {
        border-color: #b7ced1;

        box-shadow: 0 3px 12px #061e2908;
    }

    .rs-card.is-open {
        border-color: var(--si-teal);
    }

    .rs-card-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;

        gap: 10px;
    }

    .rs-file-icon {
        position: relative;

        display: grid;
        justify-items: center;

        gap: 4px;

        width: 54px;

        padding: 9px 6px;

        background: var(--rs-soft);

        border-radius: 9px;

        color: var(--rs-color);
    }

    .rs-file-icon svg {
        width: 25px;
        height: 25px;
    }

    .rs-file-icon small {
        font-size: 9px;
        font-weight: 700;

        letter-spacing: 0.5px;
    }

    .rs-file-meta {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        padding: 5px 7px;

        background: #f7f9f9;

        border: 1px solid var(--si-line);
        border-radius: 5px;

        color: var(--si-muted);

        font-size: 10px;
        font-weight: 500;
    }

    .rs-file-meta i,
    .rs-meta-dot {
        display: inline-block;

        flex: 0 0 3px;

        width: 3px;
        height: 3px;

        background: #a3b6bc;

        border-radius: 50%;
    }

    .rs-card-content {
        display: grid;

        flex: 1;

        align-content: start;

        gap: 9px;

        min-width: 0;
    }

    .rs-card-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;

        gap: 7px;
    }

    .rs-type {
        display: inline-flex;
        align-items: center;

        padding: 4px 8px;

        background: var(--rs-soft);

        border-radius: 4px;

        color: var(--rs-color);

        font-size: 10px;
        font-weight: 650;
    }

    .rs-topic {
        color: var(--si-muted);

        font-size: 11px;
    }

    .rs-card h3 {
        margin: 0;

        color: var(--si-navy);

        font-size: 16px;
        font-weight: 700;

        line-height: 1.5;

        overflow-wrap: anywhere;
    }

    .rs-description {
        margin: 0;

        color: var(--si-muted);

        font-size: 12px;

        line-height: 1.8;

        overflow-wrap: anywhere;
    }

    .rs-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;

        gap: 10px;

        margin-top: auto;
        padding-top: 12px;

        border-top: 1px solid #edf1f2;
    }

    .rs-detail-btn {
        display: inline-flex;
        align-items: center;

        gap: 6px;

        color: var(--si-blue);

        font-size: 12px;
        font-weight: 650;

        cursor: pointer;
    }

    .rs-detail-btn:hover {
        color: var(--si-navy);
    }

    .rs-detail-btn svg {
        width: 14px;
        height: 14px;
    }

    .rs-detail-arrow {
        display: inline-flex;

        transition: transform 0.15s ease;
    }

    .rs-detail-arrow.is-open {
        transform: rotate(180deg);
    }

    .rs-download {
        display: inline-flex;
        align-items: center;
        justify-content: center;

        gap: 7px;

        min-height: 33px;

        padding: 7px 11px;

        background: var(--si-blue);

        border: 1px solid var(--si-blue);
        border-radius: 6px;

        color: #fff;

        font-size: 11px;
        font-weight: 600;

        text-decoration: none;
        white-space: nowrap;

        transition:
            background 0.15s ease,
            border-color 0.15s ease;
    }

    .rs-download:hover {
        background: var(--si-navy);

        border-color: var(--si-navy);

        color: #fff;
    }

    .rs-download svg {
        width: 14px;
        height: 14px;
    }

    .rs-detail {
        display: grid;

        gap: 12px;

        min-width: 0;

        padding: 14px;

        background: #f7f9f9;

        border: 1px solid var(--si-line);
        border-radius: 8px;
    }

    .rs-detail h4 {
        margin: 0;

        color: var(--si-blue);

        font-size: 12px;
        font-weight: 700;
    }

    .rs-detail-grid {
        display: grid;

        grid-template-columns: repeat(2, minmax(0, 1fr));

        gap: 12px;

        margin: 0;
    }

    .rs-detail-grid dt {
        color: var(--si-muted);

        font-size: 10px;
        font-weight: 500;
    }

    .rs-detail-grid dd {
        margin: 4px 0 0;

        color: var(--si-navy);

        font-size: 12px;
        font-weight: 550;

        overflow-wrap: anywhere;
    }

    .rs-detail-span {
        grid-column: 1 / -1;
    }

    .rs-preview {
        display: grid;

        gap: 8px;

        min-width: 0;
    }

    .rs-preview pre {
        margin: 0;

        padding: 10px;

        background: #fff;

        border: 1px solid var(--si-line);
        border-radius: 6px;

        color: var(--si-navy);

        font-size: 10px;

        line-height: 1.7;

        overflow-x: auto;
    }

    .rs-notice {
        display: flex;
        align-items: flex-start;

        gap: 10px;

        padding: 12px 15px;

        background: #edf4f4;

        border: 1px solid #dce8e9;
        border-radius: 8px;

        color: var(--si-blue);

        font-size: 11px;

        line-height: 1.6;
    }

    .rs-notice>svg {
        flex-shrink: 0;

        width: 17px;
        height: 17px;
    }

    .rs-notice strong {
        font-weight: 650;
    }

    .rs-notice p {
        margin: 3px 0 0;
    }

    .rs-page button:focus-visible,
    .rs-page a:focus-visible {
        outline: 2px solid var(--si-teal);
        outline-offset: 2px;
    }

    @media (max-width: 1100px) {
        .rs-categories {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }

        .rs-toolbar .si-search {
            flex-basis: 100%;
        }
    }

    @media (max-width: 640px) {
        .rs-page {
            gap: 10px;
        }

        .rs-categories {
            gap: 8px;
        }

        .rs-category {
            gap: 9px;

            padding: 12px;
        }

        .rs-category-icon {
            flex-basis: 34px;

            width: 34px;
            height: 34px;
        }

        .rs-category-icon svg {
            width: 18px;
            height: 18px;
        }

        .rs-category-copy>span {
            font-size: 11px;
        }

        .rs-category-copy strong {
            font-size: 21px;
        }

        .rs-category-arrow {
            display: none;
        }

        .rs-filters {
            display: grid;

            grid-template-columns:
                repeat(2, minmax(0, 1fr));

            width: 100%;
        }

        .rs-filter .st-trigger {
            min-height: 40px;
        }

        .rs-filter-year {
            grid-column: 1 / -1;
        }

        .rs-grid {
            grid-template-columns: minmax(0, 1fr);

            gap: 10px;
        }

        .rs-card {
            min-height: 0;

            padding: 14px;
        }

        .rs-card h3 {
            font-size: 15px;
        }

        .rs-description {
            font-size: 12px;
        }

        .rs-file-icon {
            width: 48px;
        }
    }
</style>

@endpush