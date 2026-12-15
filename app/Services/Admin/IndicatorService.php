<?php

namespace App\Services\Admin;

use App\Models\Indicator;
use App\Services\Excel\IndicatorExcel;
use App\Services\ImportPreviewService;
use App\Services\Statistics\IndicatorData;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

class IndicatorService
{
    public function __construct(
        protected IndicatorExcel $indicatorExcel,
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
        $ranges = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->select('s.indicator_id')
            ->selectRaw('MIN(v.year) as min_year')
            ->selectRaw('MAX(v.year) as max_year')
            ->groupBy('s.indicator_id');

        $tables = Indicator::query()
            ->leftJoinSub($ranges, 'ranges', function ($join) {
                $join->on(
                    'ranges.indicator_id',
                    '=',
                    'indicators.id'
                );
            })
            ->select([
                'indicators.id',
                'indicators.name',
                'indicators.short',
                'indicators.category',
                'indicators.archived',
                'indicators.revision',
                'ranges.min_year',
                'ranges.max_year',
            ])
            ->selectSub(
                DB::table('indicator_publications')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'indicator_id',
                        'indicators.id'
                    ),
                'publication_count'
            )
            ->orderBy('indicators.name')
            ->orderBy('indicators.id')
            ->get();

        $catalog = $tables->map(function ($table) {
            $status = match (true) {
                $table->archived => 'archived',
                $table->publication_count > 0 => 'published',
                default => 'draft',
            };

            $period = match (true) {
                $table->min_year === null => '—',
                $table->min_year == $table->max_year => (string) $table->min_year,
                default => "{$table->min_year}–{$table->max_year}",
            };

            return [
                'id' => $table->id,
                'name' => $table->name,
                'short' => $table->short,
                'category' => $table->category,
                'period' => $period,
                'revision' => (int) $table->revision,
                'status' => $status,

                'statusLabel' => match ($status) {
                    'published' => 'Dipublikasikan',
                    'archived' => 'Diarsipkan',
                    default => 'Draft',
                },

                'url' => route(
                    'admin.indicators.show',
                    $table
                ),

                'edit_url' => route('admin.indicators.show', [
                    'indicator' => $table->id,
                    'tab' => 'metadata',
                    'edit' => 1,
                ]),

                'destroy_url' => route(
                    'admin.indicators.destroy',
                    $table
                ),
            ];
        })->values()->all();

        return array_merge($this->options(), [
            'catalog' => $catalog,
            'initialFilters' => $filters,
        ]);
    }

    public function getShowData(
        Indicator $indicator,
        mixed $requestedYear,
        mixed $tab,
    ): array {
        $years = IndicatorData::years($indicator);

        rsort($years, SORT_NUMERIC);

        if (! in_array($tab, ['data', 'metadata', 'preview'], true)) {
            $tab = 'data';
        }

        $requestedYear = $requestedYear === ''
            ? null
            : $requestedYear;

        $year = $requestedYear
            ?? ($years ? max($years) : (int) date('Y'));

        abort_unless(
            is_scalar($year)
                && preg_match('/^\d{4}$/D', (string) $year)
                && $year >= 1900
                && $year <= 2100,
            422
        );

        $year = (int) $year;

        $selectedYear = $tab === 'data'
            && $requestedYear !== null
            && in_array($year, $years, true)
            ? $year
            : null;

        if ($years && ! in_array($year, $years, true)) {
            $year = max($years);
        }

        $series = IndicatorData::series($indicator);
        $regions = IndicatorData::regions();

        $cells = $tab === 'preview'
            ? IndicatorData::cells($indicator, $year)
            : [];

        $publishedYears = DB::table('indicator_publications')
            ->where('indicator_id', $indicator->id)
            ->pluck('year')
            ->map(fn($year) => (int) $year)
            ->all();

        $isPublished = ! $indicator->archived
            && ! empty($publishedYears);

        $canPublish = $tab === 'metadata'
            && ! $isPublished
            && $this->latestPublishableYear($indicator) !== null;

        $chartMax = max([
            1,
            ...array_map(
                fn($value) => (float) $value,
                array_merge([], ...array_map('array_values', $cells))
            ),
        ]);

        $payload = array_merge($this->options(), compact(
            'indicator',
            'years',
            'year',
            'selectedYear',
            'tab',
            'series',
            'regions',
            'cells',
            'publishedYears',
            'isPublished',
            'canPublish',
            'chartMax'
        ));

        if ($tab === 'data') {
            $payload = array_merge(
                $payload,
                IndicatorData::table(
                    $indicator,
                    $selectedYear
                )
            );
        }

        return $payload;
    }

    public function create(
        array $metadata,
        ?string $filePath,
        Session $session,
        string $userId
    ): array {
        return DB::transaction(function () use (
            $metadata,
            $filePath,
            $session,
            $userId
        ) {
            $indicator = Indicator::create($metadata)->refresh();

            $preview = $filePath
                ? $this->indicatorExcel->preview(
                    $indicator,
                    $filePath
                )
                : null;

            if ($preview !== null) {
                $this->importPreviewService->remember(
                    $session,
                    $indicator,
                    $preview,
                    $userId
                );
            }

            return [$indicator, $preview];
        });
    }

    public function update(
        Indicator $indicator,
        array $metadata,
        int $revision
    ): void {
        DB::transaction(function () use (
            $indicator,
            $metadata,
            $revision
        ) {
            $table = $this->locked(
                $indicator,
                $revision
            );

            if (
                IndicatorData::years($table)
                && $table->unit !== $metadata['unit']
            ) {
                IndicatorData::fail(
                    'Satuan tidak boleh diubah setelah data dimasukkan. Buat tabel baru jika definisinya berubah.'
                );
            }

            $table->fill($metadata);

            if (! $table->isDirty()) {
                return;
            }

            $table->revision++;
            $table->save();
        });
    }

    public function saveValues(
        Indicator $indicator,
        int $year,
        array $cells,
        int $revision
    ): int {
        return DB::transaction(function () use (
            $indicator,
            $year,
            $cells,
            $revision
        ) {
            $table = $this->locked(
                $indicator,
                $revision
            );

            if (! in_array($year, IndicatorData::years($table), true)) {
                IndicatorData::fail(
                    'Import Excel terlebih dahulu untuk tahun baru.'
                );
            }

            $series = array_column(
                IndicatorData::series($table),
                null,
                'id'
            );

            $regions = array_column(
                IndicatorData::regions(),
                null,
                'id'
            );

            $old = IndicatorData::cells(
                $table,
                $year
            );

            $count = 0;

            foreach ($cells as $regionId => $row) {
                if (! isset($regions[$regionId])) {
                    IndicatorData::fail(
                        'Wilayah tidak valid.'
                    );
                }

                foreach ($row as $seriesId => $value) {
                    if (! isset($series[$seriesId])) {
                        IndicatorData::fail(
                            'Seri tidak termasuk tabel ini.'
                        );
                    }

                    $label = $regions[$regionId]->name
                        . ' / '
                        . $series[$seriesId]->name;

                    $value = IndicatorData::number(
                        $value,
                        $table->unit,
                        $label
                    );

                    $oldValue = IndicatorData::number(
                        $old[$regionId][$seriesId] ?? null,
                        $table->unit,
                        $label
                    );

                    if ($oldValue === $value) {
                        continue;
                    }

                    IndicatorData::writeCell(
                        $seriesId,
                        $regionId,
                        $year,
                        $value
                    );

                    $count++;
                }
            }

            if ($count > 0) {
                $table->revision++;
                $table->save();
            }

            return $count;
        });
    }

    public function previewImport(
        Session $session,
        Indicator $indicator,
        string $filePath,
        string $userId
    ): void {
        $preview = $this->indicatorExcel->preview(
            $indicator,
            $filePath
        );

        $this->importPreviewService->remember(
            $session,
            $indicator,
            $preview,
            $userId
        );
    }

    public function getImportPreviewData(
        Indicator $indicator,
        array $preview
    ): array {
        $regions = IndicatorData::regions();

        $previewData = $preview['data'];

        krsort($previewData, SORT_NUMERIC);

        return compact(
            'indicator',
            'preview',
            'previewData',
            'regions'
        );
    }

    public function commitImport(
        Indicator $indicator,
        array $preview,
        int $revision
    ): void {
        DB::transaction(function () use (
            $indicator,
            $preview,
            $revision
        ) {
            $table = $this->locked(
                $indicator,
                $revision
            );

            if ($table->revision !== (int) $preview['revision']) {
                IndicatorData::fail(
                    'Data berubah sejak preview dibuat. Upload ulang.'
                );
            }

            $this->indicatorExcel->apply(
                $table,
                $preview
            );

            $table->revision++;
            $table->save();
        });
    }

    public function publish(
        Indicator $indicator,
        int $revision
    ): void {
        DB::transaction(function () use (
            $indicator,
            $revision
        ) {
            $table = $this->locked(
                $indicator,
                $revision
            );

            $alreadyPublished = $this->hasPublication(
                $table
            );

            if ($alreadyPublished && ! $table->archived) {
                return;
            }

            $latestYear = $this->latestPublishableYear(
                $table
            );

            if ($latestYear === null) {
                IndicatorData::fail(
                    'Minimal satu nilai statistik harus tersedia sebelum publikasi.'
                );
            }

            $table->archived = false;
            $table->revision++;
            $table->save();

            if ($alreadyPublished) {
                return;
            }

            $snapshot = IndicatorData::snapshot(
                $table,
                $latestYear
            );

            $snapshot['revision'] = $table->revision;

            DB::table('indicator_publications')->updateOrInsert(
                [
                    'indicator_id' => $table->id,
                    'year' => $latestYear,
                ],
                [
                    'snapshot' => json_encode(
                        $snapshot,
                        JSON_THROW_ON_ERROR
                    ),
                    'published_at' => now(),
                ]
            );
        });
    }

    public function archive(
        Indicator $indicator,
        bool $archived,
        int $revision
    ): void {
        DB::transaction(function () use (
            $indicator,
            $archived,
            $revision
        ) {
            $table = $this->locked(
                $indicator,
                $revision
            );

            if ($table->archived === $archived) {
                return;
            }

            $table->archived = $archived;
            $table->revision++;
            $table->save();
        });
    }

    public function delete(
        Indicator $indicator,
        int $revision
    ): void {
        DB::transaction(
            fn() => $this->locked(
                $indicator,
                $revision
            )->delete()
        );
    }

    private function hasPublication(
        Indicator $indicator
    ): bool {
        return DB::table('indicator_publications')
            ->where('indicator_id', $indicator->id)
            ->exists();
    }

    private function latestPublishableYear(
        Indicator $indicator
    ): ?int {
        $year = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->where('s.indicator_id', $indicator->id)
            ->whereNotNull('v.value')
            ->max('v.year');

        return $year === null
            ? null
            : (int) $year;
    }

    private function locked(
        Indicator $indicator,
        int $revision
    ): Indicator {
        $table = Indicator::query()
            ->lockForUpdate()
            ->findOrFail($indicator->id);

        if ($table->revision !== $revision) {
            IndicatorData::fail(
                'Data telah berubah. Muat ulang halaman sebelum menyimpan.'
            );
        }

        return $table;
    }
}
