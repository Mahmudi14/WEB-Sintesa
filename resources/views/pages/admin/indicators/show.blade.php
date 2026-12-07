@extends('pages.layout.admin')

@section('title', 'Detail Tabel')

@section('content')

@php

$format = static function ($value) {

if ($value === null) {
return '—';
}

$parts = explode('.', (string) $value, 2);

$decimals = max(
2,
strlen(rtrim($parts[1] ?? '', '0'))
);

return number_format(
(float) $value,
$decimals,
',',
'.'
);
};

$hasData = in_array($year, $years, true);

$isPublished = in_array(
$year,
$publishedYears,
true
);

$status = $indicator->archived
? 'Diarsipkan'
: ($publishedYears
? 'Dipublikasikan'
: 'Draft');

$spreadsheetUrl = trim(
$indicator->spreadsheet_url ?? ''
);

$hasSpreadsheet = filter_var(
$spreadsheetUrl,
FILTER_VALIDATE_URL
) && strtolower(
parse_url(
$spreadsheetUrl,
PHP_URL_SCHEME
) ?? ''
) === 'https';

$hasValues = collect($cells)
->flatten()
->contains(fn ($value) => $value !== null);

$canPublish = !$indicator->archived
&& $hasData
&& $hasValues
&& $hasSpreadsheet;

$editData = $errors->any()
&& is_array(old('cells'));

$editMetadata = $errors->any()
&& old('name') !== null;

$yearOptions = array_values(
array_unique(
array_merge($years, [$year])
)
);

rsort($yearOptions);

@endphp


<section class="ai-page" x-data="{
        editing: @js($editData),
        metadataEditing: @js($editMetadata),
        importOpen: @js($errors->has('file'))
    }">


    {{-- =========================================
    BREADCRUMB
    ========================================== --}}

    <div class="ai-crumb">

        <a href="{{ route('admin.indicators.index') }}">
            Indikator Strategis
        </a>

        <x-icon name="chevron-right" />

        <span>Detail Tabel</span>

    </div>


    {{-- =========================================
    PAGE HEADER
    ========================================== --}}

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">

                {{ $indicator->category }}
                /
                {{ $indicator->short }}

            </p>

            <h1>

                <span class="ai-title-text">
                    {{ $indicator->name }}
                </span>

                <span>.</span>

            </h1>

            <div class="ai-hero-meta">

                <span>
                    {{ $indicator->unit === '%'
                    ? 'Persen (%)'
                    : $indicator->unit }}
                </span>

                <span>
                    {{ count($series) }} seri
                </span>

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


    {{-- =========================================
    MAIN PANEL
    ========================================== --}}

    <div class="ai-panel ai-detail-panel">


        {{-- TAB NAVIGATION --}}

        <nav class="ai-tabs" aria-label="Bagian detail tabel">

            @foreach ([
            'data' => 'Data Statistik',
            'metadata' => 'Metadata',
            'preview' => 'Preview'
            ] as $key => $label)

            <a class="ai-db-tab {{ $tab === $key ? 'is-active' : '' }}" href="{{ route(
                        'admin.indicators.show',
                        [
                            'indicator' => $indicator,
                            'tab' => $key,
                            'year' => $year,
                        ]
                    ) }}" @if ($tab===$key) aria-current="page" @endif x-on:click="
                        if (editing || metadataEditing) {
                            $event.preventDefault();

                            $store.ui.warning(
                                'Simpan atau batalkan perubahan terlebih dahulu.'
                            );
                        }
                    ">

                {{ $label }}

            </a>

            @endforeach

        </nav>


        {{-- SERVER FEEDBACK --}}

        @include('pages.admin.indicators._feedback')


        {{-- =====================================
        TAB: DATA STATISTIK
        ====================================== --}}

        @if ($tab === 'data')

        <div class="ai-tab-body">


            {{-- DATA TOOLBAR --}}

            <div class="ai-toolbar ai-detail-toolbar">

                <form class="ai-period" method="GET" action="{{ route(
                            'admin.indicators.show',
                            $indicator
                        ) }}">

                    <input type="hidden" name="tab" value="data">

                    <label for="ai-year">
                        Tahun
                    </label>

                    <input class="ai-select" id="ai-year" name="year" type="number" min="1900" max="2100"
                        value="{{ $year }}" list="ai-available-years" x-bind:disabled="editing" required>

                    <datalist id="ai-available-years">

                        @foreach ($years as $availableYear)

                        <option value="{{ $availableYear }}">

                            @endforeach

                    </datalist>

                    <button class="ai-btn ai-outline" type="submit" x-bind:disabled="editing">

                        Tampilkan

                    </button>

                </form>


                {{-- DATA ACTIONS --}}

                <div class="ai-toolbar-actions" x-show="!editing">

                    <a class="ai-btn ai-outline" href="{{ route(
                                'admin.indicators.template',
                                [
                                    'indicator' => $indicator,
                                    'year' => $year,
                                ]
                            ) }}">

                        <x-icon name="download" />

                        Template Excel

                    </a>

                    @if ($hasData)

                    <button type="button" class="ai-btn ai-outline" x-on:click="
                                    editing = true;
                                    importOpen = false;
                                ">

                        Edit Data

                    </button>

                    @endif

                    <button type="button" class="ai-btn ai-primary" x-on:click="importOpen = !importOpen">

                        Import Excel

                    </button>

                </div>

            </div>


            {{-- =================================
            IMPORT EXCEL FORM
            ================================== --}}

            <div class="ai-import" x-cloak x-show="importOpen && !editing">

                <div class="ai-section-head">

                    <h2>Import Excel</h2>

                    <p>
                        Unggah file Excel yang berisi
                        data statistik indikator ini.
                    </p>

                </div>

                <div class="ai-inline-note">

                    Gunakan satu sheet dengan header
                    Wilayah, Tahun, dan nama seri.
                    Sertakan seluruh tujuh wilayah
                    untuk setiap tahun.

                </div>

                <form method="POST" enctype="multipart/form-data" action="{{ route(
                            'admin.indicators.import.preview',
                            $indicator
                        ) }}">

                    @csrf

                    <label class="ai-field">

                        <span>File Excel (.xlsx)</span>

                        <input type="file" name="file" accept=".xlsx" required>

                        <small class="ai-field-hint">

                            Maksimal 4 MB.
                            Gunakan nilai angka,
                            bukan rumus Excel.

                        </small>

                    </label>

                    <div class="ai-form-footer">

                        <button type="button" class="ai-btn ai-outline" x-on:click="importOpen = false">

                            Tutup

                        </button>

                        <button class="ai-btn ai-primary" type="submit">

                            Preview Import

                        </button>

                    </div>

                </form>

            </div>


            {{-- =================================
            IMPORT PREVIEW
            ================================== --}}

            @if ($preview)

            <div class="ai-import" x-show="!editing">

                <div class="ai-section-head">

                    <h2>Preview Import</h2>

                    <p>

                        {{ count($preview['data']) }} tahun
                        ·
                        {{ count($preview['columns']) }} seri

                    </p>

                </div>

                <div class="ai-inline-note">

                    Periksa data sebelum menyimpan.
                    Nilai kosong berarti data tidak tersedia.

                    @if ($preview['overwrites'])

                    Terdapat
                    {{ $preview['overwrites'] }}
                    sel lama yang akan diperbarui.

                    @endif

                </div>


                {{-- PREVIEW TABLE --}}

                <div class="ai-table-scroll ai-db-import-preview">

                    <table class="ai-table">

                        <thead>

                            <tr>

                                <th>Tahun</th>
                                <th>Wilayah</th>

                                @foreach ($preview['columns'] as $item)

                                <th class="ai-right">
                                    {{ $item['name'] }}
                                </th>

                                @endforeach

                            </tr>

                        </thead>

                        <tbody>

                            @foreach ($preview['data'] as $previewYear => $rows)

                            @foreach ($regions as $region)

                            <tr @class([ 'ai-province-row'=> $region->is_province
                                ])>

                                <td>
                                    {{ $previewYear }}
                                </td>

                                <th scope="row">
                                    {{ $region->name }}
                                </th>

                                @foreach ($preview['columns'] as $item)

                                <td class="ai-right">

                                    {{ $format(
                                    $rows[$region->id][$item['key']]
                                    ?? null
                                    ) }}

                                </td>

                                @endforeach

                            </tr>

                            @endforeach

                            @endforeach

                        </tbody>

                    </table>

                </div>


                {{-- SAVE IMPORT FORM --}}

                <form method="POST" action="{{ route(
                                'admin.indicators.import.commit',
                                $indicator
                            ) }}">

                    @csrf

                    <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                    <input type="hidden" name="token" value="{{ $preview['token'] }}">


                    {{-- APPROVE NEW SERIES --}}

                    @if ($preview['new'])

                    <label class="ai-db-check">

                        <input type="checkbox" name="approve_series" value="1" @checked(old('approve_series')) required>

                        <span>

                            Setujui penambahan seri:

                            <strong>

                                {{ implode(
                                ', ',
                                array_column(
                                $preview['new'],
                                'name'
                                )
                                ) }}

                            </strong>

                        </span>

                    </label>

                    @endif


                    {{-- APPROVE OVERWRITE --}}

                    @if ($preview['overwrites'])

                    <label class="ai-db-check">

                        <input type="checkbox" name="approve_overwrite" value="1" @checked(old('approve_overwrite'))
                            required>

                        <span>

                            Setujui perubahan
                            {{ $preview['overwrites'] }}
                            sel data lama.

                        </span>

                    </label>

                    @endif

                    <div class="ai-form-footer">

                        <button class="ai-btn ai-primary" type="submit">

                            Simpan Import

                        </button>

                    </div>

                </form>


                {{-- CANCEL IMPORT --}}

                <form method="POST" action="{{ route(
                                'admin.indicators.import.cancel',
                                $indicator
                            ) }}">

                    @csrf

                    <button class="ai-btn ai-outline" type="submit">

                        Batalkan Import

                    </button>

                </form>

            </div>

            @endif


            {{-- =================================
            STATISTICAL DATA TABLE
            ================================== --}}

            @if ($hasData)

            <form method="POST" action="{{ route(
                            'admin.indicators.values',
                            $indicator
                        ) }}">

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

                                    <span class="ai-series-dot" style="--ai-series: {{ $item->color }}">
                                    </span>

                                    {{ $item->name }}

                                </th>

                                @endforeach

                            </tr>

                        </thead>

                        <tbody>

                            @foreach ($regions as $index => $region)

                            <tr @class([ 'ai-province-row'=> $region->is_province
                                ])>

                                <td>
                                    {{ $index + 1 }}
                                </td>

                                <th scope="row">
                                    {{ $region->name }}
                                </th>

                                @foreach ($series as $item)

                                @php
                                $value = $cells[$region->id][$item->id]
                                ?? null;

                                $inputValue = old(
                                'cells.'.$region->id.'.'.$item->id,
                                $value
                                );
                                @endphp

                                <td class="ai-right">

                                    {{-- READ MODE --}}

                                    <span x-show="!editing">

                                        {{ $format($value) }}

                                    </span>


                                    {{-- EDIT MODE --}}

                                    <input x-cloak x-show="editing" x-bind:disabled="!editing" class="ai-cell-input"
                                        type="text" inputmode="decimal" maxlength="22"
                                        name="cells[{{ $region->id }}][{{ $item->id }}]"
                                        value="{{ is_scalar($inputValue) ? $inputValue : '' }}"
                                        aria-label="{{ $region->name }} - {{ $item->name }}" x-on:input="
                                                            $el.closest('td')
                                                                .classList.toggle(
                                                                    'ai-changed',
                                                                    $el.value !== $el.defaultValue
                                                                );
                                                        ">

                                </td>

                                @endforeach

                            </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>


                {{-- EDIT FOOTER --}}

                <div class="ai-edit-footer" x-cloak x-show="editing">

                    <span class="ai-edit-label">

                        Mode edit aktif.
                        Kosongkan sel jika data
                        tidak tersedia.

                    </span>

                    <div class="ai-toolbar-actions">

                        <a href="{{ route(
                                        'admin.indicators.show',
                                        [
                                            'indicator' => $indicator,
                                            'year' => $year,
                                            'tab' => 'data',
                                        ]
                                    ) }}" class="ai-btn ai-outline">

                            Batal

                        </a>

                        <button type="submit" class="ai-btn ai-primary">

                            Simpan Perubahan

                        </button>

                    </div>

                </div>

            </form>


            {{-- TABLE FOOTER --}}

            <div class="ai-table-footer" x-show="!editing">

                <span>

                    {{ count($regions) }} wilayah
                    ·
                    {{ count($series) }} seri

                </span>

                <a class="ai-text-btn" href="{{ route(
                                'admin.indicators.export',
                                [
                                    'indicator' => $indicator,
                                    'year' => $year,
                                ]
                            ) }}">

                    <x-icon name="download" />

                    Export Excel

                </a>

            </div>


            {{-- =================================
            PUBLISH DATA
            ================================== --}}

            <div class="ai-publish" x-show="!editing">

                <div class="ai-muted">

                    @if ($indicator->archived)

                    Aktifkan kembali tabel sebelum
                    mempublikasikan data.

                    @elseif (!$hasSpreadsheet)

                    Lengkapi link spreadsheet
                    pada tab Metadata sebelum publikasi.

                    @elseif (!$hasValues)

                    Belum ada nilai statistik
                    yang dapat dipublikasikan.

                    @elseif ($isPublished)

                    Data tahun {{ $year }}
                    sudah pernah dipublikasikan.
                    Publikasi ulang menerapkan
                    perubahan terbaru.

                    @else

                    Data tahun {{ $year }}
                    belum dipublikasikan.

                    @endif

                </div>

                <form method="POST" action="{{ route(
                                'admin.indicators.publish',
                                $indicator
                            ) }}" x-on:submit="$store.ui.confirmForm(
                                $event,
                                {
                                    type: 'info',
                                    title: 'Publikasikan data?',
                                    message: 'Data draft tahun terpilih akan ditampilkan pada portal publik.',
                                    confirmText: 'Publikasikan',
                                    cancelText: 'Batal'
                                }
                            )">

                    @csrf

                    <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                    <input type="hidden" name="year" value="{{ $year }}">

                    <button type="submit" class="ai-btn ai-primary" @disabled(!$canPublish)>

                        {{ $isPublished
                        ? 'Publikasikan Ulang'
                        : 'Publikasikan' }}

                    </button>

                </form>

            </div>


            @else


            {{-- EMPTY DATA STATE --}}

            <div class="ai-empty">

                <strong>
                    Belum ada data statistik
                </strong>

                <p>

                    Data tahun {{ $year }}
                    belum tersedia.
                    Unduh template dan import
                    file Excel untuk mulai mengisi.

                </p>

            </div>

            @endif

        </div>


        {{-- =====================================
        TAB: METADATA
        ====================================== --}}

        @elseif ($tab === 'metadata')

        <div class="ai-tab-body">


            {{-- METADATA HEADER --}}

            <div class="ai-section-head ai-flex">

                <div>

                    <h2>Informasi Tabel</h2>

                    <p>
                        Identitas dan definisi
                        indikator strategis.
                    </p>

                </div>

                <button type="button" class="ai-btn ai-outline" x-show="!metadataEditing"
                    x-on:click="metadataEditing = true">

                    Edit Metadata

                </button>

            </div>



            {{-- =========================================
            METADATA READ MODE
            ========================================== --}}

            <div class="ai-metadata" x-show="!metadataEditing">

                @foreach ([
                'name' => 'Nama Tabel',
                'short' => 'Singkatan',
                'category' => 'Kategori',
                'unit' => 'Satuan',
                'source' => 'Sumber Data',
                'description' => 'Deskripsi / Definisi',
                ] as $key => $label)

                @php
                $value = $indicator->$key;

                if ($key === 'unit' && $value === '%') {
                $value = 'Persen (%)';
                }
                @endphp

                <div>

                    <span>{{ $label }}</span>

                    <strong @class([ 'ai-metadata-description'=> $key === 'description',
                        ])>{{ $value ?? '—' }}</strong>

                </div>

                @endforeach


                {{-- AUTOMATIC SERIES --}}

                <div>

                    <span>Seri Data</span>

                    <strong>{{ implode(', ', array_column($series, 'name')) ?: 'Belum ada seri' }}</strong>

                </div>


                {{-- SPREADSHEET URL --}}

                <div class="ai-metadata-url">

                    <span>Link Spreadsheet</span>

                    <div class="ai-db-url">

                        <strong>{{ $hasSpreadsheet ? $spreadsheetUrl : 'Belum tersedia' }}</strong>

                        @if ($hasSpreadsheet)

                        <a class="ai-btn ai-primary ai-db-link" href="{{ $spreadsheetUrl }}" target="_blank"
                            rel="noopener noreferrer">

                            <x-icon name="table" />

                            Buka Link

                        </a>

                        @endif

                    </div>

                </div>

            </div>



            {{-- METADATA EDIT MODE --}}

            <form method="POST" action="{{ route(
                        'admin.indicators.update',
                        $indicator
                    ) }}" x-cloak x-show="metadataEditing">

                @csrf
                @method('PATCH')

                <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                @if (!empty($years))

                <div class="ai-inline-note">

                    Satuan tidak dapat diubah setelah
                    data statistik dimasukkan.

                </div>

                @endif

                @include('pages.admin.indicators._metadata-fields')

                <div class="ai-form-footer">

                    <a href="{{ route(
                                'admin.indicators.show',
                                [
                                    'indicator' => $indicator,
                                    'tab' => 'metadata',
                                    'year' => $year,
                                ]
                            ) }}" class="ai-btn ai-outline">

                        Batal

                    </a>

                    <button class="ai-btn ai-primary" type="submit">

                        Simpan Metadata

                    </button>

                </div>

            </form>


            {{-- =================================
            ARCHIVE AND DELETE
            ================================== --}}

            <div class="ai-publish" x-show="!metadataEditing">

                <span class="ai-muted">
                    Pengelolaan Tabel
                </span>

                <div class="ai-toolbar-actions">


                    {{-- ARCHIVE / RESTORE --}}

                    <form method="POST" action="{{ route(
                                'admin.indicators.archive',
                                $indicator
                            ) }}" data-archived="{{ $indicator->archived ? 'true' : 'false' }}" x-on:submit="$store.ui.confirmForm(
                                $event,
                                {
                                    type: 'warning',
                                    title: $el.dataset.archived === 'true'
                                        ? 'Aktifkan kembali tabel?'
                                        : 'Arsipkan tabel?',
                                    message: $el.dataset.archived === 'true'
                                        ? 'Publikasi sebelumnya akan ditampilkan kembali.'
                                        : 'Tabel tidak akan ditampilkan pada portal publik.',
                                    confirmText: 'Lanjutkan',
                                    cancelText: 'Batal'
                                }
                            )">

                        @csrf
                        @method('PATCH')

                        <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                        <input type="hidden" name="archived" value="{{ $indicator->archived ? 0 : 1 }}">

                        <button class="ai-btn ai-outline" type="submit">

                            {{ $indicator->archived
                            ? 'Aktifkan Kembali'
                            : 'Arsipkan' }}

                        </button>

                    </form>


                    {{-- DELETE --}}

                    <form method="POST" action="{{ route(
                                'admin.indicators.destroy',
                                $indicator
                            ) }}" x-on:submit="$store.ui.confirmForm(
                                $event,
                                {
                                    type: 'danger',
                                    title: 'Hapus tabel?',
                                    message: 'Metadata, seri, nilai statistik dan seluruh publikasi tabel ini akan dihapus permanen.',
                                    confirmText: 'Hapus Tabel',
                                    cancelText: 'Batal'
                                }
                            )">

                        @csrf
                        @method('DELETE')

                        <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                        <button class="ai-btn ai-danger" type="submit">

                            Hapus Tabel

                        </button>

                    </form>

                </div>

            </div>

        </div>


        {{-- =====================================
        TAB: PREVIEW
        ====================================== --}}

        @else

        <div class="ai-tab-body">


            {{-- PREVIEW HEADER --}}

            <div class="ai-section-head ai-flex">

                <div>

                    <h2>Preview Indikator</h2>

                    <p>
                        Pratinjau data draft yang
                        tersimpan di database.
                    </p>

                </div>

                <form method="GET" action="{{ route(
                            'admin.indicators.show',
                            $indicator
                        ) }}">

                    <input type="hidden" name="tab" value="preview">

                    <select class="ai-select" name="year" aria-label="Tahun preview"
                        x-on:change="$el.form.requestSubmit()">

                        @foreach ($yearOptions as $availableYear)

                        <option value="{{ $availableYear }}" @selected($availableYear===$year)>

                            {{ $availableYear }}

                        </option>

                        @endforeach

                    </select>

                </form>

            </div>


            @if ($hasData)


            {{-- PREVIEW CARD --}}

            <article class="ai-preview">

                <p class="ai-preview-category">

                    {{ $indicator->category }}

                </p>

                <div class="ai-preview-heading">

                    <h3>{{ $indicator->name }}</h3>

                    <button type="button" class="ai-btn ai-outline" x-on:click="$refs.chartDialog.showModal()">

                        <x-icon name="maximize" />

                        Perbesar Grafik

                    </button>

                </div>


                @foreach ($regions as $region)


                {{-- PROVINCE SUMMARY --}}

                @if ($region->is_province)

                <div class="ai-preview-province">

                    <p>

                        {{ $region->name }}
                        ·
                        {{ $year }}

                    </p>

                    <div class="ai-preview-series">

                        @foreach ($series as $item)

                        <div>

                            <strong>

                                {{ $format(
                                $cells[$region->id][$item->id]
                                ?? null
                                ) }}

                                <small>
                                    {{ $indicator->unit }}
                                </small>

                            </strong>

                            <span>

                                <i class="ai-series-dot" style="--ai-series: {{ $item->color }}">
                                </i>

                                {{ $item->name }}

                            </span>

                        </div>

                        @endforeach

                    </div>

                </div>


                {{-- REGIONAL BAR CHART --}}

                @else

                <div class="ai-preview-row">

                    <span>
                        {{ $region->name }}
                    </span>

                    <div class="ai-preview-bars">

                        @foreach ($series as $item)

                        @php

                        $value = $cells[$region->id][$item->id]
                        ?? null;

                        $width = $value === null
                        ? 0
                        : max(
                        0,
                        min(
                        100,
                        (float) $value
                        / max(1, $chartMax)
                        * 100
                        )
                        );

                        @endphp

                        <div class="ai-bar-line" title="{{ $item->name }}: {{ $format($value) }}">
                            <div class="ai-bar-label">

                                <i class="ai-series-dot" style="--ai-series: {{ $item->color }}">
                                </i>

                                {{ $item->name }}

                            </div>

                            <div class="ai-bar-track">

                                <div class="ai-bar-fill" style="
                                                            --ai-series: {{ $item->color }};
                                                            width: {{ $width }}%;
                                                        ">

                                </div>

                            </div>

                            <span>
                                {{ $format($value) }}
                            </span>

                        </div>

                        @endforeach

                    </div>

                </div>

                @endif

                @endforeach


                {{-- PREVIEW FOOTER --}}

                <footer class="ai-db-preview-footer">

                    <div class="ai-preview-source">

                        Sumber:
                        {{ $indicator->source }}

                    </div>

                    @if ($hasSpreadsheet)

                    <a class="ai-btn ai-primary ai-db-link" href="{{ $spreadsheetUrl }}" target="_blank"
                        rel="noopener noreferrer">

                        <x-icon name="table" />

                        Lihat Data

                    </a>

                    @else

                    <span class="ai-muted">

                        Link belum tersedia

                    </span>

                    @endif

                </footer>


                {{-- PREPARE ADMIN CHART DATA --}}

                @php

                $previewSeries = array_map(
                fn ($item) => [
                'name' => $item->name,
                'color' => $item->color,
                ],
                $series
                );

                $previewRegions = array_map(
                fn ($region) => $region->name,
                $regions
                );

                $previewRows = array_map(
                fn ($region) => array_map(
                fn ($item) => $cells[$region->id][$item->id] ?? null,
                $series
                ),
                $regions
                );

                @endphp


                {{-- EXPANDED ADMIN CHART --}}

                <x-indicator-chart-dialog :dialog-id="'ai-chart-dialog-'.$indicator->id" :chart-title="$indicator->name"
                    :unit="$indicator->unit" :series="$previewSeries" :regions="$previewRegions"
                    :values="[$year => $previewRows]" :scale="$chartMax" :format-value="$format" />

            </article>


            @else


            {{-- EMPTY PREVIEW --}}

            <div class="ai-empty">

                <strong>
                    Preview belum tersedia
                </strong>

                <p>

                    Masukkan data statistik untuk
                    tahun {{ $year }} terlebih dahulu.

                </p>

                <a class="ai-text-btn" href="{{ route(
                                'admin.indicators.show',
                                [
                                    'indicator' => $indicator,
                                    'tab' => 'data',
                                    'year' => $year,
                                ]
                            ) }}">

                    Buka Data Statistik

                </a>

            </div>

            @endif

        </div>

        @endif

    </div>

</section>

@endsection