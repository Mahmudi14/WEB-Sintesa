<?php

namespace App\Services\Excel;

use App\Services\CalendarService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CalendarExcel
{
    public const MAX_ROWS = 1000;

    private const HEADERS = [
        'Judul Agenda',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Lokasi',
        'Deskripsi',
    ];

    public function __construct(
        protected ExcelWorkbookService $excelWorkbookService
    ) {}

    public function template(): StreamedResponse
    {
        $book = new Spreadsheet();

        $sheet = $book->getActiveSheet();

        $sheet->setTitle('Agenda');

        $sheet->fromArray(self::HEADERS, null, 'A1');

        $sheet->getStyle('A1:E1')
            ->getFont()
            ->setBold(true);

        $sheet->freezePane('B2');

        $widths = [
            'A' => 40,
            'B' => 18,
            'C' => 18,
            'D' => 30,
            'E' => 60,
        ];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)
                ->setWidth($width);
        }

        $sheet->getStyle(
            'B2:C' . (self::MAX_ROWS + 1)
        )->getNumberFormat()
            ->setFormatCode('dd/mm/yyyy');

        return $this->excelWorkbookService->download(
            $book,
            'template-kalender.xlsx'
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
                count($info) !== 1 ||
                $info[0]['totalRows'] > self::MAX_ROWS + 1 ||
                $info[0]['totalColumns'] > 5
            ) {
                $this->fail(
                    'Gunakan satu sheet, lima kolom, dan maksimal 1.000 baris data.'
                );
            }

            $book = $reader->load($path);

            $sheet = $book->getSheet(0);

            $lastRow = $sheet->getHighestDataRow();

            if (
                $sheet->getMergeCells() ||
                $lastRow > self::MAX_ROWS + 1 ||
                $sheet->getHighestDataColumn() !== 'E'
            ) {
                $this->fail(
                    'Gunakan lima kolom sesuai template tanpa merge cell.'
                );
            }

            $headers = [];

            foreach (range('A', 'E') as $column) {
                $cell = $sheet->getCell($column . '1');

                if (
                    $cell->getDataType() === DataType::TYPE_FORMULA
                ) {
                    $this->fail(
                        'Header tidak boleh menggunakan rumus.'
                    );
                }

                $headers[] = trim(
                    (string) $cell->getValue()
                );
            }

            if ($headers !== self::HEADERS) {
                $this->fail(
                    'Header wajib sama dengan template: '
                        . implode(', ', self::HEADERS)
                        . '.'
                );
            }

            $rows = [];

            for ($line = 2; $line <= $lastRow; $line++) {
                $values = [];

                foreach (range('A', 'E') as $column) {
                    $address = $column . $line;

                    $cell = $sheet->getCell($address);

                    if (in_array($cell->getDataType(), [
                        DataType::TYPE_FORMULA,
                        DataType::TYPE_ERROR,
                    ], true)) {
                        $this->fail(
                            "Rumus atau nilai error tidak didukung pada sel {$address}."
                        );
                    }

                    $raw = $cell->getValue();

                    if (
                        $raw !== null &&
                        ! is_scalar($raw)
                    ) {
                        $this->fail(
                            "Nilai tidak didukung pada sel {$address}."
                        );
                    }

                    if (
                        $raw === null ||
                        trim((string) $raw) === ''
                    ) {
                        $values[$column] = null;

                        continue;
                    }

                    if (in_array($column, ['B', 'C'], true)) {
                        $date = is_numeric($raw)
                            && Date::isDateTime($cell)
                            ? Date::excelToDateTimeObject(
                                (float) $raw
                            )->format('Y-m-d')
                            : CalendarService::parseDate(
                                (string) $raw
                            );

                        if (! $date) {
                            $this->fail(
                                "Tanggal tidak valid pada sel {$address}."
                            );
                        }

                        $values[$column] = $date;
                    } else {
                        $values[$column] = trim(
                            (string) $raw
                        );
                    }
                }

                if (! array_filter(
                    $values,
                    fn($value) => $value !== null
                )) {
                    continue;
                }

                $data = array_combine([
                    'title',
                    'start_date',
                    'end_date',
                    'location',
                    'description',
                ], array_values($values));

                $validator = Validator::make(
                    $data,
                    CalendarService::eventRules(),
                    [],
                    CalendarService::attributes()
                );

                if ($validator->fails()) {
                    $this->fail(
                        "Baris {$line}: "
                            . $validator->errors()->first()
                    );
                }

                $rows[] = CalendarService::normalize(
                    $validator->validated()
                );
            }

            if (! $rows) {
                $this->fail(
                    'Workbook tidak memuat agenda.'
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

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
