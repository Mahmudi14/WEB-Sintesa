@extends('pages.layout.admin')

@section('title', 'Preview Import Resources')

@section('content')

@php
$rows = $preview['rows'];

$duplicates = collect($rows)
->where('duplicate', true)
->count();

$newRows = count($rows) - $duplicates;
@endphp

<section class="ai-page">

    <div class="ai-crumb">

        <a href="{{ route('admin.resources.index') }}">
            Data &amp; Resources
        </a>

        <x-icon name="chevron-right" />

        <span>Preview Import</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan sumber data statistik
            </p>

            <h1>Preview Import<span>.</span></h1>

            <p>
                Periksa hasil analisis sebelum menyimpan
                data resource.
            </p>

        </div>

        <div class="ai-hero-count">

            <strong>{{ count($rows) }}</strong>

            <span>Data Dianalisis</span>

        </div>

    </header>

    <div class="ai-panel ai-form-panel ai-dashboard-import">

        <x-admin.feedback notice="resource_notice" :inline="['confirm']" />

        <div class="ai-import-content rs-import-preview" x-data="{
        page: 1,
perPage: 20,

pageSizeOptions: [
    { value: '20', label: '20' },
    { value: '50', label: '50' },
    { value: '100', label: '100' }
],
        total: {{ count($rows) }},

        get totalPages() {
            return Math.max(
                1,
                Math.ceil(this.total / this.perPage)
            );
        },

        get firstItem() {
            return this.total === 0
                ? 0
                : (this.page - 1) * this.perPage + 1;
        },

        get lastItem() {
            return Math.min(
                this.page * this.perPage,
                this.total
            );
        },

        isVisible(index) {
            const start =
                (this.page - 1) * this.perPage;

            const end =
                start + this.perPage;

            return index >= start && index < end;
        },

        setPage(value) {
            this.page = Math.min(
                this.totalPages,
                Math.max(1, Number(value))
            );

            this.$nextTick(() => {
                this.$refs.previewTable.scrollTop = 0;
            });
        },

       changePerPage(value) {
    const size = Number(value);

    if (![10, 20, 50, 100].includes(size)) {
        return;
    }

    this.perPage = size;

    this.setPage(1);
},

fitPreviewHeight() {
    this.$nextTick(() => {
        const container = this.$refs.previewTable;

        if (!container) return;

        const table = container.querySelector('table');

        if (!table) return;

        const rows = Array.from(
            table.querySelectorAll('tbody tr')
        ).filter(
            row => row.getClientRects().length > 0
        );

        const visibleRows = rows.slice(0, 10);

        const headerHeight =
            table.tHead?.getBoundingClientRect().height ?? 0;

        const rowsHeight = visibleRows.reduce(
            (total, row) =>
                total + row.getBoundingClientRect().height,
            0
        );

        const extraHeight =
            container.offsetHeight - container.clientHeight;

        container.style.setProperty(
            '--rs-preview-height',
            Math.ceil(
                headerHeight + rowsHeight + extraHeight
            ) + 'px'
        );
    });
},

        fitPreviewHeight() {
    this.$nextTick(() => {
        const container = this.$refs.previewTable;

        if (!container) return;

        const table = container.querySelector('table');

        if (!table) return;

        const rows = Array.from(
            table.querySelectorAll('tbody tr')
        ).filter(row => row.getClientRects().length > 0);

        const visibleRows = rows.slice(0, 10);

        const headerHeight =
            table.tHead?.getBoundingClientRect().height ?? 0;

        const rowsHeight = visibleRows.reduce(
            (total, row) =>
                total + row.getBoundingClientRect().height,
            0
        );

        const extraHeight =
            container.offsetHeight - container.clientHeight;

        container.style.setProperty(
            '--rs-preview-height',
            Math.ceil(
                headerHeight + rowsHeight + extraHeight
            ) + 'px'
        );
    });
},
    }">

            <div class="rs-preview-heading">

                <div class="ai-section-head">

                    <h2>Preview Data Resources</h2>

                    <p>
                        Gulir tabel secara horizontal dan vertikal
                        untuk memeriksa hasil analisis.
                    </p>

                </div>

                <div class="rs-preview-page-size" x-cloak>

                    <span>Tampilkan</span>

                    <x-stat-dropdown options="pageSizeOptions" value="perPage" select="changePerPage"
                        label="Jumlah resource per halaman" initial="20" :compact="true" />

                    <span>data</span>

                </div>

            </div>

            <div class="ai-table-scroll rs-preview-scroll" x-ref="previewTable"
                x-effect="page; perPage; fitPreviewHeight()" x-on:resize.window.debounce.150ms="fitPreviewHeight()"
                tabindex="0" role="region" aria-label="Preview data resources">

                <table class="ai-table ai-index-table rs-preview-table">

                    <thead>

                        <tr>

                            <th>Baris Excel</th>

                            <th>Judul Resource</th>

                            <th>Deskripsi</th>

                            <th>Kategori</th>

                            <th>Tahun</th>

                            <th>Nama Sumber</th>

                            <th>URL</th>

                            <th>Hasil Analisis</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($rows as $row)

                        @php
                        $item = $row['data'];
                        @endphp

                        <tr x-show="isVisible({{ $loop->index }})">

                            <td>
                                {{ $row['line'] }}
                            </td>

                            <td class="rs-preview-title">

                                <strong class="ai-table-name">
                                    {{ $item['title'] }}
                                </strong>

                            </td>

                            <td class="rs-preview-description">
                                {{ $item['description'] }}
                            </td>

                            <td>
                                {{ $item['category'] }}
                            </td>

                            <td>
                                {{ $item['year'] }}
                            </td>

                            <td>
                                {{ $item['source_name'] }}
                            </td>

                            <td class="rs-preview-url">

                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer">

                                    {{ $item['url'] }}

                                </a>

                            </td>

                            <td>

                                <span @class([ 'rs-preview-status' , 'is-new'=> !$row['duplicate'],
                                    'is-duplicate' => $row['duplicate'],
                                    ])>

                                    {{ $row['duplicate']
                                    ? 'Duplikat'
                                    : 'Data Baru' }}

                                </span>

                            </td>

                        </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            <div class="rs-preview-footer">

                <div class="rs-preview-summary">

                    <span role="status" aria-live="polite" x-cloak>

                        Menampilkan

                        <strong x-text="firstItem"></strong>

                        –

                        <strong x-text="lastItem"></strong>

                        dari

                        <strong>{{ count($rows) }}</strong>

                        resource

                    </span>

                    <div class="rs-preview-summary-detail">

                        <span class="rs-preview-new">

                            {{ $newRows }} data baru

                        </span>

                        <span class="rs-preview-duplicate">

                            {{ $duplicates }} duplikat

                        </span>

                    </div>

                </div>

                <nav class="rs-preview-pagination" aria-label="Navigasi preview import" x-show="totalPages > 1" x-cloak>

                    <button type="button" class="rs-preview-page-btn" title="Halaman pertama"
                        aria-label="Halaman pertama" x-bind:disabled="page === 1" x-on:click="setPage(1)">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m11 17-5-5 5-5" />
                            <path d="m18 17-5-5 5-5" />
                        </svg>

                    </button>

                    <button type="button" class="rs-preview-page-btn" title="Halaman sebelumnya"
                        aria-label="Halaman sebelumnya" x-bind:disabled="page === 1" x-on:click="setPage(page - 1)">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" />
                        </svg>

                    </button>

                    <div class="rs-preview-page-select">

                        <span>Halaman</span>

                        <strong x-text="page"></strong>

                        <span>dari</span>

                        <strong x-text="totalPages"></strong>

                    </div>

                    <button type="button" class="rs-preview-page-btn" title="Halaman berikutnya"
                        aria-label="Halaman berikutnya" x-bind:disabled="page === totalPages"
                        x-on:click="setPage(page + 1)">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6" />
                        </svg>

                    </button>

                    <button type="button" class="rs-preview-page-btn" title="Halaman terakhir"
                        aria-label="Halaman terakhir" x-bind:disabled="page === totalPages"
                        x-on:click="setPage(totalPages)">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 17 5-5-5-5" />
                            <path d="m13 17 5-5-5-5" />
                        </svg>

                    </button>

                </nav>

            </div>

            <div class="ai-inline-note">

                @if ($newRows === 0)

                Seluruh resource terdeteksi sebagai duplikat.
                Tidak terdapat data baru yang dapat disimpan.

                @else

                Resource duplikat akan dilewati.
                Resource baru langsung tersedia pada portal
                setelah import disimpan.

                @endif

            </div>

            <form method="POST" action="{{ route('admin.resources.import.commit') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                @if ($newRows > 0)

                <label class="ai-db-check">

                    <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>

                    <span>
                        Saya menyetujui hasil analisis
                        dan penyimpanan resource.
                    </span>

                </label>

                <x-ui.field-error :field="'confirm'" />

                @endif

                <div class="ai-form-footer">

                    <button type="submit" class="ai-btn ai-outline" form="cancel-resource-import">

                        Batalkan Import

                    </button>

                    <button type="submit" class="ai-btn ai-primary" @disabled($newRows===0)>

                        Simpan Import

                    </button>

                </div>

            </form>

            <form id="cancel-resource-import" method="POST" action="{{ route('admin.resources.import.cancel') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

            </form>

        </div>

    </div>

</section>

@endsection