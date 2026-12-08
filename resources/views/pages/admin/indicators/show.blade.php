@extends('pages.layout.admin')
@section('title', 'Detail Tabel')
@section('content')

@php
    $format = static function ($value) {
        if ($value === null) {
            return '—';
        }

        $parts = explode('.', (string) $value, 2);
        $decimals = max(2, strlen(rtrim($parts[1] ?? '', '0')));

        return number_format((float) $value, $decimals, ',', '.');
    };

    $hasData = in_array($year, $years, true);
    $isPublished = !empty($publishedYears);
    $status = $indicator->archived ? 'Diarsipkan' : ($isPublished ? 'Dipublikasikan' : 'Draft');
    $spreadsheetUrl = trim($indicator->spreadsheet_url ?? '');
    $hasSpreadsheet = filter_var($spreadsheetUrl, FILTER_VALIDATE_URL)
        && strtolower(parse_url($spreadsheetUrl, PHP_URL_SCHEME) ?? '') === 'https';
    $canPublish = !$indicator->archived && !$isPublished && !empty($years);
    $editData = $errors->any() && is_array(old('cells'));
    $editMetadata = $errors->any() && old('name') !== null;
    $yearOptions = array_values(array_unique(array_map('intval', $years))) ?: [$year];

    rsort($yearOptions, SORT_NUMERIC);
@endphp

<section class="ai-page" x-data="{
    editing: @js($editData),
    metadataEditing: @js($editMetadata),
    importOpen: @js($errors->has('file'))
}">
    <a class="ai-back" href="{{ route('admin.indicators.index') }}" x-on:click="
        if (editing || metadataEditing) {
            $event.preventDefault();
            $store.ui.warning('Simpan atau batalkan perubahan terlebih dahulu.');
        }
    ">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="m12 19-7-7 7-7M5 12h14" />
        </svg>
        <span>Kembali ke Indikator Strategis</span>
    </a>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">{{ $indicator->category }} / {{ $indicator->short }}</p>
            <h1><span class="ai-title-text">{{ $indicator->name }}</span><span>.</span></h1>
            <div class="ai-hero-meta">
                <span>{{ $indicator->unit === '%' ? 'Persen (%)' : $indicator->unit }}</span>
                <span>{{ count($series) }} seri</span>
                <span>
                    @if (empty($years))
                        Belum ada data
                    @elseif (count($years) === 1)
                        {{ $years[0] }}
                    @else
                        {{ min($years) }}–{{ max($years) }}
                    @endif
                </span>
                <span>{{ $status }}</span>
            </div>
        </div>
    </header>

    <div class="ai-panel ai-detail-panel">
        <nav class="ai-tabs" aria-label="Bagian detail tabel">
            @foreach (['data' => 'Data Statistik', 'metadata' => 'Metadata', 'preview' => 'Preview'] as $key => $label)
                <a class="ai-db-tab {{ $tab === $key ? 'is-active' : '' }}"
                    href="{{ route('admin.indicators.show', ['indicator' => $indicator, 'tab' => $key, 'year' => $year]) }}"
                    @if ($tab === $key) aria-current="page" @endif x-on:click="
                        if (editing || metadataEditing) {
                            $event.preventDefault();
                            $store.ui.warning('Simpan atau batalkan perubahan terlebih dahulu.');
                        }
                    ">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <x-admin.feedback notice="indicator_notice" />

        @if ($tab === 'data')
            <div class="ai-tab-body">
                <div class="ai-toolbar ai-detail-toolbar">
                    <form class="ai-period" method="GET" action="{{ route('admin.indicators.show', $indicator) }}">
                        <input type="hidden" name="tab" value="data">
                        <label for="ai-year">Tahun</label>
                        <select class="ai-select ai-year-select" id="ai-year" name="year" x-bind:disabled="editing"
                            x-on:change="$el.form.requestSubmit()" aria-label="Pilih tahun data">
                            @foreach ($yearOptions as $availableYear)
                                <option value="{{ $availableYear }}" @selected((int) $availableYear === (int) $year)>{{ $availableYear }}</option>
                            @endforeach
                        </select>
                    </form>

                    <div class="ai-toolbar-actions" x-show="!editing">
                        <a class="ai-btn ai-outline" href="{{ route('admin.indicators.template', ['indicator' => $indicator, 'year' => $year]) }}">
                            <x-icon name="download" />
                            Template Excel
                        </a>
                        @if ($hasData)
                            <button type="button" class="ai-btn ai-outline" x-on:click="editing = true; importOpen = false">
                                Edit Data
                            </button>
                        @endif
                        <button type="button" class="ai-btn ai-primary" x-on:click="importOpen = !importOpen">Import Excel</button>
                    </div>
                </div>

                <div class="ai-import" x-cloak x-show="importOpen && !editing">
                    <div class="ai-section-head">
                        <h2>Import Excel</h2>
                        <p>Unggah file Excel yang berisi data statistik indikator ini.</p>
                    </div>
                    <div class="ai-inline-note">
                        Gunakan satu sheet dengan header Wilayah, Tahun, dan nama seri.
                        Sertakan seluruh tujuh wilayah untuk setiap tahun.
                    </div>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.indicators.import.preview', $indicator) }}">
                        @csrf
                        <label class="ai-field">
                            <span>File Excel (.xlsx)</span>
                            <input type="file" name="file" accept=".xlsx" required>
                            <small class="ai-field-hint">Maksimal 4 MB. Gunakan nilai angka, bukan rumus Excel.</small>
                        </label>
                        <div class="ai-form-footer">
                            <button type="button" class="ai-btn ai-outline" x-on:click="importOpen = false">Tutup</button>
                            <button class="ai-btn ai-primary" type="submit">Preview Import</button>
                        </div>
                    </form>
                </div>

                @include('pages.admin.indicators._import-preview')

                @if ($hasData)
                    <form method="POST" action="{{ route('admin.indicators.values', $indicator) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="revision" value="{{ $indicator->revision }}">
                        <input type="hidden" name="year" value="{{ $year }}">

                        <div class="ai-table-scroll">
                            <table class="ai-table ai-value-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Wilayah</th>
                                        @foreach ($series as $item)
                                            <th class="ai-right">
                                                <span class="ai-series-dot" style="--ai-series: {{ $item->color }}"></span>
                                                {{ $item->name }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($regions as $index => $region)
                                        <tr @class(['ai-province-row' => $region->is_province])>
                                            <td>{{ $index + 1 }}</td>
                                            <th scope="row">{{ $region->name }}</th>
                                            @foreach ($series as $item)
                                                @php
                                                    $value = $cells[$region->id][$item->id] ?? null;
                                                    $inputValue = old('cells.'.$region->id.'.'.$item->id, $value);
                                                @endphp
                                                <td class="ai-right">
                                                    <span x-show="!editing">{{ $format($value) }}</span>
                                                    <input x-cloak x-show="editing" x-bind:disabled="!editing" class="ai-cell-input"
                                                        type="text" inputmode="decimal" maxlength="22"
                                                        name="cells[{{ $region->id }}][{{ $item->id }}]"
                                                        value="{{ is_scalar($inputValue) ? $inputValue : '' }}"
                                                        aria-label="{{ $region->name }} - {{ $item->name }}"
                                                        x-on:input="$el.closest('td').classList.toggle('ai-changed', $el.value !== $el.defaultValue)">
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="ai-edit-footer" x-cloak x-show="editing">
                            <span class="ai-edit-label">Mode edit aktif. Kosongkan sel jika data tidak tersedia.</span>
                            <div class="ai-toolbar-actions">
                                <a class="ai-btn ai-outline" href="{{ route('admin.indicators.show', ['indicator' => $indicator, 'year' => $year, 'tab' => 'data']) }}">Batal</a>
                                <button type="submit" class="ai-btn ai-primary">Simpan Perubahan</button>
                            </div>
                        </div>
                    </form>

                    <div class="ai-table-footer" x-show="!editing">
                        <span>{{ count($regions) }} wilayah · {{ count($series) }} seri</span>
                        <a class="ai-text-btn" href="{{ route('admin.indicators.export', ['indicator' => $indicator, 'year' => $year]) }}">
                            <x-icon name="download" />
                            Export Excel
                        </a>
                    </div>

                    <div class="ai-publish" x-show="!editing">
                        <div class="ai-publication-info">
                            @if ($indicator->archived)
                                <strong>Tabel Diarsipkan</strong>
                                <p>Tabel tidak ditampilkan pada portal publik. Aktifkan kembali melalui tab Metadata.</p>
                            @elseif ($isPublished)
                                <strong class="ai-publication-active"><x-icon name="check" /> Tabel Dipublikasikan</strong>
                                <p>Seluruh tahun data tersedia pada portal publik. Perubahan data yang disimpan akan ditampilkan secara otomatis.</p>
                            @else
                                <strong>Tabel Belum Dipublikasikan</strong>
                                <p>Publikasikan tabel untuk menampilkan seluruh tahun data pada portal publik.</p>
                            @endif
                        </div>

                        @if (!$isPublished)
                            <form method="POST" action="{{ route('admin.indicators.publish', $indicator) }}"
                                x-on:submit="$store.ui.confirmForm($event, {
                                    type: 'info',
                                    title: 'Publikasikan tabel?',
                                    message: 'Seluruh tahun data akan ditampilkan pada portal publik. Perubahan yang disimpan berikutnya akan tampil secara otomatis.',
                                    confirmText: 'Publikasikan',
                                    cancelText: 'Batal'
                                })">
                                @csrf
                                <input type="hidden" name="revision" value="{{ $indicator->revision }}">
                                <button type="submit" class="ai-btn ai-primary" @disabled(!$canPublish)>Publikasikan Tabel</button>
                            </form>
                        @endif
                    </div>
                @else
                    <div class="ai-empty">
                        <strong>Belum ada data statistik</strong>
                        <p>Data tahun {{ $year }} belum tersedia. Unduh template dan import file Excel untuk mulai mengisi.</p>
                    </div>
                @endif
            </div>
        @elseif ($tab === 'metadata')
            @include('pages.admin.indicators._metadata')
        @else
            @include('pages.admin.indicators._chart-preview')
        @endif
    </div>
</section>

@endsection
