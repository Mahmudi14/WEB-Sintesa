<?php

namespace App\Services\Excel;

use App\Models\DashboardDataset;
use App\Services\Statistics\DashboardData;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DashboardExcel
{
    public function __construct(
        protected ExcelWorkbookService $excelWorkbookService
    ) {}

    public function preview(DashboardDataset $dataset, string $path): array
    {
        if ($dataset->archived) {
            DashboardData::fail(
                'Dataset yang diarsipkan tidak dapat diubah.'
            );
        }

        $table = $this->read($path);
        $headers = array_shift($table) ?? [];

        $columns = $this->columns(
            $headers,
            $table,
            $dataset
        );

        $reserved = $columns['reserved'];
        $dimensions = $columns['dimensions'];
        $series = $columns['series'];

        $regions = [];

        foreach (DashboardData::regions() as $region) {
            $key = DashboardData::key($region->name);

            $regions[$key] = $region;

            $alias = $region->is_province
                ? 'sulawesi barat'
                : "kabupaten {$key}";

            $regions[$alias] = $region;
        }

        $periods = [];
        $orders = [];
        $kind = null;

        foreach (DashboardData::periods($dataset) as $item) {
            $period = $this->period($item->name);

            $periods[$period['key']] = $period;
            $orders[$period['order']] = $period['key'];
            $kind ??= $period['kind'];
        }

        $rows = [];
        $seen = [];
        $hasValue = false;

        foreach ($table as $index => $row) {
            if (! array_filter(
                $row,
                fn($value) => ! $this->blank($value)
            )) {
                continue;
            }

            $line = $index + 2;

            $regionName = $row[$reserved['wilayah']] ?? '';

            if (! is_string($regionName)) {
                DashboardData::fail(
                    "Wilayah tidak valid pada baris {$line}."
                );
            }

            $region = $regions[DashboardData::key($regionName)] ?? null;

            if (! $region) {
                DashboardData::fail(
                    "Wilayah tidak dikenal pada baris {$line}."
                );
            }

            $year = trim(
                (string) ($row[$reserved['tahun']] ?? '')
            );

            if (
                ! preg_match('/^\d{4}$/D', $year) ||
                (int) $year < 1900 ||
                (int) $year > 2100
            ) {
                DashboardData::fail(
                    "Tahun tidak valid pada baris {$line}."
                );
            }

            $periodName = isset($reserved['periode'])
                ? ($row[$reserved['periode']] ?? '')
                : 'Tahunan';

            if (
                ! is_string($periodName) ||
                trim($periodName) === ''
            ) {
                DashboardData::fail(
                    "Periode wajib diisi pada baris {$line}."
                );
            }

            $period = $this->period($periodName);

            $kind ??= $period['kind'];

            if ($period['kind'] !== $kind) {
                DashboardData::fail(
                    'Jenis periode yang berbeda tidak boleh dicampur dalam satu dataset.'
                );
            }

            if (
                isset($orders[$period['order']]) &&
                $orders[$period['order']] !== $period['key']
            ) {
                DashboardData::fail(
                    'Terdapat dua periode dengan nomor urut yang sama.'
                );
            }

            $periods[$period['key']] = $period;
            $orders[$period['order']] = $period['key'];

            $dimensionValues = [];

            foreach ($dimensions as $column => $dimension) {
                $raw = $row[$column] ?? null;

                if (
                    $this->blank($raw) ||
                    (
                        ! is_string($raw) &&
                        ! is_int($raw) &&
                        ! is_float($raw)
                    )
                ) {
                    DashboardData::fail(
                        "Dimensi {$dimension['name']} wajib diisi pada baris {$line}."
                    );
                }

                $value = trim((string) $raw);

                if (mb_strlen($value) > 100) {
                    DashboardData::fail(
                        "Nilai dimensi pada baris {$line} maksimal 100 karakter."
                    );
                }

                $dimensionValues[$dimension['key']] = $value;
            }

            $dimensionKey = DashboardData::dimensionKey(
                $dimensionValues
            );

            $identity = implode(':', [
                $region->id,
                $year,
                $period['key'],
                $dimensionKey,
            ]);

            if (isset($seen[$identity])) {
                DashboardData::fail(
                    "Kombinasi wilayah, tahun, periode, dan dimensi duplikat pada baris {$line}."
                );
            }

            $seen[$identity] = true;
            $values = [];

            foreach ($series as $column => $item) {
                $value = DashboardData::number(
                    $row[$column] ?? null,
                    "baris {$line}, {$item['name']}"
                );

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

        if (! $rows || ! $hasValue) {
            DashboardData::fail(
                'Workbook tidak memiliki nilai statistik.'
            );
        }

        uasort(
            $periods,
            fn($a, $b) => $a['order'] <=> $b['order']
        );

        $existing = array_column(
            DashboardData::series($dataset),
            'name_key'
        );

        $newSeries = array_values(array_filter(
            $series,
            fn($item) => ! in_array(
                $item['key'],
                $existing,
                true
            )
        ));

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

    public function template(
        ?DashboardDataset $dataset = null
    ): StreamedResponse {
        $series = $dataset
            ? DashboardData::series($dataset)
            : [];

        $periods = $dataset
            ? DashboardData::periods($dataset)
            : [];

        $dimensions = $dataset?->dimensions ?? [];

        $hasPeriod = $periods &&
            $periods[0]->name_key !== 'tahunan';

        $periodNames = $hasPeriod
            ? array_column($periods, 'name')
            : [null];

        $year = $dataset
            ? (DashboardData::years($dataset)[0] ?? now()->year)
            : now()->year;

        $headers = ['Wilayah', 'Tahun'];

        if ($hasPeriod) {
            $headers[] = 'Periode';
        }

        foreach ($dimensions as $dimension) {
            $headers[] = 'Dimensi: ' . $dimension['name'];
        }

        $headers = array_merge(
            $headers,
            $series
                ? array_column($series, 'name')
                : ['Seri 1']
        );

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();

        $sheet->setTitle('Data');

        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex(
                $index + 1
            );

            $sheet->setCellValueExplicit(
                "{$column}1",
                $header,
                DataType::TYPE_STRING
            );

            $width = match ($index) {
                0 => 30,
                1 => 12,
                default => 22,
            };

            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $regions = DashboardData::regions();

        $row = 2;

        foreach ($periodNames as $periodName) {
            foreach ($regions as $region) {
                $sheet->setCellValueExplicit(
                    "A{$row}",
                    $region->name,
                    DataType::TYPE_STRING
                );

                $sheet->setCellValue(
                    "B{$row}",
                    (int) $year
                );

                if ($hasPeriod) {
                    $sheet->setCellValueExplicit(
                        "C{$row}",
                        $periodName,
                        DataType::TYPE_STRING
                    );
                }

                $row++;
            }
        }

        $filename = $dataset
            ? "template-dashboard-{$dataset->id}.xlsx"
            : 'template-dashboard.xlsx';

        return $this->excelWorkbookService->download(
            $book,
            $filename
        );
    }

    private function read(string $path): array
    {
        $this->excelWorkbookService->validate(
            $path,
            $this->limit('max_zip_entries'),
            $this->limit('max_uncompressed_bytes')
        );

        $reader = new Xlsx();

        $reader->setReadDataOnly(false);
        $reader->setReadEmptyCells(false);

        $book = null;

        try {
            $info = $reader->listWorksheetInfo($path);

            $maxRows = $this->limit('max_rows') + 1;
            $maxColumns = $this->limit('max_columns');
            $maxCells = $this->limit('max_cells');

            if (
                count($info) !== 1 ||
                $info[0]['totalRows'] > $maxRows ||
                $info[0]['totalColumns'] > $maxColumns ||
                $info[0]['totalRows'] * $info[0]['totalColumns'] > $maxCells
            ) {
                DashboardData::fail(
                    'Gunakan satu worksheet dengan jumlah baris, kolom, dan sel sesuai batas import.'
                );
            }

            $book = $reader->load($path);
            $sheet = $book->getSheet(0);

            if ($sheet->getMergeCells()) {
                DashboardData::fail(
                    'Merge cell tidak didukung.'
                );
            }

            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = $sheet->getHighestDataColumn();

            $columnCount = Coordinate::columnIndexFromString(
                $lastColumn
            );

            if (
                $lastRow > $maxRows ||
                $columnCount > $maxColumns ||
                $lastRow * $columnCount > $maxCells
            ) {
                DashboardData::fail(
                    'Dimensi workbook melebihi batas import.'
                );
            }

            for ($row = 1; $row <= $lastRow; $row++) {
                for ($column = 1; $column <= $columnCount; $column++) {
                    $address = Coordinate::stringFromColumnIndex(
                        $column
                    ) . $row;

                    $type = $sheet
                        ->getCell($address)
                        ->getDataType();

                    if (in_array($type, [
                        DataType::TYPE_FORMULA,
                        DataType::TYPE_ERROR,
                    ], true)) {
                        DashboardData::fail(
                            "Rumus atau error Excel tidak didukung pada sel {$address}."
                        );
                    }
                }
            }

            return $sheet->rangeToArray(
                "A1:{$lastColumn}{$lastRow}",
                null,
                false,
                false,
                false
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            DashboardData::fail(
                'Workbook tidak dapat dibaca. Periksa format XLSX.'
            );
        } finally {
            $book?->disconnectWorksheets();
        }
    }

    private function columns(
        array $headers,
        array $table,
        DashboardDataset $dataset
    ): array {
        $reserved = [];
        $dimensions = [];
        $series = [];
        $seen = [];

        $existingSeries = array_column(
            DashboardData::series($dataset),
            null,
            'name_key'
        );

        $existingDimensions = array_column(
            $dataset->dimensions ?? [],
            null,
            'key'
        );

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
            if (
                ! is_string($raw) ||
                trim($raw) === ''
            ) {
                DashboardData::fail(
                    'Seluruh kolom harus memiliki header berupa teks.'
                );
            }

            $name = trim($raw);

            $explicitDimension = preg_match(
                '/^dimensi\s*:\s*/iu',
                $name
            ) === 1;

            $name = trim(preg_replace(
                '/^dimensi\s*:\s*/iu',
                '',
                $name
            ));

            $key = DashboardData::key($name);

            if (
                $name === '' ||
                mb_strlen($name) > 100 ||
                mb_strlen($key) > 100
            ) {
                DashboardData::fail(
                    'Nama kolom maksimal 100 karakter.'
                );
            }

            if (isset($seen[$key])) {
                DashboardData::fail(
                    "Header duplikat: {$name}."
                );
            }

            $seen[$key] = true;

            if (in_array($key, [
                'wilayah',
                'tahun',
                'periode',
            ], true)) {
                if ($explicitDimension) {
                    DashboardData::fail(
                        "Header {$name} merupakan kolom dasar."
                    );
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

                if (
                    ! is_string($value) &&
                    ! is_int($value) &&
                    ! is_float($value)
                ) {
                    DashboardData::fail(
                        "Isi kolom {$name} tidak didukung."
                    );
                }

                $normalized = str_replace(
                    ',',
                    '.',
                    trim((string) $value)
                );

                if (is_numeric($normalized)) {
                    $numeric = true;
                } else {
                    $text = true;
                }
            }

            $isDimension =
                $explicitDimension ||
                isset($existingDimensions[$key]) ||
                in_array($key, $knownDimensions, true) ||
                (
                    ! isset($existingSeries[$key]) &&
                    $text &&
                    ! $numeric
                );

            if (
                isset($existingSeries[$key]) &&
                ! $explicitDimension
            ) {
                $isDimension = false;
            }

            $column = [
                'key' => $key,
                'name' => $name,
            ];

            if ($isDimension) {
                $dimensions[$index] = $column;
            } else {
                $series[$index] = $column;
            }
        }

        if (! isset($reserved['wilayah'], $reserved['tahun'])) {
            DashboardData::fail(
                'Header wajib memuat Wilayah dan Tahun.'
            );
        }

        if (
            ! $series ||
            count($series) > $this->limit('max_series')
        ) {
            DashboardData::fail(
                'Jumlah seri statistik tidak sesuai batas import.'
            );
        }

        if (count($dimensions) > $this->limit('max_dimensions')) {
            DashboardData::fail(
                'Jumlah dimensi tambahan melebihi batas import.'
            );
        }

        $incomingSeries = array_column($series, 'key');

        $incomingDimensions = array_column(
            $dimensions,
            'key'
        );

        if (array_diff(
            array_keys($existingSeries),
            $incomingSeries
        )) {
            DashboardData::fail(
                'Seluruh seri yang sudah tersimpan harus tersedia pada file import.'
            );
        }

        if (
            $existingSeries &&
            (
                array_diff(
                    array_keys($existingDimensions),
                    $incomingDimensions
                ) ||
                array_diff(
                    $incomingDimensions,
                    array_keys($existingDimensions)
                )
            )
        ) {
            DashboardData::fail(
                'Struktur dimensi dataset yang sudah memiliki data tidak boleh diubah melalui import.'
            );
        }

        return compact(
            'reserved',
            'dimensions',
            'series'
        );
    }

    private function period(string $name): array
    {
        $name = trim($name);
        $key = DashboardData::key($name);

        foreach (config('sintesa_dashboard.periods', []) as $kind => $items) {
            foreach ($items as $index => $item) {
                if ($key === DashboardData::key($item)) {
                    return [
                        'name' => $item,
                        'key' => DashboardData::key($item),
                        'order' => $index + 1,
                        'kind' => $kind,
                    ];
                }
            }
        }

        if (
            preg_match(
                '/^(\d{1,3})\s*-\s*(.+)$/u',
                $name,
                $matches
            ) &&
            (int) $matches[1] > 0
        ) {
            $order = (int) $matches[1];

            $label = sprintf(
                '%02d - %s',
                $order,
                trim($matches[2])
            );

            if (mb_strlen($label) <= 100) {
                return [
                    'name' => $label,
                    'key' => DashboardData::key($label),
                    'order' => $order,
                    'kind' => 'custom',
                ];
            }
        }

        DashboardData::fail(
            "Periode '{$name}' tidak dikenal. Gunakan nama bulan, semester, triwulan, atau format 01 - Nama Periode."
        );
    }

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

        return (int) config(
            "sintesa_dashboard.import.{$key}",
            $defaults[$key]
        );
    }

    private function blank(mixed $value): bool
    {
        return $value === null ||
            (is_string($value) && trim($value) === '');
    }
}
