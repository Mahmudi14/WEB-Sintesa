@extends('pages.layout.app')

@section('title', 'Beranda')

@section('content')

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

    @if ($featured)

    <div class="sd-kpi-grid hb-kpi-grid">

        @foreach ($featured as $item)

        <a class="sd-card sd-kpi hb-kpi" href="{{ $item['url'] }}">

            <div class="sd-kpi-label">

                <span>{{ $item['label'] }}</span>

                <span class="sd-kpi-icon">

                    <x-icon name="indicator" />

                </span>

            </div>

            <div class="sd-kpi-value">

                {{ $item['formatted_value'] }}

                <small>{{ $item['unit'] }}</small>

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
            Informasi indikator akan ditampilkan
            setelah dikonfigurasi oleh admin.
        </p>

    </div>

    @endif

</section>

@endif

@if ($settings['show_chart'])

<section class="sd-section" aria-labelledby="trend-heading">

    <div class="sd-section-head">

        <div>

            <h2 id="trend-heading">
                Tren Indikator Strategis
            </h2>

            <p>
                Perkembangan statistik Provinsi Sulawesi Barat
            </p>

        </div>

        <a href="{{ route('indikator') }}" class="sd-text-link">

            Lihat indikator

            <span aria-hidden="true">↗</span>

        </a>

    </div>

    @if ($charts)

    <div class="sd-card hb-trend" x-data="homeTrend" data-home-trend="{{ json_encode([
            'charts' => $charts,
            'defaultSeries' => $defaultSeries,
            'chartYears' => $settings['chart_years'],
        ], JSON_THROW_ON_ERROR) }}">

        <div class="hb-trend-toolbar">

            <div class="hb-trend-copy">

                <h3 x-text="active?.label ?? ''"></h3>

                <p x-text="[
                    'Provinsi Sulawesi Barat',
                    active?.series_name,
                    active?.unit
                ].filter(Boolean).join(' · ')"></p>

            </div>

            <div class="hb-trend-filter">

                <x-stat-dropdown options="chartOptions" value="selected" select="setChart" label="Pilih indikator tren"
                    :initial="collect($charts)->firstWhere('id', $defaultSeries)['label'] ?? 'Pilih indikator'" />

            </div>

        </div>

        <div class="hb-trend-value" x-cloak>

            <strong x-text="
                active?.formatted_value ?? '—'
            "></strong>

            <span x-text="active?.unit ?? ''"></span>

        </div>

        <p class="hb-trend-period" x-text="active?.period_label ?? ''">

        </p>

        <div class="hb-chart-canvas" x-ref="canvas" role="img" aria-label="Grafik perkembangan indikator strategis">

        </div>

        <p class="hb-chart-error" x-show="error" x-text="error" x-cloak>

        </p>

        <div class="hb-trend-footer" x-cloak>

            <span>

                Sumber:

                <strong x-text="active?.source ?? '—'"></strong>

            </span>

            <a class="sd-text-link" x-bind:href="active?.url">

                Lihat tabel data

                <span aria-hidden="true">↗</span>

            </a>

        </div>

        <details class="hb-chart-details">

            <summary>Lihat nilai grafik</summary>

            <table class="hb-chart-table">

                <thead>

                    <tr>

                        <th scope="col">Tahun</th>

                        <th scope="col">Nilai</th>

                    </tr>

                </thead>

                <tbody>

                    <template x-for="(year, index) in active?.years ?? []" x-bind:key="year">

                        <tr>

                            <td x-text="year"></td>

                            <td x-text="format(active.values[index])"></td>

                        </tr>

                    </template>

                </tbody>

            </table>

        </details>

        <noscript>

            <p class="hb-chart-error">
                Aktifkan JavaScript untuk menampilkan grafik tren.
            </p>

        </noscript>

    </div>

    @else

    <div class="sd-card hb-empty">

        <x-icon name="indicator" />

        <strong>
            Grafik tren belum tersedia.
        </strong>

    </div>

    @endif

</section>

@endif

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
    'indikator',
    'Indikator Strategis',
    'Bandingkan capaian statistik antarwilayah.',
    'indicator',
    ],
    [
    'dashboard',
    'Dashboard Statistik',
    'Eksplorasi visualisasi statistik sosial.',
    'dashboard',
    ],
    [
    'kalender',
    'Kalender Kegiatan',
    'Pantau jadwal kegiatan dan tahapan survei.',
    'calendar',
    ],
    [
    'fenomena',
    'Fenomena Sosial',
    'Telusuri catatan dan konteks perubahan sosial.',
    'phenomenon',
    ],
    [
    'resources',
    'Data & Resources',
    'Akses publikasi, dataset, dan referensi.',
    'folder',
    ],
    ];
    @endphp

    <div class="sd-module-grid">

        @foreach ($modules as $module)

        <a href="{{ route($module[0]) }}" class="sd-card sd-module">

            <span class="sd-module-icon">

                <x-icon :name="$module[3]" />

            </span>

            <span class="sd-module-copy">

                <strong>{{ $module[1] }}</strong>

                <small>{{ $module[2] }}</small>

            </span>

            <span class="sd-module-arrow" aria-hidden="true">

                ↗

            </span>

        </a>

        @endforeach

    </div>

</section>

@endif

@if ($settings['show_calendar'] || $settings['show_phenomena'])

<div class="hb-information-grid">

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
                        ->translatedFormat('M') }}
                    </span>

                </div>

                <div class="hb-item-copy">

                    <strong>{{ $event->title }}</strong>

                    <small>{{ $event->dateLabel() }}</small>

                    @if ($event->location)

                    <p>{{ $event->location }}</p>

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

                    @if ($item['categories'])

                    <span class="hb-topic">
                        {{ $item['categories'][0] }}
                    </span>

                    @endif

                    <small>{{ $item['period'] }}</small>

                </div>

                <div class="hb-item-copy">

                    <strong>{{ $item['title'] }}</strong>

                    <small>
                        {{ implode(', ', $item['regions']) }}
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

                <strong>{{ $resource->title }}</strong>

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