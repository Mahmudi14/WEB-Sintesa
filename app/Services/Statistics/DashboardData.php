<?php

namespace App\Services\Statistics;

use App\Models\DashboardDataset;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardData
{
    public static function fail(
        string $message,
        string $field = 'file'
    ): never {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }

    public static function key(string $name): string
    {
        return IndicatorData::key($name);
    }

    public static function regions(): array
    {
        return IndicatorData::regions();
    }

    public static function series(DashboardDataset $dataset): array
    {
        return DB::table('dashboard_series')
            ->where('dataset_id', $dataset->id)
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    public static function periods(DashboardDataset $dataset): array
    {
        return DB::table('dashboard_periods')
            ->where('dataset_id', $dataset->id)
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    public static function years(DashboardDataset $dataset): array
    {
        return DB::table('dashboard_observations')
            ->where('dataset_id', $dataset->id)
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn($year) => (int) $year)
            ->all();
    }

    public static function number(
        mixed $value,
        string $label
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        if (
            ! is_string($value) &&
            ! is_int($value) &&
            ! is_float($value)
        ) {
            self::fail("Nilai {$label} tidak valid.");
        }

        if (is_float($value)) {
            $formatted = sprintf('%.6F', $value);

            if (
                ! is_finite($value) ||
                (float) $formatted !== $value
            ) {
                self::fail(
                    "Nilai {$label} maksimal 6 desimal."
                );
            }

            $value = $formatted;
        }

        $value = str_replace(
            ',',
            '.',
            trim((string) $value)
        );

        if ($value === '') {
            return null;
        }

        if (! preg_match('/^-?\d{1,14}(?:\.\d{1,6})?$/D', $value)) {
            self::fail(
                "Nilai {$label} harus angka, maksimal 14 digit dan 6 desimal tanpa pemisah ribuan."
            );
        }

        $negative = str_starts_with($value, '-');

        [$whole, $decimal] = array_pad(
            explode('.', ltrim($value, '-'), 2),
            2,
            ''
        );

        $whole = ltrim($whole, '0') ?: '0';
        $decimal = str_pad($decimal, 6, '0');

        $sign = $negative &&
            ($whole !== '0' || $decimal !== '000000')
            ? '-'
            : '';

        return "{$sign}{$whole}.{$decimal}";
    }

    public static function format(mixed $value): string
    {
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

        return "{$whole},{$decimal}";
    }

    public static function dimensionKey(array $dimensions): string
    {
        $normalized = [];

        foreach ($dimensions as $key => $value) {
            $normalized[$key] = self::key((string) $value);
        }

        ksort($normalized);

        return hash(
            'sha256',
            json_encode($normalized, JSON_THROW_ON_ERROR)
        );
    }

    public static function table(
        DashboardDataset $dataset,
        ?int $year = null,
        ?int $period = null
    ): array {
        $query = DB::table('dashboard_observations as o')
            ->join('stat_regions as r', 'r.id', '=', 'o.region_id')
            ->join('dashboard_periods as p', 'p.id', '=', 'o.period_id')
            ->where('o.dataset_id', $dataset->id);

        if ($year !== null) {
            $query->where('o.year', $year);
        }

        if ($period !== null) {
            $query->where('o.period_id', $period);
        }

        $rows = $query
            ->select(
                'o.*',
                'r.name as region_name',
                'r.is_province',
                'p.name as period_name'

            )
            ->orderByDesc('o.year')
            ->orderByDesc('p.sort_order')
            ->orderBy('r.sort_order')
            ->orderBy('o.id')
            ->paginate(50)
            ->withQueryString();

        $values = [];

        if ($rows->count()) {
            $records = DB::table('dashboard_values as v')
                ->join(
                    'dashboard_series as s',
                    's.id',
                    '=',
                    'v.series_id'
                )
                ->where('s.dataset_id', $dataset->id)
                ->whereIn('v.observation_id', $rows->pluck('id'))
                ->select(
                    'v.observation_id',
                    'v.series_id',
                    'v.value'
                )
                ->get();

            foreach ($records as $record) {
                $values[$record->observation_id][$record->series_id]
                    = $record->value;
            }
        }

        return compact('rows', 'values');
    }

    public static function apply(
        DashboardDataset $dataset,
        array $preview
    ): void {
        if (
            (int) $preview['dataset_id'] !== (int) $dataset->id ||
            (int) $preview['revision'] !== (int) $dataset->revision
        ) {
            self::fail(
                'Dataset telah berubah. Lakukan import ulang.'
            );
        }

        $periods = self::savePeriods(
            $dataset,
            $preview['periods']
        );

        $series = self::saveSeries(
            $dataset,
            $preview['series']
        );

        self::saveObservations(
            $dataset,
            $preview['rows'],
            $periods,
            $series
        );

        $dataset->forceFill([
            'dimensions' => $preview['dimensions'],
            'allowed_charts' => null,
            'default_chart' => null,
            'published_at' => null,
            'revision' => $dataset->revision + 1,
        ])->save();
    }

    private static function savePeriods(
        DashboardDataset $dataset,
        array $incoming
    ): array {
        $periods = array_column(
            self::periods($dataset),
            'id',
            'name_key'
        );

        foreach ($incoming as $period) {
            if (isset($periods[$period['key']])) {
                continue;
            }

            $periods[$period['key']] = DB::table('dashboard_periods')
                ->insertGetId([
                    'dataset_id' => $dataset->id,
                    'name' => $period['name'],
                    'name_key' => $period['key'],
                    'sort_order' => $period['order'],
                ]);
        }

        return $periods;
    }

    private static function saveSeries(
        DashboardDataset $dataset,
        array $incoming
    ): array {
        $existing = self::series($dataset);

        $series = array_column(
            $existing,
            'id',
            'name_key'
        );

        $sort = $existing
            ? max(array_column($existing, 'sort_order')) + 1
            : 0;

        $palette = config(
            'sintesa_indicators.palette',
            ['#2563EB']
        );

        foreach ($incoming as $item) {
            if (isset($series[$item['key']])) {
                continue;
            }

            $series[$item['key']] = DB::table('dashboard_series')
                ->insertGetId([
                    'dataset_id' => $dataset->id,
                    'name' => $item['name'],
                    'name_key' => $item['key'],
                    'color' => $palette[$sort % count($palette)],
                    'sort_order' => $sort++,
                ]);
        }

        return $series;
    }

    private static function saveObservations(
        DashboardDataset $dataset,
        array $rows,
        array $periods,
        array $series
    ): void {
        $now = now();

        foreach (array_chunk($rows, 100) as $chunk) {
            $observations = [];
            $incoming = [];

            foreach ($chunk as $row) {
                $observation = [
                    'dataset_id' => $dataset->id,
                    'region_id' => $row['region_id'],
                    'year' => $row['year'],
                    'period_id' => $periods[$row['period_key']],
                    'dimension_key' => $row['dimension_key'],
                    'dimension_values' => json_encode(
                        $row['dimensions'],
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                    ),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $observations[] = $observation;

                $incoming[self::observationKey($observation)]
                    = $row;
            }

            DB::table('dashboard_observations')->upsert(
                $observations,
                [
                    'dataset_id',
                    'region_id',
                    'year',
                    'period_id',
                    'dimension_key',
                ],
                [
                    'dimension_values',
                    'updated_at',
                ]
            );

            $saved = DB::table('dashboard_observations')
                ->where('dataset_id', $dataset->id)
                ->where(function ($query) use ($observations) {
                    foreach ($observations as $row) {
                        $query->orWhere([
                            'region_id' => $row['region_id'],
                            'year' => $row['year'],
                            'period_id' => $row['period_id'],
                            'dimension_key' => $row['dimension_key'],
                        ]);
                    }
                })
                ->get();

            $values = [];

            foreach ($saved as $observation) {
                $key = self::observationKey(
                    (array) $observation
                );

                $row = $incoming[$key];

                foreach ($row['values'] as $seriesKey => $value) {
                    $values[] = [
                        'observation_id' => $observation->id,
                        'series_id' => $series[$seriesKey],
                        'value' => $value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($values, 150) as $batch) {
                DB::table('dashboard_values')->upsert(
                    $batch,
                    [
                        'observation_id',
                        'series_id',
                    ],
                    [
                        'value',
                        'updated_at',
                    ]
                );
            }
        }
    }

    private static function observationKey(array $row): string
    {
        return implode(':', [
            $row['region_id'],
            $row['year'],
            $row['period_id'],
            $row['dimension_key'],
        ]);
    }
}
