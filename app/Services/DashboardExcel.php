<?php

namespace App\Services;

use App\Models\DashboardDataset;
use App\Services\DashboardData as Data;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class DashboardExcel
{
    private function limit(string $key): int
    {
        $defaults = [
            'max_rows' => 10000,
            'max_columns' => 30,
            'max_cells' => 60000,
            'max_series' => 20,
            'max_dimensions' => 3,
            'max_zip_entries' => 2000,
            'max_uncompressed_bytes' => 32 * 1024 * 1024,
        ];

        return (int) config("sintesa_statistics.import.{$key}", $defaults[$key]);
    }

    private function blank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    // Validasi keamanan workbook
    private function validateWorkbook(string $path): void
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            Data::fail('File bukan workbook XLSX yang valid.');
        }

        try {
            if ($zip->numFiles > $this->limit('max_zip_entries')) {
                Data::fail('Workbook memiliki terlalu banyak komponen.');
            }

            $total = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $info = $zip->statIndex($i);

                if ($info === false) {
                    Data::fail('Struktur workbook tidak valid.');
                }

                $total += $info['size'];

                if ($total > $this->limit('max_uncompressed_bytes')) {
                    Data::fail('Ukuran workbook setelah ekstraksi terlalu besar.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    // Baca satu worksheet tanpa mengevaluasi formula
    private function read(string $path): array
    {
        $this->validateWorkbook($path);

        $reader = new Xlsx();
        $reader->setReadDataOnly(false);
        $reader->setReadEmptyCells(false);

        $book = null;

        try {
            $info = $reader->listWorksheetInfo($path);

            if (
                count($info) !== 1 ||
                $info[0]['totalRows'] > $this->limit('max_rows') + 1 ||
                $info[0]['totalColumns'] > $this->limit('max_columns') ||
                $info[0]['totalRows'] * $info[0]['totalColumns'] > $this->limit('max_cells')
            ) {
                Data::fail('Gunakan satu worksheet dengan jumlah baris, kolom, dan sel sesuai batas import.');
            }

            $book = $reader->load($path);
            $sheet = $book->getSheet(0);

            if ($sheet->getMergeCells()) {
                Data::fail('Merge cell tidak didukung.');
            }

            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = $sheet->getHighestDataColumn();
            $columnCount = Coordinate::columnIndexFromString($lastColumn);

            if (
                $lastRow > $this->limit('max_rows') + 1 ||
                $columnCount > $this->limit('max_columns') ||
                $lastRow * $columnCount > $this->limit('max_cells')
            ) {
                Data::fail('Dimensi workbook melebihi batas import.');
            }

            for ($row = 1; $row <= $lastRow; $row++) {
                for ($col = 1; $col <= $columnCount; $col++) {
                    $address = Coordinate::stringFromColumnIndex($col) . $row;
                    $type = $sheet->getCell($address)->getDataType();

                    if (in_array($type, [DataType::TYPE_FORMULA, DataType::TYPE_ERROR], true)) {
                        Data::fail("Rumus atau error Excel tidak didukung pada sel {$address}.");
                    }
                }
            }

            return $sheet->rangeToArray("A1:{$lastColumn}{$lastRow}", null, false, false, false);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            Data::fail('Workbook tidak dapat dibaca. Periksa format XLSX.');
        } finally {
            $book?->disconnectWorksheets();
        }
    }

    // Normalisasi dan pengurutan periode
    private function period(string $name): array
    {
        $name = trim($name);
        $key = Data::key($name);

        foreach (config('sintesa_statistics.periods', []) as $kind => $items) {
            foreach ($items as $index => $item) {
                if ($key === Data::key($item)) {
                    return [
                        'name' => $item,
                        'key' => Data::key($item),
                        'order' => $index + 1,
                        'kind' => $kind,
                    ];
                }
            }
        }

        if (
            preg_match('/^(\d{1,3})\s*-\s*(.+)$/u', $name, $matches) &&
            (int) $matches[1] > 0
        ) {
            $order = (int) $matches[1];
            $label = sprintf('%02d - %s', $order, trim($matches[2]));

            if (mb_strlen($label) <= 100) {
                return [
                    'name' => $label,
                    'key' => Data::key($label),
                    'order' => $order,
                    'kind' => 'custom',
                ];
            }
        }

        Data::fail("Periode '{$name}' tidak dikenal. Gunakan nama bulan, semester, triwulan, atau format 01 - Nama Periode.");
    }

    // Deteksi dimensi dan seri berdasarkan header serta isi kolom
    private function columns(array $headers, array $table, DashboardDataset $dataset): array
    {
        $reserved = [];
        $dimensions = [];
        $series = [];
        $seen = [];

        $existingSeries = array_column(Data::series($dataset), null, 'name_key');
        $existingDimensions = array_column($dataset->dimensions ?? [], null, 'key');

        $knownDimensions = [
            'kelompok umur',
            'jenis kelamin',
            'kelompok usia',
            'lapangan usaha',
            'status pekerjaan',
            'jenjang pendidikan',
            'tingkat pendidikan',
            'klasifikasi wilayah',
        ];

        foreach ($headers as $index => $raw) {
            if (!is_string($raw) || trim($raw) === '') {
                Data::fail('Seluruh kolom harus memiliki header berupa teks.');
            }

            $name = trim($raw);
            $explicitDimension = preg_match('/^dimensi\s*:\s*/iu', $name) === 1;
            $name = trim(preg_replace('/^dimensi\s*:\s*/iu', '', $name));
            $key = Data::key($name);

            if ($name === '' || mb_strlen($name) > 100 || mb_strlen($key) > 100) {
                Data::fail('Nama kolom maksimal 100 karakter.');
            }

            if (isset($seen[$key])) {
                Data::fail("Header duplikat: {$name}.");
            }

            $seen[$key] = true;

            if (in_array($key, ['wilayah', 'tahun', 'periode'], true)) {
                if ($explicitDimension) {
                    Data::fail("Header {$name} merupakan kolom dasar.");
                }

                $reserved[$key] = $index;
                continue;
            }

            $numeric = false;
            $text = false;

            foreach ($table as $row) {
                $value = $row[$index] ?? null;

                if ($this->blank($value)) {
                    continue;
                }

                if (!is_string($value) && !is_int($value) && !is_float($value)) {
                    Data::fail("Isi kolom {$name} tidak didukung.");
                }

                if (is_numeric(str_replace(',', '.', trim((string) $value)))) {
                    $numeric = true;
                } else {
                    $text = true;
                }
            }

            $isDimension = $explicitDimension ||
                isset($existingDimensions[$key]) ||
                in_array($key, $knownDimensions, true) ||
                (!isset($existingSeries[$key]) && $text && !$numeric);

            if (isset($existingSeries[$key]) && !$explicitDimension) {
                $isDimension = false;
            }

            $column = ['key' => $key, 'name' => $name];

            if ($isDimension) {
                $dimensions[$index] = $column;
            } else {
                $series[$index] = $column;
            }
        }

        if (!isset($reserved['wilayah'], $reserved['tahun'])) {
            Data::fail('Header wajib memuat Wilayah dan Tahun.');
        }

        if (!$series || count($series) > $this->limit('max_series')) {
            Data::fail('Jumlah seri statistik tidak sesuai batas import.');
        }

        if (count($dimensions) > $this->limit('max_dimensions')) {
            Data::fail('Jumlah dimensi tambahan melebihi batas import.');
        }

        $incomingSeries = array_column($series, 'key');
        $incomingDimensions = array_column($dimensions, 'key');

        if (array_diff(array_keys($existingSeries), $incomingSeries)) {
            Data::fail('Seluruh seri yang sudah tersimpan harus tersedia pada file import.');
        }

        if ($existingSeries && (
            array_diff(array_keys($existingDimensions), $incomingDimensions) ||
            array_diff($incomingDimensions, array_keys($existingDimensions))
        )) {
            Data::fail('Struktur dimensi dataset yang sudah memiliki data tidak boleh diubah melalui import.');
        }

        return compact('reserved', 'dimensions', 'series');
    }

    // Analisis dan preview dataset
    public function preview(DashboardDataset $dataset, string $path): array
    {
        if ($dataset->archived) {
            Data::fail('Dataset yang diarsipkan tidak dapat diubah.');
        }

        $table = $this->read($path);
        $headers = array_shift($table) ?? [];
        $columns = $this->columns($headers, $table, $dataset);

        $reserved = $columns['reserved'];
        $dimensions = $columns['dimensions'];
        $series = $columns['series'];

        $regions = [];

        foreach (Data::regions() as $region) {
            $key = Data::key($region->name);
            $regions[$key] = $region;
            $regions[$region->is_province ? 'sulawesi barat' : "kabupaten {$key}"] = $region;
        }

        $periods = [];
        $orders = [];
        $kind = null;

        foreach (Data::periods($dataset) as $item) {
            $period = $this->period($item->name);
            $periods[$period['key']] = $period;
            $orders[$period['order']] = $period['key'];
            $kind ??= $period['kind'];
        }

        $rows = [];
        $seen = [];
        $hasValue = false;

        foreach ($table as $index => $row) {
            if (!array_filter($row, fn($value) => !$this->blank($value))) {
                continue;
            }

            $line = $index + 2;
            $regionName = $row[$reserved['wilayah']] ?? '';

            if (!is_string($regionName)) {
                Data::fail("Wilayah tidak valid pada baris {$line}.");
            }

            $region = $regions[Data::key($regionName)] ?? null;

            if (!$region) {
                Data::fail("Wilayah tidak dikenal pada baris {$line}.");
            }

            $year = trim((string) ($row[$reserved['tahun']] ?? ''));

            if (!preg_match('/^\d{4}$/D', $year) || (int) $year < 1900 || (int) $year > 2100) {
                Data::fail("Tahun tidak valid pada baris {$line}.");
            }

            $periodName = isset($reserved['periode'])
                ? ($row[$reserved['periode']] ?? '')
                : 'Tahunan';

            if (!is_string($periodName) || trim($periodName) === '') {
                Data::fail("Periode wajib diisi pada baris {$line}.");
            }

            $period = $this->period($periodName);
            $kind ??= $period['kind'];

            if ($period['kind'] !== $kind) {
                Data::fail('Jenis periode yang berbeda tidak boleh dicampur dalam satu dataset.');
            }

            if (isset($orders[$period['order']]) && $orders[$period['order']] !== $period['key']) {
                Data::fail('Terdapat dua periode dengan nomor urut yang sama.');
            }

            $periods[$period['key']] = $period;
            $orders[$period['order']] = $period['key'];

            $dimensionValues = [];

            foreach ($dimensions as $column => $dimension) {
                $raw = $row[$column] ?? null;

                if ($this->blank($raw) || (!is_string($raw) && !is_int($raw) && !is_float($raw))) {
                    Data::fail("Dimensi {$dimension['name']} wajib diisi pada baris {$line}.");
                }

                $value = trim((string) $raw);

                if (mb_strlen($value) > 100) {
                    Data::fail("Nilai dimensi pada baris {$line} maksimal 100 karakter.");
                }

                $dimensionValues[$dimension['key']] = $value;
            }

            $dimensionKey = Data::dimensionKey($dimensionValues);
            $identity = implode(':', [$region->id, $year, $period['key'], $dimensionKey]);

            if (isset($seen[$identity])) {
                Data::fail("Kombinasi wilayah, tahun, periode, dan dimensi duplikat pada baris {$line}.");
            }

            $seen[$identity] = true;
            $values = [];

            foreach ($series as $column => $item) {
                $value = Data::number($row[$column] ?? null, "baris {$line}, {$item['name']}");
                $values[$item['key']] = $value;
                $hasValue = $hasValue || $value !== null;
            }

            $rows[] = [
                'region_id' => $region->id,
                'region' => $region->name,
                'year' => (int) $year,
                'period_key' => $period['key'],
                'period_name' => $period['name'],
                'dimensions' => $dimensionValues,
                'dimension_key' => $dimensionKey,
                'values' => $values,
            ];
        }

        if (!$rows || !$hasValue) {
            Data::fail('Workbook tidak memiliki nilai statistik.');
        }

        uasort($periods, fn($a, $b) => $a['order'] <=> $b['order']);

        $existing = array_column(Data::series($dataset), 'name_key');
        $newSeries = array_values(array_filter($series, fn($item) => !in_array($item['key'], $existing, true)));

        return [
            'dataset_id' => $dataset->id,
            'revision' => $dataset->revision,
            'dimensions' => array_values($dimensions),
            'series' => array_values($series),
            'new_series' => $newSeries,
            'periods' => array_values($periods),
            'period_kind' => $kind,
            'rows' => $rows,
        ];
    }

    // Unduh template Excel
    public function template(?DashboardDataset $dataset = null): StreamedResponse
    {
        $series = $dataset ? Data::series($dataset) : [];
        $periods = $dataset ? Data::periods($dataset) : [];
        $dimensions = $dataset?->dimensions ?? [];

        $hasPeriod = $periods && $periods[0]->name_key !== 'tahunan';
        $periodNames = $hasPeriod ? array_column($periods, 'name') : [null];
        $year = $dataset ? (Data::years($dataset)[0] ?? now()->year) : now()->year;

        $headers = ['Wilayah', 'Tahun'];

        if ($hasPeriod) {
            $headers[] = 'Periode';
        }

        foreach ($dimensions as $dimension) {
            $headers[] = 'Dimensi: ' . $dimension['name'];
        }

        $headers = array_merge($headers, $series ? array_column($series, 'name') : ['Seri 1']);

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Data');

        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValueExplicit($column . '1', $header, DataType::TYPE_STRING);
            $sheet->getColumnDimension($column)->setWidth($index === 0 ? 30 : ($index === 1 ? 12 : 22));
        }

        $row = 2;

        foreach ($periodNames as $periodName) {
            foreach (Data::regions() as $region) {
                $sheet->setCellValueExplicit("A{$row}", $region->name, DataType::TYPE_STRING);
                $sheet->setCellValue("B{$row}", (int) $year);

                if ($hasPeriod) {
                    $sheet->setCellValueExplicit("C{$row}", $periodName, DataType::TYPE_STRING);
                }

                $row++;
            }
        }

        $filename = $dataset ? "template-dashboard-{$dataset->id}.xlsx" : 'template-dashboard.xlsx';

        return response()->streamDownload(function () use ($book) {
            try {
                (new Writer($book))->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }
}
