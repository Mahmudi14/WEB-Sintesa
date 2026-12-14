@extends('pages.layout.admin')

@section('title', 'Data & Resources')

@section('content')

<section class="ai-page" x-data="adminIndex" data-admin-index="{{ json_encode([
        'resource' => true,
        'catalog' => $catalog,
        'categories' => $categoryOptions,
        'years' => $yearOptions,
        'filters' => $initialFilters,
    ], JSON_THROW_ON_ERROR) }}">

    <div class="ai-crumb">
        <span>Data &amp; Resources</span>
    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan sumber data statistik
            </p>

            <h1>Data &amp; Resources<span>.</span></h1>

            <p>
                Kelola publikasi, dataset, metadata,
                dan dokumen referensi statistik sosial.
            </p>

        </div>

        <div class="ai-hero-count">

            <strong x-text="String(count).padStart(2, '0')">
                {{ str_pad(count($catalog), 2, '0', STR_PAD_LEFT) }}
            </strong>

            <span>Resource Ditampilkan</span>

        </div>

    </header>

    <div class="ai-panel ai-catalog-index">

        <x-admin.feedback notice="resource_notice" />

        <div class="ai-toolbar ai-detail-toolbar">

            <div class="ai-db-filter ai-index-filter rs-admin-filter">

                <label class="ai-search">

                    <x-icon name="search" />

                    <input type="search" x-model="query" placeholder="Cari resource atau sumber..."
                        aria-label="Cari resource" maxlength="255" autocomplete="off">

                </label>

                <div class="ai-filter-category">

                    <x-stat-dropdown options="categoryOptions" value="category" select="setCategory"
                        label="Filter kategori" initial="Semua Kategori" />

                </div>

                <div class="rs-admin-year">

                    <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Filter tahun"
                        initial="Semua Tahun" :calendar="true" />

                </div>

            </div>

            <div class="ai-toolbar-actions rs-admin-actions">

                <button type="button" class="ai-btn ai-outline" x-show="hasFilters" x-on:click="resetFilters()" x-cloak>

                    <x-icon name="refresh" />

                    Reset

                </button>

                <a class="ai-btn ai-primary" href="{{ route('admin.resources.create') }}">

                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" aria-hidden="true">

                        <path d="M12 5v14M5 12h14" />

                    </svg>

                    Tambah Resource

                </a>

            </div>

        </div>

        <div class="ai-table-scroll">

            <table class="ai-table ai-index-table ai-fixed-table rs-admin-table">

                <colgroup class="rs-admin-columns">
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                </colgroup>

                <thead>

                    <tr>
                        <th class="ai-center">No.</th>
                        <th>Nama Resource</th>
                        <th>Kategori</th>
                        <th>Tahun</th>
                        <th>Sumber</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody x-cloak>

                    <template x-for="(item, index) in rows" x-bind:key="item.id">

                        <tr>

                            <td class="ai-center" x-text="offset + index + 1">
                            </td>

                            <td>

                                <strong class="ai-table-name" x-text="item.name">
                                </strong>

                                <span class="ai-table-code" x-text="item.short">
                                </span>

                            </td>

                            <td x-text="item.category"></td>

                            <td x-text="item.year"></td>

                            <td>

                                <a class="rs-admin-source" x-bind:href="item.url" target="_blank"
                                    rel="noopener noreferrer">

                                    <span x-text="item.source_name">
                                    </span>

                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                                        <path d="M7 17 17 7M7 7h10v10" />

                                    </svg>

                                </a>

                            </td>

                            <td>

                                <a class="ai-text-btn" x-bind:href="item.detail_url">

                                    Detail

                                    <x-icon name="chevron-right" />

                                </a>

                            </td>

                        </tr>

                    </template>

                    <tr x-show="count === 0">

                        <td colspan="6" class="ai-empty">

                            <div x-show="catalog.length > 0">

                                <strong>
                                    Resource tidak ditemukan
                                </strong>

                                <p>
                                    Coba ubah kata kunci atau filter.
                                </p>

                            </div>

                            <div x-show="catalog.length === 0">

                                <strong>
                                    Belum ada resource
                                </strong>

                                <p>
                                    Tambahkan resource untuk mulai
                                    mengelola sumber data statistik.
                                </p>

                            </div>

                        </td>

                    </tr>

                </tbody>

            </table>

            <noscript>

                <p class="ai-inline-note">
                    Aktifkan JavaScript untuk menampilkan
                    dan menyaring daftar resource.
                </p>

            </noscript>

        </div>

        <div class="ai-table-footer" x-cloak>

            <span role="status" aria-live="polite">

                <template x-if="count > 0">

                    <span>
                        Menampilkan
                        <span x-text="firstItem"></span>–<span x-text="lastItem"></span>
                        dari <span x-text="count"></span> resource
                    </span>

                </template>

                <template x-if="count === 0">

                    <span>0 resource</span>

                </template>

            </span>

            <nav class="ai-live-pagination" aria-label="Navigasi halaman resource" x-show="totalPages > 1">

                <button class="ai-pagination-btn" type="button" aria-label="Halaman sebelumnya"
                    x-bind:disabled="page === 1" x-on:click="setPage(page - 1)">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                        aria-hidden="true">

                        <path d="m15 18-6-6 6-6" />

                    </svg>

                </button>

                <span class="ai-pagination-info">

                    <strong x-text="page"></strong>

                    /

                    <span x-text="totalPages"></span>

                </span>

                <button class="ai-pagination-btn" type="button" aria-label="Halaman berikutnya"
                    x-bind:disabled="page === totalPages" x-on:click="setPage(page + 1)">

                    <x-icon name="chevron-right" />

                </button>

            </nav>

        </div>

    </div>

</section>

@endsection