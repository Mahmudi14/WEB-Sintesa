@extends('pages.layout.admin')

@section('title', 'Dashboard Statistik')

@section('content')

<section class="ai-page" x-data="{}">
    {{-- Header halaman --}}
    <div class="ai-crumb">
        <span>Dashboard Statistik</span>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>
            <h1>Dashboard Statistik<span>.</span></h1>
            <p>Kelola dataset dan visualisasi statistik sosial.</p>
        </div>

        <div class="ai-hero-count">
            <strong>{{ str_pad($totalDatasets, 2, '0', STR_PAD_LEFT) }}</strong>
            <span>Total Dataset</span>
        </div>
    </header>

    <div class="ai-panel">
        @include('pages.admin.statistics._feedback')

        {{-- Pencarian dan filter --}}
        <div class="ai-toolbar ai-detail-toolbar">
            <form class="ai-db-filter" method="GET" action="{{ route('admin.statistics.index') }}">
                <label class="ai-search">
                    <x-icon name="search" />
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari dataset..."
                        aria-label="Cari dataset">
                </label>

                <select class="ai-select" name="category" aria-label="Kategori dataset">
                    <option value="">Semua kategori</option>

                    @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(request('category')===$category)>
                        {{ $category }}
                    </option>
                    @endforeach
                </select>

                <select class="ai-select" name="status" aria-label="Status dataset">
                    <option value="">Semua status</option>

                    @foreach ([
                    'draft' => 'Draft',
                    'published' => 'Dipublikasikan',
                    'archived' => 'Diarsipkan',
                    ] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status')===$value)>
                        {{ $label }}
                    </option>
                    @endforeach
                </select>

                <button class="ai-btn ai-outline" type="submit">Filter</button>

                @if (request()->filled('q') || request()->filled('category') || request()->filled('status'))
                <a class="ai-text-btn" href="{{ route('admin.statistics.index') }}">
                    Reset
                </a>
                @endif
            </form>

            <a class="ai-btn ai-primary" href="{{ route('admin.statistics.create') }}">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Tambah Dataset
            </a>
        </div>

        {{-- Tabel dataset --}}
        <div class="ai-table-scroll">
            <table class="ai-table ai-index-table">
                <thead>
                    <tr>
                        <th class="ai-center">No.</th>
                        <th>Nama Dataset</th>
                        <th>Kategori</th>
                        <th>Periode Data</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($datasets as $dataset)
                    @php
                    $status = $dataset->archived
                    ? 'Diarsipkan'
                    : ($dataset->published_at ? 'Terbit' : 'Draft');
                    @endphp

                    <tr>
                        <td class="ai-center">
                            {{ $datasets->firstItem() + $loop->index }}
                        </td>

                        <td>
                            <strong class="ai-table-name">{{ $dataset->name }}</strong>
                            <span class="ai-table-code">
                                {{ $dataset->unit === '%' ? 'Persen (%)' : $dataset->unit }}
                            </span>
                        </td>

                        <td>{{ $dataset->category }}</td>

                        <td class="ai-nowrap">
                            @if ($dataset->min_year === null)
                            <span class="ai-muted">—</span>
                            @elseif ($dataset->min_year == $dataset->max_year)
                            {{ $dataset->min_year }}
                            @else
                            {{ $dataset->min_year }}–{{ $dataset->max_year }}
                            @endif
                        </td>

                        <td>
                            <span class="ai-status" data-status="{{ $status }}">
                                {{ $status === 'Terbit' ? 'Dipublikasikan' : $status }}
                            </span>
                        </td>

                        <td>
                            <a class="ai-text-btn" href="{{ route('admin.statistics.show', $dataset) }}">
                                Detail
                                <x-icon name="chevron-right" />
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="ai-empty">
                            @if (request()->filled('q') || request()->filled('category') || request()->filled('status'))
                            <strong>Dataset tidak ditemukan</strong>
                            <p>Coba ubah kata kunci atau filter.</p>
                            @else
                            <strong>Belum ada dataset</strong>
                            <p>Tambahkan dataset untuk mulai mengelola visualisasi statistik.</p>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer tabel --}}
        <div class="ai-table-footer">
            <span>
                @if ($datasets->count() > 0)
                Menampilkan {{ $datasets->firstItem() }}–{{ $datasets->lastItem() }}
                dari {{ $datasets->total() }} dataset
                @else
                0 dataset
                @endif
            </span>

            @if ($datasets->hasPages())
            {{ $datasets->links() }}
            @endif
        </div>
    </div>
</section>

@endsection