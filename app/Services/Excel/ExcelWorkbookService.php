<?php

namespace App\Services\Excel;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ExcelWorkbookService
{
    public function validate(
        string $path,
        int $maxEntries,
        int $maxBytes
    ): void {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            $this->fail('File bukan workbook XLSX yang valid.');
        }

        try {
            if ($zip->numFiles > $maxEntries) {
                $this->fail('Workbook memiliki terlalu banyak komponen.');
            }

            $total = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $info = $zip->statIndex($i);

                if ($info === false) {
                    $this->fail('Struktur workbook tidak valid.');
                }

                $total += (int) $info['size'];

                if ($total > $maxBytes) {
                    $this->fail(
                        'Ukuran workbook setelah ekstraksi terlalu besar.'
                    );
                }
            }
        } finally {
            $zip->close();
        }
    }

    public function download(
        Spreadsheet $workbook,
        string $filename,
        string $cacheControl = 'no-store'
    ): StreamedResponse {
        return response()->streamDownload(
            function () use ($workbook) {
                try {
                    (new Xlsx($workbook))->save('php://output');
                } finally {
                    $workbook->disconnectWorksheets();
                }
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => $cacheControl,
            ]
        );
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
