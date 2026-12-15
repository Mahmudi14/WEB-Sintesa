<?php

namespace App\Services\Admin;

use App\Models\DashboardDataset;
use App\Services\Statistics\DashboardAnalyzer;
use App\Services\Statistics\DashboardData;
use App\Services\Excel\DashboardExcel;
use App\Services\ImportPreviewService;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardService
{
    public function __construct(
        protected DashboardExcel $dashboardExcel,
        protected DashboardAnalyzer $dashboardAnalyzer,
        protected ImportPreviewService $importPreviewService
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
        $datasets = DashboardDataset::query()
            ->select([
                'id',
                'name',
                'category',
                'archived',
                'published_at',
                'revision',
            ])
            ->selectSub(
                DB::table('dashboard_observations')
                    ->selectRaw('MIN(year)')
                    ->whereColumn(
                        'dataset_id',
                        'dashboard_datasets.id'
                    ),
                'min_year'
            )
            ->selectSub(
                DB::table('dashboard_observations')
                    ->selectRaw('MAX(year)')
                    ->whereColumn(
                        'dataset_id',
                        'dashboard_datasets.id'
                    ),
                'max_year'
            )
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $catalog = $datasets->map(function ($dataset) {
            $status = match (true) {
                $dataset->archived => 'archived',
                $dataset->published_at !== null => 'published',
                default => 'draft',
            };

            $period = match (true) {
                $dataset->min_year === null => '—',
                $dataset->min_year == $dataset->max_year => (string) $dataset->min_year,
                default => "{$dataset->min_year}–{$dataset->max_year}",
            };

            return [
                'id' => $dataset->id,
                'name' => $dataset->name,
                'category' => $dataset->category,
                'period' => $period,
                'revision' => (int) $dataset->revision,
                'status' => $status,

                'statusLabel' => match ($status) {
                    'published' => 'Dipublikasikan',
                    'archived' => 'Diarsipkan',
                    default => 'Draft',
                },

                'url' => route(
                    'admin.dashboard.show',
                    $dataset
                ),

                'edit_url' => $dataset->archived
                    ? null
                    : route('admin.dashboard.show', [
                        'dataset' => $dataset->id,
                        'tab' => 'metadata',
                        'edit' => 1,
                    ]),

                'destroy_url' => route(
                    'admin.dashboard.destroy',
                    $dataset
                ),
            ];
        })->values()->all();

        return array_merge($this->options(), [
            'catalog' => $catalog,
            'totalDatasets' => count($catalog),
            'initialFilters' => $filters,
        ]);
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

        $payload['canPublish'] = $this->canPublish($dataset);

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

                    $this->importPreviewService->remember(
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

        $this->importPreviewService->remember(
            $session,
            $dataset,
            $preview,
            $userId
        );
    }


    public function commitImport(
        Session $session,
        DashboardDataset $dataset,
        string $userId,
        string $token
    ): void {
        $preview = $this->importPreviewService->requirePreview(
            $session,
            $dataset,
            $userId,
            $token
        );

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

        $this->importPreviewService->clear(
            $session,
            $dataset
        );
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

    public function publish(
        DashboardDataset $dataset,
        int $revision
    ): void {
        DB::transaction(function () use ($dataset, $revision) {
            $table = $this->locked($dataset, $revision);

            if (! $table->archived && $table->published_at !== null) {
                return;
            }

            if (! $this->hasValues($table)) {
                DashboardData::fail(
                    'Minimal satu nilai statistik harus tersedia sebelum publikasi.',
                    'data'
                );
            }

            $table->forceFill([
                'archived' => false,
                'published_at' => now(),
                'revision' => $table->revision + 1,
            ])->save();
        });
    }

    public function canPublish(DashboardDataset $dataset): bool
    {
        return ($dataset->archived || $dataset->published_at === null)
            && $this->hasValues($dataset);
    }

    private function hasValues(DashboardDataset $dataset): bool
    {
        return DB::table('dashboard_values as v')
            ->join('dashboard_series as s', 's.id', '=', 'v.series_id')
            ->join('dashboard_observations as o', 'o.id', '=', 'v.observation_id')
            ->where('s.dataset_id', $dataset->id)
            ->where('o.dataset_id', $dataset->id)
            ->whereNotNull('v.value')
            ->exists();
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
}
