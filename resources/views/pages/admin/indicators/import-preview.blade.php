@extends('pages.layout.admin')

@section('title', 'Preview Import Tabel')

@section('content')

@php
$seriesCount = count($preview['columns']);
$yearCount = count($previewData);

$previewTotal = array_sum(
array_map('count', $previewData)
);

$tableMinWidth = 240 + ($seriesCount * 135);

$yearTones = array_flip(array_keys($previewData));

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
@endphp

<section class="ai-page" x-data="{}">

    <div class="ai-crumb">

        <a href="{{ route('admin.indicators.index') }}">
            Indikator Strategis
        </a>

        <x-icon name="chevron-right" />

        <span>Preview Import</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                {{ $indicator->category }}
            </p>

            <h1>Preview Import<span>.</span></h1>

            <p>{{ $indicator->name }}</p>

        </div>

    </header>

    <div class="ai-panel ai-form-panel ai-dashboard-import">

        <x-admin.feedback notice="indicator_notice" :inline="array_filter([
        $preview['new'] ? 'approve_series' : null,
        $preview['overwrites'] ? 'approve_overwrite' : null,
        !$preview['new'] && !$preview['overwrites']
            ? 'confirm'
            : null,
    ])" />

        <div class="ai-import-content">

            <div class="ai-section-head">

                <h2>Preview Data Statistik</h2>

                <p>
                    Geser tabel secara horizontal atau vertikal
                    untuk melihat data lainnya.
                </p>

            </div>

            <div class="sid-table-scroll ai-import-series-scroll" tabindex="0" role="region"
                aria-label="Preview data {{ $indicator->name }}">

                <table class="sid-table ai-import-series-table" style="--sid-table-min: {{ $tableMinWidth }}px;">

                    <thead>

                        <tr>

                            <th scope="col" class="sid-region-col">
                                Wilayah
                            </th>

                            <th scope="col" class="sid-year-col">
                                Tahun
                            </th>

                            @foreach ($preview['columns'] as $item)

                            <th scope="col">

                                <div class="sid-series-name">

                                    <i></i>

                                    <span>{{ $item['name'] }}</span>

                                </div>

                            </th>

                            @endforeach

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($previewData as $year => $rows)

                        @php
                        $tone = $yearTones[$year] % 4;
                        @endphp

                        @foreach ($regions as $region)

                        <tr @class([ 'sid-year-tone-' . $tone, 'sid-province-row'=> $region->is_province,
                            ])>

                            <th scope="row" class="sid-region-name">

                                {{ $region->name }}

                            </th>

                            <td class="sid-year-value">

                                {{ $year }}

                            </td>

                            @foreach ($preview['columns'] as $item)

                            <td class="sid-number">

                                {{ $format(
                                $rows[$region->id][$item['key']] ?? null
                                ) }}

                            </td>

                            @endforeach

                        </tr>

                        @endforeach

                        @endforeach

                    </tbody>

                </table>

            </div>

            <div class="ai-import-table-footer">

                <span>

                    {{ number_format($previewTotal, 0, ',', '.') }}
                    baris data

                    · {{ $yearCount }} tahun

                </span>

            </div>

            <div class="ai-inline-note">

                Seluruh baris telah melalui validasi struktur dan nilai.
                Nilai kosong berarti data tidak tersedia.
                Periksa kembali data sebelum menyimpan.

                @if ($preview['overwrites'])

                Terdapat {{ number_format(
                $preview['overwrites'],
                0,
                ',',
                '.'
                ) }} sel data lama yang akan diperbarui.

                @endif

            </div>

            <form method="POST" action="{{ route('admin.indicators.import.commit', $indicator) }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                <input type="hidden" name="revision" value="{{ $preview['revision'] }}">

                @if ($preview['new'])

                <label class="ai-db-check">

                    <input type="checkbox" name="approve_series" value="1" @checked(old('approve_series')) required>

                    <span>

                        Setujui penambahan seri:

                        <strong>
                            {{ implode(', ', array_column(
                            $preview['new'],
                            'name'
                            )) }}
                        </strong>

                    </span>

                </label>
                <x-ui.field-error field="approve_series" />

                @endif

                @if ($preview['overwrites'])

                <label class="ai-db-check">

                    <input type="checkbox" name="approve_overwrite" value="1" @checked(old('approve_overwrite'))
                        required>

                    <span>

                        Saya menyetujui pembaruan

                        <strong>
                            {{ $preview['overwrites'] }} sel data lama.
                        </strong>

                    </span>

                </label>
                <x-ui.field-error field="approve_overwrite" />

                @endif

                @if (!$preview['new'] && !$preview['overwrites'])

                <label class="ai-db-check">

                    <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>

                    <span>

                        Saya menyetujui hasil analisis
                        dan penyimpanan data statistik.

                    </span>

                </label>
                <x-ui.field-error field="confirm" />

                @endif

                <div class="ai-form-footer">

                    <button class="ai-btn ai-outline" type="submit" form="cancel-import">

                        Batalkan Import

                    </button>

                    <button class="ai-btn ai-primary" type="submit">

                        Simpan Import

                    </button>

                </div>

            </form>

            <form id="cancel-import" method="POST" action="{{ route('admin.indicators.import.cancel', $indicator) }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

            </form>

        </div>

    </div>

</section>

@endsection