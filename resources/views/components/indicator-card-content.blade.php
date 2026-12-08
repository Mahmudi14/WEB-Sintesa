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

    <div class="sic-control-information">

        <span class="sic-control-label">
            Tahun Data
        </span>

    </div>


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


{{-- =========================================
STATISTICAL DATA
========================================== --}}


<div class="sic-chart-area">

    <div class="sic-chart-content" x-bind:class="!hasData ? 'is-unavailable' : ''"
        x-bind:aria-hidden="(!hasData).toString()" x-bind:inert="!hasData">

        @foreach ($chartValues as $year => $rows)

        <div class="sic-data {{ $wideMatrix ? 'is-wide' : '' }}" x-cloak x-show="displayYear === '{{ $year }}'">



            {{-- =================================
            PROVINCE SUMMARY
            FOR 1–4 SERIES
            ================================== --}}

            @unless ($wideMatrix)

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


                <div class="sic-province-grid" style="--sic-columns: {{ $provinceColumns }};">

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

            @endunless


            {{-- =================================
            RESPONSIVE MATRIX CHART
            ================================== --}}

            <div class="sic-chart-scroll" tabindex="0" role="region"
                aria-label="Grafik {{ $cardTitle }} tahun {{ $year }}">

                <table class="{{ $matrixClass }}" style="--sic-table-min: {{ $tableMinWidth }}px;">

                    <caption class="sic-sr-only">

                        {{ $cardTitle }},
                        tahun {{ $year }},
                        satuan {{ $unitLabel }}

                    </caption>


                    {{-- TABLE HEADER --}}

                    <thead>

                        <tr>

                            <th scope="col" class="sic-region-col">

                                {{ $wideMatrix ? 'Wilayah' : 'Kabupaten' }}

                            </th>

                            @foreach ($series as $item)

                            <th scope="col">

                                <div class="sic-series-head">

                                    <i style="--sic-color: {{ $item['color'] }};"></i>

                                    <span>
                                        {{ $item['name'] }}
                                    </span>

                                </div>

                            </th>

                            @endforeach

                        </tr>

                    </thead>


                    {{-- TABLE BODY --}}

                    <tbody>

                        @foreach ($tableRegions as $regionIndex => $region)

                        @php

                        $dataIndex = $regionIndex + $rowOffset;

                        $isProvince = $wideMatrix
                        && $dataIndex === 0;

                        $rowClass = $isProvince
                        ? 'sic-province-row'
                        : '';

                        @endphp

                        <tr class="{{ $rowClass }}">

                            <th scope="row" class="sic-region-name">

                                {{ $region }}

                            </th>


                            @foreach ($series as $index => $item)

                            @php

                            $value = $rows[$dataIndex][$index]
                            ?? null;

                            $width = $barWidth($value);

                            $formattedValue = $format($value);

                            $tooltip = $region . ' · '
                            . $item['name'] . ': '
                            . ($value === null
                            ? 'Nilai belum tersedia'
                            : $formattedValue . ' ' . $cardUnit);

                            @endphp

                            <td title="{{ $tooltip }}">

                                <div class="sic-cell">

                                    <span class="sic-cell-value">

                                        {{ $formattedValue }}

                                    </span>

                                    <div class="sic-track" aria-hidden="true">

                                        <div class="sic-fill"
                                            style="--sic-color: {{ $item['color'] }}; width: {{ $width }}%;">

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

        </div>


        @endforeach

    </div>


    {{-- =====================================
    EMPTY STATE
    ====================================== --}}

    <div class="sic-empty" x-cloak x-show="!hasData" role="status">

        <x-icon name="indicator" />

        <strong>
            Data tidak tersedia
        </strong>

        <p>
            Belum terdapat data untuk tahun
            <span x-text="selectedYear"></span>.
        </p>

    </div>

</div>


{{-- =========================================
CARD FOOTER
========================================== --}}

<footer class="sic-footer">

    {{-- DATA INFORMATION --}}

    <div class="sic-footnote">

        <span>
            Satuan: {{ $unitLabel }}
        </span>

        <span>
            Sumber: {{ $indicator['source'] ?? '—' }}
        </span>

    </div>


    {{-- CARD ACTIONS --}}

    <div class="sic-actions">


        {{-- OPTIONAL EXTERNAL SPREADSHEET --}}

        @if ($hasSpreadsheet)

        <a class="sic-data-link sic-spreadsheet-link" href="{{ $spreadsheetUrl }}" target="_blank"
            rel="noopener noreferrer" aria-label="Buka spreadsheet {{ $cardTitle }}">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">

                <path d="M13 5h6v6M19 5l-9 9" />

                <path d="M19 13v6H5V5h6" />

            </svg>

            <span>Spreadsheet</span>

        </a>

        @endif


        {{-- PUBLIC SERIES DATA --}}

        @unless ($preview)

        <a class="sic-data-link sic-series-link" href="{{ route(
                    'indikator.data',
                    ['indicator' => $indicator['id']]
                ) }}" aria-label="Lihat data seri {{ $cardTitle }}">

            <x-icon name="table" />

            <span>Data Seri</span>

        </a>

        @endunless

    </div>

</footer>