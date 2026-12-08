@php
$filterOrder = [
'chart',
'year',
'period',
'dimension',
'region',
'from',
'to',
'series',
];

$previewFilters = [];

foreach ($filterOrder as $name) {
$filter = $chart['filters'][$name] ?? null;

if (!$filter || !$filter['options']) {
continue;
}

$options = $filter['options'];

if (
count($options) === 1
&& in_array($name, ['dimension', 'period'], true)
&& in_array(reset($options), ['Tanpa dimensi', 'Tahunan'], true)
) {
continue;
}

$previewFilters[$name] = [
'label' => $filter['label'],
'selected' => (string) $filter['selected'],
'initial' => $options[$filter['selected']] ?? 'Pilih',
'options' => array_map(
fn ($value, $label) => [
'value' => (string) $value,
'label' => (string) $label,
],
array_keys($options),
array_values($options)
),
];
}
@endphp

<div class="ai-tab-body">

    <div class="ai-section-head">
        <h2>Preview Visualisasi</h2>

        <p>
            Pilih jenis grafik dan filter berdasarkan
            data statistik yang tersedia.
        </p>
    </div>

    @if ($previewFilters)

    <form class="ai-toolbar ai-preview-filters" method="GET" action="{{ route('admin.dashboard.show', $dataset) }}">

        <input type="hidden" name="tab" value="preview">

        @foreach ($previewFilters as $name => $filter)

        <div class="ai-field" x-data="{
                        options: @js($filter['options']),
                        selected: @js($filter['selected']),

                        choose(value) {
                            this.selected = value;
                            this.$refs.field.value = value;
                            this.$refs.field.form.requestSubmit();
                        }
                    }">

            <span>{{ $filter['label'] }}</span>

            <input type="hidden" name="{{ $name }}" value="{{ $filter['selected'] }}" x-ref="field">

            <x-stat-dropdown options="options" value="selected" select="choose" :label="$filter['label']"
                :initial="$filter['initial']" :calendar="in_array($name, [
                            'year', 'period', 'from', 'to'
                        ], true)" />

        </div>

        @endforeach

    </form>

    @endif

    @if ($chart['frame'])

    <section class="db-page" x-data="dashboardPreview" data-chart="{{ json_encode([
                'config' => $chart['config'],
                'frame' => $chart['frame'],
                'palette' => $chart['palette'],
            ], JSON_THROW_ON_ERROR) }}">

        <div class="db-card">

            <header class="db-card-header">

                <div class="db-chart-heading">

                    <p class="db-chart-category">
                        {{ $dataset->category }}
                    </p>

                    <h2>{{ $dataset->name }}</h2>

                    <p>
                        {{ $chart['filters']['chart']['options'][
                        $chart['filters']['chart']['selected']
                        ] }}
                    </p>

                </div>

            </header>

            <div class="db-chart-body">

                <p class="db-message" x-show="loading" role="status">

                    Memuat visualisasi...

                </p>

                <p class="db-message" x-cloak x-show="error" x-text="error" role="alert">
                </p>

                <div class="db-chart" x-ref="canvas" x-show="!error" role="img"
                    aria-label="Grafik {{ $dataset->name }}">
                </div>

            </div>

            <footer class="db-card-footer">

                <div class="db-chart-meta">

                    <span>
                        Satuan:
                        {{ $dataset->unit === '%' ? 'Persen (%)' : $dataset->unit }}
                    </span>

                    @if ($dataset->source)
                    <i></i>

                    <span>
                        Sumber: {{ $dataset->source }}
                    </span>
                    @endif

                </div>

            </footer>

        </div>

    </section>

    @else

    <div class="ai-empty">

        <strong>Visualisasi belum tersedia</strong>

        <p>
            Tambahkan data statistik atau pilih
            kombinasi filter lainnya.
        </p>

    </div>

    @endif

</div>