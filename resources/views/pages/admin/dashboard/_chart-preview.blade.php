<div class="ai-tab-body">
    <div class="ai-section-head">
        <h2>Preview Visualisasi</h2>
        <p>Pilih jenis grafik dan filter berdasarkan data statistik yang tersedia.</p>
    </div>

    @if ($chart['filters'])
        <form class="ai-toolbar ai-preview-filters" method="GET" action="{{ route('admin.dashboard.show', $dataset) }}">
            <input type="hidden" name="tab" value="preview">
            @foreach (['chart', 'dimension', 'year', 'period', 'region', 'from', 'to', 'series'] as $name)
                @if (isset($chart['filters'][$name]))
                    @php
                        $filter = $chart['filters'][$name];
                        $hidden = !$filter['options']
                            || ($name === 'dimension' && count($filter['options']) === 1 && reset($filter['options']) === 'Tanpa dimensi')
                            || ($name === 'period' && count($filter['options']) === 1 && reset($filter['options']) === 'Tahunan');
                    @endphp
                    @unless ($hidden)
                        <label class="ai-field">
                            <span>{{ $filter['label'] }}</span>
                            <select name="{{ $name }}" x-on:change="$el.form.requestSubmit()">
                                @foreach ($filter['options'] as $value => $label)
                                    <option value="{{ $value }}" @selected((string) $value === $filter['selected'])>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endunless
                @endif
            @endforeach
            <noscript><button class="ai-btn ai-outline" type="submit">Terapkan Filter</button></noscript>
        </form>
    @endif

    @if ($chart['frame'])
        <section class="db-page" x-data="dashboardPreview" data-chart="{{ json_encode([
            'config' => $chart['config'], 'frame' => $chart['frame'], 'palette' => $chart['palette'],
        ], JSON_THROW_ON_ERROR) }}">
            <div class="db-card">
                <header class="db-card-header">
                    <div class="db-chart-heading">
                        <p class="db-chart-category">{{ $dataset->category }}</p>
                        <h2>{{ $dataset->name }}</h2>
                        <p>{{ $chart['filters']['chart']['options'][$chart['filters']['chart']['selected']] }}</p>
                    </div>
                </header>
                <div class="db-chart-body">
                    <p class="db-message" x-show="loading" role="status">Memuat visualisasi...</p>
                    <p class="db-message" x-cloak x-show="error" x-text="error" role="alert"></p>
                    <div class="db-chart" x-ref="canvas" role="img" aria-label="Grafik {{ $dataset->name }}"></div>
                </div>
                <footer class="db-card-footer">
                    <div class="db-chart-meta">
                        <span>Satuan: {{ $dataset->unit === '%' ? 'Persen (%)' : $dataset->unit }}</span>
                        @if ($dataset->source)
                            <i></i><span>Sumber: {{ $dataset->source }}</span>
                        @endif
                    </div>
                </footer>
            </div>
        </section>
    @else
        <div class="ai-empty">
            <strong>Visualisasi belum tersedia</strong>
            <p>Tambahkan data statistik atau pilih kombinasi filter lainnya.</p>
        </div>
    @endif
</div>
