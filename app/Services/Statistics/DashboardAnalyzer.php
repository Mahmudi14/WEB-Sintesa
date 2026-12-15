<?php

namespace App\Services\Statistics;

use App\Models\DashboardDataset;
use Illuminate\Support\Facades\DB;

class DashboardAnalyzer
{
    public function preview(
        DashboardDataset $dataset,
        array $input = []
    ): array {
        $filters = [];
        $frame = null;
        $config = null;
        $palette = [];

        $sampleIds = DB::table('dashboard_observations')
            ->where('dataset_id', $dataset->id)
            ->selectRaw('MIN(id)')
            ->groupBy('dimension_key');

        $dimensionOptions = DB::table('dashboard_observations')
            ->where('dataset_id', $dataset->id)
            ->whereIn('id', $sampleIds)
            ->orderBy('id')
            ->get(['dimension_key', 'dimension_values'])
            ->mapWithKeys(function ($row) {
                $values = json_decode(
                    $row->dimension_values ?? '[]',
                    true
                ) ?: [];

                return [
                    $row->dimension_key => $values
                        ? implode(' · ', array_values($values))
                        : 'Tanpa dimensi',
                ];
            })
            ->all();

        $dimension = $this->filter(
            $filters,
            'dimension',
            'Dimensi',
            $dimensionOptions,
            $input['dimension'] ?? null
        );

        $query = DB::table('dashboard_values as v')
            ->join('dashboard_observations as o', 'o.id', '=', 'v.observation_id')
            ->join('dashboard_series as s', 's.id', '=', 'v.series_id')
            ->join('dashboard_periods as p', 'p.id', '=', 'o.period_id')
            ->join('stat_regions as r', 'r.id', '=', 'o.region_id')
            ->where('o.dataset_id', $dataset->id)
            ->where('s.dataset_id', $dataset->id)
            ->where('p.dataset_id', $dataset->id)
            ->where('o.dimension_key', $dimension)
            ->whereNotNull('v.value');

        if (! $query->exists()) {
            return compact('filters', 'frame', 'config', 'palette');
        }

        $lineRegions = (clone $query)
            ->select('o.region_id')
            ->groupBy('o.region_id', 's.id')
            ->havingRaw('COUNT(*) >= 2')
            ->pluck('region_id')
            ->unique()
            ->values()
            ->all();

        $groupedIds = (clone $query)
            ->select('o.id')
            ->groupBy('o.id')
            ->havingRaw('COUNT(DISTINCT v.series_id) >= 2');

        $hasGrouped = (clone $groupedIds)->exists();


        $types = [];

        if ($lineRegions) {
            $types['line'] = 'Line Chart';
        }

        $types['bar'] = 'Bar Chart';
        $types['horizontal'] = 'Horizontal Bar';

        if ($hasGrouped) {
            $types['grouped'] = 'Grouped Bar';
        }

        $defaultType = match (true) {
            isset($types['line']) => 'line',
            $hasGrouped => 'grouped',
            default => 'bar',
        };

        $requestedType = $input['chart'] ?? null;

        $type = $this->filter(
            $filters,
            'chart',
            'Jenis Grafik',
            $types,
            is_string($requestedType) && isset($types[$requestedType])
                ? $requestedType
                : $defaultType
        );


        $timeQuery = clone $query;

        if ($type === 'grouped') {
            $timeQuery->whereIn('o.id', $groupedIds);
        }

        $times = $timeQuery
            ->select(
                'o.year',
                'o.period_id',
                'p.name as period_name',
                'p.sort_order'
            )
            ->distinct()
            ->orderBy('o.year')
            ->orderBy('p.sort_order')
            ->get()
            ->mapWithKeys(fn($row) => [
                $this->timeKey($row) => [
                    'year' => (int) $row->year,
                    'period_id' => (int) $row->period_id,
                    'period_name' => $row->period_name,
                    'label' => $row->period_name === 'Tahunan'
                        ? (string) $row->year
                        : "{$row->period_name} {$row->year}",
                ],
            ])
            ->all();

        $labels = [];
        $recordsQuery = clone $query;

        if ($type === 'line') {
            $regions = DB::table('stat_regions')
                ->whereIn('id', $lineRegions)
                ->orderBy('sort_order')
                ->pluck('name', 'id')
                ->all();

            $region = $this->filter(
                $filters,
                'region',
                'Wilayah',
                $regions,
                $input['region'] ?? null
            );

            $timeOptions = array_combine(
                array_keys($times),
                array_column($times, 'label')
            );

            $from = $this->filter(
                $filters,
                'from',
                'Periode Awal',
                $timeOptions,
                $input['from'] ?? null
            );

            $to = $this->filter(
                $filters,
                'to',
                'Periode Akhir',
                array_reverse($timeOptions, true),
                $input['to'] ?? null
            );

            $keys = array_keys($timeOptions);

            $start = array_search($from, $keys, true);
            $end = array_search($to, $keys, true);

            if ($end < $start) {
                $end = $start;
                $filters['to']['selected'] = $from;
            }

            $labels = array_slice(
                $timeOptions,
                $start,
                $end - $start + 1,
                true
            );

            $recordsQuery->where('o.region_id', $region);
        } else {
            $yearOptions = [];

            foreach (array_reverse($times, true) as $time) {
                $yearOptions[$time['year']] = (string) $time['year'];
            }

            $year = $this->filter(
                $filters,
                'year',
                'Tahun',
                $yearOptions,
                $input['year'] ?? null
            );

            $periodOptions = [];

            foreach (array_reverse($times, true) as $time) {
                if ($time['year'] === (int) $year) {
                    $periodOptions[$time['period_id']] = $time['period_name'];
                }
            }

            $period = $this->filter(
                $filters,
                'period',
                'Periode',
                $periodOptions,
                $input['period'] ?? null
            );

            $recordsQuery
                ->where('o.year', $year)
                ->where('o.period_id', $period);
        }

        $records = $recordsQuery
            ->select(
                'o.year',
                'o.period_id',
                'o.region_id',
                'r.name as region_name',
                'v.series_id',
                'v.value'
            )
            ->orderBy('r.sort_order')
            ->orderBy('o.year')
            ->orderBy('p.sort_order')
            ->get();

        if ($type === 'line') {
            $records = $records->filter(
                fn($row) => array_key_exists(
                    $this->timeKey($row),
                    $labels
                )
            );
        } else {
            $labels = $records
                ->pluck('region_name', 'region_id')
                ->all();
        }

        $availableSeries = $records
            ->pluck('series_id')
            ->unique()
            ->all();

        $masterSeries = DashboardData::series($dataset);

        $seriesOptions = collect($masterSeries)
            ->filter(
                fn($item) => in_array($item->id, $availableSeries)
            )
            ->pluck('name', 'id')
            ->all();

        if (! $seriesOptions || ! $labels) {
            return compact('filters', 'frame', 'config', 'palette');
        }

        if (in_array($type, ['bar', 'horizontal'], true)) {
            $selectedSeries = $this->filter(
                $filters,
                'series',
                'Seri Statistik',
                $seriesOptions,
                $input['series'] ?? null
            );

            $seriesOptions = array_intersect_key(
                $seriesOptions,
                [$selectedSeries => true]
            );
        }

        $values = [];

        foreach ($records as $row) {
            $key = $type === 'line'
                ? $this->timeKey($row)
                : $row->region_id;

            $values[$row->series_id][$key] = (float) $row->value;
        }

        $series = [];
        $colors = array_column($masterSeries, 'color', 'id');

        foreach ($seriesOptions as $id => $name) {
            $series[] = [
                'name' => $name,
                'values' => array_map(
                    fn($key) => $values[$id][$key] ?? null,
                    array_keys($labels)
                ),
            ];

            $palette[] = $colors[$id] ?? '#2563EB';
        }

        $config = [
            'type' => $type,
            'unit' => $dataset->unit,
        ];

        $frame = [
            'labels' => array_values($labels),
            'series' => $series,
            'unit' => $dataset->unit,
        ];

        return compact('filters', 'frame', 'config', 'palette');
    }

    private function pick(
        array $options,
        mixed $value = null
    ): string {
        return is_scalar($value) &&
            array_key_exists((string) $value, $options)
            ? (string) $value
            : (string) (array_key_first($options) ?? '');
    }

    private function filter(
        array &$filters,
        string $name,
        string $label,
        array $options,
        mixed $value = null
    ): string {
        $selected = $this->pick($options, $value);

        $filters[$name] = compact(
            'label',
            'options',
            'selected'
        );

        return $selected;
    }

    private function timeKey(object $row): string
    {
        return "{$row->year}:{$row->period_id}";
    }
}
