@extends('pages.layout.app')

@section('title', 'Data Seri Indikator')

@section('content')

@php

/*
|--------------------------------------------------------------------------
| DATA CONFIGURATION
|--------------------------------------------------------------------------
*/

$unitLabel = $indicator->unit === '%'
? 'Persen (%)'
: $indicator->unit;

$totalRows = count($displayYears)
* count($regions);

$tableMinWidth = 240
+ (count($series) * 115);


/*
|--------------------------------------------------------------------------
| NUMBER FORMAT
|--------------------------------------------------------------------------
*/

$format = static function ($value) {

if ($value === null) {
return '—';
}

[$whole, $decimal] = array_pad(
explode('.', (string) $value, 2),
2,
''
);

$whole = preg_replace(
'/\B(?=(\d{3})+(?!\d))/',
'.',
$whole
);

$decimal = str_pad(
rtrim($decimal, '0'),
2,
'0'
);

return $whole . ',' . $decimal;
};


/*
|--------------------------------------------------------------------------
| YEAR FILTER OPTIONS
|--------------------------------------------------------------------------
*/

$selectedYear = $selectedYear ?? '';

$filterOptions = array_merge(

[
[
'value' => '',
'label' => 'Semua Tahun',
'note' => '',
],
],

array_map(
fn ($year) => [
'value' => (string) $year,
'label' => (string) $year,
'note' => '',
],
$years
)
);

$filterLabel = $selectedYear === ''
? 'Semua Tahun'
: (string) $selectedYear;


/*
|--------------------------------------------------------------------------
| DOWNLOAD LINK
|--------------------------------------------------------------------------
*/

$downloadParams = [
'indicator' => $indicator->id,
];

if ($selectedYear !== '') {

$downloadParams['year'] = $selectedYear;
}

$downloadUrl = route(
'indikator.download',
$downloadParams
);


/*
|--------------------------------------------------------------------------
| OPTIONAL SPREADSHEET LINK
|--------------------------------------------------------------------------
*/

$spreadsheetUrl = trim(
$indicator->spreadsheet_url ?? ''
);

$hasSpreadsheet = filter_var(
$spreadsheetUrl,
FILTER_VALIDATE_URL
) && strtolower(
parse_url(
$spreadsheetUrl,
PHP_URL_SCHEME
) ?? ''
) === 'https';

@endphp


<section class="si-page sid-page">


    {{-- =====================================
    BACK NAVIGATION
    ====================================== --}}

    <a class="sid-back" href="{{ route('indikator') }}">

        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">

            <path d="m12 19-7-7 7-7M5 12h14" />

        </svg>

        Kembali ke Indikator Strategis

    </a>


    {{-- =====================================
    PAGE HEADER
    ====================================== --}}

    <header class="si-heading">

        <div class="si-heading-content">

            <p class="si-kicker">

                <span></span>

                {{ $indicator->category }}
                /
                {{ $indicator->short }}

            </p>

            <h1>
                {{ $indicator->name }}<span>.</span>
            </h1>

            <p class="si-intro">

                Data seri statistik menurut wilayah
                dan tahun di Provinsi Sulawesi Barat.

            </p>

        </div>

    </header>


    {{-- =====================================
    DATA PANEL
    ====================================== --}}

    <article class="sid-panel">


        {{-- =================================
        TABLE HEADER AND FILTER
        ================================== --}}

        <header class="sid-panel-header">


            {{-- TABLE TITLE --}}

            <div class="sid-panel-title">

                <h2>Data Statistik</h2>

                <p>
                    {{ number_format($totalRows, 0, ',', '.') }}
                    baris data
                </p>

            </div>


            {{-- CUSTOM YEAR FILTER --}}

            <form class="sid-filter" method="GET" action="{{ route('indikator.data', $indicator) }}" data-year-options="{{ json_encode(
                    $filterOptions,
                    JSON_THROW_ON_ERROR
                ) }}" data-selected-year="{{ $selectedYear }}" x-data="{

                    yearOptions: [],

                    selectedYear: '',

                    init() {

                        this.yearOptions = JSON.parse(
                            this.$el.dataset.yearOptions
                        );

                        this.selectedYear =
                            this.$el.dataset.selectedYear;

                    },

                    setYear(value) {

                        this.selectedYear = String(value);

                        this.$refs.yearInput.value =
                            this.selectedYear;

                        this.$refs.yearInput.form.requestSubmit();

                    }

                }">

                <input type="hidden" name="year" x-ref="yearInput" value="{{ $selectedYear }}">

                <span class="sid-filter-label">
                    Tahun
                </span>

                <x-stat-dropdown options="yearOptions" value="selectedYear" select="setYear" label="Filter tahun data"
                    :initial="$filterLabel" :calendar="true" :compact="true" />

            </form>

        </header>


        {{-- =================================
        DATA TABLE
        ================================== --}}

        @if (
        count($displayYears) > 0 &&
        count($series) > 0
        )

        <div class="sid-table-scroll" tabindex="0" role="region" aria-label="Tabel data {{ $indicator->name }}">

            <table class="sid-table" style="--sid-table-min: {{ $tableMinWidth }}px;">

                <caption class="si-sr-only">

                    Data {{ $indicator->name }},
                    menurut wilayah dan tahun.

                </caption>


                {{-- =========================
                COLUMN HEADERS
                ========================== --}}

                <thead>

                    <tr>

                        <th scope="col" class="sid-region-col">

                            Wilayah

                        </th>

                        <th scope="col" class="sid-year-col">

                            Tahun

                        </th>


                        @foreach ($series as $item)

                        <th scope="col">

                            <div class="sid-series-name">

                                <i style="--sid-color: {{ $item->color }};"></i>

                                <span>
                                    {{ $item->name }}
                                </span>

                            </div>

                        </th>

                        @endforeach

                    </tr>

                </thead>


                {{-- =========================
                TABLE BODY
                ========================== --}}

                <tbody>

                    @foreach ($displayYears as $year)

                    @php

                    /*
                    |--------------------------------------------------------------------------
                    | YEAR GROUP COLOR
                    |--------------------------------------------------------------------------
                    */

                    $yearIndex = array_search(
                    $year,
                    $years
                    );

                    $yearTone = 'sid-year-tone-'
                    . ((int) $yearIndex % 4);

                    @endphp


                    @foreach ($regions as $region)

                    @php

                    $rowClass = 'sid-year-row '
                    . $yearTone;

                    if ($region->is_province) {

                    $rowClass .= ' sid-province-row';
                    }

                    @endphp

                    <tr class="{{ $rowClass }}">


                        {{-- REGION --}}

                        <th scope="row" class="sid-region-name">

                            {{ $region->name }}

                        </th>


                        {{-- YEAR --}}

                        <td class="sid-year-value">

                            {{ $year }}

                        </td>


                        {{-- SERIES VALUES --}}

                        @foreach ($series as $item)

                        @php

                        $value = $values[$year]
                        [$region->id]
                        [$item->id]
                        ?? null;

                        @endphp

                        <td class="sid-number">

                            {{ $format($value) }}

                        </td>

                        @endforeach

                    </tr>

                    @endforeach

                    @endforeach

                </tbody>

            </table>

        </div>


        {{-- =================================
        EMPTY STATE
        ================================== --}}

        @else

        <div class="sid-empty">

            <x-icon name="table" />

            <strong>
                Data tidak tersedia
            </strong>

            <p>
                Belum terdapat nilai statistik
                untuk indikator ini.
            </p>

        </div>

        @endif


        {{-- =================================
        TABLE FOOTER
        ================================== --}}

        <footer class="sid-panel-footer">


            {{-- DATA INFORMATION --}}

            <div class="sid-footer-info">

                <span class="sid-row-count">

                    Menampilkan
                    {{ number_format($totalRows, 0, ',', '.') }}
                    baris data

                </span>

                <span>

                    Satuan: {{ $unitLabel }}

                </span>

                <span>

                    Sumber: {{ $indicator->source ?? '—' }}

                </span>

            </div>


            {{-- =============================
            FOOTER ACTION BUTTONS
            ============================== --}}

            <div class="sid-action-buttons">


                {{-- OPTIONAL SPREADSHEET --}}

                @if ($hasSpreadsheet)

                <a class="sid-btn sid-btn-outline" href="{{ $spreadsheetUrl }}" target="_blank"
                    rel="noopener noreferrer" title="Buka spreadsheet sumber">

                    <x-icon name="table" />

                    <span>Spreadsheet</span>

                    <svg class="sid-external-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                        <path d="M13 5h6v6M19 5l-9 9" />

                        <path d="M19 13v6H5V5h6" />

                    </svg>

                </a>

                @endif


                {{-- DOWNLOAD XLSX --}}

                @if (!empty($displayYears) && !empty($series))

                <a class="sid-btn sid-btn-primary" href="{{ $downloadUrl }}" title="Unduh data dalam format Excel">

                    <x-icon name="download" />

                    <span>Unduh XLSX</span>

                </a>

                @endif

            </div>

        </footer>

    </article>


    {{-- =====================================
    INDICATOR DESCRIPTION
    ====================================== --}}

    @if ($indicator->description)

    <article class="sid-description">

        <h2>Deskripsi Indikator</h2>

        <p>
            {{ $indicator->description }}
        </p>

    </article>

    @endif

</section>

@endsection