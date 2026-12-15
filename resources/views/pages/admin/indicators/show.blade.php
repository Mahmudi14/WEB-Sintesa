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

$status = $indicator->archived
? 'Diarsipkan'
: ($isPublished ? 'Terbit' : 'Draft');

$spreadsheetUrl = trim($indicator->spreadsheet_url ?? '');

$hasSpreadsheet = filter_var($spreadsheetUrl, FILTER_VALIDATE_URL)
&& strtolower(parse_url($spreadsheetUrl, PHP_URL_SCHEME) ?? '') === 'https';

$metadataErrorFields = [
'name',
'short',
'category',
'unit',
'source',
'spreadsheet_url',
'description',
];

$editMetadata = $tab === 'metadata'
&& (
request()->boolean('edit')
|| $errors->hasAny($metadataErrorFields)
);

$inlineErrors = match ($tab) {
'metadata' => $editMetadata
? $metadataErrorFields
: [],

'data' => ['file'],

default => [],
};

$yearOptions = array_values(
array_unique(array_map('intval', $years))
) ?: [$year];

rsort($yearOptions, SORT_NUMERIC);

$dataYearOptions = array_merge(
[['value' => '', 'label' => 'Semua Tahun']],
array_map(
fn ($value) => [
'value' => (string) $value,
'label' => (string) $value,
],
$years
)
);

$yearTones = array_flip($yearOptions);

$columnCount = 2 + count($series);

$tableMinWidth = 240 + (count($series) * 135);

$tabs = [
'data' => 'Data Statistik',
'metadata' => 'Metadata',
'preview' => 'Preview',
];
@endphp

<section class="ai-page" x-data="{
        metadataEditing: @js($editMetadata),
        importOpen: @js($errors->has('file'))
    }">

    <div class="ai-crumb">

        <a href="{{ route('admin.indicators.index') }}" x-on:click="
                if (metadataEditing) {
                    $event.preventDefault();
                    $store.ui.warning('Simpan atau batalkan perubahan terlebih dahulu.');
                }
            ">

            Indikator Strategis

        </a>

        <x-icon name="chevron-right" />

        <span>Detail Tabel</span>

    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">{{ $indicator->category }}</p>

            <h1>
                <span class="ai-title-text">{{ $indicator->name }}</span><span>.</span>
            </h1>
        </div>
    </header>

    <div class="ai-panel ai-detail-panel ai-indicator-detail">

        <nav class="ai-tabs" aria-label="Bagian detail tabel">

            @foreach ($tabs as $key => $label)

            <a class="ai-db-tab {{ $tab === $key ? 'is-active' : '' }}" href="{{ route('admin.indicators.show', [
                        'indicator' => $indicator,
                        'tab' => $key,
                        'year' => $key === 'preview' ? $year : null,
                    ]) }}" @if ($tab===$key) aria-current="page" @endif x-on:click="
                        if (metadataEditing) {
                            $event.preventDefault();
                            $store.ui.warning('Simpan atau batalkan perubahan terlebih dahulu.');
                        }
                    ">

                {{ $label }}

            </a>

            @endforeach

        </nav>

        <x-admin.feedback notice="indicator_notice" :inline="$inlineErrors" />

        @if ($tab === 'data')

        <div class="ai-tab-body ai-indicator-data">

            <div class="ai-toolbar ai-detail-toolbar">

                <form class="ai-period ai-dashboard-filter" method="GET"
                    action="{{ route('admin.indicators.show', $indicator) }}" x-data="{
        yearOptions: @js($dataYearOptions),
        year: @js((string) ($selectedYear ?? '')),

        selectYear(value) {
            this.year = value;

            const input = this.$refs.yearInput;

            input.value = value;
            input.form.requestSubmit();
        }
    }">

                    <input type="hidden" name="tab" value="data">

                    @if ($years)

                    <input type="hidden" name="year" value="{{ $selectedYear ?? '' }}" x-ref="yearInput">

                    <span>Tahun</span>

                    <x-stat-dropdown options="yearOptions" value="year" select="selectYear" label="Pilih tahun data"
                        :initial="$selectedYear ?? 'Semua Tahun'" :calendar="true" :compact="true" />

                    @endif

                </form>

                <div class="ai-toolbar-actions">

                    <a class="ai-btn ai-outline" href="{{ route('admin.indicators.template', [
                'indicator' => $indicator,
                'year' => $selectedYear ?? $year,
            ]) }}">

                        <x-icon name="download" />

                        Template Excel

                    </a>

                    <button class="ai-btn ai-primary" type="button" x-on:click="importOpen = !importOpen">

                        Import Excel

                    </button>

                </div>

            </div>

            <div class="ai-import" x-cloak x-show="importOpen">

                <div class="ai-section-head">

                    <h2>Import Excel</h2>

                    <p>
                        Sistem akan menganalisis struktur
                        data indikator secara otomatis.
                    </p>

                </div>

                <div class="ai-inline-note">
                    Gunakan header Wilayah, Tahun, dan nama seri statistik.
                    Sertakan seluruh tujuh wilayah untuk setiap tahun.
                </div>

                <form method="POST" enctype="multipart/form-data"
                    action="{{ route('admin.indicators.import.preview', $indicator) }}">

                    @csrf

                    <label class="ai-field">

                        <span>File Excel (.xlsx)</span>

                        <input type="file" name="file" accept=".xlsx"
                            aria-invalid="{{ $errors->has('file') ? 'true' : 'false' }}" required>

                        <small class="ai-field-hint">
                            Maksimal 4 MB. Gunakan nilai angka
                            tanpa rumus Excel.
                        </small>

                        <x-ui.field-error field="file" />

                    </label>

                    <div class="ai-form-footer">

                        <button class="ai-btn ai-outline" type="button" x-on:click="importOpen = false">

                            Tutup

                        </button>

                        <button class="ai-btn ai-primary" type="submit">
                            Preview Import
                        </button>

                    </div>

                </form>

            </div>

            <div class="sid-table-scroll ai-import-series-scroll" tabindex="0" role="region"
                aria-label="Data statistik {{ $indicator->name }}">

                <table class="sid-table ai-import-series-table" style="--sid-table-min: {{ $tableMinWidth }}px;">

                    <thead>

                        <tr>

                            <th scope="col" class="sid-region-col">
                                Wilayah
                            </th>

                            <th scope="col" class="sid-year-col">
                                Tahun
                            </th>

                            @foreach ($series as $item)

                            <th scope="col">

                                <div class="sid-series-name">

                                    <i style="--sid-color: {{ $item->color }}"></i>

                                    <span>{{ $item->name }}</span>

                                </div>

                            </th>

                            @endforeach

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($rows as $row)

                        @php
                        $tone = ($yearTones[$row->year] ?? 0) % 4;
                        @endphp

                        <tr @class([ 'sid-year-tone-' . $tone, 'sid-province-row'=> (bool) $row->is_province,
                            ])>

                            <th scope="row" class="sid-region-name">
                                {{ $row->region_name }}
                            </th>

                            <td class="sid-year-value">
                                {{ $row->year }}
                            </td>

                            @foreach ($series as $item)

                            <td class="sid-number">

                                {{ $format(
                                $values[$row->year][$row->region_id][$item->id] ?? null
                                ) }}

                            </td>

                            @endforeach

                        </tr>

                        @empty

                        <tr>

                            <td colspan="{{ $columnCount }}" class="ai-empty">

                                <strong>Belum ada data statistik</strong>

                                <p>
                                    Unduh template dan import file Excel
                                    untuk mulai mengisi data statistik.
                                </p>

                            </td>

                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

        @elseif ($tab === 'metadata')

        @include('pages.admin.indicators._metadata')

        @elseif ($tab === 'preview')

        @include('pages.admin.indicators._chart-preview')

        @endif

    </div>

</section>

@endsection