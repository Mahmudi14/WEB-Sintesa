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
        protected PhenomenonService $phenomenonService
    ) {}

    public function getAdminData(): array
    {
        $settings = $this->settings();
        $selections = $this->selections();

        $featured = $selections
            ->where('type', 'featured')
            ->map(fn($item) => $this->formItem($item))
            ->values()
            ->all();

        $charts = $selections
            ->where('type', 'chart')
            ->map(fn($item) => $this->formItem($item))
            ->values()
            ->all();

        $defaultSeries = (string) (
            $selections
            ->where('type', 'chart')
            ->firstWhere('is_default', true)
            ?->indicator_series_id
            ?? ''
        );

        $catalog = $this->seriesCatalog();

        return compact(
            'settings',
            'featured',
            'charts',
            'defaultSeries',
            'catalog'
        );
    }

    public function getPortalData(): array
    {
        $settings = $this->settings();

        $selections = $this->selections()
            ->filter(fn($item) => match ($item->type) {
                'featured' => $settings['show_featured'],
                'chart' => $settings['show_chart'],
                default => false,
            });

        $catalog = collect(
            $this->seriesCatalog(
                $selections->pluck('indicator_series_id')
                    ->unique()
                    ->all()
            )
        )->keyBy('id');

        $items = $selections
            ->map(function ($selection) use ($catalog) {
                $item = $catalog->get(
                    (string) $selection->indicator_series_id
                );

                if (!$item) {
                    return null;
                }

                return [
                    ...$item,
                    'type' => $selection->type,
                    'label' => $selection->label
                        ?: $item['name'],
                    'is_default' => (bool) $selection->is_default,
                ];
            })
            ->filter();

        $featured = $items
            ->where('type', 'featured')
            ->values()
            ->all();

        $charts = $items
            ->where('type', 'chart')
            ->values()
            ->all();

        $defaultSeries = (string) (
            collect($charts)
                ->firstWhere('is_default', true)['id']
            ?? ($charts[0]['id'] ?? '')
        );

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
            'defaultSeries',
            'events',
            'phenomena',
            'resources'
        );
    }

    public function update(array $data): void
    {
        $featured = $data['featured'] ?? [];
        $charts = $data['charts'] ?? [];

        $defaultSeries = (string) (
            $data['default_series_id'] ?? ''
        );

        $chartIds = array_map(
            'strval',
            array_column($charts, 'series_id')
        );

        if (
            $defaultSeries !== ''
            && !in_array($defaultSeries, $chartIds, true)
        ) {
            throw ValidationException::withMessages([
                'default_series_id' =>
                'Grafik default harus termasuk dalam pilihan grafik tren.',
            ]);
        }

        $defaultSeries = $defaultSeries
            ?: ($chartIds[0] ?? '');

        DB::transaction(function () use (
            $data,
            $featured,
            $charts,
            $defaultSeries
        ) {
            DB::table('home_settings')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            $ids = array_unique([
                ...array_column($featured, 'series_id'),
                ...array_column($charts, 'series_id'),
            ]);

            $available = collect(
                $this->seriesCatalog($ids)
            )->keyBy('id');

            foreach (
                [
                    'featured' => $featured,
                    'charts' => $charts,
                ] as $type => $rows
            ) {
                foreach ($rows as $index => $row) {
                    if (!$available->has((string) $row['series_id'])) {
                        throw ValidationException::withMessages([
                            "{$type}.{$index}.series_id" =>
                            'Indikator belum dipublikasikan, telah diarsipkan, atau tidak memiliki data provinsi.',
                        ]);
                    }
                }
            }

            $settings = [];

            foreach (self::SECTIONS as $section) {
                $settings[$section] = (bool) $data[$section];
            }

            $settings['chart_years'] = (int) $data['chart_years'];
            $settings['updated_at'] = now();

            DB::table('home_settings')
                ->where('id', 1)
                ->update($settings);

            DB::table('home_indicators')->delete();

            $now = now();
            $records = [];

            foreach (
                [
                    'featured' => $featured,
                    'chart' => $charts,
                ] as $type => $rows
            ) {
                foreach ($rows as $index => $row) {
                    $records[] = [
                        'indicator_series_id' => $row['series_id'],
                        'type' => $type,
                        'label' => $row['label'] ?? null,
                        'sort_order' => $index + 1,
                        'is_default' => $type === 'chart'
                            && (string) $row['series_id'] === $defaultSeries,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($records) {
                DB::table('home_indicators')->insert($records);
            }
        });
    }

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

    private function selections()
    {
        return DB::table('home_indicators')
            ->orderBy('sort_order')
            ->get();
    }

    private function formItem(object $item): array
    {
        return [
            'series_id' => (string) $item->indicator_series_id,
            'label' => $item->label ?? '',
        ];
    }

    private function seriesCatalog(?array $ids = null): array
    {
        if ($ids === []) {
            return [];
        }

        $records = DB::table('indicator_series as s')
            ->join('indicators as i', 'i.id', '=', 's.indicator_id')
            ->join(
                'indicator_values as v',
                'v.indicator_series_id',
                '=',
                's.id'
            )
            ->join('stat_regions as r', 'r.id', '=', 'v.region_id')
            ->where('i.archived', false)
            ->where('r.is_province', true)
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('indicator_publications as p')
                    ->whereColumn('p.indicator_id', 'i.id');
            })
            ->when(
                $ids !== null,
                fn($query) => $query->whereIn('s.id', $ids)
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

            $firstYear = (int) $available->first()->year;
            $latestYear = (int) $latest->year;

            $years = range($firstYear, $latestYear);

            $cells = $rows->keyBy('year');

            $values = array_map(
                function ($year) use ($cells) {
                    $value = $cells->get($year)?->value;

                    return $value === null
                        ? null
                        : (float) $value;
                },
                $years
            );

            $decimals = max(
                2,
                strlen(rtrim(
                    explode('.', (string) $latest->value, 2)[1]
                        ?? '',
                    '0'
                ))
            );

            $catalog[] = [
                'id' => (string) $item->id,
                'indicator_id' => (string) $item->indicator_id,
                'name' => $item->name,
                'short' => $item->short,
                'series_name' => $item->series_name,
                'unit' => $item->unit,
                'period' => $item->period,
                'source' => $item->source,
                'color' => $item->color,

                'years' => $years,
                'values' => $values,

                'latest_year' => $latestYear,
                'latest_value' => (float) $latest->value,

                'formatted_value' => number_format(
                    (float) $latest->value,
                    min(6, $decimals),
                    ',',
                    '.'
                ),

                'period_label' => $item->period === 'Tahunan'
                    ? (string) $latestYear
                    : trim($item->period . ' ' . $latestYear),

                'url' => route(
                    'indikator.data',
                    ['indicator' => $item->indicator_id]
                ),
            ];
        }

        return $catalog;
    }

    private function upcomingEvents()
    {
        $today = now('Asia/Makassar')->toDateString();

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
