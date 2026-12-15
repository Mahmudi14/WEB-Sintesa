<?php

namespace App\Services;

use App\Models\Phenomenon;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PhenomenonService
{
    public const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public const DIRECTIONS = [
        'naik' => 'Naik',
        'turun' => 'Turun',
        'tetap' => 'Tetap',
    ];

    private const SESSION_KEY = 'phenomenon_import_token';

    private const PREVIEW_TTL = 1800;

    public static function regions(): array
    {
        return DB::table('stat_regions')
            ->orderBy('sort_order')
            ->get()
            ->all();
    }

    public static function categories(): array
    {
        return config('sintesa_indicators.categories', []);
    }

    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],

            'year' => ['required', 'integer', 'between:1900,2100'],

            'regions' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'regions.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('stat_regions', 'id'),
            ],

            'categories' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'categories.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(self::categories()),
            ],

            'months' => ['required', 'array', 'list', 'min:1', 'max:12'],
            'months.*' => [
                'required',
                'integer',
                'distinct',
                'between:1,12',
            ],

            'relevances' => ['sometimes', 'array', 'list', 'max:30'],
            'relevances.*' => ['required', 'array:indicator_name,direction'],
            'relevances.*.indicator_name' => [
                'required',
                'string',
                'max:255',
            ],
            'relevances.*.direction' => [
                'required',
                Rule::in(array_keys(self::DIRECTIONS)),
            ],

            'sources' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'sources.*' => ['required', 'array:name,url'],
            'sources.*.name' => [
                'required',
                'string',
                'max:255',
            ],
            'sources.*.url' => [
                'required',
                'string',
                'url:http,https',
                'max:2048',
            ],
        ];
    }

    public static function attributes(): array
    {
        return [
            'title' => 'judul fenomena',
            'description' => 'deskripsi',
            'year' => 'tahun',
            'regions' => 'wilayah',
            'regions.*' => 'wilayah',
            'categories' => 'kategori',
            'categories.*' => 'kategori',
            'months' => 'bulan',
            'months.*' => 'bulan',
            'relevances' => 'relevansi statistik',
            'relevances.*.indicator_name' => 'nama indikator',
            'relevances.*.direction' => 'arah perubahan',
            'sources' => 'sumber informasi',
            'sources.*.name' => 'nama sumber',
            'sources.*.url' => 'URL sumber',
        ];
    }

    public static function normalize(array $data): array
    {
        $regions = array_map('intval', $data['regions']);
        $categories = array_map('trim', $data['categories']);
        $months = array_map('intval', $data['months']);

        sort($regions, SORT_NUMERIC);
        sort($categories, SORT_STRING);
        sort($months, SORT_NUMERIC);

        $normalized = [
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'year' => (int) $data['year'],
            'regions' => array_values($regions),
            'categories' => array_values($categories),
            'months' => array_values($months),

            'relevances' => array_values(array_map(
                fn($item) => [
                    'indicator_name' => trim($item['indicator_name']),
                    'direction' => $item['direction'],
                ],
                $data['relevances'] ?? []
            )),

            'sources' => array_values(array_map(
                fn($item) => [
                    'name' => trim($item['name']),
                    'url' => trim($item['url']),
                ],
                $data['sources']
            )),
        ];

        $identity = $normalized;

        foreach (['relevances', 'sources'] as $field) {
            usort(
                $identity[$field],
                fn($a, $b) => strcmp(
                    json_encode($a, JSON_THROW_ON_ERROR),
                    json_encode($b, JSON_THROW_ON_ERROR)
                )
            );
        }

        $normalized['identity_key'] = hash(
            'sha256',
            json_encode($identity, JSON_THROW_ON_ERROR)
        );

        return $normalized;
    }

    public static function periodLabel(int $year, array $months): string
    {
        $months = array_values(array_unique(
            array_map('intval', $months)
        ));

        sort($months, SORT_NUMERIC);

        if (! $months) {
            return (string) $year;
        }

        $first = $months[0];
        $last = $months[count($months) - 1];

        if (count($months) > 1 && $months === range($first, $last)) {
            return self::MONTHS[$first]
                . '–'
                . self::MONTHS[$last]
                . ' '
                . $year;
        }

        return implode(', ', array_map(
            fn($month) => self::MONTHS[$month],
            $months
        )) . ' ' . $year;
    }

    public function getPortalData(): array
    {
        $phenomena = $this->present(
            Phenomenon::query()
                ->orderByDesc('year')
                ->orderByDesc('id')
                ->get()
                ->all()
        );

        $regions = array_map(
            fn($region) => $region->name,
            self::regions()
        );

        $categories = self::categories();

        $currentYear = now('Asia/Makassar')->year;

        $years = collect($phenomena)
            ->pluck('year')
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $defaultYear = in_array($currentYear, $years, true)
            ? $currentYear
            : ($years[0] ?? $currentYear);

        if (! $years) {
            $years = [$currentYear];
        }

        $months = self::MONTHS;

        return compact(
            'phenomena',
            'regions',
            'categories',
            'years',
            'months',
            'defaultYear'
        );
    }


    public function getIndexData(array $filters): array
    {
        $records = Phenomenon::query()
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get()
            ->all();

        $catalog = array_map(
            fn($item) => [
                'id' => $item['id'],
                'name' => $item['title'],
                'description' => $item['description'],
                'short' => Str::limit($item['description'], 90),

                'region_ids' => $item['region_ids'],
                'regions' => $item['regions'],
                'categories' => $item['categories'],

                'year' => $item['year'],
                'months' => $item['months'],
                'period' => $item['period'],

                'url' => route(
                    'admin.phenomena.show',
                    $item['id']
                ),

                'edit_url' => route('admin.phenomena.show', [
                    'phenomenon' => $item['id'],
                    'edit' => 1,
                ]),

                'destroy_url' => route(
                    'admin.phenomena.destroy',
                    $item['id']
                ),
            ],
            $this->present($records)
        );

        $regionOptions = [
            [
                'value' => '',
                'label' => 'Semua Wilayah',
            ],

            ...array_map(
                fn($region) => [
                    'value' => (string) $region->id,
                    'label' => $region->name,
                ],
                self::regions()
            ),
        ];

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
                self::categories()
            ),
        ];

        $years = collect($catalog)
            ->pluck('year')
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

        $monthOptions = [
            [
                'value' => '',
                'label' => 'Semua Bulan',
            ],
        ];

        foreach (self::MONTHS as $number => $label) {
            $monthOptions[] = [
                'value' => (string) $number,
                'label' => $label,
            ];
        }

        $initialFilters = [
            'q' => $filters['q'] ?? '',
            'region' => (string) ($filters['region'] ?? ''),
            'category' => $filters['category'] ?? '',
            'year' => (string) ($filters['year'] ?? ''),
            'month' => (string) ($filters['month'] ?? ''),
        ];

        return compact(
            'catalog',
            'regionOptions',
            'categoryOptions',
            'yearOptions',
            'monthOptions',
            'initialFilters'
        );
    }


    public function getFormData(?Phenomenon $phenomenon = null): array
    {
        $record = $phenomenon
            ? $this->present([$phenomenon])[0]
            : null;

        return [
            'phenomenon' => $phenomenon,
            'record' => $record,
            'regions' => self::regions(),
            'categories' => self::categories(),
            'months' => self::MONTHS,
            'directions' => self::DIRECTIONS,
        ];
    }

    public function create(array $data): Phenomenon
    {
        $row = self::normalize($data);

        return DB::transaction(function () use ($row) {
            $phenomenon = $this->insert($row);

            if (! $phenomenon->wasRecentlyCreated) {
                $this->duplicate();
            }

            return $phenomenon;
        });
    }

    public function update(Phenomenon $phenomenon, array $data): void
    {
        $row = self::normalize($data);

        try {
            DB::transaction(function () use ($phenomenon, $row) {
                $record = Phenomenon::query()
                    ->lockForUpdate()
                    ->findOrFail($phenomenon->id);

                $record->update($this->mainFields($row));

                $this->syncChildren($record->id, $row);
            });
        } catch (UniqueConstraintViolationException $exception) {
            $this->duplicate();
        }
    }

    private function insert(array $row): Phenomenon
    {
        $phenomenon = Phenomenon::createOrFirst(
            ['identity_key' => $row['identity_key']],
            $this->mainFields($row)
        );

        if ($phenomenon->wasRecentlyCreated) {
            $this->syncChildren($phenomenon->id, $row);
        }

        return $phenomenon;
    }

    private function mainFields(array $row): array
    {
        return [
            'title' => $row['title'],
            'description' => $row['description'],
            'year' => $row['year'],
            'identity_key' => $row['identity_key'],
        ];
    }

    private function syncChildren(int $id, array $row): void
    {
        $tables = [
            'phenomenon_regions' => array_map(
                fn($value) => ['region_id' => $value],
                $row['regions']
            ),

            'phenomenon_categories' => array_map(
                fn($value) => ['category' => $value],
                $row['categories']
            ),

            'phenomenon_months' => array_map(
                fn($value) => ['month' => $value],
                $row['months']
            ),

            'phenomenon_relevances' => $row['relevances'],
            'phenomenon_sources' => $row['sources'],
        ];

        foreach ($tables as $table => $items) {
            DB::table($table)
                ->where('phenomenon_id', $id)
                ->delete();

            if (! $items) {
                continue;
            }

            DB::table($table)->insert(array_map(
                fn($item) => [
                    'phenomenon_id' => $id,
                    ...$item,
                ],
                $items
            ));
        }
    }

    private function present(array $records): array
    {
        $result = [];

        foreach (array_chunk($records, 500) as $chunk) {
            array_push($result, ...$this->hydrate($chunk));
        }

        return $result;
    }

    private function hydrate(array $records): array
    {
        $ids = array_map(
            fn(Phenomenon $item) => $item->id,
            $records
        );

        $regions = DB::table('phenomenon_regions as pr')
            ->join('stat_regions as r', 'r.id', '=', 'pr.region_id')
            ->whereIn('pr.phenomenon_id', $ids)
            ->orderBy('r.sort_order')
            ->select('pr.phenomenon_id', 'r.id', 'r.name')
            ->get()
            ->groupBy('phenomenon_id');

        $categories = DB::table('phenomenon_categories')
            ->whereIn('phenomenon_id', $ids)
            ->orderBy('category')
            ->get()
            ->groupBy('phenomenon_id');

        $months = DB::table('phenomenon_months')
            ->whereIn('phenomenon_id', $ids)
            ->orderBy('month')
            ->get()
            ->groupBy('phenomenon_id');

        $relevances = DB::table('phenomenon_relevances')
            ->whereIn('phenomenon_id', $ids)
            ->orderBy('id')
            ->get()
            ->groupBy('phenomenon_id');

        $sources = DB::table('phenomenon_sources')
            ->whereIn('phenomenon_id', $ids)
            ->orderBy('id')
            ->get()
            ->groupBy('phenomenon_id');

        return array_map(function (Phenomenon $record) use (
            $regions,
            $categories,
            $months,
            $relevances,
            $sources
        ) {
            $id = $record->id;

            $regionRows = $regions->get($id, collect());

            $selectedMonths = $months
                ->get($id, collect())
                ->pluck('month')
                ->map(fn($month) => (int) $month)
                ->all();

            return [
                'id' => $id,
                'title' => $record->title,
                'description' => $record->description,
                'year' => $record->year,

                'region_ids' => $regionRows
                    ->pluck('id')
                    ->map(fn($value) => (int) $value)
                    ->all(),

                'regions' => $regionRows->pluck('name')->all(),

                'categories' => $categories
                    ->get($id, collect())
                    ->pluck('category')
                    ->all(),

                'months' => $selectedMonths,

                'period' => self::periodLabel(
                    $record->year,
                    $selectedMonths
                ),

                'relevances' => $relevances
                    ->get($id, collect())
                    ->map(fn($item) => [
                        'indicator_name' => $item->indicator_name,
                        'direction' => $item->direction,
                    ])
                    ->values()
                    ->all(),

                'sources' => $sources
                    ->get($id, collect())
                    ->map(fn($item) => [
                        'name' => $item->name,
                        'url' => $item->url,
                    ])
                    ->values()
                    ->all(),
            ];
        }, $records);
    }

    public function rememberPreview(
        Session $session,
        array $rows,
        string $userId
    ): void {
        $existing = [];

        foreach (array_chunk(array_column($rows, 'identity_key'), 500) as $keys) {
            $matches = Phenomenon::whereIn('identity_key', $keys)
                ->pluck('identity_key');

            foreach ($matches as $key) {
                $existing[$key] = true;
            }
        }

        $seen = [];

        foreach ($rows as &$row) {
            $key = $row['identity_key'];

            $row['duplicate'] = isset($existing[$key])
                || isset($seen[$key]);

            $seen[$key] = true;
        }

        unset($row);

        $token = Str::random(48);

        $preview = [
            'token' => $token,
            'user_id' => $userId,
            'rows' => $rows,
        ];

        if (! Cache::store('file')->put(
            $this->cacheKey($token),
            $preview,
            self::PREVIEW_TTL
        )) {
            $this->fail('Preview tidak dapat disimpan.');
        }

        $this->clearPreview($session);

        $session->put(self::SESSION_KEY, $token);
    }

    public function activePreview(
        Session $session,
        string $userId
    ): ?array {
        $token = $session->get(self::SESSION_KEY);

        if (! is_string($token)) {
            return null;
        }

        $preview = Cache::store('file')->get(
            $this->cacheKey($token)
        );

        return is_array($preview)
            && ($preview['user_id'] ?? null) === $userId
            && ($preview['token'] ?? null) === $token
            ? $preview
            : null;
    }

    public function commitImport(
        Session $session,
        string $userId,
        string $token
    ): array {
        $preview = $this->requirePreview(
            $session,
            $userId,
            $token
        );

        $result = DB::transaction(function () use ($preview) {
            $created = 0;

            foreach ($preview['rows'] as $row) {
                if ($row['duplicate']) {
                    continue;
                }

                $phenomenon = $this->insert($row);

                $created += (int) $phenomenon->wasRecentlyCreated;
            }

            return [
                $created,
                count($preview['rows']) - $created,
            ];
        });

        $this->clearPreview($session, $token);

        return $result;
    }

    public function cancelImport(
        Session $session,
        string $userId,
        string $token
    ): void {
        $this->requirePreview($session, $userId, $token);

        $this->clearPreview($session, $token);
    }

    private function requirePreview(
        Session $session,
        string $userId,
        string $token
    ): array {
        $preview = $this->activePreview($session, $userId);

        if (! $preview || ! hash_equals($preview['token'], $token)) {
            $this->fail(
                'Preview tidak tersedia atau telah kedaluwarsa. Lakukan import ulang.'
            );
        }

        return $preview;
    }

    private function clearPreview(
        Session $session,
        ?string $expected = null
    ): void {
        $token = $session->get(self::SESSION_KEY);

        if (
            is_string($token)
            && ($expected === null || hash_equals($expected, $token))
        ) {
            Cache::store('file')->forget($this->cacheKey($token));

            $session->forget(self::SESSION_KEY);
        }
    }

    private function cacheKey(string $token): string
    {
        return 'sintesa-phenomenon-preview-' . $token;
    }

    private function duplicate(): never
    {
        throw ValidationException::withMessages([
            'title' => 'Fenomena dengan informasi yang sama sudah tersedia.',
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }


    public function getLatest(int $limit = 3): array
    {
        return $this->present(
            Phenomenon::query()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->all()
        );
    }
}
