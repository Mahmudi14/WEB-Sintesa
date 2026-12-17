@extends('pages.layout.app')

@section('title', 'Beranda')

@section('content')

{{-- =====================================================
HERO / WELCOME
===================================================== --}}

<section class="sd-welcome" aria-labelledby="welcome-title">

    <div class="sd-welcome-copy">

        <p class="sd-eyebrow">

            <span></span>

            STATISTIK SOSIAL / SULAWESI BARAT

        </p>

        <h1 id="welcome-title">

            Ruang kerja statistik,

            <br>

            <em>dalam satu tempat.</em>

        </h1>

        <p>
            Telusuri indikator, pahami fenomena sosial,
            dan pantau agenda kegiatan Statistik Sosial
            BPS Provinsi Sulawesi Barat.
        </p>

        <a class="sd-primary-link" href="{{ route('indikator') }}">

            Jelajahi indikator

            <span aria-hidden="true">↗</span>

        </a>

    </div>

    <div class="sd-welcome-art" aria-hidden="true">

        <svg viewBox="0 0 340 230" fill="none">

            <g stroke="#fff" stroke-opacity=".11">

                <circle cx="224" cy="108" r="102" />

                <circle cx="224" cy="108" r="76" />

                <circle cx="224" cy="108" r="50" />

                <path d="M0 190H340M0 150H340M0 110H340M0 70H340M0 30H340" />

            </g>

            <g fill="#5F9598" fill-opacity=".28">

                <rect x="54" y="145" width="25" height="61" rx="4" />

                <rect x="96" y="120" width="25" height="86" rx="4" />

                <rect x="138" y="132" width="25" height="74" rx="4" />

                <rect x="180" y="88" width="25" height="118" rx="4" />

                <rect x="222" y="59" width="25" height="147" rx="4" />

                <rect x="264" y="38" width="25" height="168" rx="4" />

            </g>

            <path d="M42 156L108 127L151 142L193 96L235 70L277 46" stroke="#A5CDCC" stroke-width="2.5"
                stroke-linecap="round" stroke-linejoin="round" />

            <g fill="#D5E8E7">

                <circle cx="42" cy="156" r="4" />

                <circle cx="108" cy="127" r="4" />

                <circle cx="151" cy="142" r="4" />

                <circle cx="193" cy="96" r="4" />

                <circle cx="235" cy="70" r="4" />

                <circle cx="277" cy="46" r="4" />

            </g>

        </svg>

    </div>

</section>


{{-- =====================================================
INDIKATOR STRATEGIS
===================================================== --}}

@if ($settings['show_featured'])

<section class="sd-section" aria-labelledby="indicator-heading">

    <div class="sd-section-head">

        <div>

            <h2 id="indicator-heading">
                Indikator Strategis
            </h2>

            <p>
                Ringkasan indikator Provinsi Sulawesi Barat
            </p>

        </div>

        <a href="{{ route('indikator') }}" class="sd-text-link">

            Lihat semua

            <span aria-hidden="true">↗</span>

        </a>

    </div>

    @if (!empty($featured))

    <div class="sd-kpi-grid hb-kpi-grid">

        @foreach (array_slice($featured, 0, 4) as $item)

        <a class="sd-card sd-kpi hb-kpi" href="{{ $item['url'] }}">

            <div class="sd-kpi-label">

                <span>
                    {{ $item['label'] }}
                </span>

                <span class="sd-kpi-icon">

                    <x-icon name="indicator" />

                </span>

            </div>

            <div class="sd-kpi-value">

                {{ $item['formatted_value'] }}

                <small>
                    {{ $item['unit'] }}
                </small>

            </div>

            <p>

                {{ $item['series_name'] }}

                · {{ $item['period_label'] }}

            </p>

        </a>

        @endforeach

    </div>

    @else

    <div class="sd-card hb-empty">

        <x-icon name="indicator" />

        <strong>
            Indikator unggulan belum tersedia.
        </strong>

        <p>
            Informasi akan ditampilkan setelah
            indikator dikonfigurasi oleh admin.
        </p>

    </div>

    @endif

</section>

@endif


{{-- =====================================================
GRAFIK TREN DASHBOARD
===================================================== --}}

@if ($settings['show_chart'])

<section class="sd-section" aria-labelledby="trend-heading">

    <div class="sd-section-head">

        <div>

            <h2 id="trend-heading">
                Tren Statistik
            </h2>

            <p>
                Perkembangan data dari Dashboard Statistik
            </p>

        </div>

        <a href="{{ route('dashboard') }}" class="sd-text-link">

            Lihat dashboard

            <span aria-hidden="true">↗</span>

        </a>

    </div>

    @if (!empty($charts))

    <div class="hb-dashboard-grid">

        @foreach (array_slice($charts, 0, 2) as $chart)

        <article class="sd-card hb-dashboard-chart" x-data="homeTrend" data-home-trend="{{ json_encode(
                            $chart,
                            JSON_THROW_ON_ERROR
                        ) }}">

            {{-- CHART HEADER --}}

            <header class="hb-dashboard-head">

                <span class="hb-dashboard-category">

                    {{ $chart['category'] ?? '' }}

                </span>

                <h3>

                    {{ $chart['label'] ?? $chart['name'] ?? 'Grafik Statistik' }}

                </h3>

                <p>

                    {{ implode(' · ', array_filter([
                    $chart['region'] ?? null,

                    ($chart['dimension'] ?? '') !== 'Tanpa dimensi'
                    ? ($chart['dimension'] ?? null)
                    : null,

                    $chart['unit'] ?? null,

                    isset($chart['start_year'], $chart['end_year'])
                    ? (
                    $chart['start_year'] === $chart['end_year']
                    ? (string) $chart['start_year']
                    : $chart['start_year'] . '–' . $chart['end_year']
                    )
                    : null,
                    ])) }}

                </p>

            </header>


            {{-- ECHARTS CANVAS --}}

            <div class="hb-dashboard-canvas" x-ref="canvas" role="img"
                aria-label="{{ $chart['label'] ?? 'Grafik tren statistik' }}"></div>


            {{-- CHART ERROR --}}

            <p class="hb-chart-error" x-show="error" x-text="error" x-cloak></p>


            {{-- SOURCE & DASHBOARD LINK --}}

            <footer class="hb-dashboard-footer">

                <span>

                    Sumber:

                    <strong>

                        {{ ($chart['source'] ?? '') ?: '—' }}

                    </strong>

                </span>

                <a class="sd-text-link" href="{{ $chart['url'] ?? route('dashboard') }}">

                    Eksplorasi Data

                    <span aria-hidden="true">↗</span>

                </a>

            </footer>


            {{-- ACCESSIBLE DATA TABLE --}}

            <details class="hb-chart-details">

                <summary>
                    Lihat nilai grafik
                </summary>

                <div class="hb-dashboard-table-wrap">

                    <table class="hb-chart-table">

                        <thead>

                            <tr>

                                <th scope="col">
                                    Periode
                                </th>

                                @foreach ($chart['frame']['series'] ?? [] as $series)

                                <th scope="col">

                                    {{ $series['name'] ?? 'Nilai' }}

                                </th>

                                @endforeach

                            </tr>

                        </thead>

                        <tbody>

                            @foreach ($chart['frame']['labels'] ?? [] as $index => $period)

                            <tr>

                                <th scope="row">

                                    {{ $period }}

                                </th>

                                @foreach ($chart['frame']['series'] ?? [] as $series)

                                @php
                                $value = $series['values'][$index] ?? null;

                                $formattedValue = $value === null
                                ? '—'
                                : rtrim(
                                rtrim(
                                number_format(
                                (float) $value,
                                6,
                                ',',
                                '.'
                                ),
                                '0'
                                ),
                                ','
                                );
                                @endphp

                                <td>

                                    {{ $formattedValue }}

                                </td>

                                @endforeach

                            </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            </details>


            {{-- JAVASCRIPT FALLBACK --}}

            <noscript>

                <p class="hb-chart-error">

                    Aktifkan JavaScript untuk
                    menampilkan grafik interaktif.

                </p>

            </noscript>

        </article>

        @endforeach

    </div>

    @else

    <div class="sd-card hb-empty">

        <x-icon name="dashboard" />

        <strong>
            Grafik tren belum tersedia.
        </strong>

        <p>
            Visualisasi statistik akan ditampilkan
            setelah dikonfigurasi oleh admin.
        </p>

    </div>

    @endif

</section>

@endif


{{-- =====================================================
RUANG EKSPLORASI
===================================================== --}}

@if ($settings['show_modules'])

<section class="sd-section" aria-labelledby="module-heading">

    <div class="sd-section-head">

        <div>

            <h2 id="module-heading">
                Ruang Eksplorasi
            </h2>

            <p>
                Informasi dan referensi dalam satu ruang kerja.
            </p>

        </div>

    </div>

    @php
    $modules = [
    [
    'route' => 'indikator',
    'title' => 'Indikator Strategis',
    'description' => 'Bandingkan capaian statistik antarwilayah.',
    'icon' => 'indicator',
    ],
    [
    'route' => 'dashboard',
    'title' => 'Dashboard Statistik',
    'description' => 'Eksplorasi visualisasi statistik sosial.',
    'icon' => 'dashboard',
    ],
    [
    'route' => 'kalender',
    'title' => 'Kalender Kegiatan',
    'description' => 'Pantau agenda dan tahapan kegiatan survei.',
    'icon' => 'calendar',
    ],
    [
    'route' => 'fenomena',
    'title' => 'Fenomena Sosial',
    'description' => 'Pahami konteks perubahan statistik sosial.',
    'icon' => 'phenomenon',
    ],
    [
    'route' => 'resources',
    'title' => 'Data & Resources',
    'description' => 'Akses publikasi, dataset, dan referensi.',
    'icon' => 'folder',
    ],
    ];
    @endphp

    <div class="sd-module-grid">

        @foreach ($modules as $module)

        <a href="{{ route($module['route']) }}" class="sd-card sd-module">

            <span class="sd-module-icon">

                <x-icon :name="$module['icon']" />

            </span>

            <span class="sd-module-copy">

                <strong>

                    {{ $module['title'] }}

                </strong>

                <small>

                    {{ $module['description'] }}

                </small>

            </span>

            <span class="sd-module-arrow" aria-hidden="true">

                ↗

            </span>

        </a>

        @endforeach

    </div>

</section>

@endif


{{-- =====================================================
AGENDA & FENOMENA
===================================================== --}}

@if ($settings['show_calendar'] || $settings['show_phenomena'])

<div class="hb-information-grid">


    {{-- =============================================
    AGENDA MENDATANG
    ============================================= --}}

    @if ($settings['show_calendar'])

    <section class="sd-section" aria-labelledby="calendar-heading">

        <div class="sd-section-head">

            <div>

                <h2 id="calendar-heading">

                    Agenda Mendatang

                </h2>

                <p>

                    Jadwal kegiatan statistik sosial

                </p>

            </div>

            <a class="sd-text-link" href="{{ route('kalender') }}">

                Lihat semua

                <span aria-hidden="true">↗</span>

            </a>

        </div>

        <div class="sd-card hb-list">

            @forelse ($events as $event)

            <article class="hb-event">

                <div class="hb-event-date">

                    <strong>

                        {{ $event->start_date->day }}

                    </strong>

                    <span>

                        {{ $event->start_date
                        ->locale('id')
                        ->translatedFormat('M')
                        }}

                    </span>

                </div>

                <div class="hb-item-copy">

                    <strong>

                        {{ $event->title }}

                    </strong>

                    <small>

                        {{ $event->dateLabel() }}

                    </small>

                    @if ($event->location)

                    <p>

                        {{ $event->location }}

                    </p>

                    @endif

                </div>

            </article>

            @empty

            <div class="hb-empty">

                <x-icon name="calendar" />

                <strong>

                    Belum ada agenda mendatang.

                </strong>

            </div>

            @endforelse

        </div>

    </section>

    @endif


    {{-- =============================================
    FENOMENA TERBARU
    ============================================= --}}

    @if ($settings['show_phenomena'])

    <section class="sd-section" aria-labelledby="phenomena-heading">

        <div class="sd-section-head">

            <div>

                <h2 id="phenomena-heading">

                    Fenomena Terbaru

                </h2>

                <p>

                    Konteks perubahan statistik sosial

                </p>

            </div>

            <a class="sd-text-link" href="{{ route('fenomena') }}">

                Lihat semua

                <span aria-hidden="true">↗</span>

            </a>

        </div>

        <div class="sd-card hb-list">

            @forelse ($phenomena as $item)

            <article class="hb-phenomenon">

                <div class="hb-item-meta">

                    @if (!empty($item['categories']))

                    <span class="hb-topic">

                        {{ $item['categories'][0] }}

                    </span>

                    @endif

                    <small>

                        {{ $item['period'] }}

                    </small>

                </div>

                <div class="hb-item-copy">

                    <strong>

                        {{ $item['title'] }}

                    </strong>

                    <small>

                        {{ implode(', ', $item['regions'] ?? []) }}

                    </small>

                </div>

            </article>

            @empty

            <div class="hb-empty">

                <x-icon name="phenomenon" />

                <strong>

                    Belum ada fenomena terbaru.

                </strong>

            </div>

            @endforelse

        </div>

    </section>

    @endif

</div>

@endif


{{-- =====================================================
RESOURCES TERBARU
===================================================== --}}

@if ($settings['show_resources'])

<section class="sd-section" aria-labelledby="resources-heading">

    <div class="sd-section-head">

        <div>

            <h2 id="resources-heading">

                Resources Terbaru

            </h2>

            <p>

                Sumber data dan referensi yang terakhir ditambahkan

            </p>

        </div>

        <a class="sd-text-link" href="{{ route('resources') }}">

            Lihat semua

            <span aria-hidden="true">↗</span>

        </a>

    </div>

    <div class="sd-card hb-list">

        @forelse ($resources as $resource)

        @php
        $icon = \App\Services\ResourceService::CATEGORIES[
        $resource->category
        ]['icon'] ?? 'folder';
        @endphp

        <a class="hb-resource" href="{{ $resource->url }}" target="_blank" rel="noopener noreferrer">

            <span class="hb-resource-icon">

                <x-icon :name="$icon" />

            </span>

            <span class="hb-item-copy">

                <strong>

                    {{ $resource->title }}

                </strong>

                <small>

                    {{ $resource->category }}

                    · {{ $resource->year }}

                    · {{ $resource->source_name }}

                </small>

            </span>

            <span class="hb-external" aria-hidden="true">

                ↗

            </span>

        </a>

        @empty

        <div class="hb-empty">

            <x-icon name="folder" />

            <strong>

                Belum ada resource terbaru.

            </strong>

        </div>

        @endforelse

    </div>

</section>

@endif

@endsection