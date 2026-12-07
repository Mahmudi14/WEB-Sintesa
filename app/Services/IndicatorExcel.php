<?php

namespace App\Services;

use App\Models\Indicator;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;

class IndicatorExcel
{
    public function preview(Indicator $indicator, string $path): array
    {
        // Limit expanded ZIP content before allowing the XLSX parser to load it.
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) IndicatorData::fail('File bukan workbook XLSX yang valid.', 'file');
        try {
            $total = 0;
            if ($zip->numFiles > 2000) IndicatorData::fail('Workbook terlalu kompleks.', 'file');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $total += (int) ($zip->statIndex($i)['size'] ?? 0);
                if ($total > 24 * 1024 * 1024) IndicatorData::fail('Ukuran workbook setelah diekstrak terlalu besar.', 'file');
            }
        } finally {
            $zip->close();
        }
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);
        $book = null;
        try {
            $info = $reader->listWorksheetInfo($path);
            if (count($info) !== 1 || $info[0]['totalRows'] > 701 || $info[0]['totalColumns'] > 12) {
                IndicatorData::fail('Gunakan satu sheet, maksimal 700 baris data dan 10 seri.', 'file');
            }
            $book = $reader->load($path);
            $sheet = $book->getSheet(0);
            $lastCol = $sheet->getHighestDataColumn();
            $lastRow = $sheet->getHighestDataRow();
            if ($lastRow > 701 || Coordinate::columnIndexFromString($lastCol) > 12) IndicatorData::fail('Dimensi data melebihi batas import.', 'file');
            // Jangan menghitung rumus dari workbook. Data statistik harus berupa nilai literal.
            $table = $sheet->rangeToArray("A1:{$lastCol}{$lastRow}", null, false, false, false);
            for ($r = 1; $r <= $lastRow; $r++) {
                for ($c = 1; $c <= Coordinate::columnIndexFromString($lastCol); $c++) {
                    if ($sheet->getCell(Coordinate::stringFromColumnIndex($c) . $r)->getDataType() === DataType::TYPE_FORMULA) {
                        IndicatorData::fail('Rumus Excel tidak didukung. Gunakan Paste Special → Values.', 'file');
                    }
                }
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            IndicatorData::fail('Workbook tidak dapat dibaca. Periksa format XLSX.', 'file');
        } finally {
            $book?->disconnectWorksheets();
        }
        $header = array_shift($table) ?? [];
        if (count($header) < 3) IndicatorData::fail('Header minimal Wilayah, Tahun, dan satu seri.', 'file');
        $columns = [];
        $seen = [];
        foreach ($header as $i => $raw) {
            if (!is_string($raw) || trim($raw) === '' || mb_strlen(trim($raw)) > 100) IndicatorData::fail('Semua nama kolom wajib berupa teks maksimal 100 karakter.', 'file');
            $name = trim($raw);
            $key = IndicatorData::key($name);
            if (isset($seen[$key])) IndicatorData::fail("Header duplikat: {$name}.", 'file');
            $seen[$key] = $i;
            if (!in_array($key, ['wilayah', 'tahun'], true)) $columns[$i] = ['name' => $name, 'key' => $key];
        }
        if (!isset($seen['wilayah'], $seen['tahun']) || count($columns) < 1 || count($columns) > 10) IndicatorData::fail('Header harus memuat Wilayah, Tahun, dan 1–10 seri.', 'file');
        $existing = array_column(IndicatorData::series($indicator), null, 'name_key');
        $incoming = array_column($columns, 'key');
        if ($missing = array_diff(array_keys($existing), $incoming)) IndicatorData::fail('Kolom seri lama tidak ditemukan: ' . implode(', ', $missing), 'file');
        $new = array_values(array_filter($columns, fn($c) => !isset($existing[$c['key']])));
        $regions = [];
        foreach (IndicatorData::regions() as $region) {
            $regions[IndicatorData::key($region->name)] = $region;
            if ($region->is_province) $regions['sulawesi barat'] = $region;
            else $regions['kabupaten ' . IndicatorData::key($region->name)] = $region;
        }
        $data = [];
        $existingCells = [];
        $overwrites = 0;
        foreach ($table as $i => $row) {
            if (!array_filter($row, fn($v) => $v !== null && trim((string) $v) !== '')) continue;
            $line = $i + 2;
            $name = IndicatorData::key((string) ($row[$seen['wilayah']] ?? ''));
            $region = $regions[$name] ?? null;
            if (!$region) IndicatorData::fail("Wilayah tidak dikenal di baris {$line}.", 'file');
            $year = trim((string) ($row[$seen['tahun']] ?? ''));
            if (!preg_match('/^\d{4}$/D', $year) || (int) $year < 1900 || (int) $year > 2100) IndicatorData::fail("Tahun tidak valid di baris {$line}.", 'file');
            $year = (int) $year;
            if (isset($data[$year][$region->id])) IndicatorData::fail("Wilayah dan tahun duplikat di baris {$line}.", 'file');
            $existingCells[$year] ??= IndicatorData::cells($indicator, $year);
            foreach ($columns as $col => $s) {
                $value = IndicatorData::number($row[$col] ?? null, $indicator->unit, "baris {$line}, {$s['name']}");
                $data[$year][$region->id][$s['key']] = $value;
                if (isset($existing[$s['key']])) {
                    $old = $existingCells[$year][$region->id] ?? [];
                    $id = $existing[$s['key']]->id;
                    if (array_key_exists($id, $old) && IndicatorData::number($old[$id], $indicator->unit, 'lama') !== $value) $overwrites++;
                }
            }
        }
        if (!$data) IndicatorData::fail('Workbook tidak memuat data.', 'file');
        foreach ($data as $year => $rows) {
            if (count($rows) !== count(IndicatorData::regions())) IndicatorData::fail("Tahun {$year} harus memuat semua 7 wilayah, masing-masing satu baris.", 'file');
        }
        return ['indicator_id' => $indicator->id, 'revision' => $indicator->revision, 'columns' => array_values($columns), 'new' => $new, 'data' => $data, 'overwrites' => $overwrites, 'expires' => time() + 1800];
    }
    // Dipanggil dalam transaksi setelah indikator dikunci dan revisi diperiksa.
    public function apply(Indicator $indicator, array $preview): void
    {
        $series = array_column(IndicatorData::series($indicator), null, 'name_key');
        $palette = config('sintesa_indicators.palette');
        foreach ($preview['new'] as $s) {
            $order = count($series);
            $id = DB::table('indicator_series')->insertGetId(['indicator_id' => $indicator->id, 'name' => $s['name'], 'name_key' => $s['key'], 'color' => $palette[$order % count($palette)], 'sort_order' => $order]);
            $series[$s['key']] = (object) ['id' => $id];
        }
        foreach ($preview['data'] as $year => $rows) {
            $old = IndicatorData::cells($indicator, $year);
            foreach ($rows as $region => $values) foreach ($values as $key => $value) {
                $id = $series[$key]->id;
                if (array_key_exists($id, $old[$region] ?? []) && IndicatorData::number($old[$region][$id], $indicator->unit, 'lama') === $value) continue;
                IndicatorData::writeCell($id, $region, $year, $value);
            }
        }
    }
    public function download(Indicator $indicator, int $year, bool $template)
    {
        $series = IndicatorData::series($indicator);
        if (!$template && !$series) IndicatorData::fail('Belum ada seri data.');
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Data');
        $names = $series ? array_column($series, 'name') : ['Seri 1'];
        foreach (array_merge(['Wilayah', 'Tahun'], $names) as $i => $name) $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i + 1) . '1', $name, DataType::TYPE_STRING);
        $cells = $template ? [] : IndicatorData::cells($indicator, $year);
        foreach (IndicatorData::regions() as $i => $region) {
            $r = $i + 2;
            $sheet->setCellValueExplicit('A' . $r, $region->name, DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $r, $year);
            foreach ($series as $c => $s) {
                $value = $cells[$region->id][$s->id] ?? null;
                // Gunakan teks untuk menjaga presisi desimal saat ekspor dan import ulang.
                if ($value !== null) $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($c + 3) . $r, (string) $value, DataType::TYPE_STRING);
            }
        }
        $sheet->freezePane('C2');
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(12);
        foreach ($names as $c => $name) $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c + 3))->setWidth(20);
        $sheet->getStyle('A1:' . Coordinate::stringFromColumnIndex(count($names) + 2) . '1')->getFont()->setBold(true);
        $filename = ($template ? 'template' : 'data') . '-indikator-' . $indicator->id . '-' . $year . '.xlsx';
        return response()->streamDownload(function () use ($book) {
            try {
                (new Writer($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
