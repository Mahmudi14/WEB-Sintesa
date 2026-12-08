@extends('pages.layout.admin')

@section('title', 'Dashboard Statistik')

@section('content')

@php
$categoryOptions = array_merge(
[['value' => '', 'label' => 'Semua kategori']],
array_values(array_map(
fn ($category) => [
'value' => $category,
'label' => $category,
],
$categories
))
);

$statusOptions = [
['value' => '', 'label' => 'Semua status'],
['value' => 'draft', 'label' => 'Draft'],
['value' => 'published', 'label' => 'Dipublikasikan'],
['value' => 'archived', 'label' => 'Diarsipkan'],
];
@endphp

<section class="ai-page" x-data="adminDashboard" data-dashboard-index="{{ json_encode([
        'catalog' => $catalog,
        'categories' => $categoryOptions,
        'statuses' => $statusOptions,
        'filters' => $initialFilters,
    ], JSON_THROW_ON_ERROR) }}">

    <div class="ai-crumb">
        <span>Dashboard Statistik</span>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>

            <h1>Dashboard Statistik<span>.</span></h1>

            <p>Kelola dataset dan visualisasi statistik sosial.</p>
        </div>

        <div class="ai-hero-count">
            <strong x-text="String(count).padStart(2, '0')">
                {{ str_pad($totalDatasets, 2, '0', STR_PAD_LEFT) }}
            </strong>

            <span>Dataset Ditampilkan</span>
        </div>
    </header>

    <div class="ai-panel ai-dashboard-index">

        <x-admin.feedback notice="dashboard_notice" />

        <div class="ai-toolbar ai-detail-toolbar">

            <div class="ai-db-filter ai-index-filter">

                <label class="ai-search">
                    <x-icon name="search" />

                    <input type="search" x-model="query" placeholder="Cari dataset..." aria-label="Cari dataset"
                        maxlength="255" autocomplete="off">
                </label>

                <div class="ai-filter-category">
                    <x-stat-dropdown options="categoryOptions" value="category" select="setCategory"
                        label="Kategori dataset" initial="Semua kategori" />
                </div>

                <div class="ai-filter-status">
                    <x-stat-dropdown options="statusOptions" value="status" select="setStatus" label="Status dataset"
                        initial="Semua status" />
                </div>

            </div>

            <a class="ai-btn ai-primary" href="{{ route('admin.dashboard.create') }}">

                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>

                Tambah Dataset
            </a>

        </div>

        <div class="ai-table-scroll">

            <table class="ai-table ai-index-table ai-fixed-table">
                <colgroup>
                    <col style="width: 6%">
                    <col style="width: 34%">
                    <col style="width: 20%">
                    <col style="width: 15%">
                    <col style="width: 15%">
                    <col style="width: 10%">
                </colgroup>

                <thead>
                    <tr>
                        <th class="ai-center">No.</th>
                        <th>Nama Dataset</th>
                        <th>Kategori</th>
                        <th>Periode Data</th>
                        <th>Status</th>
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
                            </td>

                            <td x-text="item.category"></td>

                            <td class="ai-nowrap" x-text="item.period">
                            </td>

                            <td>
                                <span class="ai-status" x-bind:data-status="item.statusLabel" x-text="item.statusLabel">
                                </span>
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
                                <strong>Dataset tidak ditemukan</strong>

                                <p>Coba ubah kata kunci atau filter.</p>
                            </div>

                            <div x-show="!hasFilters">
                                <strong>Belum ada dataset</strong>

                                <p>
                                    Tambahkan dataset untuk mulai
                                    mengelola visualisasi statistik.
                                </p>
                            </div>

                        </td>
                    </tr>

                </tbody>

            </table>

            <noscript>
                <p class="ai-inline-note">
                    Aktifkan JavaScript untuk menampilkan
                    dan menyaring daftar dataset.
                </p>
            </noscript>

        </div>

        <div class="ai-table-footer" x-cloak>

            <span role="status" aria-live="polite">

                <template x-if="count > 0">
                    <span>
                        Menampilkan
                        <span x-text="firstItem"></span>–<span x-text="lastItem"></span>
                        dari <span x-text="count"></span> dataset
                    </span>
                </template>

                <template x-if="count === 0">
                    <span>0 dataset</span>
                </template>

            </span>

            <nav class="ai-live-pagination" aria-label="Navigasi halaman dataset" x-show="totalPages > 1">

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