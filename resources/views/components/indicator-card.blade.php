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
| ADAPTIVE CHART CONFIGURATION
|--------------------------------------------------------------------------
*/

$series = array_values($indicator['series']);

$regions = array_values($regions);

$seriesCount = count($series);

$groupedChart = $seriesCount >= 5;

$visibleColumns = max(1, $seriesCount);

$provinceColumns = $groupedChart
? 3
: $visibleColumns;

$provinceClass = 'sic-province-grid';

if ($seriesCount === 4) {
$provinceClass .= ' is-four';
}

if ($groupedChart) {
$provinceClass .= ' is-grouped';
}

$matrixClass = 'sic-matrix';

switch ($seriesCount) {

case 1:
$matrixClass .= ' is-horizontal';
break;

case 2:
$matrixClass .= ' is-double';
break;

case 3:
$matrixClass .= ' is-triple';
break;

case 4:
$matrixClass .= ' is-quad';
break;
}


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

$yearOptions = $availableYears;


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
'years' => $yearOptions,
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
| SPREADSHEET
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

$regionalNames = array_slice($regions, 1);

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


    {{-- EXPANDED CARD / LIGHTBOX --}}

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