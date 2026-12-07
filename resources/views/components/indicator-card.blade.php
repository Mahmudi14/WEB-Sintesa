@props([
'indicator',
'regions',
'years',
'latestYear',
'preview' => false,
])

@php
$series = array_values($indicator['series']);
$regions = array_values($regions);

$seriesCount = count($series);
$manySeries = $seriesCount > 3;
$visibleColumns = $manySeries ? 1 : max(1, $seriesCount);

$matrixClass = 'sic-matrix';

if ($visibleColumns === 1) {
$matrixClass .= ' is-horizontal';
} elseif ($visibleColumns === 2) {
$matrixClass .= ' is-double';
} elseif ($visibleColumns === 3) {
$matrixClass .= ' is-triple';
}

$availableYears = array_map(
'intval',
array_keys($indicator['values'])
);

sort($availableYears);

$cardLatest = $availableYears
? max($availableYears)
: $latestYear;

$yearOptions = $availableYears;

rsort($yearOptions, SORT_NUMERIC);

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

$seriesVisibility = static function ($index) use ($manySeries) {
return $manySeries
? 'selectedSeries === ' . $index
: 'true';
};

$unitLabel = $cardUnit === '%'
? 'Persen (%)'
: $cardUnit;

$spreadsheetUrl = trim(
$indicator['spreadsheet_url'] ?? ''
);

$hasSpreadsheet = filter_var(
$spreadsheetUrl,
FILTER_VALIDATE_URL
) && strtolower(
parse_url($spreadsheetUrl, PHP_URL_SCHEME) ?? ''
) === 'https';

$regionalNames = array_slice($regions, 1);
$chartValues = $indicator['values'];
$dialogId = $cardId . '-dialog';
@endphp


<article class="sic-card" x-data="indicatorCard" data-search="{{ $searchText }}"
    data-indicator-card="{{ $cardPayload }}" x-show="{{ $showCard }}" x-on:indicator-year.window="{{ $syncExpression }}"
    aria-labelledby="{{ $cardId }}-title">


    {{-- =========================================
    NORMAL CARD
    ========================================== --}}

    @include('components.indicator-card-content', [
    'expanded' => false,
    'contentId' => $cardId,
    ])


    {{-- =========================================
    EXPANDED CARD / LIGHTBOX
    ========================================== --}}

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