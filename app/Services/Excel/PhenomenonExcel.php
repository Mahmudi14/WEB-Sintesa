<?php

namespace App\Services\Excel;

use App\Services\PhenomenonService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PhenomenonExcel
{
    public const MAX_ROWS = 1000;

    private const HEADERS = [
        'Judul',
        'Deskripsi',
        'Wilayah',
        'Kategori',
        'Tahun',
        'Bulan',
        'Relevansi Statistik',
        'Sumber Informasi',
    ];

    public function __construct(
        protected ExcelWorkbookService $excelWorkbookService
    ) {}

    public function template(): StreamedResponse
    {
        $book = new Spreadsheet();

        $sheet = $book->getActiveSheet();

        $sheet->setTitle('Fenomena');

        $sheet->fromArray(self::HEADERS, null, 'A1');

        $sheet->getStyle('A1:H1')
            ->getFont()
            ->setBold(true);

        $sheet->getStyle('A1:H1')
            ->getAlignment()
            ->setWrapText(true);

        $sheet->freezePane('C2');

        $widths = [
            'A' => 45,
            'B' => 65,
            'C' => 35,
            'D' => 35,
            'E' => 12,
            'F' => 22,
            'G' => 60,
            'H' => 65,
        ];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)
                ->setWidth($width);
        }

        $lastRow = self::MAX_ROWS + 1;

        $sheet->getStyle("A2:H{$lastRow}")
            ->getAlignment()
            ->setWrapText(true);

        foreach (['A', 'B', 'C', 'D', 'F', 'G', 'H'] as $column) {
            $sheet->getStyle("{$column}2:{$column}{$lastRow}")
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        $instructions = [
            'A1' => 'Judul fenomena. Wajib diisi.',
            'B1' => 'Deskripsi fenomena. Wajib diisi.',

            'C1' => "Pisahkan wilayah dengan titik koma (;).\n"
                . implode("\n", array_column(
                    PhenomenonService::regions(),
                    'name'
                )),

            'D1' => "Pisahkan kategori dengan titik koma (;).\n"
                . implode("\n", PhenomenonService::categories()),

            'E1' => 'Tahun, contoh: 2026.',

            'F1' => 'Gunakan angka 1–12. Contoh: 10; 11; 12.',

            'G1' => "Opsional. Nama indikator | Naik/Turun/Tetap.\n"
                . "Satu indikator per baris dalam sel (Alt + Enter).\n"
                . "Contoh:\n"
                . "TPT | Turun\n"
                . "TPAK | Naik",

            'H1' => "Wajib. Nama sumber | URL.\n"
                . "Satu sumber per baris dalam sel (Alt + Enter).\n"
                . "Contoh:\n"
                . "Berita panen | https://example.com/panen",
        ];

        foreach ($instructions as $cell => $text) {
            $sheet->getComment($cell)
                ->getText()
                ->createTextRun($text);
        }

        return $this->excelWorkbookService->download(
            $book,
            'template-fenomena.xlsx'
        );
    }

    public function preview(string $path): array
    {
        $this->excelWorkbookService->validate(
            $path,
            2000,
            32 * 1024 * 1024
        );

        $reader = new Xlsx();

        $reader->setReadDataOnly(false);
        $reader->setReadEmptyCells(false);

        $book = null;

        try {
            $info = $reader->listWorksheetInfo($path);

            if (
                count($info) !== 1
                || $info[0]['totalRows'] > self::MAX_ROWS + 1
                || $info[0]['totalColumns'] > 8
            ) {
                $this->fail(
                    'Gunakan satu sheet, delapan kolom, dan maksimal 1.000 baris data.'
                );
            }

            $book = $reader->load($path);

            $sheet = $book->getSheet(0);

            $lastRow = $sheet->getHighestDataRow();

            if (
                $sheet->getMergeCells()
                || $sheet->getHighestDataColumn() !== 'H'
                || $lastRow > self::MAX_ROWS + 1
            ) {
                $this->fail(
                    'Gunakan delapan kolom sesuai template tanpa merge cell.'
                );
            }

            $headers = [];

            foreach (range('A', 'H') as $column) {
                $headers[] = $this->cellValue(
                    $sheet->getCell($column . '1')
                );
            }

            if ($headers !== self::HEADERS) {
                $this->fail(
                    'Header harus sesuai template: '
                        . implode(', ', self::HEADERS)
                        . '.'
                );
            }

            $regionMap = [];

            foreach (PhenomenonService::regions() as $region) {
                $regionMap[$this->key($region->name)] = (int) $region->id;

                if ($region->is_province) {
                    $regionMap['sulawesi barat'] = (int) $region->id;
                }
            }

            $categoryMap = [];

            foreach (PhenomenonService::categories() as $category) {
                $categoryMap[$this->key($category)] = $category;
            }

            $rows = [];

            for ($line = 2; $line <= $lastRow; $line++) {
                $values = [];

                foreach (range('A', 'H') as $column) {
                    $values[$column] = $this->cellValue(
                        $sheet->getCell($column . $line)
                    );
                }

                if (! array_filter(
                    $values,
                    fn($value) => $value !== ''
                )) {
                    continue;
                }

                $data = [
                    'title' => $values['A'],
                    'description' => $values['B'],

                    'regions' => $this->resolveList(
                        $values['C'],
                        $regionMap,
                        'wilayah',
                        $line
                    ),

                    'categories' => $this->resolveList(
                        $values['D'],
                        $categoryMap,
                        'kategori',
                        $line
                    ),

                    'year' => $values['E'],

                    'months' => $this->parseList($values['F']),

                    'relevances' => $this->parsePairs(
                        $values['G'],
                        'indicator_name',
                        'direction',
                        $line
                    ),

                    'sources' => $this->parsePairs(
                        $values['H'],
                        'name',
                        'url',
                        $line
                    ),
                ];

                $validator = Validator::make(
                    $data,
                    PhenomenonService::rules(),
                    [],
                    PhenomenonService::attributes()
                );

                if ($validator->fails()) {
                    $this->fail(
                        "Baris {$line}: "
                            . $validator->errors()->first()
                    );
                }

                $rows[] = PhenomenonService::normalize(
                    $validator->validated()
                );
            }

            if (! $rows) {
                $this->fail('Workbook tidak memuat data fenomena.');
            }

            return $rows;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            $this->fail(
                'File Excel tidak dapat dibaca. Gunakan template yang tersedia.'
            );
        } finally {
            $book?->disconnectWorksheets();
        }
    }

    private function cellValue(
        \PhpOffice\PhpSpreadsheet\Cell\Cell $cell
    ): string {
        if (in_array($cell->getDataType(), [
            DataType::TYPE_FORMULA,
            DataType::TYPE_ERROR,
        ], true)) {
            $this->fail(
                "Rumus atau nilai error tidak didukung pada sel {$cell->getCoordinate()}."
            );
        }

        $value = $cell->getValue();

        if ($value !== null && ! is_scalar($value)) {
            $this->fail(
                "Nilai tidak didukung pada sel {$cell->getCoordinate()}."
            );
        }

        return trim((string) $value);
    }

    private function parseList(string $value): array
    {
        return array_values(array_filter(
            array_map('trim', explode(';', $value)),
            fn($item) => $item !== ''
        ));
    }

    private function resolveList(
        string $value,
        array $options,
        string $label,
        int $line
    ): array {
        $result = [];

        foreach ($this->parseList($value) as $item) {
            $key = $this->key($item);

            if (! array_key_exists($key, $options)) {
                $this->fail(
                    "Baris {$line}: {$label} '{$item}' tidak tersedia."
                );
            }

            $result[] = $options[$key];
        }

        return $result;
    }

    private function parsePairs(
        string $value,
        string $left,
        string $right,
        int $line
    ): array {
        if ($value === '') {
            return [];
        }

        $result = [];

        foreach (preg_split('/\R/u', $value) ?: [] as $entry) {
            $entry = trim($entry);

            if ($entry === '') {
                continue;
            }

            $parts = array_map(
                'trim',
                explode('|', $entry, 2)
            );

            if (
                count($parts) !== 2
                || $parts[0] === ''
                || $parts[1] === ''
            ) {
                $this->fail(
                    "Baris {$line}: format '{$entry}' tidak valid. Gunakan pemisah |."
                );
            }

            $result[] = [
                $left => $parts[0],
                $right => $right === 'direction'
                    ? $this->key($parts[1])
                    : $parts[1],
            ];
        }

        return $result;
    }

    private function key(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
