<?php

namespace App\Services;

use App\Models\DataResource;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ResourceService
{
    public const CATEGORIES = [
        'Publikasi' => [
            'icon' => 'phenomenon',
            'color' => 'blue',
        ],

        'Dataset' => [
            'icon' => 'table',
            'color' => 'green',
        ],

        'Metadata' => [
            'icon' => 'phenomenon',
            'color' => 'purple',
        ],

        'Dokumen' => [
            'icon' => 'folder',
            'color' => 'amber',
        ],
    ];

    public static function categories(): array
    {
        return self::CATEGORIES;
    }

    public static function rules(): array
    {
        return [
            'title' => 'required|string|max:255',

            'description' => 'required|string|max:10000',

            'category' => [
                'required',
                'string',
                Rule::in(array_keys(self::categories())),
            ],

            'year' => 'required|integer|between:1900,2100',

            'source_name' => 'required|string|max:255',

            'url' => 'required|string|url:http,https|max:2048',
        ];
    }

    public static function attributes(): array
    {
        return [
            'title' => 'judul resource',
            'description' => 'deskripsi',
            'category' => 'kategori',
            'year' => 'tahun',
            'source_name' => 'nama sumber',
            'url' => 'URL resource',
        ];
    }

    public function getIndexData(array $filters): array
    {
        return $this->getCatalogData(true, $filters);
    }

    public function getPortalData(): array
    {
        return $this->getCatalogData(false);
    }

    public function getFormData(
        ?DataResource $resource = null
    ): array {
        return [
            'resource' => $resource,
            'categories' => self::categories(),
        ];
    }

    private function getCatalogData(
        bool $admin,
        array $filters = []
    ): array {
        $categories = self::categories();

        $catalog = DataResource::query()
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get()
            ->map(function (DataResource $resource) use (
                $admin,
                $categories
            ) {
                $config = $categories[$resource->category] ?? [];

                return [
                    'id' => $resource->id,
                    'name' => $resource->title,
                    'description' => $resource->description,

                    'short' => Str::limit(
                        $resource->description,
                        100
                    ),

                    'category' => $resource->category,
                    'year' => $resource->year,
                    'source_name' => $resource->source_name,
                    'url' => $resource->url,

                    'icon' => $config['icon'] ?? 'folder',
                    'color' => $config['color'] ?? 'blue',

                    'detail_url' => $admin
                        ? route('admin.resources.show', $resource)
                        : null,

                    'edit_url' => $admin
                        ? route('admin.resources.show', [
                            'resource' => $resource->id,
                            'edit' => 1,
                        ])
                        : null,

                    'destroy_url' => $admin
                        ? route('admin.resources.destroy', $resource)
                        : null,
                ];
            })
            ->all();

        $categoryOptions = [
            [
                'value' => '',
                'label' => 'Semua Kategori',
            ],

            ...array_map(
                fn($category) => [
                    'value' => $category,
                    'label' => $category,
                ],
                array_keys($categories)
            ),
        ];

        $years = collect($catalog)
            ->pluck('year')
            ->merge(
                isset($filters['year'])
                    ? [(int) $filters['year']]
                    : []
            )
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $yearOptions = [
            [
                'value' => '',
                'label' => 'Semua Tahun',
            ],

            ...array_map(
                fn($year) => [
                    'value' => (string) $year,
                    'label' => (string) $year,
                ],
                $years
            ),
        ];

        $initialFilters = [
            'q' => $filters['q'] ?? '',
            'category' => $filters['category'] ?? '',
            'year' => (string) ($filters['year'] ?? ''),
        ];

        return compact(
            'catalog',
            'categories',
            'categoryOptions',
            'yearOptions',
            'initialFilters'
        );
    }
}
