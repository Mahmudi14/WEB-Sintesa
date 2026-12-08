<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Indicator;
use App\Services\IndicatorData;
use App\Services\IndicatorExcel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IndicatorController extends Controller
{
    // Halaman indikator strategis
    public function index(IndicatorData $indicatorData): View
    {
        return view(
            'pages.portal.indikator',
            $indicatorData->publicPayload()
        );
    }

    // Halaman data seri indikator
    public function data(Request $request, Indicator $indicator): View
    {
        $this->ensurePublished($indicator);

        $series = IndicatorData::series($indicator);
        $regions = IndicatorData::regions();
        $years = IndicatorData::years($indicator);

        rsort($years, SORT_NUMERIC);

        // Filter tahun
        $selectedYear = $this->resolveYear($request, $years);

        $displayYears = $selectedYear === ''
            ? $years
            : [$selectedYear];

        // Ambil nilai statistik
        $query = DB::table('indicator_values as v')
            ->join(
                'indicator_series as s',
                's.id',
                '=',
                'v.indicator_series_id'
            )
            ->where('s.indicator_id', $indicator->id);

        if ($selectedYear !== '') {
            $query->where('v.year', $selectedYear);
        }

        $records = $query->select([
            'v.year',
            'v.region_id',
            'v.indicator_series_id',
            'v.value',
        ])->get();

        // Kelompokkan nilai berdasarkan tahun, wilayah, dan seri
        $values = [];

        foreach ($records as $record) {
            $values[(int) $record->year][$record->region_id][$record->indicator_series_id]
                = $record->value;
        }

        return view('pages.portal.indikator-data', compact(
            'indicator',
            'series',
            'regions',
            'years',
            'displayYears',
            'selectedYear',
            'values'
        ));
    }

    // Unduh data seri dalam format XLSX
    public function download(
        Request $request,
        Indicator $indicator,
        IndicatorExcel $excel
    ): StreamedResponse {
        $this->ensurePublished($indicator);

        $years = IndicatorData::years($indicator);
        $series = IndicatorData::series($indicator);

        abort_if(empty($years), 404, 'Belum terdapat data statistik.');
        abort_if(empty($series), 404, 'Belum terdapat seri data.');

        rsort($years, SORT_NUMERIC);

        $selectedYear = $this->resolveYear($request, $years);

        $downloadYears = $selectedYear === ''
            ? $years
            : [$selectedYear];

        return $excel->download(
            $indicator,
            $downloadYears,
            false
        );
    }

    // Pastikan indikator sudah dipublikasikan dan tidak diarsipkan
    private function ensurePublished(Indicator $indicator): void
    {
        abort_if($indicator->archived, 404);

        $published = DB::table('indicator_publications')
            ->where('indicator_id', $indicator->id)
            ->exists();

        abort_unless($published, 404);
    }

    // Validasi filter tahun
    private function resolveYear(Request $request, array $years): int|string
    {
        $selectedYear = $request->query('year') ?? '';

        if ($selectedYear === '') {
            return '';
        }

        abort_unless(
            is_scalar($selectedYear) &&
                preg_match('/^\d{4}$/D', (string) $selectedYear),
            422,
            'Format tahun tidak valid.'
        );

        $selectedYear = (int) $selectedYear;

        abort_unless(
            in_array($selectedYear, $years, true),
            422,
            'Tahun data tidak tersedia.'
        );

        return $selectedYear;
    }
}
