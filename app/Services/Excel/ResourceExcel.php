<?php

namespace App\Services\Excel;

use App\Services\ResourceService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ResourceExcel
{
    public const MAX_ROWS = 1000;

    private const HEADERS = [
        'Judul',
        'Deskripsi',
        'Kategori',
        'Tahun',
        'Nama Sumber',
        'URL',
    ];

    private const FIELDS = [
        'title',
        'description',
        'category',
        'year',
        'source_name',
        'url',
    ];

    public function __construct(
        protected ExcelWorkbookService $excelWorkbookService
    ) {}

    public function template(): StreamedResponse
    {
        $book = new Spreadsheet();

        $sheet = $book->getActiveSheet();

        $sheet->setTitle('Resources');

        $sheet->fromArray(self::HEADERS, null, 'A1');

        $sheet->getStyle('A1:F1')
            ->getFont()
            ->setBold(true);

        $sheet->freezePane('B2');

        $widths = [
            'A' => 45,
            'B' => 65,
            'C' => 22,
            'D' => 12,
            'E' => 35,
            'F' => 65,
        ];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)
                ->setWidth($width);
        }

        $lastRow = self::MAX_ROWS + 1;

        $sheet->getStyle("A2:F{$lastRow}")
            ->getAlignment()
            ->setWrapText(true);

        foreach (['A', 'B', 'C', 'E', 'F'] as $column) {
            $sheet->getStyle("{$column}2:{$column}{$lastRow}")
                ->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        $sheet->getStyle("D2:D{$lastRow}")
            ->getNumberFormat()
            ->setFormatCode('0');

        $instructions = [
            'A1' => 'Judul resource. Wajib diisi.',
            'B1' => 'Deskripsi resource. Wajib diisi.',

            'C1' => "Pilih satu kategori:\n"
                . implode(
                    "\n",
                    array_keys(ResourceService::categories())
                ),

            'D1' => 'Tahun resource. Contoh: 2026.',
            'E1' => 'Nama instansi atau sumber informasi.',
            'F1' => 'Tautan resource dengan HTTP atau HTTPS.',
        ];

        foreach ($instructions as $cell => $text) {
            $sheet->getComment($cell)
                ->getText()
                ->createTextRun($text);
        }

        return $this->excelWorkbookService->download(
            $book,
            'template-resources.xlsx'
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
                || $info[0]['totalColumns'] > 6
            ) {
                $this->fail(
                    'Gunakan satu sheet, enam kolom, dan maksimal 1.000 baris data.'
                );
            }

            $book = $reader->load($path);

            $sheet = $book->getSheet(0);

            $lastRow = $sheet->getHighestDataRow();

            if (
                $sheet->getMergeCells()
                || $sheet->getHighestDataColumn() !== 'F'
                || $lastRow > self::MAX_ROWS + 1
            ) {
                $this->fail(
                    'Gunakan enam kolom sesuai template tanpa merge cell.'
                );
            }

            $headers = [];

            foreach (range('A', 'F') as $column) {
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

            $categoryMap = [];

            foreach (
                array_keys(ResourceService::categories())
                as $category
            ) {
                $categoryMap[mb_strtolower($category)] = $category;
            }

            $rows = [];

            for ($line = 2; $line <= $lastRow; $line++) {
                $values = [];

                foreach (range('A', 'F') as $column) {
                    $values[] = $this->cellValue(
                        $sheet->getCell($column . $line)
                    );
                }

                if (! array_filter(
                    $values,
                    fn($value) => $value !== ''
                )) {
                    continue;
                }

                $data = array_combine(
                    self::FIELDS,
                    $values
                );

                $data['category'] = $categoryMap[mb_strtolower($data['category'])] ?? $data['category'];

                $validator = Validator::make(
                    $data,
                    ResourceService::rules(),
                    [],
                    ResourceService::attributes()
                );

                if ($validator->fails()) {
                    $this->fail(
                        "Baris {$line}: "
                            . $validator->errors()->first()
                    );
                }

                $data = $validator->validated();

                $data['year'] = (int) $data['year'];

                $rows[] = [
                    'line' => $line,
                    'data' => $data,
                ];
            }

            if (! $rows) {
                $this->fail(
                    'Workbook tidak memuat data resource.'
                );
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

    private function cellValue(Cell $cell): string
    {
        if (in_array($cell->getDataType(), [
            DataType::TYPE_FORMULA,
            DataType::TYPE_ERROR,
        ], true)) {
            $this->fail(
                "Rumus atau nilai error tidak didukung pada sel {$cell->getCoordinate()}."
            );
        }

        $value = $cell->getValue();

        if (
            $value !== null
            && ! is_scalar($value)
        ) {
            $this->fail(
                "Nilai tidak didukung pada sel {$cell->getCoordinate()}."
            );
        }

        return trim((string) $value);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
