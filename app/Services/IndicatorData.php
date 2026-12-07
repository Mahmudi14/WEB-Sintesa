<?php

namespace App\Services;

use App\Models\Indicator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IndicatorData
{
    /*
    |--------------------------------------------------------------------------
    | VALIDATION ERROR
    |--------------------------------------------------------------------------
    */

    public static function fail(
        string $message,
        string $field = 'data'
    ): never {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZE KEY
    |--------------------------------------------------------------------------
    */

    public static function key(string $name): string
    {
        return mb_strtolower(
            trim(preg_replace('/\s+/u', ' ', $name)),
            'UTF-8'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MASTER REGIONS
    |--------------------------------------------------------------------------
    */

    public static function regions(): array
    {
        return DB::table('stat_regions')
            ->orderBy('sort_order')
            ->get()
            ->all();
    }


    /*
    |--------------------------------------------------------------------------
    | INDICATOR SERIES
    |--------------------------------------------------------------------------
    */

    public static function series(
        Indicator $indicator
    ): array {
        return DB::table('indicator_series')
            ->where('indicator_id', $indicator->id)
            ->orderBy('sort_order')
            ->get()
            ->all();
    }


    /*
    |--------------------------------------------------------------------------
    | AVAILABLE YEARS
    |--------------------------------------------------------------------------
    */

    public static function years(
        Indicator $indicator
    ): array {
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
            ->map(fn($value) => (int) $value)
            ->all();
    }


    /*
    |--------------------------------------------------------------------------
    | STATISTICAL CELLS
    |--------------------------------------------------------------------------
    */

    public static function cells(
        Indicator $indicator,
        int $year
    ): array {
        $rows = DB::table('indicator_values as v')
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

        $out = [];

        foreach ($rows as $row) {
            $out[$row->region_id][$row->indicator_series_id]
                = $row->value;
        }

        return $out;
    }


    /*
    |--------------------------------------------------------------------------
    | NUMBER VALIDATION
    |--------------------------------------------------------------------------
    */

    public static function number(
        mixed $value,
        string $unit,
        string $label
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        if (
            !is_string($value) &&
            !is_int($value) &&
            !is_float($value)
        ) {
            self::fail("Nilai {$label} tidak valid.");
        }

        $s = str_replace(
            ',',
            '.',
            trim((string) $value)
        );

        if ($s === '') {
            return null;
        }

        if (!preg_match('/^\d{1,14}(?:\.\d{1,6})?$/D', $s)) {
            self::fail(
                "Nilai {$label} harus angka nonnegatif, maksimal 6 desimal (tanpa pemisah ribuan)."
            );
        }

        [$whole, $decimal] = array_pad(
            explode('.', $s, 2),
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

        return "$whole.$decimal";
    }


    /*
    |--------------------------------------------------------------------------
    | WRITE STATISTICAL CELL
    |--------------------------------------------------------------------------
    */

    public static function writeCell(
        int $series,
        int $region,
        int $year,
        ?string $value
    ): void {
        DB::table('indicator_values')->upsert(
            [
                [
                    'indicator_series_id' => $series,
                    'region_id' => $region,
                    'year' => $year,
                    'value' => $value,
                    'created_at' => now(),
                    'updated_at' => now(),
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


    /*
    |--------------------------------------------------------------------------
    | PUBLICATION SNAPSHOT
    |--------------------------------------------------------------------------
    */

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
            'metadata' => $indicator->only([
                'name',
                'short',
                'category',
                'unit',
                'source',
                'description',
                'spreadsheet_url',
                'period',
            ]),

            'series' => array_map(
                fn($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'color' => $item->color,
                    'sort_order' => $item->sort_order,
                ],
                $series
            ),

            'values' => $values,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | PUBLIC INDICATOR PAYLOAD
    |--------------------------------------------------------------------------
    |
    | Seluruh tahun pada tabel terbit tersedia
    | secara otomatis di portal publik.
    |
    */

    public function publicPayload(): array
    {
        $regions = self::regions();

        $allYears = [];

        $indicators = [];

        // Indikator aktif dan sudah dipublikasikan.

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
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->get();


        foreach ($tables as $indicator) {

            $series = self::series($indicator);

            if (empty($series)) {
                continue;
            }


            // Seluruh data statistik indikator.

            $records = DB::table('indicator_values as v')
                ->join(
                    'indicator_series as s',
                    's.id',
                    '=',
                    'v.indicator_series_id'
                )
                ->where('s.indicator_id', $indicator->id)
                ->orderBy('v.year')
                ->select([
                    'v.year',
                    'v.region_id',
                    'v.indicator_series_id',
                    'v.value',
                ])
                ->get();

            if ($records->isEmpty()) {
                continue;
            }


            // Kelompokkan nilai berdasarkan tahun.

            $mapped = [];

            foreach ($records as $record) {
                $mapped[(int) $record->year][$record->region_id][$record->indicator_series_id]
                    = $record->value;
            }

            ksort($mapped, SORT_NUMERIC);


            // Persiapkan nilai untuk grafik.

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

                        if ($raw !== null) {

                            $max = max(
                                $max,
                                (float) $raw
                            );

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
                    }

                    $values[$year][] = $row;
                }
            }


            // Skala konsisten untuk seluruh tahun.

            $power = $max > 0
                ? 10 ** floor(log10($max))
                : 1;

            $scale = max(
                1,
                ceil($max / $power) * $power
            );


            // Metadata dan data grafik.

            $indicators[] = array_merge(

                $indicator->only([
                    'name',
                    'short',
                    'category',
                    'unit',
                    'source',
                    'description',
                    'spreadsheet_url',
                    'period',
                ]),

                [
                    'id' => $indicator->id,

                    'series' => array_map(
                        fn($item) => [
                            'id' => $item->id,
                            'name' => $item->name,
                            'color' => $item->color,
                            'sort_order' => $item->sort_order,
                        ],
                        $series
                    ),

                    'values' => $values,

                    'scale' => $scale,

                    'decimals' => min(6, $decimals),
                ]
            );
        }


        // Gabungan seluruh tahun indikator publik.

        $years = array_values(
            array_unique($allYears)
        );

        sort($years, SORT_NUMERIC);


        return [
            'indicators' => $indicators,

            'regions' => array_column(
                $regions,
                'name'
            ),

            'years' => $years ?: [(int) date('Y')],

            'latestYear' => $years
                ? max($years)
                : (int) date('Y'),
        ];
    }
}
