<?php

namespace App\Services\Admin;

use App\Models\DashboardDataset;
use App\Services\Statistics\DashboardAnalyzer;
use App\Services\Statistics\DashboardData;
use App\Services\Excel\DashboardExcel;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DashboardService
{
    public function __construct(
        protected DashboardExcel $dashboardExcel,
        protected DashboardAnalyzer $dashboardAnalyzer
    ) {}

    public function options(): array
    {
        return [
            'categories' => config('sintesa_indicators.categories', []),
            'units' => config('sintesa_indicators.units', []),
        ];
    }

    public function getIndexData(array $filters = []): array
    {
        $query = DashboardDataset::query();

        $search = trim($filters['q'] ?? '');

        if ($search !== '') {
            $query->where(fn($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('category', 'like', "%{$search}%"));
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        match ($filters['status'] ?? null) {
            'draft' => $query
                ->where('archived', false)
                ->whereNull('published_at'),

            'published' => $query->published(),

            'archived' => $query->where('archived', true),

            default => null,
        };

        $datasets = $query
            ->select('dashboard_datasets.*')
            ->selectSub(
                DB::table('dashboard_observations')
                    ->selectRaw('MIN(year)')
                    ->whereColumn('dataset_id', 'dashboard_datasets.id'),
                'min_year'
            )
            ->selectSub(
                DB::table('dashboard_observations')
                    ->selectRaw('MAX(year)')
                    ->whereColumn('dataset_id', 'dashboard_datasets.id'),
                'max_year'
            )
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $totalDatasets = DashboardDataset::count();

        return array_merge(
            $this->options(),
            compact('datasets', 'totalDatasets')
        );
    }

    public function getShowData(
        DashboardDataset $dataset,
        string $tab,
        array $input = []
    ): array {
        $series = DashboardData::series($dataset);
        $years = DashboardData::years($dataset);
        $periods = DashboardData::periods($dataset);
        $dimensions = $dataset->dimensions ?? [];

        $hasPeriod = $periods && $periods[0]->name_key !== 'tahunan';

        $seriesCount = count($series);

        $observationCount = DB::table('dashboard_observations')
            ->where('dataset_id', $dataset->id)
            ->count();

        $payload = array_merge($this->options(), compact(
            'dataset',
            'tab',
            'series',
            'years',
            'periods',
            'dimensions',
            'hasPeriod',
            'seriesCount',
            'observationCount'
        ));

        if ($tab === 'data') {
            $selectedYear = isset($input['year'])
                ? (int) $input['year']
                : null;

            $selectedPeriod = isset($input['period'])
                ? (int) $input['period']
                : null;

            $periodIds = array_map(
                'intval',
                array_column($periods, 'id')
            );

            abort_if(
                $selectedYear !== null &&
                    ! in_array($selectedYear, $years, true),
                422
            );

            abort_if(
                $selectedPeriod !== null &&
                    ! in_array($selectedPeriod, $periodIds, true),
                422
            );

            $payload = array_merge(
                $payload,
                DashboardData::table(
                    $dataset,
                    $selectedYear,
                    $selectedPeriod
                ),
                compact('selectedYear', 'selectedPeriod')
            );
        }

        if ($tab === 'preview') {
            $payload['chart'] = $this->dashboardAnalyzer->preview(
                $dataset,
                $input
            );
        }

        return $payload;
    }

    public function create(
        array $metadata,
        ?string $filePath,
        Session $session,
        string $userId
    ): DashboardDataset {
        try {
            return DB::transaction(function () use (
                $metadata,
                $filePath,
                $session,
                $userId
            ) {
                $dataset = DashboardDataset::create($metadata)->refresh();

                if ($filePath !== null) {
                    $preview = $this->dashboardExcel->preview(
                        $dataset,
                        $filePath
                    );

                    $this->rememberPreview(
                        $session,
                        $dataset,
                        $preview,
                        $userId
                    );
                }

                return $dataset;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'name' => 'Nama dataset sudah tersedia dalam kategori ini.',
            ]);
        }
    }

    public function update(
        DashboardDataset $dataset,
        array $metadata,
        int $revision
    ): void {
        try {
            DB::transaction(function () use (
                $dataset,
                $metadata,
                $revision
            ) {
                $table = $this->locked(
                    $dataset,
                    $revision,
                    activeOnly: true,
                    message: 'Dataset telah berubah. Muat ulang halaman.'
                );

                if ($table->unit !== $metadata['unit']) {
                    $table->forceFill([
                        'allowed_charts' => null,
                        'default_chart' => null,
                        'published_at' => null,
                        'measure_type' => null,
                        'composition_axes' => null,
                    ]);
                }

                $table->fill($metadata);
                $table->revision++;
                $table->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'name' => 'Nama dataset sudah tersedia dalam kategori ini.',
            ]);
        }
    }

    public function previewImport(
        Session $session,
        DashboardDataset $dataset,
        string $filePath,
        string $userId
    ): void {
        abort_if($dataset->archived, 403);

        $preview = $this->dashboardExcel->preview(
            $dataset,
            $filePath
        );

        $this->rememberPreview(
            $session,
            $dataset,
            $preview,
            $userId
        );
    }

    public function activePreview(
        Session $session,
        DashboardDataset $dataset,
        string $userId
    ): ?array {
        $token = $session->get(
            $this->previewSessionKey($dataset)
        );

        if (! is_string($token)) {
            return null;
        }

        $preview = Cache::store('file')->get(
            $this->previewCacheKey($token)
        );

        if (
            ! is_array($preview) ||
            $dataset->archived ||
            ($preview['expires'] ?? 0) <= time() ||
            (int) ($preview['dataset_id'] ?? 0) !== (int) $dataset->id ||
            (int) ($preview['revision'] ?? -1) !== (int) $dataset->revision ||
            ($preview['user_id'] ?? '') !== $userId ||
            ! is_string($preview['token'] ?? null) ||
            ! hash_equals($preview['token'], $token)
        ) {
            return null;
        }

        return $preview;
    }

    public function commitImport(
        Session $session,
        DashboardDataset $dataset,
        string $userId,
        string $token
    ): void {
        $preview = $this->activePreview(
            $session,
            $dataset,
            $userId
        );

        if (! $preview || ! hash_equals($preview['token'], $token)) {
            DashboardData::fail(
                'Preview tidak tersedia atau telah kedaluwarsa. Lakukan import ulang.'
            );
        }

        DB::transaction(function () use ($dataset, $preview) {
            $table = $this->locked(
                $dataset,
                (int) $preview['revision'],
                activeOnly: true,
                message: 'Dataset telah berubah. Lakukan import ulang.',
                field: 'file'
            );

            DashboardData::apply($table, $preview);
        });

        $this->clearPreview($session, $dataset);
    }

    public function cancelImport(
        Session $session,
        DashboardDataset $dataset,
        string $token
    ): void {
        $activeToken = $session->get(
            $this->previewSessionKey($dataset)
        );

        if (
            ! is_string($activeToken) ||
            ! hash_equals($activeToken, $token)
        ) {
            DashboardData::fail(
                'Preview telah berubah. Muat ulang halaman.'
            );
        }

        $this->clearPreview($session, $dataset);
    }

    public function clearPreview(
        Session $session,
        DashboardDataset $dataset
    ): void {
        $token = $session->pull(
            $this->previewSessionKey($dataset)
        );

        if (is_string($token)) {
            Cache::store('file')->forget(
                $this->previewCacheKey($token)
            );
        }
    }

    public function archive(
        DashboardDataset $dataset,
        bool $archived,
        int $revision
    ): void {
        DB::transaction(function () use (
            $dataset,
            $archived,
            $revision
        ) {
            $table = $this->locked($dataset, $revision);

            $table->archived = $archived;
            $table->revision++;
            $table->save();
        });
    }

    public function delete(
        DashboardDataset $dataset,
        int $revision
    ): void {
        DB::transaction(
            fn() => $this->locked($dataset, $revision)->delete()
        );
    }

    private function rememberPreview(
        Session $session,
        DashboardDataset $dataset,
        array $preview,
        string $userId
    ): void {
        $token = Str::random(48);

        $ttl = (int) config(
            'sintesa_dashboard.import.preview_ttl',
            1800
        );

        $preview['token'] = $token;
        $preview['user_id'] = $userId;
        $preview['expires'] = time() + $ttl;

        $cache = Cache::store('file');

        if (! $cache->put($this->previewCacheKey($token), $preview, $ttl)) {
            DashboardData::fail(
                'Preview tidak dapat disimpan. Silakan coba kembali.'
            );
        }

        $sessionKey = $this->previewSessionKey($dataset);
        $oldToken = $session->get($sessionKey);

        if (is_string($oldToken)) {
            $cache->forget(
                $this->previewCacheKey($oldToken)
            );
        }

        $session->put($sessionKey, $token);
    }

    private function locked(
        DashboardDataset $dataset,
        int $revision,
        bool $activeOnly = false,
        string $message = 'Dataset telah berubah. Muat ulang halaman sebelum melanjutkan.',
        string $field = 'data'
    ): DashboardDataset {
        $table = DashboardDataset::query()
            ->lockForUpdate()
            ->findOrFail($dataset->id);

        abort_if($activeOnly && $table->archived, 403);

        if ($table->revision !== $revision) {
            DashboardData::fail($message, $field);
        }

        return $table;
    }

    private function previewSessionKey(DashboardDataset $dataset): string
    {
        return 'dashboard_import_' . $dataset->id;
    }

    private function previewCacheKey(string $token): string
    {
        return 'sintesa-dashboard-preview-' . $token;
    }
}
