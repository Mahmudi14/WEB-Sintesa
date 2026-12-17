<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\DataResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HomeService
{
    private const SECTIONS = [
        'show_featured',
        'show_chart',
        'show_modules',
        'show_calendar',
        'show_phenomena',
        'show_resources',
    ];

    public function __construct(
        protected PhenomenonService $phenomenonService,
        protected HomeDashboardChartService $dashboardCharts
    ) {}

    /* =====================================================
       ADMIN DATA
       ===================================================== */

    public function getAdminData(): array
    {
        $settings = $this->settings();

        $featured = $this->selections()
            ->where('type', 'featured')
            ->map(fn($item) => $this->formItem($item))
            ->values()
            ->all();

        $catalog = $this->seriesCatalog();

        $charts = $this->dashboardCharts->selections();

        $dashboardCatalog = $this->dashboardCharts->catalog();

        return compact(
            'settings',
            'featured',
            'catalog',
            'charts',
            'dashboardCatalog'
        );
    }

    /* =====================================================
       PORTAL DATA
       ===================================================== */

    public function getPortalData(): array
    {
        $settings = $this->settings();

        $selections = $settings['show_featured']
            ? $this->selections()
            ->where('type', 'featured')
            : collect();

        $catalog = collect(
            $this->seriesCatalog(
                $selections
                    ->pluck('indicator_series_id')
                    ->unique()
                    ->all()
            )
        )->keyBy('id');

        $featured = $selections
            ->map(function ($selection) use ($catalog) {
                $item = $catalog->get(
                    (string) $selection->indicator_series_id
                );

                if (!$item) {
                    return null;
                }

                return [
                    ...$item,

                    'type' => 'featured',

                    'label' => $selection->label
                        ?: $item['name'],

                    'is_default' => false,
                ];
            })
            ->filter()
            ->values()
            ->all();

        $charts = $settings['show_chart']
            ? $this->dashboardCharts->portalCharts()
            : [];

        $events = $settings['show_calendar']
            ? $this->upcomingEvents()
            : collect();

        $phenomena = $settings['show_phenomena']
            ? $this->phenomenonService->getLatest(3)
            : [];

        $resources = $settings['show_resources']
            ? DataResource::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            : collect();

        return compact(
            'settings',
            'featured',
            'charts',
            'events',
            'phenomena',
            'resources'
        );
    }

    public function update(array $data): void
    {
        switch ($data['_section'] ?? null) {
            case 'featured':
                $this->updateFeatured(
                    $data['featured']
                );
                break;

            case 'charts':
                $this->dashboardCharts->update(
                    $data['charts']
                );
                break;

            default:
                throw ValidationException::withMessages([
                    '_section' =>
                    'Bagian pengaturan tidak valid.',
                ]);
        }
    }

    private function updateFeatured(array $rows): void
    {
        if (count($rows) > 4) {
            throw ValidationException::withMessages([
                'featured' => 'Maksimal 4 indikator unggulan.',
            ]);
        }

        DB::transaction(function () use ($rows) {
            $settings = DB::table('home_settings')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if (!$settings) {
                throw new \RuntimeException(
                    'Pengaturan beranda tidak ditemukan.'
                );
            }

            $ids = array_unique(
                array_column($rows, 'series_id')
            );

            $available = collect(
                $this->seriesCatalog($ids)
            )->keyBy('id');

            foreach ($rows as $index => $row) {
                if (
                    !$available->has(
                        (string) $row['series_id']
                    )
                ) {
                    throw ValidationException::withMessages([
                        "featured.{$index}.series_id" =>
                        'Indikator belum dipublikasikan, telah diarsipkan, atau tidak memiliki data provinsi.',
                    ]);
                }
            }

            DB::table('home_indicators')
                ->where('type', 'featured')
                ->delete();

            $records = [];

            $now = now();

            foreach ($rows as $index => $row) {
                $records[] = [
                    'indicator_series_id' => $row['series_id'],

                    'type' => 'featured',

                    'label' => trim(
                        (string) ($row['label'] ?? '')
                    ) ?: null,

                    'sort_order' => $index + 1,

                    'is_default' => false,

                    'created_at' => $now,

                    'updated_at' => $now,
                ];
            }

            if ($records !== []) {
                DB::table('home_indicators')
                    ->insert($records);
            }
        });
    }

    public function previewDashboard(array $input): array
    {
        return $this->dashboardCharts->preview($input);
    }

    /* =====================================================
       UPDATE TREND CHARTS
       ===================================================== */

    private function updateCharts(
        array $rows,
        int|string|null $defaultSeries,
        int $chartYears
    ): void {
        $defaultSeries = $this->resolveDefaultSeries(
            $rows,
            $defaultSeries
        );

        DB::transaction(function () use (
            $rows,
            $defaultSeries,
            $chartYears
        ) {

            $this->lockSettings();

            $this->validateSelections(
                'charts',
                $rows
            );

            $this->replaceSelections(
                'chart',
                $rows,
                $defaultSeries
            );

            DB::table('home_settings')
                ->where('id', 1)
                ->update([
                    'chart_years' => $chartYears,
                    'updated_at' => now(),
                ]);
        });
    }

    /* =====================================================
       DATABASE LOCK
       ===================================================== */

    private function lockSettings(): void
    {
        $record = DB::table('home_settings')
            ->where('id', 1)
            ->lockForUpdate()
            ->first();

        if (!$record) {
            throw new \RuntimeException(
                'Record pengaturan beranda tidak ditemukan.'
            );
        }
    }

    /* =====================================================
       DEFAULT CHART
       ===================================================== */

    private function resolveDefaultSeries(
        array $rows,
        int|string|null $defaultSeries
    ): string {
        $chartIds = array_map(
            'strval',
            array_column($rows, 'series_id')
        );

        $defaultSeries = (string) (
            $defaultSeries ?? ''
        );

        if (
            $defaultSeries !== ''
            && !in_array(
                $defaultSeries,
                $chartIds,
                true
            )
        ) {
            throw ValidationException::withMessages([
                'default_series_id' =>
                'Grafik default harus termasuk dalam pilihan grafik tren.',
            ]);
        }

        return $defaultSeries
            ?: ($chartIds[0] ?? '');
    }

    /* =====================================================
       VALIDATE INDICATOR SELECTIONS
       ===================================================== */

    private function validateSelections(
        string $field,
        array $rows
    ): void {
        if ($rows === []) {
            return;
        }

        $ids = array_values(
            array_unique(
                array_column($rows, 'series_id')
            )
        );

        $available = collect(
            $this->seriesCatalog($ids)
        )->keyBy('id');

        $errors = [];

        foreach ($rows as $index => $row) {

            $seriesId = (string) $row['series_id'];

            if (!$available->has($seriesId)) {

                $errors["{$field}.{$index}.series_id"] =
                    'Indikator belum dipublikasikan, '
                    . 'telah diarsipkan, atau '
                    . 'tidak memiliki data provinsi.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(
                $errors
            );
        }
    }

    /* =====================================================
       REPLACE SELECTIONS BY TYPE
       ===================================================== */

    private function replaceSelections(
        string $type,
        array $rows,
        string $defaultSeries = ''
    ): void {
        DB::table('home_indicators')
            ->where('type', $type)
            ->delete();

        if ($rows === []) {
            return;
        }

        $now = now();

        $records = [];

        foreach ($rows as $index => $row) {

            $seriesId = $row['series_id'];

            $label = trim(
                (string) ($row['label'] ?? '')
            );

            $records[] = [
                'indicator_series_id' => $seriesId,

                'type' => $type,

                'label' => $label !== ''
                    ? $label
                    : null,

                'sort_order' => $index + 1,

                'is_default' => $type === 'chart'
                    && (string) $seriesId === $defaultSeries,

                'created_at' => $now,

                'updated_at' => $now,
            ];
        }

        DB::table('home_indicators')
            ->insert($records);
    }

    /* =====================================================
       HOME SETTINGS
       ===================================================== */

    private function settings(): array
    {
        $record = DB::table('home_settings')
            ->where('id', 1)
            ->first();

        $settings = [];

        foreach (self::SECTIONS as $section) {

            $settings[$section] = (bool) (
                $record?->{$section} ?? true
            );
        }

        $settings['chart_years'] = (int) (
            $record?->chart_years ?? 5
        );

        return $settings;
    }

    /* =====================================================
       INDICATOR SELECTIONS
       ===================================================== */

    private function selections()
    {
        return DB::table('home_indicators')
            ->orderBy('sort_order')
            ->get();
    }

    private function formItem(object $item): array
    {
        return [
            'series_id' =>
            (string) $item->indicator_series_id,

            'label' =>
            $item->label ?? '',
        ];
    }

    /* =====================================================
       SERIES CATALOG
       ===================================================== */

    private function seriesCatalog(
        ?array $ids = null
    ): array {
        if ($ids === []) {
            return [];
        }

        $records = DB::table('indicator_series as s')

            ->join(
                'indicators as i',
                'i.id',
                '=',
                's.indicator_id'
            )

            ->join(
                'indicator_values as v',
                'v.indicator_series_id',
                '=',
                's.id'
            )

            ->join(
                'stat_regions as r',
                'r.id',
                '=',
                'v.region_id'
            )

            ->where('i.archived', false)

            ->where('r.is_province', true)

            ->whereExists(function ($query) {

                $query->selectRaw('1')
                    ->from('indicator_publications as p')
                    ->whereColumn(
                        'p.indicator_id',
                        'i.id'
                    );
            })

            ->when(
                $ids !== null,
                fn($query) => $query->whereIn(
                    's.id',
                    $ids
                )
            )

            ->select([
                's.id',
                's.indicator_id',
                's.name as series_name',
                's.color',

                'i.name',
                'i.short',
                'i.unit',
                'i.period',
                'i.source',

                'v.year',
                'v.value',
            ])

            ->orderBy('i.name')

            ->orderBy('s.sort_order')

            ->orderBy('v.year')

            ->get()

            ->groupBy('id');

        $catalog = [];

        foreach ($records as $rows) {

            $item = $rows->first();

            $available = $rows->filter(
                fn($row) => $row->value !== null
            );

            if ($available->isEmpty()) {
                continue;
            }

            $latest = $available->last();

            $firstYear = (int) $available
                ->first()
                ->year;

            $latestYear = (int) $latest->year;

            $years = range(
                $firstYear,
                $latestYear
            );

            $cells = $rows->keyBy('year');

            $values = array_map(
                function ($year) use ($cells) {

                    $value = $cells
                        ->get($year)
                        ?->value;

                    return $value === null
                        ? null
                        : (float) $value;
                },
                $years
            );

            $decimals = max(
                2,
                strlen(
                    rtrim(
                        explode(
                            '.',
                            (string) $latest->value,
                            2
                        )[1] ?? '',
                        '0'
                    )
                )
            );

            $catalog[] = [
                'id' =>
                (string) $item->id,

                'indicator_id' =>
                (string) $item->indicator_id,

                'name' =>
                $item->name,

                'short' =>
                $item->short,

                'series_name' =>
                $item->series_name,

                'unit' =>
                $item->unit,

                'period' =>
                $item->period,

                'source' =>
                $item->source,

                'color' =>
                $item->color,

                'years' =>
                $years,

                'values' =>
                $values,

                'latest_year' =>
                $latestYear,

                'latest_value' =>
                (float) $latest->value,

                'formatted_value' => number_format(
                    (float) $latest->value,
                    min(6, $decimals),
                    ',',
                    '.'
                ),

                'period_label' =>
                $item->period === 'Tahunan'
                    ? (string) $latestYear
                    : trim(
                        $item->period . ' ' . $latestYear
                    ),

                'url' => route(
                    'indikator.data',
                    [
                        'indicator' =>
                        $item->indicator_id,
                    ]
                ),
            ];
        }

        return $catalog;
    }

    /* =====================================================
       UPCOMING EVENTS
       ===================================================== */

    private function upcomingEvents()
    {
        $today = now('Asia/Makassar')
            ->toDateString();

        return CalendarEvent::query()

            ->whereRaw(
                'COALESCE(end_date, start_date) >= ?',
                [$today]
            )

            ->orderBy('start_date')

            ->orderBy('id')

            ->limit(3)

            ->get();
    }
}
