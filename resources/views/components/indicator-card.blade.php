@props([
'indicator',
'regions',
'years',
'latestYear',
'preview' => false,
])

@php

/*
|--------------------------------------------------------------------------
| CHART CONFIGURATION
|--------------------------------------------------------------------------
*/

$series = array_values($indicator['series']);

$regions = array_values($regions);

$seriesCount = count($series);

$wideMatrix = $seriesCount >= 5;

$provinceColumns = max(1, $seriesCount);

$matrixClass = match ($seriesCount) {
1 => 'sic-matrix is-horizontal',
2 => 'sic-matrix is-double',
3 => 'sic-matrix is-triple',
4 => 'sic-matrix is-quad',
default => 'sic-matrix is-wide',
};


/*
|--------------------------------------------------------------------------
| TABLE WIDTH AND REGIONS
|--------------------------------------------------------------------------
*/

$tableMinWidth = $wideMatrix
? 144 + ($seriesCount * 112)
: 0;

$tableRegions = $wideMatrix
? $regions
: array_slice($regions, 1);

$rowOffset = $wideMatrix ? 0 : 1;


/*
|--------------------------------------------------------------------------
| AVAILABLE YEARS
|--------------------------------------------------------------------------
*/

$availableYears = array_map(
'intval',
array_keys($indicator['values'])
);

rsort($availableYears, SORT_NUMERIC);

$cardLatest = $availableYears
? max($availableYears)
: $latestYear;


/*
|--------------------------------------------------------------------------
| CARD IDENTITY
|--------------------------------------------------------------------------
*/

$cardId = ($preview ? 'preview-' : 'indicator-')
. $indicator['id'];

$cardTitle = $indicator['name'];

$cardUnit = $indicator['unit'];

$searchText = strtolower(
$indicator['name'] . ' ' .
$indicator['short'] . ' ' .
$indicator['category']
);

$cardPayload = json_encode([
'latest' => $cardLatest,
'available' => $availableYears,
'years' => $availableYears,
], JSON_THROW_ON_ERROR);

$showCard = $preview
? 'true'
: 'matches($el.dataset.search)';

$syncExpression = $preview
? 'void 0'
: 'syncYear($event.detail)';


/*
|--------------------------------------------------------------------------
| NUMBER FORMAT
|--------------------------------------------------------------------------
*/

$decimals = max(
0,
min(6, (int) ($indicator['decimals'] ?? 2))
);

$format = static function ($value) use ($decimals) {

if ($value === null) {
return '—';
}

return number_format(
(float) $value,
$decimals,
',',
'.'
);
};


/*
|--------------------------------------------------------------------------
| CHART SCALE
|--------------------------------------------------------------------------
*/

$scale = max(
1,
(float) ($indicator['scale'] ?? 1)
);

$barWidth = static function ($value) use ($scale) {

if ($value === null) {
return 0;
}

return max(
0,
min(100, (float) $value / $scale * 100)
);
};


/*
|--------------------------------------------------------------------------
| UNIT LABEL
|--------------------------------------------------------------------------
*/

$unitLabel = $cardUnit === '%'
? 'Persen (%)'
: $cardUnit;


/*
|--------------------------------------------------------------------------
| OPTIONAL SPREADSHEET LINK
|--------------------------------------------------------------------------
*/

$spreadsheetUrl = trim(
$indicator['spreadsheet_url'] ?? ''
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


/*
|--------------------------------------------------------------------------
| CHART DATA
|--------------------------------------------------------------------------
*/

$chartValues = $indicator['values'];

@endphp


<article class="sic-card" x-data="indicatorCard" data-search="{{ $searchText }}"
    data-indicator-card="{{ $cardPayload }}" x-show="{{ $showCard }}" x-on:indicator-year.window="{{ $syncExpression }}"
    aria-labelledby="{{ $cardId }}-title">


    {{-- NORMAL CARD --}}

    @include('components.indicator-card-content', [
    'expanded' => false,
    'contentId' => $cardId,
    ])


    {{-- EXPANDED CARD --}}

    <dialog class="sic-lightbox" x-ref="chartDialog" aria-labelledby="{{ $cardId }}-expanded-title"
        x-on:click.self="$el.close()">

        <div class="sic-card sic-card-expanded">

            @include('components.indicator-card-content', [
            'expanded' => true,
            'contentId' => $cardId . '-expanded',
            ])

        </div>

    </dialog>

</article>