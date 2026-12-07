<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Indicator;
use App\Services\IndicatorData as Data;
use App\Services\IndicatorExcel as Excel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IndicatorController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CONFIGURATION
    |--------------------------------------------------------------------------
    */

    private function options(): array
    {
        return [
            'categories' => config('sintesa_indicators.categories'),
            'units' => config('sintesa_indicators.units'),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | METADATA VALIDATION
    |--------------------------------------------------------------------------
    */

    private function metadata(
        Request $request,
        ?Indicator $indicator = null
    ): array {

        $unique = Rule::unique('indicators', 'short');

        if ($indicator) {
            $unique->ignore($indicator->id);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'short' => [
                'required',
                'string',
                'max:30',
                $unique,
            ],
            'category' => 'required|string|max:100',
            'unit' => 'required|string|max:50',
            'source' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'spreadsheet_url' => 'nullable|string|max:2048|url:https',
        ]);

        $url = $data['spreadsheet_url'] ?? null;

        if (
            $url &&
            (
                parse_url($url, PHP_URL_USER) !== null ||
                parse_url($url, PHP_URL_PASS) !== null
            )
        ) {
            Data::fail(
                'Link tidak boleh memuat kredensial.',
                'spreadsheet_url'
            );
        }

        return array_merge([
            'description' => null,
            'spreadsheet_url' => null,
            'period' => $indicator?->period ?? 'Tahunan',
        ], $data);
    }


    /*
    |--------------------------------------------------------------------------
    | DATABASE REVISION CONTROL
    |--------------------------------------------------------------------------
    */

    private function locked(
        Indicator $indicator,
        Request $request
    ): Indicator {

        $revision = $request->validate([
            'revision' => 'required|integer|min:0',
        ])['revision'];

        $locked = Indicator::query()
            ->lockForUpdate()
            ->findOrFail($indicator->id);

        if ($locked->revision !== (int) $revision) {

            Data::fail(
                'Data telah berubah. Muat ulang halaman sebelum menyimpan.'
            );
        }

        return $locked;
    }


    /*
    |--------------------------------------------------------------------------
    | YEAR VALIDATION
    |--------------------------------------------------------------------------
    */

    private function year(Request $request): int
    {
        return (int) $request->validate([
            'year' => 'required|integer|between:1900,2100',
        ])['year'];
    }


    /*
    |--------------------------------------------------------------------------
    | DETAIL REDIRECT
    |--------------------------------------------------------------------------
    */

    private function detail(
        Indicator $indicator,
        string $message,
        string $tab = 'data',
        ?int $year = null
    ) {

        return redirect()
            ->route(
                'admin.indicators.show',
                array_filter([
                    'indicator' => $indicator->id,
                    'tab' => $tab,
                    'year' => $year,
                ])
            )
            ->with('indicator_notice', $message);
    }


    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = Indicator::query();

        // Search

        $q = trim((string) $request->query('q', ''));

        if ($q !== '') {

            $query->where(
                fn($b) => $b
                    ->where('name', 'like', '%' . $q . '%')
                    ->orWhere('short', 'like', '%' . $q . '%')
                    ->orWhere('category', 'like', '%' . $q . '%')
            );
        }

        // Category filter

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        // Publication count

        $query->select('indicators.*')
            ->selectSub(
                DB::table('indicator_publications')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn(
                        'indicator_id',
                        'indicators.id'
                    ),
                'publication_count'
            );

        // Status filter

        $status = $request->query('status');

        if ($status === 'archived') {

            $query->where('archived', true);
        } elseif ($status === 'published') {

            $query->where('archived', false)
                ->whereExists(
                    fn($s) => $s
                        ->selectRaw('1')
                        ->from('indicator_publications')
                        ->whereColumn(
                            'indicator_id',
                            'indicators.id'
                        )
                );
        } elseif ($status === 'draft') {

            $query->where('archived', false)
                ->whereNotExists(
                    fn($s) => $s
                        ->selectRaw('1')
                        ->from('indicator_publications')
                        ->whereColumn(
                            'indicator_id',
                            'indicators.id'
                        )
                );
        }

        // Pagination

        $tables = $query
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Data period

        $ranges = [];

        foreach ($tables as $table) {
            $ranges[$table->id] = Data::years($table);
        }

        return view(
            'pages.admin.indicators.index',
            array_merge(
                $this->options(),
                compact('tables', 'ranges')
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        return view(
            'pages.admin.indicators.create',
            $this->options()
        );
    }


    /*
|--------------------------------------------------------------------------
| CREATE INDICATOR TEMPLATE
|--------------------------------------------------------------------------
*/

    public function createTemplate(
        Request $request,
        Excel $excel
    ) {
        $year = $this->year($request);

        return $excel->download(
            null,
            $year,
            true
        );
    }



    /*
|--------------------------------------------------------------------------
| STORE
|--------------------------------------------------------------------------
*/

    public function store(
        Request $request,
        Excel $excel
    ) {
        // Validasi metadata indikator.

        $metadata = $this->metadata($request);


        // Validasi file Excel (opsional).

        $request->validate([
            'file' => 'nullable|file|mimes:xlsx|max:4096',
        ]);


        // Simpan metadata dan validasi Excel
        // dalam satu transaksi database.

        [$indicator, $preview] = DB::transaction(
            function () use (
                $request,
                $metadata,
                $excel
            ) {
                $indicator = Indicator::create(
                    $metadata
                )->refresh();

                $preview = null;


                // Jika administrator mengunggah Excel,
                // gunakan mekanisme preview yang sudah ada.

                if ($request->hasFile('file')) {

                    $preview = $excel->preview(
                        $indicator,
                        $request->file('file')->getRealPath()
                    );
                }

                return [
                    $indicator,
                    $preview,
                ];
            }
        );


        // Jika tidak ada file Excel,
        // simpan tabel sebagai draft kosong.

        if (!$preview) {

            return $this->detail(
                $indicator,
                'Tabel berhasil dibuat. Data Excel dapat ditambahkan kemudian.'
            );
        }


        // Tambahkan token keamanan preview.

        $preview['token'] = Str::random(48);

        $preview['user_id'] = $request
            ->user()
            ->getAuthIdentifier();


        // Simpan preview ke session.

        $request->session()->put(
            'indicator_import_' . $indicator->id,
            $preview
        );


        // Arahkan ke detail tahun terbaru.

        return $this->detail(
            $indicator,
            'Tabel berhasil dibuat dan file Excel tervalidasi. Periksa preview sebelum menyimpan data.',
            'data',
            max(array_keys($preview['data']))
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        Indicator $indicator
    ) {

        // Available years

        $years = Data::years($indicator);

        $year = $request->query(
            'year',
            $years ? max($years) : (int) date('Y')
        );

        abort_unless(
            is_scalar($year) &&
                preg_match('/^\d{4}$/D', (string) $year) &&
                $year >= 1900 &&
                $year <= 2100,
            422
        );

        $year = (int) $year;

        if ($years && !in_array($year, $years, true)) {

            $year = max($years);
        }

        // Active tab

        $tab = $request->query('tab', 'data');

        if (!in_array(
            $tab,
            ['data', 'metadata', 'preview'],
            true
        )) {
            $tab = 'data';
        }

        // Statistical data

        $series = Data::series($indicator);

        $regions = Data::regions();

        $cells = Data::cells($indicator, $year);

        // Published years

        $publishedYears = DB::table('indicator_publications')
            ->where('indicator_id', $indicator->id)
            ->pluck('year')
            ->map(fn($y) => (int) $y)
            ->all();

        // Import preview

        $preview = $request->session()->get(
            'indicator_import_' . $indicator->id
        );

        if (
            $preview &&
            (
                $preview['expires'] < time() ||
                $preview['revision'] !== $indicator->revision ||
                $preview['user_id'] !==
                $request->user()->getAuthIdentifier()
            )
        ) {
            $preview = null;
        }

        // Automatic chart scale

        $chartMax = max([
            1,
            ...array_map(
                fn($v) => (float) $v,
                array_merge(
                    [],
                    ...array_map('array_values', $cells)
                )
            ),
        ]);

        return view(
            'pages.admin.indicators.show',
            array_merge(
                $this->options(),
                compact(
                    'indicator',
                    'years',
                    'year',
                    'tab',
                    'series',
                    'regions',
                    'cells',
                    'publishedYears',
                    'preview',
                    'chartMax'
                )
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE METADATA
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        Indicator $indicator
    ) {

        $data = $this->metadata(
            $request,
            $indicator
        );

        DB::transaction(function () use (
            $request,
            $indicator,
            $data
        ) {

            $table = $this->locked(
                $indicator,
                $request
            );

            if (
                Data::years($table) &&
                $table->unit !== $data['unit']
            ) {
                Data::fail(
                    'Satuan tidak boleh diubah setelah data dimasukkan. Buat tabel baru jika definisinya berubah.'
                );
            }

            $table->fill($data);

            $table->revision++;

            $table->save();
        });

        return $this->detail(
            $indicator,
            'Metadata berhasil disimpan.',
            'metadata'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE STATISTICAL VALUES
    |--------------------------------------------------------------------------
    */

    public function saveValues(
        Request $request,
        Indicator $indicator
    ) {

        $year = $this->year($request);

        $data = $request->validate([
            'cells' => 'required|array|max:7',
            'cells.*' => 'required|array|max:10',
            'cells.*.*' => 'nullable',
        ]);

        $changed = DB::transaction(function () use (
            $request,
            $indicator,
            $year,
            $data
        ) {

            $table = $this->locked(
                $indicator,
                $request
            );

            $series = array_column(
                Data::series($table),
                null,
                'id'
            );

            $regions = array_column(
                Data::regions(),
                null,
                'id'
            );

            $old = Data::cells($table, $year);

            $count = 0;

            if (!in_array(
                $year,
                Data::years($table),
                true
            )) {

                Data::fail(
                    'Import Excel terlebih dahulu untuk tahun baru.'
                );
            }

            foreach ($data['cells'] as $rid => $row) {

                if (!isset($regions[$rid])) {
                    Data::fail('Wilayah tidak valid.');
                }

                foreach ($row as $sid => $value) {

                    if (!isset($series[$sid])) {

                        Data::fail(
                            'Seri tidak termasuk tabel ini.'
                        );
                    }

                    $value = Data::number(
                        $value,
                        $table->unit,
                        $regions[$rid]->name . ' / ' .
                            $series[$sid]->name
                    );

                    $oldValue = Data::number(
                        $old[$rid][$sid] ?? null,
                        $table->unit,
                        'lama'
                    );

                    if ($oldValue === $value) {
                        continue;
                    }

                    Data::writeCell(
                        $sid,
                        $rid,
                        $year,
                        $value
                    );

                    $count++;
                }
            }

            if ($count) {

                $table->revision++;

                $table->save();
            }

            return $count;
        });

        return $this->detail(
            $indicator,
            "{$changed} sel diperbarui. Publikasikan ulang untuk menampilkan perubahan.",
            'data',
            $year
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD EXCEL TEMPLATE
    |--------------------------------------------------------------------------
    */

    public function template(
        Request $request,
        Indicator $indicator,
        Excel $excel
    ) {

        return $excel->download(
            $indicator,
            $this->year($request),
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | EXPORT EXCEL
    |--------------------------------------------------------------------------
    */

    public function export(
        Request $request,
        Indicator $indicator,
        Excel $excel
    ) {

        return $excel->download(
            $indicator,
            $this->year($request),
            false
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PREVIEW EXCEL IMPORT
    |--------------------------------------------------------------------------
    */

    public function previewImport(
        Request $request,
        Indicator $indicator,
        Excel $excel
    ) {

        $request->validate([
            'file' => 'required|file|mimes:xlsx|max:4096',
        ]);

        $key = 'indicator_import_' . $indicator->id;

        $request->session()->forget($key);

        $preview = $excel->preview(
            $indicator,
            $request->file('file')->getRealPath()
        );

        $preview['token'] = Str::random(48);

        $preview['user_id'] = $request
            ->user()
            ->getAuthIdentifier();

        $request->session()->put($key, $preview);

        return $this->detail(
            $indicator,
            'File tervalidasi. Periksa preview sebelum menyimpan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | COMMIT EXCEL IMPORT
    |--------------------------------------------------------------------------
    */

    public function commitImport(
        Request $request,
        Indicator $indicator,
        Excel $excel
    ) {

        $token = $request->validate([
            'token' => 'required|string|max:100',
        ])['token'];

        $key = 'indicator_import_' . $indicator->id;

        $preview = $request->session()->get($key);

        if (
            !$preview ||
            $preview['expires'] < time() ||
            $preview['user_id'] !==
            $request->user()->getAuthIdentifier() ||
            !hash_equals($preview['token'], $token)
        ) {

            Data::fail(
                'Preview import kedaluwarsa. Upload ulang file.'
            );
        }

        if ($preview['new']) {

            $request->validate([
                'approve_series' => 'accepted',
            ]);
        }

        if ($preview['overwrites']) {

            $request->validate([
                'approve_overwrite' => 'accepted',
            ]);
        }

        DB::transaction(function () use (
            $request,
            $indicator,
            $preview,
            $excel
        ) {

            $table = $this->locked(
                $indicator,
                $request
            );

            if (
                $table->revision !==
                $preview['revision']
            ) {

                Data::fail(
                    'Data berubah sejak preview dibuat. Upload ulang.'
                );
            }

            $excel->apply($table, $preview);

            $table->revision++;

            $table->save();
        });

        $request->session()->forget($key);

        return $this->detail(
            $indicator,
            'Import berhasil. Data tersimpan sebagai draft perubahan.',
            'data',
            max(array_keys($preview['data']))
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CANCEL EXCEL IMPORT
    |--------------------------------------------------------------------------
    */

    public function cancelImport(
        Request $request,
        Indicator $indicator
    ) {

        $request->session()->forget(
            'indicator_import_' . $indicator->id
        );

        return $this->detail(
            $indicator,
            'Preview import dibatalkan.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PUBLISH
    |--------------------------------------------------------------------------
    */


    /*
|--------------------------------------------------------------------------
| PUBLISH INDICATOR
|--------------------------------------------------------------------------
|
| Publikasi dilakukan satu kali pada tingkat tabel,
| bukan pada masing-masing tahun.
|
*/

    public function publish(
        Request $request,
        Indicator $indicator
    ) {

        DB::transaction(function () use (
            $request,
            $indicator
        ) {

            $table = $this->locked(
                $indicator,
                $request
            );


            // Archived indicators cannot be published.

            if ($table->archived) {

                Data::fail(
                    'Aktifkan kembali tabel sebelum publikasi.'
                );
            }


            // Already published.

            $alreadyPublished = DB::table(
                'indicator_publications'
            )

                ->where(
                    'indicator_id',
                    $table->id
                )

                ->exists();


            if ($alreadyPublished) {
                return;
            }


            // Spreadsheet validation.

            if (!$table->spreadsheet_url) {

                Data::fail(
                    'Isi link spreadsheet sebelum publikasi.',
                    'spreadsheet_url'
                );
            }


            /*
        |--------------------------------------------------------------------------
        | VALIDATE AVAILABLE DATA
        |--------------------------------------------------------------------------
        */

            $latestYear = DB::table(
                'indicator_values as v'
            )

                ->join(
                    'indicator_series as s',
                    's.id',
                    '=',
                    'v.indicator_series_id'
                )

                ->where(
                    's.indicator_id',
                    $table->id
                )

                ->whereNotNull('v.value')

                ->max('v.year');


            if ($latestYear === null) {

                Data::fail(
                    'Minimal satu nilai statistik harus tersedia.'
                );
            }

            $latestYear = (int) $latestYear;


            /*
        |--------------------------------------------------------------------------
        | CREATE PUBLICATION MARKER
        |--------------------------------------------------------------------------
        */

            $snapshot = Data::snapshot(
                $table,
                $latestYear
            );


            $table->revision++;

            $table->save();


            $snapshot['revision'] =
                $table->revision;


            DB::table('indicator_publications')

                ->updateOrInsert(

                    [
                        'indicator_id' => $table->id,
                        'year' => $latestYear,
                    ],

                    [
                        'snapshot' => json_encode(
                            $snapshot,
                            JSON_THROW_ON_ERROR
                        ),

                        'published_at' => now(),
                    ]
                );
        });


        return $this->detail(

            $indicator,

            'Tabel berhasil dipublikasikan. Seluruh tahun data tersedia pada portal publik.',

            'data'
        );
    }



    /*
    |--------------------------------------------------------------------------
    | ARCHIVE / RESTORE
    |--------------------------------------------------------------------------
    */

    public function archive(
        Request $request,
        Indicator $indicator
    ) {

        $archive = $request->validate([
            'archived' => 'required|boolean',
        ])['archived'];

        DB::transaction(function () use (
            $request,
            $indicator,
            $archive
        ) {

            $table = $this->locked(
                $indicator,
                $request
            );

            $table->archived = (bool) $archive;

            $table->revision++;

            $table->save();
        });

        return $this->detail(
            $indicator,
            $archive
                ? 'Tabel diarsipkan.'
                : 'Tabel diaktifkan kembali; publikasi sebelumnya tampil kembali.',
            'metadata'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    */

    public function destroy(
        Request $request,
        Indicator $indicator
    ) {

        DB::transaction(
            fn() => $this->locked(
                $indicator,
                $request
            )->delete()
        );

        $request->session()->forget(
            'indicator_import_' . $indicator->id
        );

        return redirect()
            ->route('admin.indicators.index')
            ->with(
                'indicator_notice',
                'Tabel berhasil dihapus.'
            );
    }
}
