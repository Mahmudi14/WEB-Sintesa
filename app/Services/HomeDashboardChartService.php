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
            ->map(fn($row) => [
                'dataset_id' => (string) $row->dataset_id,
                'dimension_key' => $row->dimension_key,
                'region_id' => (string) $row->region_id,
                'label' => $row->label ?? '',
                'chart_years' => (int) $row->chart_years,
            ])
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

        $years = (int) ($input['chart_years'] ?? 5);

        $result = $this->analyzer->preview(
            $dataset,
            [
                'chart' => 'line',
                'dimension' => $input['dimension_key'] ?? null,
                'region' => $input['region_id'] ?? null,
            ]
        );

        $filters = $result['filters'];

        $dimension = (string) (
            $filters['dimension']['selected'] ?? ''
        );

        $region = (string) (
            $filters['region']['selected'] ?? ''
        );

        $selection = [
            'dataset_id' => (string) $dataset->id,
            'dimension_key' => $dimension,
            'region_id' => $region,
            'label' => $input['label'] ?? '',
            'chart_years' => $years,
        ];

        if ($strict) {
            if (
                $dimension !== (string) ($input['dimension_key'] ?? '')
                || $region !== (string) ($input['region_id'] ?? '')
            ) {
                throw ValidationException::withMessages([
                    'region_id' =>
                    'Dimensi atau wilayah yang dipilih tidak lagi tersedia.',
                ]);
            }
        }

        $response = [
            'selection' => $selection,

            'dimensions' => $this->options(
                $filters['dimension']['options'] ?? []
            ),

            'regions' => $this->options(
                $filters['region']['options'] ?? []
            ),

            'chart' => null,

            'message' =>
            'Pilihan ini belum memiliki data tren yang memadai.',
        ];

        if (
            ($result['config']['type'] ?? null) !== 'line'
            || !$result['frame']
        ) {
            return $response;
        }

        $frame = $result['frame'];

        /*
        |--------------------------------------------------------------------------
        | Rentang tahun
        |--------------------------------------------------------------------------
        |
        | DashboardAnalyzer menggunakan key tahun:periode.
        | Gunakan tahun sebenarnya, bukan jumlah titik grafik.
        | Dengan demikian data bulanan dan triwulanan tetap utuh.
        |
        */

        $timeKeys = array_keys(
            $filters['from']['options'] ?? []
        );

        $validIndices = [];

        foreach ($frame['labels'] as $index => $label) {
            foreach ($frame['series'] as $series) {
                if (($series['values'][$index] ?? null) !== null) {
                    $validIndices[] = $index;
                    break;
                }
            }
        }

        if ($validIndices === []) {
            return $response;
        }

        $first = min($validIndices);
        $last = max($validIndices);

        if (!isset($timeKeys[$last])) {
            return $response;
        }

        $latestYear = (int) explode(
            ':',
            $timeKeys[$last]
        )[0];

        $minimumYear = $years > 0
            ? $latestYear - $years + 1
            : null;

        $indices = [];

        foreach ($frame['labels'] as $index => $label) {
            if (
                $index < $first
                || $index > $last
                || !isset($timeKeys[$index])
            ) {
                continue;
            }

            $year = (int) explode(
                ':',
                $timeKeys[$index]
            )[0];

            if (
                $minimumYear === null
                || $year >= $minimumYear
            ) {
                $indices[] = $index;
            }
        }

        if (count($indices) < 2) {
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
            return $response;
        }

        $regionName = $filters['region']['options'][$region]
            ?? '';

        $dimensionName = $filters['dimension']['options'][$dimension]
            ?? '';

        $title = trim((string) ($input['label'] ?? ''));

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

            'chart_years' => $years,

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
                // Lewati dataset yang tidak lagi tersedia.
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
                        "charts.{$index}.dataset_id" =>
                        'Dataset tidak memiliki data tren yang memadai.',
                    ]);
                }

                $records[] = [
                    'dataset_id' => $row['dataset_id'],

                    'dimension_key' => $row['dimension_key'],

                    'region_id' => $row['region_id'],

                    'label' => trim(
                        (string) ($row['label'] ?? '')
                    ) ?: null,

                    'chart_years' => (int) $row['chart_years'],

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
