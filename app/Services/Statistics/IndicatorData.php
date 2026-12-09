<?php

namespace App\Services\Statistics;

use App\Models\Indicator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IndicatorData
{
    public static function fail(
        string $message,
        string $field = 'data'
    ): never {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }

    public static function key(string $name): string
    {
        return mb_strtolower(
            trim(preg_replace('/\s+/u', ' ', $name)),
            'UTF-8'
        );
    }

    public static function regions(): array
    {
        return DB::table('stat_regions')
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    public static function series(Indicator $indicator): array
    {
        return DB::table('indicator_series')
            ->where('indicator_id', $indicator->id)
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    public static function years(Indicator $indicator): array
    {
        return DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->where('s.indicator_id', $indicator->id)
            ->distinct()
            ->orderBy('v.year')
            ->pluck('v.year')
            ->map(fn($year) => (int) $year)
            ->all();
    }

    public static function cells(
        Indicator $indicator,
        int $year
    ): array {
        $records = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->where('s.indicator_id', $indicator->id)
            ->where('v.year', $year)
            ->select('v.*')
            ->get();

        $values = [];

        foreach ($records as $record) {
            $values[$record->region_id][$record->indicator_series_id]
                = $record->value;
        }

        return $values;
    }

    public static function table(
        Indicator $indicator,
        ?int $year = null
    ): array {
        $rows = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->join(
                'stat_regions as r',
                'r.id',
                '=',
                'v.region_id'
            )
            ->where('s.indicator_id', $indicator->id)
            ->when(
                $year !== null,
                fn($query) => $query->where('v.year', $year)
            )
            ->select([
                'v.year',
                'v.region_id',
                'r.name as region_name',
                'r.is_province',
                'r.sort_order',
            ])
            ->distinct()
            ->orderByDesc('v.year')
            ->orderBy('r.sort_order')
            ->orderBy('v.region_id')
            ->get();

        $values = self::valuesByYear($indicator, $year);

        return compact('rows', 'values');
    }

    public static function number(
        mixed $value,
        string $unit,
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

        $value = str_replace(
            ',',
            '.',
            trim((string) $value)
        );

        if ($value === '') {
            return null;
        }

        if (! preg_match('/^\d{1,14}(?:\.\d{1,6})?$/D', $value)) {
            self::fail(
                "Nilai {$label} harus angka nonnegatif, maksimal 6 desimal (tanpa pemisah ribuan)."
            );
        }

        [$whole, $decimal] = array_pad(
            explode('.', $value, 2),
            2,
            ''
        );

        $whole = ltrim($whole, '0') ?: '0';
        $decimal = str_pad($decimal, 6, '0');

        if (
            $unit === '%' &&
            (
                (int) $whole > 100 ||
                (
                    (int) $whole === 100 &&
                    $decimal !== '000000'
                )
            )
        ) {
            self::fail(
                "Nilai {$label} harus berada antara 0 dan 100 persen."
            );
        }

        return "{$whole}.{$decimal}";
    }

    public static function writeCell(
        int $series,
        int $region,
        int $year,
        ?string $value
    ): void {
        $now = now();

        DB::table('indicator_values')->upsert(
            [
                [
                    'indicator_series_id' => $series,
                    'region_id' => $region,
                    'year' => $year,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            [
                'indicator_series_id',
                'region_id',
                'year',
            ],
            [
                'value',
                'updated_at',
            ]
        );
    }

    public static function snapshot(
        Indicator $indicator,
        int $year
    ): array {
        $series = self::series($indicator);
        $cells = self::cells($indicator, $year);

        $values = [];

        foreach (self::regions() as $region) {
            foreach ($series as $item) {
                $values[$region->id][$item->id]
                    = $cells[$region->id][$item->id] ?? null;
            }
        }

        return [
            'metadata' => self::metadata($indicator),
            'series' => self::seriesPayload($series),
            'values' => $values,
        ];
    }

    public function publicPayload(): array
    {
        $regions = self::regions();
        $allYears = [];
        $indicators = [];

        $tables = Indicator::query()
            ->where('archived', false)
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('indicator_publications')
                    ->whereColumn(
                        'indicator_publications.indicator_id',
                        'indicators.id'
                    );
            })
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        foreach ($tables as $indicator) {
            $series = self::series($indicator);

            if (! $series) {
                continue;
            }

            $mapped = self::valuesByYear($indicator);

            if (! $mapped) {
                continue;
            }

            $values = [];
            $max = 0;
            $decimals = 2;

            foreach ($mapped as $year => $yearCells) {
                $allYears[] = (int) $year;

                $values[$year] = [];

                foreach ($regions as $region) {
                    $row = [];

                    foreach ($series as $item) {
                        $raw = $yearCells[$region->id][$item->id]
                            ?? null;

                        $row[] = $raw === null
                            ? null
                            : (float) $raw;

                        if ($raw === null) {
                            continue;
                        }

                        $max = max($max, (float) $raw);

                        $parts = explode(
                            '.',
                            (string) $raw,
                            2
                        );

                        $precision = strlen(
                            rtrim($parts[1] ?? '', '0')
                        );

                        $decimals = max(
                            $decimals,
                            $precision
                        );
                    }

                    $values[$year][] = $row;
                }
            }

            $indicators[] = array_merge(
                self::metadata($indicator),
                [
                    'id' => $indicator->id,
                    'series' => self::seriesPayload($series),
                    'values' => $values,
                    'scale' => self::chartScale($max),
                    'decimals' => min(6, $decimals),
                ]
            );
        }

        $years = array_values(
            array_unique($allYears)
        );

        sort($years, SORT_NUMERIC);

        $currentYear = (int) date('Y');

        return [
            'indicators' => $indicators,
            'regions' => array_column($regions, 'name'),
            'years' => $years ?: [$currentYear],
            'latestYear' => $years ? max($years) : $currentYear,
        ];
    }

    private static function valuesByYear(
        Indicator $indicator,
        ?int $year = null
    ): array {
        $records = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->where('s.indicator_id', $indicator->id)
            ->when(
                $year !== null,
                fn($query) => $query->where('v.year', $year)
            )
            ->orderBy('v.year')
            ->select([
                'v.year',
                'v.region_id',
                'v.indicator_series_id',
                'v.value',
            ])
            ->get();

        $values = [];

        foreach ($records as $record) {
            $values[(int) $record->year][$record->region_id][$record->indicator_series_id]
                = $record->value;
        }

        ksort($values, SORT_NUMERIC);

        return $values;
    }

    private static function metadata(
        Indicator $indicator
    ): array {
        return $indicator->only([
            'name',
            'short',
            'category',
            'unit',
            'source',
            'description',
            'spreadsheet_url',
            'period',
        ]);
    }

    private static function seriesPayload(array $series): array
    {
        return array_map(
            fn($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'color' => $item->color,
                'sort_order' => $item->sort_order,
            ],
            $series
        );
    }

    private static function chartScale(float $max): float
    {
        $power = $max > 0
            ? 10 ** floor(log10($max))
            : 1;

        return max(
            1,
            ceil($max / $power) * $power
        );
    }
}
