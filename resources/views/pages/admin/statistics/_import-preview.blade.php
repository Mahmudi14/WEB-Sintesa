@php
$previewHasPeriod = $preview['period_kind'] !== 'annual';
$previewTotal = count($preview['rows']);
$previewRows = array_slice($preview['rows'], 0, 30);
@endphp

<div class="ai-import">
    <div class="ai-section-head">
        <h2>Preview Import</h2>
        <p>
            {{ $previewTotal }} baris data ·
            {{ count($preview['series']) }} seri ·
            {{ count($preview['dimensions']) }} dimensi tambahan
        </p>
    </div>

    <div class="ai-inline-note">
        <strong>Hasil Analisis Dataset</strong>

        <p>Periode: {{ implode(', ', array_column($preview['periods'], 'name')) }}</p>

        <p>Seri: {{ implode(', ', array_column($preview['series'], 'name')) }}</p>

        <p>
            Dimensi:
            {{ $preview['dimensions'] ? implode(', ', array_column($preview['dimensions'], 'name')) : 'Tidak ada' }}
        </p>

        @if ($preview['new_series'])
        <p>Seri baru: {{ implode(', ', array_column($preview['new_series'], 'name')) }}</p>
        @endif
    </div>

    <div class="ai-table-scroll ai-db-import-preview">
        <table class="ai-table">
            <thead>
                <tr>
                    <th>Wilayah</th>
                    <th>Tahun</th>

                    @if ($previewHasPeriod)
                    <th>Periode</th>
                    @endif

                    @foreach ($preview['dimensions'] as $dimension)
                    <th>{{ $dimension['name'] }}</th>
                    @endforeach

                    @foreach ($preview['series'] as $item)
                    <th class="ai-right">{{ $item['name'] }}</th>
                    @endforeach
                </tr>
            </thead>

            <tbody>
                @foreach ($previewRows as $row)
                <tr>
                    <td class="ai-nowrap">{{ $row['region'] }}</td>
                    <td>{{ $row['year'] }}</td>

                    @if ($previewHasPeriod)
                    <td>{{ $row['period_name'] }}</td>
                    @endif

                    @foreach ($preview['dimensions'] as $dimension)
                    <td>{{ $row['dimensions'][$dimension['key']] ?? '—' }}</td>
                    @endforeach

                    @foreach ($preview['series'] as $item)
                    <td class="ai-right">
                        {{ \App\Services\DashboardData::format($row['values'][$item['key']] ?? null) }}
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="ai-inline-note">
        Menampilkan {{ count($previewRows) }} dari {{ $previewTotal }} baris.
        Seluruh baris telah melalui validasi struktur dan nilai.
        Data lama dengan kombinasi yang sama akan diperbarui, termasuk sel kosong.
        Periksa kembali pembagian kolom dimensi dan seri sebelum menyimpan.
    </div>

    <form method="POST" action="{{ route('admin.statistics.import.commit', $dataset) }}">
        @csrf

        <input type="hidden" name="token" value="{{ $preview['token'] }}">

        <label class="ai-field">
            <span>
                <input type="checkbox" name="confirm" value="1" required>
                Saya menyetujui hasil analisis dan pembaruan data.
            </span>
        </label>

        <div class="ai-form-footer">
            <button class="ai-btn ai-outline" type="submit" form="cancel-import">
                Batalkan Import
            </button>

            <button class="ai-btn ai-primary" type="submit">
                Simpan Import
            </button>
        </div>
    </form>

    <form id="cancel-import" method="POST" action="{{ route('admin.statistics.import.cancel', $dataset) }}">
        @csrf
        <input type="hidden" name="token" value="{{ $preview['token'] }}">
    </form>
</div>