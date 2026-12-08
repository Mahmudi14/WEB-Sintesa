<?php

namespace App\Services\Portal;

use App\Models\DashboardDataset;
use App\Services\Statistics\DashboardAnalyzer;

class DashboardService
{
    public function __construct(
        protected DashboardAnalyzer $dashboardAnalyzer
    ) {}

    public function getIndexData(array $input = []): array
    {
        $datasets = DashboardDataset::query()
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
                'default_chart',
            ]);

        $dataset = null;
        $chart = null;
        $mainFilters = [];
        $chartFilters = [];

        if ($datasets->isEmpty()) {
            return compact(
                'datasets',
                'dataset',
                'chart',
                'mainFilters',
                'chartFilters'
            );
        }

        $categories = $datasets->pluck('category')
            ->unique()
            ->values()
            ->all();

        $requested = $input['dataset'] ?? null;

        $requestedDataset = null;

        if ($requested !== null && $requested !== '') {
            abort_unless(is_scalar($requested), 404);

            $requestedDataset = $datasets->first(
                fn($item) => (string) $item->id === (string) $requested
            );

            abort_unless($requestedDataset, 404);
        }

        $category = $input['category']
            ?? $requestedDataset?->category
            ?? $categories[0];

        if (! is_string($category) || ! in_array($category, $categories, true)) {
            $category = $categories[0];
        }

        $categoryDatasets = $datasets
            ->whereStrict('category', $category)
            ->values();

        $dataset = $requestedDataset?->category === $category
            ? $requestedDataset
            : $categoryDatasets->first();

        $mainFilters = [
            'category' => $this->dropdown(
                'Kategori',
                array_combine($categories, $categories),
                $category
            ),
            'dataset' => $this->dropdown(
                'Data',
                $categoryDatasets->pluck('name', 'id')->all(),
                (string) $dataset->id
            ),
        ];

        $chart = $this->dashboardAnalyzer->preview($dataset, $input);

        $chartFilters = $this->chartFilters($chart['filters']);

        return compact(
            'datasets',
            'dataset',
            'chart',
            'mainFilters',
            'chartFilters'
        );
    }

    private function chartFilters(array $filters): array
    {
        $result = [];

        $order = [
            'chart',
            'year',
            'period',
            'dimension',
            'region',
            'from',
            'to',
            'series',
        ];

        foreach ($order as $name) {
            $filter = $filters[$name] ?? null;

            if (! $filter || ! $filter['options']) {
                continue;
            }

            $options = $filter['options'];

            if (
                count($options) === 1 &&
                in_array($name, ['dimension', 'period'], true) &&
                in_array(reset($options), ['Tanpa dimensi', 'Tahunan'], true)
            ) {
                continue;
            }

            $result[$name] = $this->dropdown(
                $filter['label'],
                $options,
                $filter['selected']
            );
        }

        return $result;
    }

    private function dropdown(
        string $label,
        array $options,
        string $selected
    ): array {
        return [
            'label' => $label,
            'selected' => $selected,
            'initial' => $options[$selected] ?? 'Pilih',
            'options' => array_map(
                fn($value, $name) => [
                    'value' => (string) $value,
                    'label' => (string) $name,
                ],
                array_keys($options),
                array_values($options)
            ),
        ];
    }
}
