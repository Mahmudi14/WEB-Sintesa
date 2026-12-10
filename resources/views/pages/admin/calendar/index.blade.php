@extends('pages.layout.admin')

@section('title', 'Kalender')

@section('content')

<section class="ai-page" x-data="adminIndex" data-admin-index="{{ json_encode([
        'calendar' => true,
        'catalog' => $catalog,
        'years' => $yearOptions,
        'months' => $monthOptions,
        'filters' => $initialFilters,
    ], JSON_THROW_ON_ERROR) }}">

    <div class="ai-crumb">

        <span>Kalender</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan agenda statistik
            </p>

            <h1>Kalender<span>.</span></h1>

            <p>Kelola jadwal rilis dan kegiatan statistik.</p>

        </div>

        <div class="ai-hero-count">

            <strong x-cloak x-text="String(count).padStart(2, '0')">

                00

            </strong>

            <span>Agenda Ditampilkan</span>

        </div>

    </header>

    <div class="ai-panel ai-catalog-index">

        <x-admin.feedback notice="calendar_notice" />

        <div class="ai-toolbar ai-detail-toolbar">

            <div class="ai-db-filter ai-index-filter">

                <label class="ai-search">

                    <x-icon name="search" />

                    <input type="search" x-model="query" placeholder="Cari kegiatan atau tanggal..."
                        aria-label="Cari agenda" maxlength="255" autocomplete="off">

                </label>

                <div class="cal-admin-year">

                    <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Tahun agenda"
                        :initial="$initialFilters['year'] ?: 'Semua Tahun'" :calendar="true" />

                </div>

                <div class="cal-admin-month">

                    <x-stat-dropdown options="monthOptions" value="month" select="setMonth" label="Bulan agenda"
                        :initial="$initialFilters['month']
                            ? \App\Services\CalendarService::MONTHS[
                                (int) $initialFilters['month'] - 1
                            ]
                            : 'Semua Bulan'" :calendar="true" />

                </div>

            </div>

            <a class="ai-btn ai-primary" href="{{ route('admin.calendar.create') }}">

                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" aria-hidden="true">

                    <path d="M12 5v14M5 12h14" />

                </svg>

                Tambah Agenda

            </a>

        </div>

        <div class="ai-table-scroll">

            <table class="ai-table ai-index-table ai-fixed-table">

                <colgroup>
                    <col style="width: 6%">
                    <col style="width: 39%">
                    <col style="width: 25%">
                    <col style="width: 20%">
                    <col style="width: 10%">
                </colgroup>

                <thead>

                    <tr>

                        <th class="ai-center">No.</th>

                        <th>Judul Agenda</th>

                        <th>Tanggal</th>

                        <th>Lokasi</th>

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

                            <td class="ai-nowrap" x-text="item.period">
                            </td>

                            <td x-text="item.location || '—'">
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

                        <td colspan="5" class="ai-empty">

                            <div x-show="catalog.length > 0">

                                <strong>
                                    Agenda tidak ditemukan
                                </strong>

                                <p>
                                    Coba ubah kata kunci atau filter.
                                </p>

                            </div>

                            <div x-show="catalog.length === 0">

                                <strong>
                                    Belum ada agenda
                                </strong>

                                <p>
                                    Tambahkan agenda untuk mulai
                                    mengelola jadwal kegiatan statistik.
                                </p>

                            </div>

                        </td>

                    </tr>

                </tbody>

            </table>

            <noscript>

                <p class="ai-inline-note">

                    Aktifkan JavaScript untuk menampilkan
                    dan menyaring daftar agenda.

                </p>

            </noscript>

        </div>

        <div class="ai-table-footer" x-cloak>

            <span role="status" aria-live="polite">

                <template x-if="count > 0">

                    <span>

                        Menampilkan

                        <span x-text="firstItem"></span>–<span x-text="lastItem"></span>

                        dari <span x-text="count"></span> agenda

                    </span>

                </template>

                <template x-if="count === 0">

                    <span>0 agenda</span>

                </template>

            </span>

            <nav class="ai-live-pagination" aria-label="Navigasi halaman agenda" x-show="totalPages > 1">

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