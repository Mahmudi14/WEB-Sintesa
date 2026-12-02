@extends('pages.layout.app')

@section('title', 'Dashboard')

@section('content')

<div class="db-page" id="sintesa-dashboard">

    {{-- Page Heading --}}
    <div class="db-heading">

        <div class="db-eyebrow">
            <span></span>
            STATISTIK SOSIAL / SULAWESI BARAT
        </div>

        <h1>Dashboard.</h1>

        <p>
            Eksplorasi data dan dinamika sosial melalui
            visualisasi statistik.
        </p>

    </div>

    @if (count($charts) > 0)

    {{-- Filter Toolbar --}}
    <div class="db-toolbar">

        @php
        $filters = [
        'category' => 'Kategori statistik',
        'chart' => 'Visualisasi',
        'region' => 'Wilayah',
        'year' => 'Tahun',
        'from' => 'Tahun awal',
        'to' => 'Tahun akhir',
        ];
        @endphp

        @foreach ($filters as $key => $label)

        <div class="db-filter db-filter-{{ $key }}" data-filter="{{ $key }}" @if(in_array($key, ['year', 'from' , 'to'
            ])) hidden @endif>

            <label id="db-label-{{ $key }}">
                {{ $label }}
            </label>

            <div class="db-dropdown">

                <button type="button" class="db-select" data-trigger
                    aria-labelledby="db-label-{{ $key }} db-value-{{ $key }}" aria-expanded="false"
                    aria-controls="db-options-{{ $key }}">

                    <span id="db-value-{{ $key }}" data-value>
                        Pilih
                    </span>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>

                </button>

                <div class="db-dropdown-menu" id="db-options-{{ $key }}" data-options
                    aria-labelledby="db-label-{{ $key }}" role="group" hidden></div>

            </div>

        </div>

        @endforeach

    </div>

    {{-- Workspace Information --}}
    <div class="db-workspace-info">

        <div>
            <span class="db-live-dot"></span>

            <strong data-chart-count>0</strong>
            visualisasi tersedia
        </div>

        <span>Eksplorasi statistik sosial</span>

    </div>

    {{-- Main Chart --}}
    <section class="db-card" id="db-chart-card">

        <div class="db-card-header">

            <div class="db-chart-heading">

                <div class="db-chart-category" data-chart-category></div>

                <h2 data-chart-title></h2>

                <p data-chart-subtitle></p>

            </div>

            {{-- Chart Actions --}}
            <div class="db-actions">

                <button type="button" class="db-icon-button" data-action="reset" title="Reset filter"
                    aria-label="Reset filter">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M20 7v5h-5M4 17v-5h5" />
                        <path d="M6 7a7 7 0 0 1 12-1l2 3" />
                        <path d="m4 15 2 3a7 7 0 0 0 12-1" />
                    </svg>
                </button>

                <button type="button" class="db-icon-button" data-action="fullscreen" title="Perbesar grafik"
                    aria-label="Perbesar grafik">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M8 3H5a2 2 0 0 0-2 2v3" />
                        <path d="M16 3h3a2 2 0 0 1 2 2v3" />
                        <path d="M21 16v3a2 2 0 0 1-2 2h-3" />
                        <path d="M8 21H5a2 2 0 0 1-2-2v-3" />
                    </svg>
                </button>

                <button type="button" class="db-icon-button" data-action="download" title="Unduh grafik PNG"
                    aria-label="Unduh grafik PNG">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="M12 3v12m-5-5 5 5 5-5" />
                        <path d="M4 16v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4" />
                    </svg>
                </button>

            </div>

        </div>

        {{-- Chart Canvas --}}
        <div class="db-chart-body">

            <div id="db-chart" class="db-chart" aria-label="Visualisasi statistik"></div>

            <p class="db-chart-empty" data-chart-empty hidden>
                Data tidak tersedia untuk pilihan ini.
            </p>

        </div>

        {{-- Chart Footer --}}
        <div class="db-card-footer">

            <div class="db-chart-meta">
                <span data-chart-unit></span>

                <span class="db-meta-divider"></span>

                <span data-chart-period></span>
            </div>

            <button type="button" class="db-table-button" data-action="table" aria-expanded="false"
                aria-controls="db-table-panel">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="16" rx="2" />
                    <path d="M3 9h18M3 14h18M10 4v16" />
                </svg>

                <span data-table-label>Lihat tabel data</span>

            </button>

        </div>

        {{-- Data Table --}}
        <div id="db-table-panel" class="db-table-panel" hidden>

            <table class="db-table">

                <thead></thead>

                <tbody></tbody>

            </table>

        </div>

    </section>

    @else

    <div class="db-empty">
        <h2>Belum ada visualisasi</h2>
        <p>
            Visualisasi statistik belum tersedia.
        </p>
    </div>

    @endif

    {{-- Data from Controller --}}
    <script type="application/json" id="db-data">
        @json($charts)
    </script>

</div>

@endsection