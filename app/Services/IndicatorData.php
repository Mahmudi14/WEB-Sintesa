<?php
namespace App\Services;

use App\Models\Indicator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IndicatorData
{
    public static function fail(string $message, string $field = 'data'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
    public static function key(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)), 'UTF-8');
    }
    public static function regions(): array
    {
        return DB::table('stat_regions')->orderBy('sort_order')->get()->all();
    }
    public static function series(Indicator $indicator): array
    {
        return DB::table('indicator_series')->where('indicator_id', $indicator->id)->orderBy('sort_order')->get()->all();
    }
    public static function years(Indicator $indicator): array
    {
        return DB::table('indicator_values as v')->join('indicator_series as s', 's.id', '=', 'v.indicator_series_id')
            ->where('s.indicator_id', $indicator->id)->distinct()->orderBy('v.year')->pluck('v.year')->map(fn ($v) => (int) $v)->all();
    }
    public static function cells(Indicator $indicator, int $year): array
    {
        $rows = DB::table('indicator_values as v')->join('indicator_series as s', 's.id', '=', 'v.indicator_series_id')
            ->where('s.indicator_id', $indicator->id)->where('v.year', $year)->select('v.*')->get();
        $out = [];
        foreach ($rows as $row) $out[$row->region_id][$row->indicator_series_id] = $row->value;
        return $out;
    }
    public static function number(mixed $value, string $unit, string $label): ?string
    {
        if ($value === null || $value === '') return null;
        if (!is_string($value) && !is_int($value) && !is_float($value)) self::fail("Nilai {$label} tidak valid.");
        $s = str_replace(',', '.', trim((string) $value));
        if ($s === '') return null;
        // Maksimum 14 digit bulat, 6 desimal; hindari pembulatan/konversi float saat menyimpan.
        if (!preg_match('/^\d{1,14}(?:\.\d{1,6})?$/D', $s)) self::fail("Nilai {$label} harus angka nonnegatif, maksimal 6 desimal (tanpa pemisah ribuan).");
        [$whole, $decimal] = array_pad(explode('.', $s, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        $decimal = str_pad($decimal, 6, '0');
        if ($unit === '%' && ((int) $whole > 100 || ((int) $whole === 100 && $decimal !== '000000'))) self::fail("Nilai {$label} harus berada antara 0 dan 100 persen.");
        return "$whole.$decimal";
    }
    public static function writeCell(int $series, int $region, int $year, ?string $value): void
    {
        DB::table('indicator_values')->upsert([[
            'indicator_series_id' => $series, 'region_id' => $region, 'year' => $year, 'value' => $value,
            'created_at' => now(), 'updated_at' => now(),
        ]], ['indicator_series_id', 'region_id', 'year'], ['value', 'updated_at']);
    }
    public static function snapshot(Indicator $indicator, int $year): array
    {
        $series = self::series($indicator);
        $cells = self::cells($indicator, $year);
        $values = [];
        foreach (self::regions() as $region) {
            foreach ($series as $s) $values[$region->id][$s->id] = $cells[$region->id][$s->id] ?? null;
        }
        return ['metadata' => $indicator->only(['name','short','category','unit','source','description','spreadsheet_url','period']),
            'series' => array_map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'sort_order' => $s->sort_order], $series),
            'values' => $values];
    }
    // Kontrak sesuai Blade portal: indicators, regions, years, latestYear.
    public function publicPayload(): array
    {
        $regions = self::regions();
        $allYears = [];
        $indicators = [];
        foreach (Indicator::query()->where('archived', false)->orderBy('id')->get() as $indicator) {
            $publications = DB::table('indicator_publications')->where('indicator_id', $indicator->id)->orderBy('year')->get();
            if ($publications->isEmpty()) continue;
            $latest = $publications->sortByDesc(fn ($p) => json_decode($p->snapshot, true, 512, JSON_THROW_ON_ERROR)['revision'] ?? 0)->first();
            $meta = json_decode($latest->snapshot, true, 512, JSON_THROW_ON_ERROR)['metadata'];
            $series = []; $snapshots = [];
            foreach ($publications as $p) {
                $snap = json_decode($p->snapshot, true, 512, JSON_THROW_ON_ERROR);
                $snapshots[$p->year] = $snap;
                foreach ($snap['series'] as $s) $series[$s['id']] = $s;
            }
            uasort($series, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);
            $values = []; $max = 0; $decimals = 0;
            foreach ($snapshots as $year => $snap) {
                $allYears[] = (int) $year;
                foreach ($regions as $r) {
                    $row = [];
                    foreach ($series as $s) {
                        $raw = $snap['values'][$r->id][$s['id']] ?? null;
                        $row[] = $raw === null ? null : (float) $raw;
                        if ($raw !== null) {
                            $max = max($max, (float) $raw);
                            $decimals = max($decimals, strlen(rtrim(explode('.', (string) $raw, 2)[1] ?? '', '0')));
                        }
                    }
                    $values[$year][] = $row;
                }
            }
            $power = $max > 0 ? 10 ** floor(log10($max)) : 1;
            $scale = max(1, ceil($max / $power) * $power);
            $indicators[] = array_merge($meta, ['id' => $indicator->id, 'series' => array_values($series), 'values' => $values, 'scale' => $scale, 'decimals' => max(2, $decimals)]);
        }
        $years = array_values(array_unique($allYears)); sort($years);
        return ['indicators' => $indicators, 'regions' => array_column($regions, 'name'), 'years' => $years ?: [(int) date('Y')], 'latestYear' => $years ? max($years) : (int) date('Y')];
    }
}
