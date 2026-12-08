@php
$previewHasPeriod = $preview['period_kind'] !== 'annual';

$previewTotal = count($preview['rows']);
$previewRows = array_slice($preview['rows'], 0, 30);

$seriesCount = count($preview['series']);
$dimensionCount = count($preview['dimensions']);

$tableMinWidth = 240
+ ($previewHasPeriod ? 130 : 0)
+ ($dimensionCount * 140)
+ ($seriesCount * 135);

$years = array_values(
array_unique(array_column($previewRows, 'year'))
);

$yearTones = array_flip($years);

$summary = [
['value' => $previewTotal, 'label' => 'Baris data'],
['value' => $seriesCount, 'label' => 'Seri statistik'],
['value' => $dimensionCount, 'label' => 'Dimensi tambahan'],
];
@endphp

<div class="ai-import-content">

    <div class="ai-section-head">
        <h2>Preview Data Statistik</h2>

        <p>
            Geser tabel secara horizontal atau vertikal
            untuk melihat data lainnya.
        </p>
    </div>

    <div class="sid-table-scroll ai-import-series-scroll" tabindex="0" role="region"
        aria-label="Preview data {{ $dataset->name }}">

        <table class="sid-table ai-import-series-table" style="--sid-table-min: {{ $tableMinWidth }}px;">

            <thead>
                <tr>

                    <th scope="col" class="sid-region-col">
                        Wilayah
                    </th>

                    <th scope="col" class="sid-year-col">
                        Tahun
                    </th>

                    @if ($previewHasPeriod)
                    <th scope="col" class="ai-import-period-col">
                        Periode
                    </th>
                    @endif

                    @foreach ($preview['dimensions'] as $dimension)
                    <th scope="col" class="ai-import-dimension-col">
                        {{ $dimension['name'] }}
                    </th>
                    @endforeach

                    @foreach ($preview['series'] as $item)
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

                @foreach ($previewRows as $row)

                @php
                $tone = $yearTones[$row['year']] % 4;

                $isProvince = in_array(
                strtolower(trim($row['region'])),
                ['sulawesi barat', 'provinsi sulawesi barat'],
                true
                );
                @endphp

                <tr @class([ 'sid-year-tone-' . $tone, 'sid-province-row'=> $isProvince,
                    ])>

                    <th scope="row" class="sid-region-name">
                        {{ $row['region'] }}
                    </th>

                    <td class="sid-year-value">
                        {{ $row['year'] }}
                    </td>

                    @if ($previewHasPeriod)
                    <td class="ai-import-period-value">
                        {{ $row['period_name'] }}
                    </td>
                    @endif

                    @foreach ($preview['dimensions'] as $dimension)
                    <td class="ai-import-dimension-value">
                        {{ $row['dimensions'][$dimension['key']] ?? '—' }}
                    </td>
                    @endforeach

                    @foreach ($preview['series'] as $item)
                    <td class="sid-number">
                        {{ \App\Services\Statistics\DashboardData::format(
                        $row['values'][$item['key']] ?? null
                        ) }}
                    </td>
                    @endforeach

                </tr>

                @endforeach

            </tbody>

        </table>

    </div>

    <div class="ai-import-table-footer">
        <span>
            Menampilkan {{ count($previewRows) }}
            dari {{ number_format($previewTotal, 0, ',', '.') }} baris
        </span>

        <span>{{ $seriesCount }} seri statistik</span>
    </div>

    <div class="ai-inline-note">
        Seluruh baris telah melalui validasi struktur dan nilai.

        Data lama dengan kombinasi yang sama akan diperbarui,
        termasuk sel kosong.

        Periksa kembali pembagian kolom dimensi dan seri
        sebelum menyimpan.
    </div>

    <form method="POST" action="{{ route('admin.dashboard.import.commit', $dataset) }}">

        @csrf

        <input type="hidden" name="token" value="{{ $preview['token'] }}">

        <label class="ai-db-check">
            <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>

            <span>
                Saya menyetujui hasil analisis dan pembaruan data.
            </span>
        </label>

        @error('confirm')
        <small class="text-red-600">
            {{ $message }}
        </small>
        @enderror

        <div class="ai-form-footer">

            <button class="ai-btn ai-outline" type="submit" form="cancel-import">
                Batalkan Import
            </button>

            <button class="ai-btn ai-primary" type="submit">
                Simpan Import
            </button>

        </div>

    </form>

    <form id="cancel-import" method="POST" action="{{ route('admin.dashboard.import.cancel', $dataset) }}">

        @csrf

        <input type="hidden" name="token" value="{{ $preview['token'] }}">

    </form>

</div>