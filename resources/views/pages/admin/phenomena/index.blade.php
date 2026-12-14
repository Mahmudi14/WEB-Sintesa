@extends('pages.layout.admin')

@section('title', 'Fenomena')

@section('content')

<section class="ai-page" x-data="adminIndex" data-admin-index="{{ json_encode([
        'phenomenon' => true,
        'catalog' => $catalog,
        'regions' => $regionOptions,
        'categories' => $categoryOptions,
        'years' => $yearOptions,
        'months' => $monthOptions,
        'filters' => $initialFilters,
    ], JSON_THROW_ON_ERROR) }}">

    <div class="ai-crumb">

        <span>Fenomena</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan fenomena sosial
            </p>

            <h1>Fenomena<span>.</span></h1>

            <p>
                Kelola catatan fenomena sebagai informasi
                pendukung analisis statistik.
            </p>

        </div>

        <div class="ai-hero-count">

            <strong x-cloak x-text="String(count).padStart(2, '0')">

                {{ str_pad(count($catalog), 2, '0', STR_PAD_LEFT) }}

            </strong>

            <span>Fenomena Ditampilkan</span>

        </div>

    </header>

    <div class="ai-panel ai-catalog-index">

        <x-admin.feedback notice="phenomenon_notice" />

        <div class="ai-toolbar ai-detail-toolbar ph-admin-toolbar">

            <div class="ai-db-filter ai-index-filter ph-admin-index-filter">

                <label class="ai-search">

                    <x-icon name="search" />

                    <input type="search" x-model="query" placeholder="Cari fenomena..." aria-label="Cari fenomena"
                        maxlength="255" autocomplete="off">

                </label>

                <div class="ph-admin-filter">

                    <x-stat-dropdown options="regionOptions" value="region" select="setRegion" label="Filter wilayah"
                        initial="Semua Wilayah" />

                </div>

                <div class="ph-admin-filter">

                    <x-stat-dropdown options="categoryOptions" value="category" select="setCategory"
                        label="Filter kategori" initial="Semua Kategori" />

                </div>

                <div class="ph-admin-filter ph-admin-filter-year">

                    <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Filter tahun"
                        initial="Semua Tahun" :calendar="true" />

                </div>

                <div class="ph-admin-filter ph-admin-filter-month">

                    <div class="st-dropdown ph-admin-month-dropdown" x-data="dropdown" x-id="['ph-admin-month-menu']"
                        x-bind:data-open="open ? 'true' : 'false'" x-on:click.outside="closeOptions()"
                        x-on:focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) closeOptions()"
                        x-on:keydown.escape.stop="if (open) closeOptions(true)">

                        <button type="button" class="st-trigger" x-ref="trigger"
                            x-bind:aria-label="'Filter bulan: ' + monthLabel" x-bind:aria-expanded="open.toString()"
                            x-bind:aria-controls="$id('ph-admin-month-menu')" x-on:click="toggleOptions()"
                            x-on:keydown.arrow-down.prevent="showOptions()"
                            x-on:keydown.arrow-up.prevent="showOptions()">

                            <x-icon name="calendar" />

                            <span class="st-value" x-text="monthLabel" x-bind:title="monthLabel">

                                Semua Bulan

                            </span>

                            <x-icon name="chevron-down" class="st-chevron" />

                        </button>

                        <div class="st-menu ph-admin-month-menu" x-ref="options" x-bind:id="$id('ph-admin-month-menu')"
                            x-show="open" x-cloak role="group" aria-label="Pilihan bulan"
                            x-on:keydown.arrow-down.prevent="moveFocus(1)" x-on:keydown.arrow-up.prevent="moveFocus(-1)"
                            x-on:keydown.home.prevent="moveFocus('first')" x-on:keydown.end.prevent="moveFocus('last')">

                            <div class="ph-admin-month-heading">

                                <strong>Pilih Bulan</strong>

                                <button type="button" class="ph-admin-month-action" x-on:click="clearMonths()">

                                    Reset

                                </button>

                            </div>

                            <div class="ph-admin-month-actions">

                                <button type="button" class="ph-admin-month-action" x-on:click="selectAllMonths()">

                                    Pilih Semua

                                </button>

                            </div>

                            <div class="ph-admin-month-options">

                                <template x-for="option in selectableMonths" x-bind:key="option.value">

                                    <button type="button" class="ph-admin-month-option"
                                        x-bind:aria-pressed="selectedMonths.includes(option.value).toString()"
                                        x-on:click="toggleMonth(option.value)">

                                        <span class="ph-admin-month-check">

                                            <x-icon name="check" />

                                        </span>

                                        <span x-text="option.label"></span>

                                    </button>

                                </template>

                            </div>

                            <div class="ph-admin-month-footer">

                                <span x-text="selectedMonths.length
                                    ? `${selectedMonths.length} bulan dipilih`
                                    : 'Semua bulan ditampilkan'">
                                </span>

                                <button type="button" class="ph-admin-month-done" x-on:click="closeOptions(true)">

                                    Selesai

                                </button>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

            <div class="ai-toolbar-actions ph-admin-toolbar-actions">

                <button type="button" class="ai-btn ai-outline ph-admin-reset" x-show="hasFilters"
                    x-on:click="resetFilters()" x-cloak>

                    <x-icon name="refresh" />

                    Reset

                </button>

                <a class="ai-btn ai-primary" href="{{ route('admin.phenomena.create') }}">

                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"
                        stroke-linecap="round" aria-hidden="true">

                        <path d="M12 5v14M5 12h14" />

                    </svg>

                    Tambah Fenomena

                </a>

            </div>

        </div>

        <div class="ai-table-scroll">

            <table class="ai-table ai-index-table ai-fixed-table ph-admin-table">

                <colgroup class="ph-admin-columns">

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

                        <th>Judul Fenomena</th>

                        <th>Wilayah</th>

                        <th>Kategori</th>

                        <th>Periode</th>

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

                                <span class="ai-table-code" x-show="item.short" x-text="item.short">
                                </span>

                            </td>

                            <td x-text="item.regions.join(', ')">
                            </td>

                            <td x-text="item.categories.join(', ')">
                            </td>

                            <td x-text="item.period">
                            </td>

                            <td>

                                <a class="ai-text-btn" x-bind:href="item.url">

                                    Detail

                                    <x-icon name="chevron-right" />

                                </a>

                            </td>

                        </tr>

                    </template>

                    <tr x-show="count === 0">

                        <td colspan="6" class="ai-empty">

                            <div x-show="hasFilters">

                                <strong>
                                    Fenomena tidak ditemukan
                                </strong>

                                <p>
                                    Coba ubah kata kunci atau filter.
                                </p>

                            </div>

                            <div x-show="!hasFilters">

                                <strong>
                                    Belum ada fenomena
                                </strong>

                                <p>
                                    Tambahkan fenomena untuk mulai
                                    mengelola informasi pendukung statistik.
                                </p>

                            </div>

                        </td>

                    </tr>

                </tbody>

            </table>

            <noscript>

                <p class="ai-inline-note">

                    Aktifkan JavaScript untuk menampilkan
                    dan menyaring daftar fenomena.

                </p>

            </noscript>

        </div>

        <div class="ai-table-footer" x-cloak>

            <span role="status" aria-live="polite">

                <template x-if="count > 0">

                    <span>

                        Menampilkan

                        <span x-text="firstItem"></span>–<span x-text="lastItem"></span>

                        dari <span x-text="count"></span> fenomena

                    </span>

                </template>

                <template x-if="count === 0">

                    <span>0 fenomena</span>

                </template>

            </span>

            <nav class="ai-live-pagination" aria-label="Navigasi halaman fenomena" x-show="totalPages > 1">

                <button class="ai-pagination-btn" type="button" aria-label="Halaman sebelumnya"
                    x-bind:disabled="page === 1" x-on:click="setPage(page - 1)">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">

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