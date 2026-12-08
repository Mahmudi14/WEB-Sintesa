@extends('pages.layout.admin')

@section('title', 'Detail Dataset')

@section('content')

@php
$columnCount = 3 + (int) $hasPeriod + count($dimensions) + count($series);
@endphp

<section class="ai-page" x-data="{ importOpen: @js($errors->has('file')) }">

    <div class="ai-crumb">
        <a href="{{ route('admin.dashboard.index') }}">
            Dashboard Statistik
        </a>

        <x-icon name="chevron-right" />

        <span>Detail Dataset</span>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">{{ $dataset->category }}</p>

            <h1>
                <span class="ai-title-text">{{ $dataset->name }}</span><span>.</span>
            </h1>
        </div>
    </header>

    <div class="ai-panel ai-detail-panel ai-dashboard-detail">

        <nav class="ai-tabs" aria-label="Bagian detail dataset">
            @foreach ([
            'data' => 'Data Statistik',
            'metadata' => 'Metadata',
            'preview' => 'Preview',
            ] as $key => $label)
            <a class="ai-db-tab {{ $tab === $key ? 'is-active' : '' }}" href="{{ route('admin.dashboard.show', [
                        'dataset' => $dataset,
                        'tab' => $key,
                    ]) }}" @if ($tab===$key) aria-current="page" @endif>
                {{ $label }}
            </a>
            @endforeach
        </nav>

        <x-admin.feedback notice="dashboard_notice" />

        @if ($tab === 'data')

        @php
        $yearOptions = array_merge(
        [['value' => '', 'label' => 'Semua Tahun']],
        array_map(
        fn ($year) => [
        'value' => (string) $year,
        'label' => (string) $year,
        ],
        $years
        )
        );

        $periodOptions = array_merge(
        [['value' => '', 'label' => 'Semua Periode']],
        array_map(
        fn ($period) => [
        'value' => (string) $period->id,
        'label' => $period->name,
        ],
        $periods
        )
        );

        $columnCount = 2
        + (int) $hasPeriod
        + count($dimensions)
        + count($series);

        $tableMinWidth = 240
        + ($hasPeriod ? 130 : 0)
        + (count($dimensions) * 140)
        + (count($series) * 135);

        $yearTones = array_flip(array_values($years));
        @endphp

        <div class="ai-tab-body">

            <div class="ai-toolbar ai-detail-toolbar">

                <form class="ai-period ai-dashboard-filter" method="GET"
                    action="{{ route('admin.dashboard.show', $dataset) }}" x-data="{
                            yearOptions: @js($yearOptions),
                            periodOptions: @js($periodOptions),
                            year: @js((string) ($selectedYear ?? '')),
                            period: @js((string) ($selectedPeriod ?? '')),

                            selectYear(value) {
                                this.year = value;
                                this.$nextTick(() => this.$el.requestSubmit());
                            },

                            selectPeriod(value) {
                                this.period = value;
                                this.$nextTick(() => this.$el.requestSubmit());
                            }
                        }">

                    <input type="hidden" name="tab" value="data">

                    @if ($years)
                    <input type="hidden" name="year" x-bind:value="year">

                    <span>Tahun</span>

                    <x-stat-dropdown options="yearOptions" value="year" select="selectYear" label="Pilih tahun data"
                        :initial="$selectedYear ?? 'Semua Tahun'" :calendar="true" :compact="true" />
                    @endif

                    @if ($hasPeriod)
                    <input type="hidden" name="period" x-bind:value="period">

                    <span>Periode</span>

                    <x-stat-dropdown options="periodOptions" value="period" select="selectPeriod"
                        label="Pilih periode data" :initial="'Semua Periode'" :compact="true" />
                    @endif

                </form>

                @unless ($dataset->archived)
                <div class="ai-toolbar-actions">
                    <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.template', $dataset) }}">
                        <x-icon name="download" />
                        Template Excel
                    </a>

                    <button class="ai-btn ai-primary" type="button" x-on:click="importOpen = !importOpen">
                        Import Excel
                    </button>
                </div>
                @endunless

            </div>

            @unless ($dataset->archived)
            <div class="ai-import" x-cloak x-show="importOpen">

                <div class="ai-section-head">
                    <h2>Import Excel</h2>
                    <p>Sistem akan menganalisis struktur dataset secara otomatis.</p>
                </div>

                <div class="ai-inline-note">
                    Gunakan header Wilayah, Tahun, Periode jika diperlukan,
                    dan nama seri statistik. Untuk dimensi numerik, gunakan
                    awalan header Dimensi:.
                </div>

                <form method="POST" enctype="multipart/form-data"
                    action="{{ route('admin.dashboard.import.preview', $dataset) }}">

                    @csrf

                    <label class="ai-field">
                        <span>File Excel (.xlsx)</span>

                        <input type="file" name="file" accept=".xlsx" required>

                        <small class="ai-field-hint">
                            Maksimal 5 MB. Gunakan nilai angka tanpa rumus Excel.
                        </small>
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
            @endunless

            <div class="sid-table-scroll ai-import-series-scroll" tabindex="0" role="region"
                aria-label="Data statistik {{ $dataset->name }}">

                <table class="sid-table ai-import-series-table" style="--sid-table-min: {{ $tableMinWidth }}px;">

                    <thead>
                        <tr>
                            <th scope="col" class="sid-region-col">
                                Wilayah
                            </th>

                            <th scope="col" class="sid-year-col">
                                Tahun
                            </th>

                            @if ($hasPeriod)
                            <th scope="col" class="ai-import-period-col">
                                Periode
                            </th>
                            @endif

                            @foreach ($dimensions as $dimension)
                            <th scope="col" class="ai-import-dimension-col">
                                {{ $dimension['name'] }}
                            </th>
                            @endforeach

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
                        $dimensionValues = json_decode(
                        $row->dimension_values ?? '[]',
                        true
                        ) ?: [];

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

                            @if ($hasPeriod)
                            <td class="ai-import-period-value">
                                {{ $row->period_name }}
                            </td>
                            @endif

                            @foreach ($dimensions as $dimension)
                            <td class="ai-import-dimension-value">
                                {{ $dimensionValues[$dimension['key']] ?? '—' }}
                            </td>
                            @endforeach

                            @foreach ($series as $item)
                            <td class="sid-number">
                                {{ \App\Services\Statistics\DashboardData::format(
                                $values[$row->id][$item->id] ?? null
                                ) }}
                            </td>
                            @endforeach

                        </tr>

                        @empty

                        <tr>
                            <td colspan="{{ $columnCount }}" class="ai-empty">
                                <strong>Belum ada data statistik</strong>
                                <p>
                                    Tidak terdapat data yang sesuai
                                    dengan pilihan saat ini.
                                </p>
                            </td>
                        </tr>

                        @endforelse
                    </tbody>

                </table>

            </div>

            <div class="ai-table-footer">

                <span>
                    @if ($rows->count())
                    Menampilkan
                    {{ $rows->firstItem() }}–{{ $rows->lastItem() }}
                    dari {{ $rows->total() }} baris
                    @else
                    0 baris data
                    @endif

                    · {{ count($series) }} seri
                </span>

                @if ($rows->hasPages())
                {{ $rows->links() }}
                @endif

            </div>

        </div>

        @elseif ($tab === 'metadata')

        @include('pages.admin.dashboard._metadata')

        @elseif ($tab === 'preview')

        @include('pages.admin.dashboard._chart-preview')

        @endif

    </div>

</section>

@endsection