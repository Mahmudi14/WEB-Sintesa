<?php

namespace App\Services;

use App\Models\Indicator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class IndicatorExcel
{
    // Preview import Excel
    public function preview(Indicator $indicator, string $path): array
    {
        $this->validateWorkbook($path);

        // Baca workbook Excel
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);

        $book = null;

        try {
            $info = $reader->listWorksheetInfo($path);

            if (
                count($info) !== 1 ||
                $info[0]['totalRows'] > 701 ||
                $info[0]['totalColumns'] > 12
            ) {
                IndicatorData::fail(
                    'Gunakan satu sheet, maksimal 700 baris data dan 10 seri.',
                    'file'
                );
            }

            $book = $reader->load($path);
            $sheet = $book->getSheet(0);

            $lastColumn = $sheet->getHighestDataColumn();
            $lastRow = $sheet->getHighestDataRow();
            $columnCount = Coordinate::columnIndexFromString($lastColumn);

            if ($lastRow > 701 || $columnCount > 12) {
                IndicatorData::fail(
                    'Dimensi data melebihi batas import.',
                    'file'
                );
            }

            // Baca data tanpa menghitung formula
            $table = $sheet->rangeToArray(
                "A1:{$lastColumn}{$lastRow}",
                null,
                false,
                false,
                false
            );

            // Tolak formula Excel
            for ($row = 1; $row <= $lastRow; $row++) {
                for ($col = 1; $col <= $columnCount; $col++) {
                    $address = Coordinate::stringFromColumnIndex($col) . $row;

                    if ($sheet->getCell($address)->getDataType() === DataType::TYPE_FORMULA) {
                        IndicatorData::fail(
                            'Rumus Excel tidak didukung. Gunakan Paste Special → Values.',
                            'file'
                        );
                    }
                }
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            IndicatorData::fail(
                'Workbook tidak dapat dibaca. Periksa format XLSX.',
                'file'
            );
        } finally {
            $book?->disconnectWorksheets();
        }

        // Validasi header
        $header = array_shift($table) ?? [];

        if (count($header) < 3) {
            IndicatorData::fail(
                'Header minimal Wilayah, Tahun, dan satu seri.',
                'file'
            );
        }

        $columns = [];
        $seen = [];

        foreach ($header as $index => $raw) {
            if (
                !is_string($raw) ||
                trim($raw) === '' ||
                mb_strlen(trim($raw)) > 100
            ) {
                IndicatorData::fail(
                    'Semua nama kolom wajib berupa teks maksimal 100 karakter.',
                    'file'
                );
            }

            $name = trim($raw);
            $key = IndicatorData::key($name);

            if (isset($seen[$key])) {
                IndicatorData::fail("Header duplikat: {$name}.", 'file');
            }

            $seen[$key] = $index;

            if (!in_array($key, ['wilayah', 'tahun'], true)) {
                $columns[$index] = [
                    'name' => $name,
                    'key' => $key,
                ];
            }
        }

        if (
            !isset($seen['wilayah'], $seen['tahun']) ||
            count($columns) < 1 ||
            count($columns) > 10
        ) {
            IndicatorData::fail(
                'Header harus memuat Wilayah, Tahun, dan 1–10 seri.',
                'file'
            );
        }

        // Periksa seri lama dan seri baru
        $existing = array_column(
            IndicatorData::series($indicator),
            null,
            'name_key'
        );

        $incoming = array_column($columns, 'key');
        $missing = array_diff(array_keys($existing), $incoming);

        if ($missing) {
            IndicatorData::fail(
                'Kolom seri lama tidak ditemukan: ' . implode(', ', $missing),
                'file'
            );
        }

        $new = array_values(array_filter(
            $columns,
            fn($column) => !isset($existing[$column['key']])
        ));

        // Pemetaan wilayah
        $regions = [];
        $masterRegions = IndicatorData::regions();

        foreach ($masterRegions as $region) {
            $regionKey = IndicatorData::key($region->name);
            $regions[$regionKey] = $region;

            if ($region->is_province) {
                $regions['sulawesi barat'] = $region;
            } else {
                $regions['kabupaten ' . $regionKey] = $region;
            }
        }

        // Validasi baris data
        $data = [];
        $existingCells = [];
        $overwrites = 0;

        foreach ($table as $index => $row) {
            if (!array_filter(
                $row,
                fn($value) => $value !== null && trim((string) $value) !== ''
            )) {
                continue;
            }

            $line = $index + 2;

            // Validasi wilayah
            $regionName = IndicatorData::key(
                (string) ($row[$seen['wilayah']] ?? '')
            );

            $region = $regions[$regionName] ?? null;

            if (!$region) {
                IndicatorData::fail(
                    "Wilayah tidak dikenal di baris {$line}.",
                    'file'
                );
            }

            // Validasi tahun
            $year = trim((string) ($row[$seen['tahun']] ?? ''));

            if (
                !preg_match('/^\d{4}$/D', $year) ||
                (int) $year < 1900 ||
                (int) $year > 2100
            ) {
                IndicatorData::fail(
                    "Tahun tidak valid di baris {$line}.",
                    'file'
                );
            }

            $year = (int) $year;

            // Cegah duplikasi wilayah dan tahun
            if (isset($data[$year][$region->id])) {
                IndicatorData::fail(
                    "Wilayah dan tahun duplikat di baris {$line}.",
                    'file'
                );
            }

            $existingCells[$year] ??= IndicatorData::cells($indicator, $year);

            // Validasi nilai setiap seri
            foreach ($columns as $column => $series) {
                $value = IndicatorData::number(
                    $row[$column] ?? null,
                    $indicator->unit,
                    "baris {$line}, {$series['name']}"
                );

                $data[$year][$region->id][$series['key']] = $value;

                // Hitung perubahan nilai lama
                if (isset($existing[$series['key']])) {
                    $old = $existingCells[$year][$region->id] ?? [];
                    $seriesId = $existing[$series['key']]->id;

                    if (
                        array_key_exists($seriesId, $old) &&
                        IndicatorData::number(
                            $old[$seriesId],
                            $indicator->unit,
                            'lama'
                        ) !== $value
                    ) {
                        $overwrites++;
                    }
                }
            }
        }

        // Validasi kelengkapan data
        if (!$data) {
            IndicatorData::fail('Workbook tidak memuat data.', 'file');
        }

        foreach ($data as $year => $rows) {
            if (count($rows) !== count($masterRegions)) {
                IndicatorData::fail(
                    "Tahun {$year} harus memuat semua 7 wilayah, masing-masing satu baris.",
                    'file'
                );
            }
        }

        return [
            'indicator_id' => $indicator->id,
            'revision' => $indicator->revision,
            'columns' => array_values($columns),
            'new' => $new,
            'data' => $data,
            'overwrites' => $overwrites,
            'expires' => time() + 1800,
        ];
    }

    // Simpan hasil import dalam transaksi database yang sudah aktif
    public function apply(Indicator $indicator, array $preview): void
    {
        $series = array_column(
            IndicatorData::series($indicator),
            null,
            'name_key'
        );

        $palette = config('sintesa_indicators.palette');

        // Tambahkan seri baru
        foreach ($preview['new'] as $item) {
            $order = count($series);

            $id = DB::table('indicator_series')->insertGetId([
                'indicator_id' => $indicator->id,
                'name' => $item['name'],
                'name_key' => $item['key'],
                'color' => $palette[$order % count($palette)],
                'sort_order' => $order,
            ]);

            $series[$item['key']] = (object) [
                'id' => $id,
            ];
        }

        // Simpan atau perbarui nilai statistik
        foreach ($preview['data'] as $year => $rows) {
            $old = IndicatorData::cells($indicator, $year);

            foreach ($rows as $region => $values) {
                $oldRegion = $old[$region] ?? [];

                foreach ($values as $key => $value) {
                    $seriesId = $series[$key]->id;

                    // Lewati nilai yang tidak berubah
                    if (
                        array_key_exists($seriesId, $oldRegion) &&
                        IndicatorData::number(
                            $oldRegion[$seriesId],
                            $indicator->unit,
                            'lama'
                        ) === $value
                    ) {
                        continue;
                    }

                    IndicatorData::writeCell(
                        $seriesId,
                        $region,
                        $year,
                        $value
                    );
                }
            }
        }
    }

    // Unduh template atau dataset Excel
    public function download(
        ?Indicator $indicator,
        int|array $year,
        bool $template
    ): StreamedResponse {
        if (!$template && !$indicator) {
            IndicatorData::fail('Indikator tidak tersedia.');
        }

        // Normalisasi tahun
        $years = is_array($year) ? $year : [$year];
        $years = array_values(array_unique(array_map('intval', $years)));

        rsort($years, SORT_NUMERIC);

        if (!$years) {
            IndicatorData::fail('Belum ada tahun data.');
        }

        // Ambil seri dan wilayah
        $series = $indicator ? IndicatorData::series($indicator) : [];
        $regions = IndicatorData::regions();

        if (!$template && !$series) {
            IndicatorData::fail('Belum ada seri data.');
        }

        // Buat workbook
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Data');

        // Buat header kolom
        $names = $series ? array_column($series, 'name') : ['Seri 1'];
        $headers = array_merge(['Wilayah', 'Tahun'], $names);

        foreach ($headers as $index => $name) {
            $column = Coordinate::stringFromColumnIndex($index + 1);

            $sheet->setCellValueExplicit(
                $column . '1',
                $name,
                DataType::TYPE_STRING
            );
        }

        // Isi data berdasarkan tahun dan wilayah
        $row = 2;

        foreach ($years as $dataYear) {
            $cells = $template
                ? []
                : IndicatorData::cells($indicator, $dataYear);

            foreach ($regions as $region) {
                $sheet->setCellValueExplicit(
                    'A' . $row,
                    $region->name,
                    DataType::TYPE_STRING
                );

                $sheet->setCellValue('B' . $row, $dataYear);

                foreach ($series as $index => $item) {
                    $value = $cells[$region->id][$item->id] ?? null;

                    if ($value === null) {
                        continue;
                    }

                    $column = Coordinate::stringFromColumnIndex($index + 3);

                    $sheet->setCellValueExplicit(
                        $column . $row,
                        (string) $value,
                        DataType::TYPE_STRING
                    );
                }

                $row++;
            }
        }

        // Atur lebar kolom
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(12);

        foreach ($names as $index => $name) {
            $column = Coordinate::stringFromColumnIndex($index + 3);
            $sheet->getColumnDimension($column)->setWidth(20);
        }

        // Tentukan nama file
        $yearLabel = count($years) === 1
            ? (string) $years[0]
            : min($years) . '-' . max($years);

        if ($indicator) {
            $filename = ($template ? 'template' : 'data')
                . '-indikator-'
                . $indicator->id
                . '-'
                . $yearLabel
                . '.xlsx';
        } else {
            $filename = 'template-indikator-' . $yearLabel . '.xlsx';
        }

        // Kirim file XLSX
        return response()->streamDownload(
            function () use ($book) {
                try {
                    $writer = new Writer($book);
                    $writer->save('php://output');
                } finally {
                    $book->disconnectWorksheets();
                }
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]
        );
    }

    // Validasi struktur dan ukuran workbook XLSX
    private function validateWorkbook(string $path): void
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            IndicatorData::fail(
                'File bukan workbook XLSX yang valid.',
                'file'
            );
        }

        try {
            $total = 0;

            if ($zip->numFiles > 2000) {
                IndicatorData::fail('Workbook terlalu kompleks.', 'file');
            }

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $total += (int) ($zip->statIndex($i)['size'] ?? 0);

                if ($total > 24 * 1024 * 1024) {
                    IndicatorData::fail(
                        'Ukuran workbook setelah diekstrak terlalu besar.',
                        'file'
                    );
                }
            }
        } finally {
            $zip->close();
        }
    }
}
