<?php

namespace App\Services;

use App\Models\DashboardDataset;
use App\Services\Statistics\DashboardAnalyzer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HomeDashboardChartService
{
    public function __construct(
        protected DashboardAnalyzer $analyzer
    ) {}

    public function catalog(): array
    {
        return DashboardDataset::query()
            ->published()
            ->orderBy('category')
            ->orderBy('name')
            ->orderBy('id')
            ->get([
                'id',
                'name',
                'category',
                'unit',
                'source',
            ])
            ->map(fn($dataset) => [
                'id' => (string) $dataset->id,
                'name' => $dataset->name,
                'category' => $dataset->category,
                'unit' => $dataset->unit,
                'source' => $dataset->source,
            ])
            ->values()
            ->all();
    }

    public function selections(): array
    {
        return DB::table('home_dashboard_charts')
            ->orderBy('sort_order')
            ->limit(2)
            ->get()
            ->map(function ($row) {
                $selection = [
                    'dataset_id' => (string) $row->dataset_id,
                    'dimension_key' => $row->dimension_key,
                    'region_id' => (string) $row->region_id,
                    'label' => $row->label ?? '',

                    'start_year' => $row->start_year !== null
                        ? (int) $row->start_year
                        : null,

                    'end_year' => $row->end_year !== null
                        ? (int) $row->end_year
                        : null,
                ];

                // Kompatibilitas konfigurasi lama.
                if (
                    $selection['start_year'] === null
                    || $selection['end_year'] === null
                ) {
                    try {
                        $result = $this->preview([
                            ...$selection,
                            'chart_years' => (int) $row->chart_years,
                        ]);

                        if (
                            $result['selection']['dimension_key']
                            === $selection['dimension_key']
                            && $result['selection']['region_id']
                            === $selection['region_id']
                        ) {
                            $selection['start_year'] =
                                $result['selection']['start_year'];

                            $selection['end_year'] =
                                $result['selection']['end_year'];
                        }
                    } catch (ValidationException) {
                        // Dataset lama sudah tidak tersedia.
                    }
                }

                return $selection;
            })
            ->values()
            ->all();
    }

    public function preview(
        array $input,
        bool $strict = false
    ): array {
        $dataset = DashboardDataset::query()
            ->published()
            ->find($input['dataset_id']);

        if (!$dataset) {
            throw ValidationException::withMessages([
                'dataset_id' =>
                'Dataset tidak tersedia atau belum dipublikasikan.',
            ]);
        }

        $result = $this->analyzer->preview(
            $dataset,
            [
                'chart' => 'line',
                'dimension' => $input['dimension_key'] ?? null,
                'region' => $input['region_id'] ?? null,
            ]
        );

        $filters = $result['filters'] ?? [];

        $dimension = (string) (
            $filters['dimension']['selected'] ?? ''
        );

        $region = (string) (
            $filters['region']['selected'] ?? ''
        );

        if ($strict) {
            if (
                $dimension !== (string) ($input['dimension_key'] ?? '')
            ) {
                throw ValidationException::withMessages([
                    'dimension_key' =>
                    'Dimensi statistik tidak lagi tersedia.',
                ]);
            }

            if (
                $region !== (string) ($input['region_id'] ?? '')
            ) {
                throw ValidationException::withMessages([
                    'region_id' =>
                    'Wilayah yang dipilih tidak lagi tersedia.',
                ]);
            }
        }

        $response = [
            'selection' => [
                'dataset_id' => (string) $dataset->id,
                'dimension_key' => $dimension,
                'region_id' => $region,
                'label' => $input['label'] ?? '',
                'start_year' => null,
                'end_year' => null,
            ],

            'dimensions' => $this->options(
                $filters['dimension']['options'] ?? []
            ),

            'regions' => $this->options(
                $filters['region']['options'] ?? []
            ),

            'years' => [],

            'chart' => null,

            'message' =>
            'Pilihan ini belum memiliki data tren yang memadai.',
        ];

        if (
            ($result['config']['type'] ?? null) !== 'line'
            || empty($result['frame'])
        ) {
            return $response;
        }

        $frame = $result['frame'];

        /*
        |--------------------------------------------------------------------------
        | Pemetaan periode asli dari DashboardAnalyzer
        |--------------------------------------------------------------------------
        */

        $timeKeys = array_keys(
            $filters['from']['options'] ?? []
        );

        if (count($timeKeys) !== count($frame['labels'])) {
            $response['message'] =
                'Struktur periode grafik tidak sesuai.';

            return $response;
        }

        /*
        |--------------------------------------------------------------------------
        | Tahun yang memiliki data
        |--------------------------------------------------------------------------
        */

        $validIndices = [];

        $availableYears = [];

        foreach ($timeKeys as $index => $timeKey) {
            $hasValue = false;

            foreach ($frame['series'] as $series) {
                $value = $series['values'][$index] ?? null;

                if ($value !== null) {
                    $hasValue = true;
                    break;
                }
            }

            if (!$hasValue) {
                continue;
            }

            $year = (int) explode(
                ':',
                (string) $timeKey,
                2
            )[0];

            $validIndices[] = $index;

            $availableYears[] = $year;
        }

        $availableYears = array_values(
            array_unique($availableYears)
        );

        sort($availableYears, SORT_NUMERIC);

        $response['years'] = array_map(
            fn($year) => [
                'value' => (string) $year,
                'label' => (string) $year,
            ],
            $availableYears
        );

        if ($availableYears === []) {
            return $response;
        }

        $minimumYear = min($availableYears);

        $maximumYear = max($availableYears);

        /*
        |--------------------------------------------------------------------------
        | Default rentang tahun
        |--------------------------------------------------------------------------
        */

        $defaultStart = $minimumYear;

        // Hanya digunakan untuk konfigurasi grafik lama.
        $legacyYears = (int) ($input['chart_years'] ?? 0);

        if (
            $legacyYears > 0
            && !isset($input['start_year'])
        ) {
            $threshold = $maximumYear - $legacyYears + 1;

            foreach ($availableYears as $year) {
                if ($year >= $threshold) {
                    $defaultStart = $year;
                    break;
                }
            }
        }

        $startYear = isset($input['start_year'])
            ? (int) $input['start_year']
            : $defaultStart;

        $endYear = isset($input['end_year'])
            ? (int) $input['end_year']
            : $maximumYear;

        /*
        |--------------------------------------------------------------------------
        | Validasi rentang
        |--------------------------------------------------------------------------
        */

        $startValid = in_array(
            $startYear,
            $availableYears,
            true
        );

        $endValid = in_array(
            $endYear,
            $availableYears,
            true
        );

        if ($strict) {
            $errors = [];

            if (
                !isset($input['start_year'])
                || !$startValid
            ) {
                $errors['start_year'] =
                    'Tahun awal tidak tersedia pada pilihan data.';
            }

            if (
                !isset($input['end_year'])
                || !$endValid
            ) {
                $errors['end_year'] =
                    'Tahun akhir tidak tersedia pada pilihan data.';
            }

            if ($startYear > $endYear) {
                $errors['end_year'] =
                    'Tahun akhir tidak boleh lebih kecil dari tahun awal.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        } else {
            // Preview dapat menyesuaikan konfigurasi yang sudah usang.
            if (!$startValid || !$endValid) {
                $startYear = $minimumYear;
                $endYear = $maximumYear;
            }
        }

        $response['selection']['start_year'] = $startYear;

        $response['selection']['end_year'] = $endYear;

        if ($startYear > $endYear) {
            $response['message'] =
                'Tahun akhir tidak boleh lebih kecil dari tahun awal.';

            return $response;
        }

        /*
        |--------------------------------------------------------------------------
        | Ambil seluruh periode dalam rentang pilihan
        |--------------------------------------------------------------------------
        */

        $first = min($validIndices);

        $last = max($validIndices);

        $indices = [];

        foreach ($timeKeys as $index => $timeKey) {
            if ($index < $first || $index > $last) {
                continue;
            }

            $year = (int) explode(
                ':',
                (string) $timeKey,
                2
            )[0];

            if (
                $year >= $startYear
                && $year <= $endYear
            ) {
                $indices[] = $index;
            }
        }

        if (count($indices) < 2) {
            $response['message'] =
                'Rentang pilihan minimal harus memiliki dua periode data.';

            return $response;
        }

        $labels = array_map(
            fn($index) => $frame['labels'][$index],
            $indices
        );

        $series = [];

        $palette = [];

        $hasTrend = false;

        foreach ($frame['series'] as $index => $item) {
            $values = array_map(
                fn($position) =>
                $item['values'][$position] ?? null,
                $indices
            );

            $count = count(array_filter(
                $values,
                fn($value) => $value !== null
            ));

            if ($count === 0) {
                continue;
            }

            if ($count >= 2) {
                $hasTrend = true;
            }

            $series[] = [
                'name' => $item['name'],
                'values' => $values,
            ];

            $palette[] = $result['palette'][$index]
                ?? '#5F9598';
        }

        if (!$hasTrend) {
            $response['message'] =
                'Rentang pilihan belum memiliki dua nilai dalam seri yang sama.';

            return $response;
        }

        $regionName = $filters['region']['options'][$region]
            ?? '';

        $dimensionName = $filters['dimension']['options'][$dimension]
            ?? '';

        $title = trim(
            (string) ($input['label'] ?? '')
        );

        $response['chart'] = [
            'dataset_id' => (string) $dataset->id,

            'name' => $dataset->name,

            'label' => $title !== ''
                ? $title
                : $dataset->name,

            'category' => $dataset->category,

            'unit' => $dataset->unit,

            'source' => $dataset->source,

            'region' => $regionName,

            'dimension' => $dimensionName,

            'start_year' => $startYear,

            'end_year' => $endYear,

            'config' => [
                'type' => 'line',
                'unit' => $dataset->unit,
            ],

            'frame' => [
                'labels' => $labels,
                'series' => $series,
                'unit' => $dataset->unit,
            ],

            'palette' => $palette,

            'url' => route('dashboard', [
                'category' => $dataset->category,
                'dataset' => $dataset->id,
                'chart' => 'line',
                'dimension' => $dimension,
                'region' => $region,
                'from' => $timeKeys[$indices[0]],
                'to' => $timeKeys[$indices[count($indices) - 1]],
            ]),
        ];

        $response['message'] = null;

        return $response;
    }

    public function portalCharts(): array
    {
        $charts = [];

        foreach ($this->selections() as $row) {
            try {
                $result = $this->preview(
                    $row,
                    strict: true
                );

                if ($result['chart']) {
                    $charts[] = $result['chart'];
                }
            } catch (ValidationException) {
                // Lewati konfigurasi yang tidak lagi tersedia.
            }
        }

        return $charts;
    }

    public function update(array $rows): void
    {
        if (count($rows) > 2) {
            throw ValidationException::withMessages([
                'charts' => 'Maksimal 2 grafik tren.',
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

            $records = [];

            $now = now();

            foreach ($rows as $index => $row) {
                try {
                    $result = $this->preview(
                        $row,
                        strict: true
                    );
                } catch (ValidationException $exception) {
                    $errors = [];

                    foreach ($exception->errors() as $field => $messages) {
                        $errors["charts.{$index}.{$field}"] = $messages;
                    }

                    throw ValidationException::withMessages($errors);
                }

                if (!$result['chart']) {
                    throw ValidationException::withMessages([
                        "charts.{$index}.start_year" =>
                        $result['message']
                            ?? 'Rentang data grafik tidak memadai.',
                    ]);
                }

                $label = trim(
                    (string) ($row['label'] ?? '')
                );

                $records[] = [
                    'dataset_id' => $row['dataset_id'],

                    'dimension_key' => $row['dimension_key'],

                    'region_id' => $row['region_id'],

                    'label' => $label !== ''
                        ? $label
                        : null,

                    'chart_years' => 0,

                    'start_year' => (int) $row['start_year'],

                    'end_year' => (int) $row['end_year'],

                    'sort_order' => $index + 1,

                    'created_at' => $now,

                    'updated_at' => $now,
                ];
            }

            DB::table('home_dashboard_charts')
                ->delete();

            if ($records !== []) {
                DB::table('home_dashboard_charts')
                    ->insert($records);
            }
        });
    }

    private function options(array $items): array
    {
        $options = [];

        foreach ($items as $value => $label) {
            $options[] = [
                'value' => (string) $value,
                'label' => (string) $label,
            ];
        }

        return $options;
    }
}
