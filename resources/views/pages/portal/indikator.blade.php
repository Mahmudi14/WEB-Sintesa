@extends('pages.layout.app')

@section('title', 'Indikator Strategis')

@section('content')
@php
$searchIndex = array_map(fn ($item) => strtolower($item['name'].' '.$item['short'].' '.$item['category']), $indicators);
@endphp

<section class="si-page" x-data="indicatorPage"
    data-indicator-page="{{ json_encode(['years' => array_values($years), 'latestYear' => $latestYear, 'catalog' => $searchIndex], JSON_THROW_ON_ERROR) }}">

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
                Pantau capaian statistik sosial dan bandingkan
                kondisi antarwilayah dalam satu tampilan.
            </p>

        </div>

        {{-- Indicator Summary --}}
        <div class="si-heading-summary">

            <div class="si-summary-icon">
                <x-icon name="indicator" />
            </div>

            <div class="si-summary-content">

                <strong x-text="String(count).padStart(2, '0')">
                    {{ str_pad(count($indicators), 2, '0', STR_PAD_LEFT) }}
                </strong>

                <span>Indikator ditampilkan</span>

            </div>

        </div>

    </header>


    <div class="si-toolbar">
        <label class="si-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <circle cx="10.8" cy="10.8" r="6.8" />
                <path d="m16 16 4 4" />
            </svg>
            <input type="search" x-model="query" placeholder="Cari nama atau kategori indikator..."
                aria-label="Cari indikator">
        </label>
        <div class="si-global-control">
            <span>Tahun</span>
            <x-stat-dropdown options="globalOptions" value="globalYear" select="setGlobalYear"
                label="Tahun seluruh indikator" :initial="$latestYear" :calendar="true" :compact="true" />

            <button type="button" class="si-sync" x-on:click="synchronizeWithFeedback()"
                x-bind:data-synced="syncFeedback ? 'true' : 'false'" title="Samakan tahun semua indikator"
                aria-label="Samakan tahun semua indikator">

                {{-- Synchronize Icon --}}
                <svg x-show="!syncFeedback" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 7v5h-5M4 17v-5h5" />
                    <path d="M6.2 7a7 7 0 0 1 11.5-1L20 9
                 M4 15l2.3 3A7 7 0 0 0 18 17" />
                </svg>

                {{-- Success Icon --}}
                <svg x-cloak x-show="syncFeedback" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m5 12 4 4L19 6" />
                </svg>

                <span x-text="syncFeedback ? 'Tersinkron' : 'Sinkronkan'">
                    Sinkronkan
                </span>

            </button>

            <div class="si-sr-only" role="status"
                x-text="syncFeedback ? 'Tahun seluruh indikator telah disamakan.' : ''"></div>

        </div>
    </div>
    <div class="si-grid mt-4">
        @foreach ($indicators as $indicator)
        @php
        $availableYears = array_map('intval', array_keys($indicator['values']));
        sort($availableYears);
        $cardLatest = count($availableYears) ? max($availableYears) : $latestYear;
        $searchText = strtolower($indicator['name'].' '.$indicator['short'].' '.$indicator['category']);
        $format = fn ($value) => $value === null ? '—' : number_format($value, $indicator['decimals'], ',', '.');
        @endphp
        <article class="si-card" data-search="{{ $searchText }}" x-show="matches($el.dataset.search)"
            x-data="indicatorCard"
            data-indicator-card="{{ json_encode(['latest' => $cardLatest, 'available' => $availableYears, 'years' => array_merge($years, $availableYears)], JSON_THROW_ON_ERROR) }}"
            x-on:indicator-year.window="setYear($event.detail)" aria-labelledby="si-title-{{ $indicator['id'] }}">
            <header class="si-card-head">
                <div class="si-card-heading">
                    <div class="si-category"><span></span>{{ $indicator['category'] }}</div>
                    <h2 id="si-title-{{ $indicator['id'] }}">{{ $indicator['name'] }}</h2>
                </div>
                <span class="si-code">{{ $indicator['short'] }}</span>
            </header>
            <div class="si-card-controls">
                <span>{{ $indicator['period'] === 'Tahunan' ? 'Periode tahunan' : 'Periode '.$indicator['period']
                    }}</span>
                <x-stat-dropdown options="cardOptions" value="selectedYear" select="setYear"
                    :label="'Tahun '.$indicator['name']" :initial="$cardLatest" :calendar="true" :compact="true" />
            </div>

            @foreach ($indicator['values'] as $year => $rows)
            <div class="si-card-data" x-show="selectedYear === '{{ $year }}'" @if ((int) $year !==$cardLatest) x-cloak
                @endif>
                <div class="si-province">
                    <div class="si-province-label"><span>Provinsi Sulawesi Barat</span><svg viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 19V5m0 14h16M8 15l4-4 3 2 5-6" />
                        </svg></div>
                    <div class="si-province-grid" style="--series-count: {{ count($indicator['series']) }}">
                        @foreach ($indicator['series'] as $i => $series)
                        <div class="si-province-stat">
                            <div class="si-prov-number">{{ $format($rows[0][$i] ?? null) }}<small>{{ $indicator['unit']
                                    }}</small></div>
                            <div class="si-series-label"><i style="--series-color: {{ $series['color'] }}"></i>{{
                                $series['name'] }}</div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="si-chart" role="group" aria-label="Perbandingan kabupaten tahun {{ $year }}">
                    <div class="si-chart-head"><span>Kabupaten</span><span>Nilai ({{ $indicator['unit'] }})</span></div>
                    @foreach (array_slice($regions, 1) as $r => $region)
                    <div class="si-region-row {{ count($indicator['series']) === 1 ? 'si-single' : '' }}">
                        <div class="si-region-name">{{ $region }}</div>
                        <div class="si-bars">
                            @foreach ($indicator['series'] as $i => $series)
                            @php
                            $value = $rows[$r + 1][$i] ?? null;
                            $width = $value === null ? 0 : max(0, min(100, ($indicator['scale'] > 0 ? $value /
                            $indicator['scale'] * 100 : 0)));
                            @endphp
                            <div class="si-bar-row"
                                title="{{ $region }} · {{ $series['name'] }}: {{ $format($value) }} {{ $indicator['unit'] }}">
                                <span class="si-sr-only">{{ $series['name'] }}:</span>
                                <div class="si-track" aria-hidden="true">
                                    <div class="si-fill"
                                        style="--bar-width: {{ $width }}%; --series-color: {{ $series['color'] }}">
                                    </div>
                                </div>
                                <span class="si-value">{{ $format($value) }}</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                    <div class="si-axis" aria-hidden="true">
                        <span></span>
                        <div><span>0</span><span>{{ number_format($indicator['scale'] / 2, $indicator['scale'] % 2 ? 1 :
                                0, ',', '.') }}</span><span>{{ $indicator['scale'] }}</span></div><span></span>
                    </div>
                </div>
            </div>
            @endforeach
            <div class="si-no-period" x-cloak x-show="!hasData">Data untuk tahun tersebut belum tersedia.</div>
            <footer class="si-card-foot">
                <div class="si-legend" aria-label="Legenda">
                    @foreach ($indicator['series'] as $series)
                    <span><i style="--series-color: {{ $series['color'] }}"></i>{{ $series['name'] }}</span>
                    @endforeach
                </div>
                <div class="si-footnote"><span>Satuan: {{ $indicator['unit'] === '%' ? 'Persen (%)' : $indicator['unit']
                        }}</span><span>{{ $indicator['period'] !== 'Tahunan' ? $indicator['period'].' ' : '' }}<span
                            x-text="selectedYear">{{ $cardLatest }}</span></span></div>
            </footer>
        </article>
        @endforeach
    </div>
    <div class="si-empty" x-cloak x-show="count === 0"><strong>Indikator tidak ditemukan</strong>
        <p>Coba gunakan kata kunci lainnya.</p><button type="button" x-on:click="query = ''">Hapus pencarian</button>
    </div>
</section>
@endsection