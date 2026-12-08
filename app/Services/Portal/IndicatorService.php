<?php

namespace App\Services\Portal;

use App\Models\Indicator;
use App\Services\Excel\IndicatorExcel;
use App\Services\Statistics\IndicatorData;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IndicatorService
{
    public function __construct(
        protected IndicatorData $indicatorData,
        protected IndicatorExcel $indicatorExcel
    ) {}

    public function getIndexData(): array
    {
        return $this->indicatorData->publicPayload();
    }

    public function getData(
        Indicator $indicator,
        mixed $year = null
    ): array {
        $this->ensurePublished($indicator);

        $series = IndicatorData::series($indicator);
        $regions = IndicatorData::regions();
        $years = $this->availableYears($indicator);

        $selectedYear = $this->resolveYear(
            $year,
            $years
        );

        $displayYears = $selectedYear === ''
            ? $years
            : [$selectedYear];

        $values = $this->getValues(
            $indicator,
            $selectedYear
        );

        return compact(
            'indicator',
            'series',
            'regions',
            'years',
            'displayYears',
            'selectedYear',
            'values'
        );
    }

    public function download(
        Indicator $indicator,
        mixed $year = null
    ): StreamedResponse {
        $this->ensurePublished($indicator);

        $years = $this->availableYears($indicator);
        $series = IndicatorData::series($indicator);

        abort_if(
            empty($years),
            404,
            'Belum terdapat data statistik.'
        );

        abort_if(
            empty($series),
            404,
            'Belum terdapat seri data.'
        );

        $selectedYear = $this->resolveYear(
            $year,
            $years
        );

        $downloadYears = $selectedYear === ''
            ? $years
            : [$selectedYear];

        return $this->indicatorExcel->download(
            $indicator,
            $downloadYears,
            false
        );
    }

    private function getValues(
        Indicator $indicator,
        int|string $year
    ): array {
        $query = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->where('s.indicator_id', $indicator->id);

        if ($year !== '') {
            $query->where('v.year', $year);
        }

        $records = $query
            ->select([
                'v.year',
                'v.region_id',
                'v.indicator_series_id',
                'v.value',
            ])
            ->get();

        $values = [];

        foreach ($records as $record) {
            $values[(int) $record->year][$record->region_id][$record->indicator_series_id]
                = $record->value;
        }

        return $values;
    }

    private function availableYears(Indicator $indicator): array
    {
        $years = IndicatorData::years($indicator);

        rsort($years, SORT_NUMERIC);

        return $years;
    }

    private function ensurePublished(Indicator $indicator): void
    {
        abort_if($indicator->archived, 404);

        $published = DB::table('indicator_publications')
            ->where('indicator_id', $indicator->id)
            ->exists();

        abort_unless($published, 404);
    }

    private function resolveYear(
        mixed $year,
        array $years
    ): int|string {
        $year ??= '';

        if ($year === '') {
            return '';
        }

        abort_unless(
            is_scalar($year) &&
                preg_match('/^\d{4}$/D', (string) $year),
            422,
            'Format tahun tidak valid.'
        );

        $year = (int) $year;

        abort_unless(
            in_array($year, $years, true),
            422,
            'Tahun data tidak tersedia.'
        );

        return $year;
    }
}
