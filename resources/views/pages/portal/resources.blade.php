@extends('pages.layout.app')

@section('title', 'Data & Resources')

@section('content')

<section class="si-page rs-page" x-data="adminIndex" data-admin-index="{{ json_encode([
        'resource' => true,
        'catalog' => $catalog,
        'categories' => $categoryOptions,
        'years' => $yearOptions,
        'filters' => $initialFilters,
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
                    {{ str_pad(count($catalog), 2, '0', STR_PAD_LEFT) }}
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

                <input type="search" x-model="query" placeholder="Cari resource atau sumber..."
                    aria-label="Cari resource" autocomplete="off" maxlength="255">

            </label>

            <div class="rs-year-filter">

                <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Pilih tahun"
                    initial="Semua Tahun" :calendar="true" />

            </div>

        </div>

        <div class="rs-table-scroll" tabindex="0" role="region" aria-label="Katalog resource">

            <table class="rs-table">

                <colgroup class="rs-table-columns">
                    <col>
                    <col>
                    <col>
                    <col>
                </colgroup>

                <thead>

                    <tr>

                        <th scope="col">Nama Resource</th>

                        <th scope="col">Kategori</th>

                        <th scope="col">Tahun</th>

                        <th scope="col" class="rs-center">Aksi</th>

                    </tr>

                </thead>

                <template x-for="item in rows" x-bind:key="item.id">

                    <tbody>

                        <tr class="rs-data-row" x-bind:data-color="item.color"
                            x-bind:class="{ 'is-open': opened === item.id }">

                            <td>

                                <button type="button" class="rs-resource" x-on:click="toggleDetail(item.id)"
                                    x-bind:aria-expanded="opened === item.id"
                                    x-bind:aria-controls="'resource-detail-' + item.id">

                                    <span class="rs-file-icon">

                                        @foreach (
                                        array_unique([
                                        ...array_column($categories, 'icon'),
                                        'folder',
                                        ]) as $icon
                                        )

                                        <template x-if="item.icon === @js($icon)">

                                            <x-icon :name="$icon" />

                                        </template>

                                        @endforeach

                                    </span>

                                    <span class="rs-resource-copy">

                                        <strong x-text="item.name">
                                        </strong>

                                        <small x-text="item.description">
                                        </small>

                                    </span>

                                </button>

                            </td>

                            <td>

                                <span class="rs-category" x-text="item.category">
                                </span>

                            </td>

                            <td class="rs-nowrap" x-text="item.year">
                            </td>

                            <td>

                                <div class="rs-actions">

                                    <a class="rs-visit" x-bind:href="item.url" target="_blank" rel="noopener noreferrer"
                                        x-bind:aria-label="'Kunjungi ' + item.name + ' (tab baru)'">

                                        Kunjungi

                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                                            <path d="M7 17 17 7M7 7h10v10" />

                                        </svg>

                                    </a>

                                </div>

                            </td>

                        </tr>

                        <tr class="rs-detail-row" x-bind:id="'resource-detail-' + item.id" x-show="opened === item.id"
                            x-cloak>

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

                                        {{-- NAMA RESOURCE --}}

                                        <div class="rs-detail-span rs-detail-name">

                                            <dt>Nama Resource</dt>

                                            <dd x-text="item.name"></dd>

                                        </div>

                                        {{-- KATEGORI --}}

                                        <div>

                                            <dt>Kategori</dt>

                                            <dd x-text="item.category"></dd>

                                        </div>

                                        {{-- TAHUN --}}

                                        <div>

                                            <dt>Tahun</dt>

                                            <dd x-text="item.year"></dd>

                                        </div>

                                        {{-- SUMBER INFORMASI --}}

                                        <div class="rs-detail-source">

                                            <dt>Sumber Informasi</dt>

                                            <dd>

                                                <a class="rs-source-link" x-bind:href="item.url" target="_blank"
                                                    rel="noopener noreferrer">

                                                    <span x-text="item.source_name"></span>

                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                        stroke-width="1.7" stroke-linecap="round"
                                                        stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M7 17 17 7M7 7h10v10" />
                                                    </svg>

                                                </a>

                                            </dd>

                                        </div>

                                        {{-- DESKRIPSI --}}

                                        <div class="rs-detail-span">

                                            <dt>Deskripsi</dt>

                                            <dd class="rs-description" x-text="item.description"></dd>

                                        </div>

                                    </dl>

                                </div>

                            </td>

                        </tr>

                    </tbody>

                </template>

                <tbody x-show="count === 0" x-cloak>

                    <tr>

                        <td colspan="4">

                            <div class="rs-empty">

                                <x-icon name="folder" />

                                <template x-if="catalog.length > 0">

                                    <strong>
                                        Resource tidak ditemukan
                                    </strong>

                                </template>

                                <template x-if="catalog.length === 0">

                                    <strong>
                                        Belum ada resource
                                    </strong>

                                </template>

                                <p x-show="catalog.length > 0">
                                    Coba gunakan kata kunci atau filter lainnya.
                                </p>

                                <p x-show="catalog.length === 0">
                                    Sumber data dan referensi statistik
                                    belum tersedia.
                                </p>

                                <button type="button" class="rs-reset" x-show="hasFilters" x-on:click="resetFilters()">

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

                <template x-if="count > 0">

                    <span>

                        Menampilkan

                        <strong x-text="firstItem"></strong>–<strong x-text="lastItem"></strong>

                        dari

                        <strong x-text="count"></strong>

                        resource

                    </span>

                </template>

                <template x-if="count === 0">

                    <span>0 resource</span>

                </template>

            </span>

            <div class="rs-footer-actions">

                <button type="button" class="rs-reset" x-show="hasFilters" x-on:click="resetFilters()">

                    <x-icon name="refresh" />

                    Reset Filter

                </button>

                <nav class="rs-pagination" aria-label="Navigasi halaman resource" x-show="totalPages > 1">

                    {{-- HALAMAN PERTAMA --}}

                    <button type="button" class="rs-pagination-btn" title="Halaman pertama" aria-label="Halaman pertama"
                        x-bind:disabled="page === 1" x-on:click="setPage(1)">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m11 17-5-5 5-5" />
                            <path d="m18 17-5-5 5-5" />
                        </svg>

                    </button>

                    {{-- HALAMAN SEBELUMNYA --}}

                    <button type="button" class="rs-pagination-btn" title="Halaman sebelumnya"
                        aria-label="Halaman sebelumnya" x-bind:disabled="page === 1" x-on:click="setPage(page - 1)">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m15 18-6-6 6-6" />
                        </svg>

                    </button>

                    {{-- INFORMASI HALAMAN --}}

                    <span class="rs-pagination-info" aria-live="polite">

                        Halaman

                        <strong x-text="page"></strong>

                        dari

                        <strong x-text="totalPages"></strong>

                    </span>

                    {{-- HALAMAN BERIKUTNYA --}}

                    <button type="button" class="rs-pagination-btn" title="Halaman berikutnya"
                        aria-label="Halaman berikutnya" x-bind:disabled="page === totalPages"
                        x-on:click="setPage(page + 1)">

                        <x-icon name="chevron-right" />

                    </button>

                    {{-- HALAMAN TERAKHIR --}}

                    <button type="button" class="rs-pagination-btn" title="Halaman terakhir"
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

        </div>

    </section>

    <noscript>

        <p>
            Aktifkan JavaScript untuk menggunakan
            pencarian dan filter resource.
        </p>

    </noscript>

</section>

@endsection