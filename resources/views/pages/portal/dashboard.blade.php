@extends('pages.layout.app')

@section('title', 'Dashboard')

@section('content')

<section class="si-page db-page">

    <header class="si-heading">
        <div class="si-heading-content">
            <p class="si-kicker">
                <span></span>
                Statistik sosial / Sulawesi Barat
            </p>

            <h1>Dashboard<span>.</span></h1>

            <p class="si-intro">
                Eksplorasi data dan dinamika sosial melalui
                visualisasi statistik yang interaktif.
            </p>
        </div>

        <div class="si-heading-summary">
            <div class="si-summary-icon">
                <x-icon name="dashboard" />
            </div>

            <div class="si-summary-content">
                <strong>
                    {{ str_pad($datasets->count(), 2, '0', STR_PAD_LEFT) }}
                </strong>

                <span>Dataset tersedia</span>
            </div>
        </div>
    </header>

    @if ($datasets->isEmpty())

    <div class="si-empty si-database-empty mt-4" role="status">
        <div class="si-empty-icon">
            <x-icon name="dashboard" />
        </div>

        <strong>Belum ada dataset yang dipublikasikan</strong>

        <p>
            Visualisasi statistik akan ditampilkan setelah
            dataset dipublikasikan oleh administrator.
        </p>
    </div>

    @else

    <form class="db-toolbar db-main-filters" method="GET" action="{{ route('dashboard') }}">

        @foreach ($mainFilters as $name => $filter)
        <div class="db-filter" x-data="{
                        options: @js($filter['options']),
                        selected: @js($filter['selected']),

                        choose(value) {
                            this.selected = value;

                            const field = this.$refs.field;
                            const form = field.form;

                            field.value = value;

                            if (field.name === 'category') {
                                form.elements.namedItem('dataset').disabled = true;
                            }

                            form.requestSubmit();
                        }
                    }">

            <label>{{ $filter['label'] }}</label>

            <input type="hidden" name="{{ $name }}" value="{{ $filter['selected'] }}" x-ref="field">

            <x-stat-dropdown options="options" value="selected" select="choose" :label="$filter['label']"
                :initial="$filter['initial']" />

        </div>
        @endforeach

    </form>

    <article class="db-card db-dashboard-card" @if ($chart['frame']) x-data="dashboardPreview" data-chart="{{ json_encode([
                    'config' => $chart['config'],
                    'frame' => $chart['frame'],
                    'palette' => $chart['palette'],
                ], JSON_THROW_ON_ERROR) }}" @endif>


        <header class="db-card-header">

            <div class="db-chart-heading">

                <p class="db-chart-category">
                    {{ $dataset->category }}
                </p>

                <h2>{{ $dataset->name }}</h2>

            </div>

            @if ($chart['frame'])

            <div class="db-actions" x-cloak>

                <button type="button" class="db-icon-button" x-on:click="downloadChart(@js($dataset->name))"
                    x-bind:disabled="loading || !!error" title="Download Grafik (PNG)"
                    aria-label="Download Grafik dalam format PNG">

                    <x-icon name="download" />

                </button>

            </div>

            @endif

        </header>


        @if ($chartFilters)

        <form class="db-toolbar db-card-filters" method="GET" action="{{ route('dashboard') }}">

            <input type="hidden" name="category" value="{{ $dataset->category }}">

            <input type="hidden" name="dataset" value="{{ $dataset->id }}">

            @foreach ($chartFilters as $name => $filter)

            <div @class([ 'db-filter' , 'db-filter-period'=> in_array(
                $name,
                ['year', 'period', 'from', 'to'],
                true
                ),
                ])
                x-data="{
                options: @js($filter['options']),
                selected: @js($filter['selected']),

                choose(value) {
                this.selected = value;
                this.$refs.field.value = value;
                this.$refs.field.form.requestSubmit();
                }
                }">

                <label>{{ $filter['label'] }}</label>

                <input type="hidden" name="{{ $name }}" value="{{ $filter['selected'] }}" x-ref="field">

                <x-stat-dropdown options="options" value="selected" select="choose" :label="$filter['label']"
                    :initial="$filter['initial']" :calendar="in_array(
                                    $name,
                                    ['year', 'period', 'from', 'to'],
                                    true
                                )" />

            </div>

            @endforeach

        </form>

        @endif

        @if ($chart['frame'])

        <div class="db-chart-body">

            <p class="db-message" x-show="loading" role="status">
                Memuat visualisasi...
            </p>

            <p class="db-message" x-cloak x-show="error" x-text="error" role="alert">
            </p>

            <div class="db-chart" x-ref="canvas" x-show="!error" role="img" aria-label="Grafik {{ $dataset->name }}">
            </div>
            <p class="db-download-error" x-show="downloadError" x-text="downloadError" x-cloak role="alert">
            </p>

        </div>

        <footer class="db-card-footer">
            <div class="db-chart-meta">

                <span>
                    Satuan:
                    {{ $dataset->unit === '%' ? 'Persen (%)' : $dataset->unit }}
                </span>

                @if ($dataset->source)
                <i></i>
                <span>Sumber: {{ $dataset->source }}</span>
                @endif

            </div>
        </footer>

        <details class="db-table-panel">

            <summary class="db-table-button">
                <x-icon name="table" />
                Lihat Data Statistik
            </summary>

            <div class="mt-4 overflow-x-auto">
                <table class="db-table">

                    <thead>
                        <tr>
                            <th>
                                {{ $chart['config']['type'] === 'line' ? 'Periode' : 'Wilayah' }}
                            </th>

                            @foreach ($chart['frame']['series'] as $item)
                            <th>{{ $item['name'] }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($chart['frame']['labels'] as $index => $label)

                        <tr>
                            <th scope="row">{{ $label }}</th>

                            @foreach ($chart['frame']['series'] as $item)

                            @php
                            $value = $item['values'][$index] ?? null;
                            @endphp

                            <td>
                                {{ \App\Services\Statistics\DashboardData::format(
                                $value === null
                                ? null
                                : sprintf('%.6F', $value)
                                ) }}
                            </td>

                            @endforeach
                        </tr>

                        @endforeach
                    </tbody>

                </table>
            </div>

        </details>

        @else

        <div class="db-message" role="status">
            Tidak terdapat data statistik untuk
            kombinasi filter yang dipilih.
        </div>

        @endif

    </article>

    @endif

</section>

@endsection