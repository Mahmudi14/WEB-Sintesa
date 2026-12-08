@extends('pages.layout.admin')

@section('title', 'Detail Dataset')

@section('content')

@php
$status = $dataset->archived ? 'Diarsipkan' : ($dataset->published_at ? 'Dipublikasikan' : 'Draft');
$unitLabel = $dataset->unit === '%' ? 'Persen (%)' : $dataset->unit;
$columnCount = 2 + (int) $hasPeriod + count($dimensions) + count($series);
@endphp

<section class="ai-page" x-data="{ importOpen: @js($errors->has('file') && !$preview) }">
    {{-- Navigasi kembali --}}
    <div class="mb-4">
        <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.index') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="m12 19-7-7 7-7M5 12h14" />
            </svg>
            Kembali ke Dashboard Statistik
        </a>
    </div>

    {{-- Header halaman --}}
    <header class="ai-hero">
        <div>
            <p class="ai-kicker">{{ $dataset->category }}</p>

            <h1>
                <span class="ai-title-text">{{ $dataset->name }}</span><span>.</span>
            </h1>

            <div class="ai-hero-meta">
                <span>{{ $unitLabel }}</span>
                <span>{{ $seriesCount }} seri</span>
                <span>{{ $observationCount }} baris data</span>
                <span>{{ $status }}</span>
            </div>
        </div>
    </header>

    <div class="ai-panel ai-detail-panel">
        <nav class="ai-tabs" aria-label="Bagian detail dataset">
            @foreach ([
            'data' => 'Data Statistik',
            'metadata' => 'Metadata',
            'preview' => 'Preview',
            ] as $key => $label)
            <a class="ai-db-tab {{ $tab === $key ? 'is-active' : '' }}"
                href="{{ route('admin.dashboard.show', ['dataset' => $dataset, 'tab' => $key]) }}" @if ($tab===$key)
                aria-current="page" @endif>
                {{ $label }}
            </a>
            @endforeach
        </nav>

        @include('pages.admin.dashboard._feedback')
        @if ($tab === 'data')
        <div class="ai-tab-body">
            {{-- Toolbar data --}}
            <div class="ai-toolbar ai-detail-toolbar">
                <form class="ai-db-filter" method="GET" action="{{ route('admin.dashboard.show', $dataset) }}">
                    @if ($years)
                    <select class="ai-select" name="year" aria-label="Filter tahun">
                        <option value="">Semua Tahun</option>

                        @foreach ($years as $year)
                        <option value="{{ $year }}" @selected($selectedYear===$year)>
                            {{ $year }}
                        </option>
                        @endforeach
                    </select>
                    @endif

                    @if ($hasPeriod)
                    <select class="ai-select" name="period" aria-label="Filter periode">
                        <option value="">Semua Periode</option>

                        @foreach ($periods as $period)
                        <option value="{{ $period->id }}" @selected($selectedPeriod===(int) $period->id)>
                            {{ $period->name }}
                        </option>
                        @endforeach
                    </select>
                    @endif

                    @if ($years)
                    <button class="ai-btn ai-outline" type="submit">Filter</button>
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

            {{-- Form import --}}
            @unless ($dataset->archived)
            <div class="ai-import" x-cloak x-show="importOpen">
                <div class="ai-section-head">
                    <h2>Import Dataset Excel</h2>
                    <p>Sistem akan menganalisis struktur dataset secara otomatis.</p>
                </div>

                <div class="ai-inline-note">
                    Gunakan header Wilayah, Tahun, Periode jika diperlukan, dan nama seri statistik.
                    Untuk dimensi numerik, gunakan awalan header Dimensi:.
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

            {{-- Data tersimpan --}}
            <div class="ai-section-head">
                <h2>Data Statistik</h2>
                <p>{{ $rows->total() }} baris data tersedia sesuai filter.</p>
            </div>

            <div class="ai-table-scroll">
                <table class="ai-table ai-value-table">
                    <thead>
                        <tr>
                            <th>Wilayah</th>
                            <th>Tahun</th>

                            @if ($hasPeriod)
                            <th>Periode</th>
                            @endif

                            @foreach ($dimensions as $dimension)
                            <th>{{ $dimension['name'] }}</th>
                            @endforeach

                            @foreach ($series as $item)
                            <th class="ai-right">{{ $item->name }}</th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($rows as $row)
                        @php
                        $dimensionValues = json_decode($row->dimension_values ?? '[]', true) ?: [];
                        @endphp

                        <tr>
                            <td class="ai-nowrap">{{ $row->region_name }}</td>
                            <td>{{ $row->year }}</td>

                            @if ($hasPeriod)
                            <td>{{ $row->period_name }}</td>
                            @endif

                            @foreach ($dimensions as $dimension)
                            <td>{{ $dimensionValues[$dimension['key']] ?? '—' }}</td>
                            @endforeach

                            @foreach ($series as $item)
                            <td class="ai-right">
                                {{ \App\Services\Statistics\DashboardData::format($row['values'][$item['key']] ?? null)
                                }}
                            </td>
                            @endforeach
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ $columnCount }}" class="ai-empty">
                                <strong>Belum ada data statistik</strong>
                                <p>Tidak terdapat data yang sesuai dengan pilihan saat ini.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="ai-table-footer">
                <span>
                    @if ($rows->count())
                    Menampilkan {{ $rows->firstItem() }}–{{ $rows->lastItem() }}
                    dari {{ $rows->total() }} baris
                    @else
                    0 baris data
                    @endif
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