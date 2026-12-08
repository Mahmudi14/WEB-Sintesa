<?php

namespace App\Services\Admin;

use App\Models\Indicator;
use App\Services\Statistics\IndicatorData;
use App\Services\Excel\IndicatorExcel;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IndicatorService
{
    public function __construct(
        protected IndicatorExcel $indicatorExcel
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
        $query = Indicator::query();

        $search = trim($filters['q'] ?? '');

        if ($search !== '') {
            $query->where(fn($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('short', 'like', "%{$search}%")
                ->orWhere('category', 'like', "%{$search}%"));
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        $publicationQuery = fn($query) => $query
            ->selectRaw('1')
            ->from('indicator_publications')
            ->whereColumn('indicator_id', 'indicators.id');

        $query->select('indicators.*')
            ->selectSub(
                DB::table('indicator_publications')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('indicator_id', 'indicators.id'),
                'publication_count'
            );

        match ($filters['status'] ?? null) {
            'archived' => $query->where('archived', true),

            'published' => $query
                ->where('archived', false)
                ->whereExists($publicationQuery),

            'draft' => $query
                ->where('archived', false)
                ->whereNotExists($publicationQuery),

            default => null,
        };

        $tables = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $ids = $tables->getCollection()->modelKeys();

        $ranges = array_fill_keys($ids, []);

        $records = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->whereIn('s.indicator_id', $ids)
            ->select('s.indicator_id', 'v.year')
            ->distinct()
            ->orderBy('v.year')
            ->get();

        foreach ($records as $record) {
            $ranges[$record->indicator_id][] = (int) $record->year;
        }

        return array_merge(
            $this->options(),
            compact('tables', 'ranges')
        );
    }

    public function getShowData(
        Indicator $indicator,
        mixed $requestedYear,
        mixed $tab,
        ?array $preview = null
    ): array {
        $years = IndicatorData::years($indicator);

        $year = $requestedYear
            ?? ($years ? max($years) : (int) date('Y'));

        abort_unless(
            is_scalar($year) &&
                preg_match('/^\d{4}$/D', (string) $year) &&
                $year >= 1900 &&
                $year <= 2100,
            422
        );

        $year = (int) $year;

        if ($years && ! in_array($year, $years, true)) {
            $year = max($years);
        }

        if (! in_array($tab, ['data', 'metadata', 'preview'], true)) {
            $tab = 'data';
        }

        $series = IndicatorData::series($indicator);
        $regions = IndicatorData::regions();
        $cells = IndicatorData::cells($indicator, $year);

        $publishedYears = DB::table('indicator_publications')
            ->where('indicator_id', $indicator->id)
            ->pluck('year')
            ->map(fn($year) => (int) $year)
            ->all();

        $chartMax = max([
            1,
            ...array_map(
                fn($value) => (float) $value,
                array_merge([], ...array_map('array_values', $cells))
            ),
        ]);

        return array_merge($this->options(), compact(
            'indicator',
            'years',
            'year',
            'tab',
            'series',
            'regions',
            'cells',
            'publishedYears',
            'preview',
            'chartMax'
        ));
    }

    public function create(
        array $metadata,
        ?string $filePath = null
    ): array {
        return DB::transaction(function () use ($metadata, $filePath) {
            $indicator = Indicator::create($metadata)->refresh();

            $preview = $filePath
                ? $this->indicatorExcel->preview($indicator, $filePath)
                : null;

            return [$indicator, $preview];
        });
    }

    public function update(
        Indicator $indicator,
        array $metadata,
        int $revision
    ): void {
        DB::transaction(function () use ($indicator, $metadata, $revision) {
            $table = $this->locked($indicator, $revision);

            if (
                IndicatorData::years($table) &&
                $table->unit !== $metadata['unit']
            ) {
                IndicatorData::fail(
                    'Satuan tidak boleh diubah setelah data dimasukkan. Buat tabel baru jika definisinya berubah.'
                );
            }

            $table->fill($metadata);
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
            $table = $this->locked($indicator, $revision);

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

            $old = IndicatorData::cells($table, $year);

            $count = 0;

            foreach ($cells as $regionId => $row) {
                if (! isset($regions[$regionId])) {
                    IndicatorData::fail('Wilayah tidak valid.');
                }

                foreach ($row as $seriesId => $value) {
                    if (! isset($series[$seriesId])) {
                        IndicatorData::fail('Seri tidak termasuk tabel ini.');
                    }

                    $value = IndicatorData::number(
                        $value,
                        $table->unit,
                        $regions[$regionId]->name . ' / ' . $series[$seriesId]->name
                    );

                    $oldValue = IndicatorData::number(
                        $old[$regionId][$seriesId] ?? null,
                        $table->unit,
                        'lama'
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

    public function rememberPreview(
        Session $session,
        Indicator $indicator,
        array $preview,
        string $userId
    ): void {
        $preview['token'] = Str::random(48);
        $preview['user_id'] = $userId;

        $session->put(
            $this->previewKey($indicator),
            $preview
        );
    }

    public function activePreview(
        Session $session,
        Indicator $indicator,
        string $userId
    ): ?array {
        $preview = $session->get(
            $this->previewKey($indicator)
        );

        if (
            ! is_array($preview) ||
            ($preview['expires'] ?? 0) < time() ||
            (int) ($preview['indicator_id'] ?? 0) !== (int) $indicator->id ||
            (int) ($preview['revision'] ?? -1) !== $indicator->revision ||
            (string) ($preview['user_id'] ?? '') !== $userId
        ) {
            return null;
        }

        return $preview;
    }

    public function requirePreview(
        Session $session,
        Indicator $indicator,
        string $userId,
        string $token
    ): array {
        $preview = $this->activePreview(
            $session,
            $indicator,
            $userId
        );

        if (
            ! $preview ||
            ! is_string($preview['token'] ?? null) ||
            ! hash_equals($preview['token'], $token)
        ) {
            IndicatorData::fail(
                'Preview import tidak tersedia, telah berubah, atau kedaluwarsa. Upload ulang file.'
            );
        }

        return $preview;
    }

    public function clearPreview(
        Session $session,
        Indicator $indicator
    ): void {
        $session->forget(
            $this->previewKey($indicator)
        );
    }

    public function previewImport(
        Session $session,
        Indicator $indicator,
        string $filePath,
        string $userId
    ): void {
        $this->clearPreview($session, $indicator);

        $preview = $this->indicatorExcel->preview(
            $indicator,
            $filePath
        );

        $this->rememberPreview(
            $session,
            $indicator,
            $preview,
            $userId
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
            $table = $this->locked($indicator, $revision);

            if ($table->revision !== (int) $preview['revision']) {
                IndicatorData::fail(
                    'Data berubah sejak preview dibuat. Upload ulang.'
                );
            }

            $this->indicatorExcel->apply($table, $preview);

            $table->revision++;
            $table->save();
        });
    }

    public function publish(
        Indicator $indicator,
        int $revision
    ): void {
        DB::transaction(function () use ($indicator, $revision) {
            $table = $this->locked($indicator, $revision);

            if ($table->archived) {
                IndicatorData::fail(
                    'Aktifkan kembali tabel sebelum publikasi.'
                );
            }

            $alreadyPublished = DB::table('indicator_publications')
                ->where('indicator_id', $table->id)
                ->exists();

            if ($alreadyPublished) {
                return;
            }

            $latestYear = DB::table('indicator_values as v')
                ->join(
                    'indicator_series as s',
                    's.id',
                    '=',
                    'v.indicator_series_id'
                )
                ->where('s.indicator_id', $table->id)
                ->whereNotNull('v.value')
                ->max('v.year');

            if ($latestYear === null) {
                IndicatorData::fail(
                    'Minimal satu nilai statistik harus tersedia.'
                );
            }

            $latestYear = (int) $latestYear;

            $snapshot = IndicatorData::snapshot(
                $table,
                $latestYear
            );

            $table->revision++;
            $table->save();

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
            $table = $this->locked($indicator, $revision);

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
            fn() => $this->locked($indicator, $revision)->delete()
        );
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

    private function previewKey(Indicator $indicator): string
    {
        return 'indicator_import_' . $indicator->id;
    }
}
