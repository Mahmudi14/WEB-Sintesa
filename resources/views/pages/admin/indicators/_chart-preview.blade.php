<div class="ai-tab-body">
    <div class="ai-section-head ai-flex">
        <div>
            <h2>Preview Indikator</h2>
            <p>Pratinjau data yang tersimpan di database.</p>
        </div>
        <form class="ai-period" method="GET" action="{{ route('admin.indicators.show', $indicator) }}">
            <input type="hidden" name="tab" value="preview">
            <label for="ai-preview-year">Tahun</label>
            <select class="ai-select ai-year-select" id="ai-preview-year" name="year"
                aria-label="Pilih tahun preview" x-on:change="$el.form.requestSubmit()">
                @foreach ($yearOptions as $availableYear)
                    <option value="{{ $availableYear }}" @selected((int) $availableYear === (int) $year)>{{ $availableYear }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if ($hasData)
        @php
            $previewSeries = array_map(fn ($item) => ['name' => $item->name, 'color' => $item->color], $series);
            $previewRegions = array_map(fn ($region) => $region->name, $regions);
            $previewRows = array_map(
                fn ($region) => array_map(fn ($item) => $cells[$region->id][$item->id] ?? null, $series),
                $regions
            );

            $previewDecimals = 2;
            foreach ($previewRows as $row) {
                foreach ($row as $value) {
                    if ($value !== null) {
                        $parts = explode('.', (string) $value, 2);
                        $previewDecimals = max($previewDecimals, strlen(rtrim($parts[1] ?? '', '0')));
                    }
                }
            }

            $previewMax = max(1, (float) $chartMax);
            $previewPower = 10 ** floor(log10($previewMax));
            $previewScale = max(1, ceil($previewMax / $previewPower) * $previewPower);

            $previewIndicator = [
                'id' => $indicator->id,
                'name' => $indicator->name,
                'short' => $indicator->short,
                'category' => $indicator->category,
                'unit' => $indicator->unit,
                'source' => $indicator->source,
                'spreadsheet_url' => $indicator->spreadsheet_url,
                'series' => $previewSeries,
                'values' => [$year => $previewRows],
                'decimals' => $previewDecimals,
                'scale' => $previewScale,
            ];
        @endphp

        <div class="ai-card-preview">
            <x-indicator-card :indicator="$previewIndicator" :regions="$previewRegions" :years="[$year]"
                :latest-year="$year" :preview="true" />
        </div>
    @else
        <div class="ai-empty">
            <strong>Preview belum tersedia</strong>
            <p>Masukkan data statistik untuk tahun {{ $year }} terlebih dahulu.</p>
            <a class="ai-text-btn" href="{{ route('admin.indicators.show', ['indicator' => $indicator, 'tab' => 'data', 'year' => $year]) }}">Buka Data Statistik</a>
        </div>
    @endif
</div>
