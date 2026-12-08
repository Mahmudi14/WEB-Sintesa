<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DashboardDataset;
use App\Services\DashboardData as Data;
use App\Services\DashboardExcel as Excel;
use App\Services\DashboardAnalyzer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    // Referensi metadata
    private function options(): array
    {
        return [
            'categories' => config('sintesa_indicators.categories', []),
            'units' => config('sintesa_indicators.units', []),
        ];
    }

    // Daftar dataset
    public function index(Request $request): View
    {
        $options = $this->options();

        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'category' => ['nullable', Rule::in($options['categories'])],
            'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])],
        ]);

        $query = DashboardDataset::query();

        $q = trim($filters['q'] ?? '');

        if ($q !== '') {
            $query->where(fn($builder) => $builder
                ->where('name', 'like', '%' . $q . '%')
                ->orWhere('category', 'like', '%' . $q . '%'));
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        match ($filters['status'] ?? '') {
            'draft' => $query->where('archived', false)->whereNull('published_at'),
            'published' => $query->where('archived', false)->whereNotNull('published_at'),
            'archived' => $query->where('archived', true),
            default => null,
        };

        $datasets = $query
            ->select('dashboard_datasets.*')
            ->selectSub(
                DB::table('dashboard_observations')
                    ->selectRaw('MIN(year)')
                    ->whereColumn('dataset_id', 'dashboard_datasets.id'),
                'min_year'
            )
            ->selectSub(
                DB::table('dashboard_observations')
                    ->selectRaw('MAX(year)')
                    ->whereColumn('dataset_id', 'dashboard_datasets.id'),
                'max_year'
            )
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $totalDatasets = DashboardDataset::count();

        return view('pages.admin.statistics.index', array_merge(
            $options,
            compact('datasets', 'totalDatasets')
        ));
    }

    // Form tambah dataset
    public function create(): View
    {
        return view('pages.admin.statistics.create', $this->options());
    }


    public function store(Request $request, Excel $excel): RedirectResponse
    {
        $options = $this->options();

        $metadata = $request->validate([
            'name' => 'required|string|max:255',
            'category' => ['required', 'string', Rule::in($options['categories'])],
            'unit' => ['required', 'string', Rule::in($options['units'])],
        ]);

        $request->validate([
            'name' => [
                Rule::unique('dashboard_datasets', 'name')->where('category', $metadata['category']),
            ],
            'file' => $this->fileRules(true),
        ], [
            'name.unique' => 'Nama dataset sudah tersedia dalam kategori ini.',
        ]);

        try {
            $dataset = DB::transaction(function () use ($request, $metadata, $excel) {
                $dataset = DashboardDataset::create($metadata)->refresh();

                if ($request->hasFile('file')) {
                    $preview = $excel->preview($dataset, $request->file('file')->getRealPath());
                    $this->rememberPreview($request, $dataset, $preview);
                }

                return $dataset;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'name' => 'Nama dataset sudah tersedia dalam kategori ini.',
            ]);
        }

        $message = $request->hasFile('file')
            ? 'Dataset berhasil dibuat. Periksa preview sebelum menyimpan data.'
            : 'Dataset berhasil dibuat sebagai draft. Data Excel dapat ditambahkan kemudian.';

        $route = $request->hasFile('file')
            ? 'admin.statistics.import.show'
            : 'admin.statistics.show';

        return redirect()->route($route, $dataset)
            ->with('statistics_notice', $message);
    }


    // Halaman detail dataset

    public function show(Request $request, DashboardDataset $dataset, DashboardAnalyzer $analyzer): View
    {
        $tab = $request->query('tab', 'data');

        if (!in_array($tab, ['data', 'metadata', 'preview'], true)) {
            $tab = 'data';
        }

        $series = Data::series($dataset);
        $years = Data::years($dataset);
        $periods = Data::periods($dataset);
        $dimensions = $dataset->dimensions ?? [];
        $hasPeriod = $periods && $periods[0]->name_key !== 'tahunan';

        $seriesCount = count($series);
        $observationCount = DB::table('dashboard_observations')
            ->where('dataset_id', $dataset->id)->count();

        $payload = array_merge($this->options(), compact(
            'dataset',
            'tab',
            'series',
            'years',
            'periods',
            'dimensions',
            'hasPeriod',
            'seriesCount',
            'observationCount'
        ));

        if ($tab === 'data') {
            $filters = $request->validate([
                'year' => 'nullable|integer|between:1900,2100',
                'period' => 'nullable|integer|min:1',
            ]);

            $selectedYear = isset($filters['year']) ? (int) $filters['year'] : null;
            $selectedPeriod = isset($filters['period']) ? (int) $filters['period'] : null;

            abort_if($selectedYear !== null && !in_array($selectedYear, $years, true), 422);
            abort_if($selectedPeriod !== null && !in_array(
                $selectedPeriod,
                array_map('intval', array_column($periods, 'id')),
                true
            ), 422);

            $payload = array_merge(
                $payload,
                Data::table($dataset, $selectedYear, $selectedPeriod),
                compact('selectedYear', 'selectedPeriod')
            );
        }

        if ($tab === 'preview') {
            $payload['chart'] = $analyzer->preview($dataset, $request->query());
        }

        return view('pages.admin.statistics.show', $payload);
    }


    public function update(Request $request, DashboardDataset $dataset): RedirectResponse
    {
        $options = $this->options();

        $metadata = $request->validate([
            'name' => 'required|string|max:255',
            'category' => ['required', 'string', Rule::in($options['categories'])],
            'unit' => ['required', 'string', Rule::in($options['units'])],
            'revision' => 'required|integer|min:0',
        ]);

        $request->validate([
            'name' => [
                Rule::unique('dashboard_datasets', 'name')
                    ->where('category', $metadata['category'])
                    ->ignore($dataset->id),
            ],
        ], [
            'name.unique' => 'Nama dataset sudah tersedia dalam kategori ini.',
        ]);

        try {
            DB::transaction(function () use ($dataset, $metadata) {
                $locked = DashboardDataset::query()->lockForUpdate()->findOrFail($dataset->id);

                abort_if($locked->archived, 403);

                if ($locked->revision !== (int) $metadata['revision']) {
                    Data::fail('Dataset telah berubah. Muat ulang halaman.', 'data');
                }

                if ($locked->unit !== $metadata['unit']) {
                    $locked->forceFill([
                        'allowed_charts' => null,
                        'default_chart' => null,
                        'published_at' => null,
                        'measure_type' => null,
                        'composition_axes' => null,
                    ]);
                }

                $locked->fill([
                    'name' => $metadata['name'],
                    'category' => $metadata['category'],
                    'unit' => $metadata['unit'],
                ]);

                $locked->revision++;
                $locked->save();
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'name' => 'Nama dataset sudah tersedia dalam kategori ini.',
            ]);
        }

        return redirect()->route('admin.statistics.show', [
            'dataset' => $dataset,
            'tab' => 'metadata',
        ])->with('statistics_notice', 'Metadata berhasil diperbarui.');
    }


    // Validasi file Excel
    private function fileRules(bool $optional = false): array
    {
        return [
            $optional ? 'nullable' : 'required',
            'file',
            'mimes:xlsx',
            'max:' . config('sintesa_statistics.import.max_file_kb', 5120),
        ];
    }

    // Template dataset baru
    public function createTemplate(Excel $excel): StreamedResponse
    {
        return $excel->template();
    }

    // Template dataset yang sudah tersedia
    public function template(DashboardDataset $dataset, Excel $excel): StreamedResponse
    {
        return $excel->template($dataset);
    }

    // Referensi preview
    private function previewSessionKey(DashboardDataset $dataset): string
    {
        return 'dashboard_import_' . $dataset->id;
    }

    private function previewCacheKey(string $token): string
    {
        return 'sintesa-dashboard-preview-' . $token;
    }

    // Simpan preview sementara
    private function rememberPreview(Request $request, DashboardDataset $dataset, array $preview): void
    {
        $token = Str::random(48);
        $ttl = (int) config('sintesa_statistics.import.preview_ttl', 1800);

        $preview['token'] = $token;
        $preview['user_id'] = (string) $request->user()->getAuthIdentifier();
        $preview['expires'] = time() + $ttl;

        $cache = Cache::store('file');

        if (!$cache->put($this->previewCacheKey($token), $preview, $ttl)) {
            Data::fail('Preview tidak dapat disimpan. Silakan coba kembali.');
        }

        $sessionKey = $this->previewSessionKey($dataset);
        $oldToken = $request->session()->get($sessionKey);

        if (is_string($oldToken)) {
            $cache->forget($this->previewCacheKey($oldToken));
        }

        $request->session()->put($sessionKey, $token);
    }

    // Periksa kepemilikan dan revisi preview
    private function activePreview(Request $request, DashboardDataset $dataset): ?array
    {
        $token = $request->session()->get($this->previewSessionKey($dataset));

        if (!is_string($token)) {
            return null;
        }

        $preview = Cache::store('file')->get($this->previewCacheKey($token));

        if (
            !is_array($preview) ||
            $dataset->archived ||
            ($preview['expires'] ?? 0) <= time() ||
            (int) ($preview['dataset_id'] ?? 0) !== (int) $dataset->id ||
            (int) ($preview['revision'] ?? -1) !== (int) $dataset->revision ||
            ($preview['user_id'] ?? '') !== (string) $request->user()->getAuthIdentifier()
        ) {
            return null;
        }

        return $preview;
    }

    // Hapus preview aktif
    private function clearPreview(Request $request, DashboardDataset $dataset): void
    {
        $token = $request->session()->pull($this->previewSessionKey($dataset));

        if (is_string($token)) {
            Cache::store('file')->forget($this->previewCacheKey($token));
        }
    }

    public function previewImport(Request $request, DashboardDataset $dataset, Excel $excel): RedirectResponse
    {
        abort_if($dataset->archived, 403);

        $request->validate(['file' => $this->fileRules()]);

        $preview = $excel->preview($dataset, $request->file('file')->getRealPath());
        $this->rememberPreview($request, $dataset, $preview);

        return redirect()->route('admin.statistics.import.show', $dataset)
            ->with('statistics_notice', 'File Excel berhasil dianalisis.');
    }

    // Konfirmasi penyimpanan
    public function commitImport(Request $request, DashboardDataset $dataset): RedirectResponse
    {
        $input = $request->validate([
            'token' => 'required|string|size:48',
            'confirm' => 'accepted',
        ], [
            'confirm.accepted' => 'Setujui hasil preview sebelum menyimpan dataset.',
        ]);

        $preview = $this->activePreview($request, $dataset);

        if (!$preview || !hash_equals($preview['token'], $input['token'])) {
            Data::fail('Preview tidak tersedia atau telah kedaluwarsa. Lakukan import ulang.');
        }

        DB::transaction(function () use ($dataset, $preview) {
            $locked = DashboardDataset::query()->lockForUpdate()->findOrFail($dataset->id);

            abort_if($locked->archived, 403);

            if ($locked->revision !== (int) $preview['revision']) {
                Data::fail('Dataset telah berubah. Lakukan import ulang.');
            }

            Data::apply($locked, $preview);
        });

        $this->clearPreview($request, $dataset);

        return redirect()->route('admin.statistics.show', $dataset)
            ->with('statistics_notice', 'Dataset berhasil disimpan.');
    }

    // Batalkan preview
    public function cancelImport(Request $request, DashboardDataset $dataset): RedirectResponse
    {
        $input = $request->validate(['token' => 'required|string|size:48']);
        $token = $request->session()->get($this->previewSessionKey($dataset));

        if (!is_string($token) || !hash_equals($token, $input['token'])) {
            Data::fail('Preview telah berubah. Muat ulang halaman.');
        }

        $this->clearPreview($request, $dataset);

        return redirect()->route('admin.statistics.show', $dataset)
            ->with('statistics_notice', 'Import dataset dibatalkan.');
    }
    // Halaman preview import
    public function showImportPreview(Request $request, DashboardDataset $dataset): View|RedirectResponse
    {
        $preview = $this->activePreview($request, $dataset);

        if (!$preview) {
            return redirect()->route('admin.statistics.show', $dataset)
                ->withErrors(['file' => 'Preview tidak tersedia atau telah kedaluwarsa.']);
        }

        return view('pages.admin.statistics.import-preview', compact('dataset', 'preview'));
    }
    // Kontrol revisi dataset
    private function locked(DashboardDataset $dataset, Request $request): DashboardDataset
    {
        $revision = $request->validate([
            'revision' => 'required|integer|min:0',
        ])['revision'];

        $locked = DashboardDataset::query()->lockForUpdate()->findOrFail($dataset->id);

        if ($locked->revision !== (int) $revision) {
            Data::fail('Dataset telah berubah. Muat ulang halaman sebelum melanjutkan.', 'data');
        }

        return $locked;
    }

    // Arsipkan atau aktifkan kembali dataset
    public function archive(Request $request, DashboardDataset $dataset): RedirectResponse
    {
        $archived = $request->validate([
            'archived' => 'required|boolean',
        ])['archived'];

        DB::transaction(function () use ($request, $dataset, $archived) {
            $locked = $this->locked($dataset, $request);
            $locked->archived = (bool) $archived;
            $locked->revision++;
            $locked->save();
        });

        $this->clearPreview($request, $dataset);

        return redirect()->route('admin.statistics.show', [
            'dataset' => $dataset,
            'tab' => 'metadata',
        ])->with('statistics_notice', $archived
            ? 'Dataset berhasil diarsipkan.'
            : 'Dataset berhasil diaktifkan kembali.');
    }

    // Hapus dataset secara permanen
    public function destroy(Request $request, DashboardDataset $dataset): RedirectResponse
    {
        DB::transaction(fn() => $this->locked($dataset, $request)->delete());

        $this->clearPreview($request, $dataset);

        return redirect()->route('admin.statistics.index')
            ->with('statistics_notice', 'Dataset berhasil dihapus.');
    }
}
