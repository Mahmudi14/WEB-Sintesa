@if ($preview)
    <div class="ai-import" x-show="!editing">
        <div class="ai-section-head">
            <h2>Preview Import</h2>
            <p>{{ count($preview['data']) }} tahun · {{ count($preview['columns']) }} seri</p>
        </div>

        <div class="ai-inline-note">
            Periksa data sebelum menyimpan. Nilai kosong berarti data tidak tersedia.
            @if ($preview['overwrites'])
                Terdapat {{ $preview['overwrites'] }} sel lama yang akan diperbarui.
            @endif
        </div>

        <div class="ai-table-scroll ai-db-import-preview">
            <table class="ai-table">
                <thead>
                    <tr>
                        <th>Tahun</th>
                        <th>Wilayah</th>
                        @foreach ($preview['columns'] as $item)
                            <th class="ai-right">{{ $item['name'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($preview['data'] as $previewYear => $rows)
                        @foreach ($regions as $region)
                            <tr @class(['ai-province-row' => $region->is_province])>
                                <td>{{ $previewYear }}</td>
                                <th scope="row">{{ $region->name }}</th>
                                @foreach ($preview['columns'] as $item)
                                    <td class="ai-right">{{ $format($rows[$region->id][$item['key']] ?? null) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.indicators.import.commit', $indicator) }}">
            @csrf
            <input type="hidden" name="revision" value="{{ $indicator->revision }}">
            <input type="hidden" name="token" value="{{ $preview['token'] }}">

            @if ($preview['new'])
                <label class="ai-db-check">
                    <input type="checkbox" name="approve_series" value="1" @checked(old('approve_series')) required>
                    <span>Setujui penambahan seri: <strong>{{ implode(', ', array_column($preview['new'], 'name')) }}</strong></span>
                </label>
            @endif

            @if ($preview['overwrites'])
                <label class="ai-db-check">
                    <input type="checkbox" name="approve_overwrite" value="1" @checked(old('approve_overwrite')) required>
                    <span>Setujui perubahan {{ $preview['overwrites'] }} sel data lama.</span>
                </label>
            @endif

            <div class="ai-form-footer">
                <button class="ai-btn ai-primary" type="submit">Simpan Import</button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.indicators.import.cancel', $indicator) }}">
            @csrf
            <button class="ai-btn ai-outline" type="submit">Batalkan Import</button>
        </form>
    </div>
@endif
