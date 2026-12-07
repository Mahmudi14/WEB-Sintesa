{{-- =========================================
SHARED INDICATOR CARD CONTENT
========================================== --}}

<header class="sic-header">

    <div class="sic-heading">

        <div class="sic-category">

            <i></i>

            {{ $indicator['category'] }}

        </div>

        <h2 id="{{ $contentId }}-title">
            {{ $cardTitle }}
        </h2>

    </div>

    <span class="sic-code">
        {{ $indicator['short'] }}
    </span>

</header>


{{-- =========================================
YEAR AND CHART CONTROLS
========================================== --}}

<div class="sic-controls">

    <span class="sic-control-label">
        Tahun Data
    </span>

    <div class="sic-control-actions">

        @if ($preview || $expanded)

        <span class="sic-fixed-year">

            <x-icon name="calendar" />

            <span x-text="selectedYear">
                {{ $cardLatest }}
            </span>

        </span>

        @else

        <x-stat-dropdown options="cardOptions" value="selectedYear" select="setYear" :label="'Tahun '.$cardTitle"
            :initial="$cardLatest" :calendar="true" :compact="true" />

        @endif


        @if ($expanded)

        <button type="button" class="sic-expand" title="Tutup grafik" aria-label="Tutup grafik" autofocus
            x-on:click="$refs.chartDialog.close()">

            <x-icon name="close" />

        </button>

        @else

        <button type="button" class="sic-expand" title="Perbesar grafik" aria-label="Perbesar grafik {{ $cardTitle }}"
            x-bind:disabled="!hasData" x-on:click="$refs.chartDialog.showModal()">

            <x-icon name="maximize" />

        </button>

        @endif

    </div>

</div>


{{-- GLOBAL YEAR INFORMATION --}}

@if (!$preview && !$expanded)

<div class="sic-year-notice" x-cloak x-show="unavailableYear">

    <span>

        Data tahun
        <strong x-text="unavailableYear"></strong>
        belum tersedia.

        Menampilkan tahun
        <strong x-text="selectedYear"></strong>.

    </span>

</div>

@endif


{{-- =========================================
STATISTICAL DATA
========================================== --}}

@foreach ($chartValues as $year => $rows)

<div class="sic-data" x-cloak x-show="selectedYear === '{{ $year }}'">


    {{-- =================================
    PROVINCE SUMMARY
    ================================== --}}

    <section class="sic-province">

        <div class="sic-province-head">

            <span>
                {{ $regions[0] ?? 'Provinsi Sulawesi Barat' }}
            </span>

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">

                <path d="M4 19V5m0 14h16M8 15l4-4 3 2 5-6" />

            </svg>

        </div>


        <div class="{{ $provinceClass }}" style="--sic-columns: {{ $provinceColumns }};">

            @foreach ($series as $index => $item)

            @php
            $provinceValue = $rows[0][$index] ?? null;
            @endphp

            <div class="sic-province-stat">

                <div class="sic-province-value">

                    {{ $format($provinceValue) }}

                    @if ($provinceValue !== null)

                    <small>{{ $cardUnit }}</small>

                    @endif

                </div>

                <div class="sic-province-series">

                    <i style="--sic-color: {{ $item['color'] }};"></i>

                    <span>{{ $item['name'] }}</span>

                </div>

            </div>

            @endforeach

        </div>

    </section>


    {{-- =================================
    GROUPED CHART: 5–10 SERIES
    ================================== --}}

    @if ($groupedChart)

    <div class="sic-grouped-chart" role="group"
        aria-label="Perbandingan antarwilayah {{ $cardTitle }} tahun {{ $year }}">

        @foreach ($regionalNames as $regionIndex => $region)

        <section class="sic-grouped-region">

            <h3 class="sic-grouped-region-name">
                {{ $region }}
            </h3>

            <div class="sic-grouped-series">

                @foreach ($series as $index => $item)

                @php

                $value = $rows[$regionIndex + 1][$index]
                ?? null;

                $width = $barWidth($value);

                $formattedValue = $format($value);

                $tooltip = $region . ' · '
                . $item['name'] . ': '
                . $formattedValue . ' '
                . $cardUnit;

                @endphp

                <div class="sic-grouped-row" title="{{ $tooltip }}">

                    {{-- SERIES NAME --}}

                    <div class="sic-grouped-label">

                        <i style="--sic-color: {{ $item['color'] }};"></i>

                        <span>{{ $item['name'] }}</span>

                    </div>


                    {{-- BAR --}}

                    <div class="sic-track" aria-hidden="true">

                        <div class="sic-fill" style="--sic-color: {{ $item['color'] }}; width: {{ $width }}%;">

                        </div>

                    </div>


                    {{-- VALUE --}}

                    <span class="sic-grouped-value">
                        {{ $formattedValue }}
                    </span>

                </div>

                @endforeach

            </div>

        </section>

        @endforeach

    </div>


    {{-- =================================
    MATRIX CHART: 1–4 SERIES
    ================================== --}}

    @else

    <div class="sic-chart-scroll" tabindex="0" role="region" aria-label="Grafik {{ $cardTitle }} tahun {{ $year }}">

        <table class="{{ $matrixClass }}">

            <caption class="sic-sr-only">

                {{ $cardTitle }},
                tahun {{ $year }},
                satuan {{ $unitLabel }}

            </caption>


            {{-- TABLE HEADER --}}

            <thead>

                <tr>

                    <th scope="col" class="sic-region-col">

                        Kabupaten

                    </th>

                    @foreach ($series as $item)

                    <th scope="col">

                        <div class="sic-series-head">

                            <i style="--sic-color: {{ $item['color'] }};"></i>

                            <span>{{ $item['name'] }}</span>

                        </div>

                    </th>

                    @endforeach

                </tr>

            </thead>


            {{-- TABLE BODY --}}

            <tbody>

                @foreach ($regionalNames as $regionIndex => $region)

                <tr>

                    <th scope="row" class="sic-region-name">

                        {{ $region }}

                    </th>

                    @foreach ($series as $index => $item)

                    @php

                    $value = $rows[$regionIndex + 1][$index]
                    ?? null;

                    $width = $barWidth($value);

                    $formattedValue = $format($value);

                    $tooltip = $region . ' · '
                    . $item['name'] . ': '
                    . $formattedValue . ' '
                    . $cardUnit;

                    @endphp

                    <td title="{{ $tooltip }}">

                        <div class="sic-cell">

                            <span class="sic-cell-value">
                                {{ $formattedValue }}
                            </span>

                            <div class="sic-track" aria-hidden="true">

                                <div class="sic-fill" style="--sic-color: {{ $item['color'] }}; width: {{ $width }}%;">

                                </div>

                            </div>

                        </div>

                    </td>

                    @endforeach

                </tr>

                @endforeach

            </tbody>

        </table>

    </div>

    @endif

</div>

@endforeach


{{-- =========================================
EMPTY STATE
========================================== --}}

<div class="sic-empty" x-cloak x-show="!hasData">

    <x-icon name="indicator" />

    <strong>Data belum tersedia</strong>

    <p>
        Belum terdapat data untuk tahun yang dipilih.
    </p>

</div>


{{-- =========================================
CARD FOOTER
========================================== --}}

<footer class="sic-footer">

    <div class="sic-footnote">

        <span>
            Satuan: {{ $unitLabel }}
        </span>

        <span>
            Sumber: {{ $indicator['source'] ?? '—' }}
        </span>

    </div>

    <div class="sic-actions">

        @if ($hasSpreadsheet)

        <a class="sic-data-link" href="{{ $spreadsheetUrl }}" target="_blank" rel="noopener noreferrer"
            aria-label="Lihat data {{ $cardTitle }}">

            <x-icon name="table" />

            <span>Lihat Data</span>

            <svg class="sic-external" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                <path d="M13 5h6v6M19 5l-9 9" />

                <path d="M19 13v6H5V5h6" />

            </svg>

        </a>

        @else

        <span class="sic-data-link is-disabled" aria-disabled="true">

            <x-icon name="table" />

            Link Belum Tersedia

        </span>

        @endif

    </div>

</footer>