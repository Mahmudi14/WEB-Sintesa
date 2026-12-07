@extends('pages.layout.app')

@section('title', 'Indikator Strategis')

@section('content')

@php

$searchIndex = array_map(
fn ($item) => strtolower(
$item['name'] . ' ' .
$item['short'] . ' ' .
$item['category']
),
$indicators
);

@endphp


<section class="si-page" x-data="indicatorPage" data-indicator-page="{{ json_encode([
        'years' => array_values($years),
        'latestYear' => $latestYear,
        'catalog' => $searchIndex,
    ], JSON_THROW_ON_ERROR) }}">


    {{-- =========================================
    PAGE HEADER
    ========================================== --}}

    <header class="si-heading">

        <div class="si-heading-content">

            <p class="si-kicker">

                <span></span>

                Statistik sosial / Sulawesi Barat

            </p>

            <h1>
                Indikator Strategis<span>.</span>
            </h1>

            <p class="si-intro">

                Pantau capaian statistik sosial
                dan bandingkan kondisi antarwilayah
                dalam satu tampilan.

            </p>

        </div>


        {{-- INDICATOR COUNTER --}}

        <div class="si-heading-summary">

            <div class="si-summary-icon">

                <x-icon name="indicator" />

            </div>

            <div class="si-summary-content">

                <strong x-text="String(count).padStart(2, '0')">

                    {{ str_pad(
                    count($indicators),
                    2,
                    '0',
                    STR_PAD_LEFT
                    ) }}

                </strong>

                <span>
                    Indikator ditampilkan
                </span>

            </div>

        </div>

    </header>


    @if (count($indicators) > 0)


    {{-- =====================================
    SEARCH & GLOBAL CONTROLS
    ====================================== --}}

    <div class="si-toolbar">

        <label class="si-search">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">

                <circle cx="10.8" cy="10.8" r="6.8" />

                <path d="m16 16 4 4" />

            </svg>

            <input type="search" x-model="query" placeholder="Cari nama atau kategori indikator..."
                aria-label="Cari indikator">

        </label>


        {{-- GLOBAL YEAR --}}

        <div class="si-global-control">

            <span>Tahun</span>

            <x-stat-dropdown options="globalOptions" value="globalYear" select="setGlobalYear"
                label="Tahun seluruh indikator" :initial="$latestYear" :calendar="true" :compact="true" />


            {{-- SYNCHRONIZE --}}

            <button type="button" class="si-sync" x-on:click="synchronizeWithFeedback()"
                x-bind:data-synced="syncFeedback ? 'true' : 'false'" title="Samakan tahun semua indikator"
                aria-label="Samakan tahun semua indikator">

                <svg x-show="!syncFeedback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                    <path d="M20 7v5h-5M4 17v-5h5" />

                    <path d="M6.2 7a7 7 0 0 1 11.5-1L20 9
                                 M4 15l2.3 3A7 7 0 0 0 18 17" />

                </svg>

                <svg x-cloak x-show="syncFeedback" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                    <path d="m5 12 4 4L19 6" />

                </svg>

                <span x-text="
                            syncFeedback
                                ? 'Tersinkron'
                                : 'Sinkronkan'
                        ">

                    Sinkronkan

                </span>

            </button>

            <div class="si-sr-only" role="status" x-text="
                        syncFeedback
                            ? 'Tahun seluruh indikator telah disamakan.'
                            : ''
                    ">
            </div>

        </div>

    </div>



    {{-- =========================================
    INDICATOR MASONRY GRID
    ========================================== --}}

    <div class="si-grid mt-4" x-ref="masonryGrid" data-indicator-masonry>

        @foreach ($indicators as $indicator)

        <x-indicator-card :indicator="$indicator" :regions="$regions" :years="$years" :latest-year="$latestYear" />

        @endforeach

    </div>



    {{-- =====================================
    SEARCH EMPTY STATE
    ====================================== --}}

    <div class="si-empty" x-cloak x-show="count === 0">

        <strong>
            Indikator tidak ditemukan
        </strong>

        <p>
            Coba gunakan kata kunci lainnya.
        </p>

        <button type="button" x-on:click="query = ''">

            Hapus pencarian

        </button>

    </div>


    @else


    {{-- =====================================
    DATABASE EMPTY STATE
    ====================================== --}}

    <div class="si-empty si-database-empty mt-4" role="status">

        <div class="si-empty-icon">

            <x-icon name="indicator" />

        </div>

        <strong>
            Belum ada indikator yang dipublikasikan
        </strong>

        <p>

            Data statistik akan ditampilkan
            setelah dipublikasikan oleh administrator.

        </p>

    </div>

    @endif

</section>

@endsection