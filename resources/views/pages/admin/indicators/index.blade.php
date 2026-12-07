@extends('pages.layout.admin')

@section('title', 'Indikator Strategis')

@section('content')

<section class="ai-page" x-data="{}">

    {{-- PAGE HEADER --}}

    <div class="ai-crumb">
        <span>Indikator Strategis</span>
    </div>

    <header class="ai-hero">

        <div>
            <p class="ai-kicker">
                Pengelolaan data statistik
            </p>

            <h1>Indikator Strategis<span>.</span></h1>

            <p>
                Kelola tabel dan data indikator statistik sosial.
            </p>
        </div>

        <div class="ai-hero-count">
            <strong>
                {{ str_pad($tables->total(), 2, '0', STR_PAD_LEFT) }}
            </strong>
            <span>Total Tabel</span>
        </div>

    </header>


    {{-- MAIN PANEL --}}

    <div class="ai-panel">

        @include('pages.admin.indicators._feedback')


        {{-- SEARCH AND FILTER --}}

        <div class="ai-toolbar ai-detail-toolbar">

            <form class="ai-db-filter" method="GET" action="{{ route('admin.indicators.index') }}">

                <label class="ai-search">

                    <x-icon name="search" />

                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari indikator..."
                        aria-label="Cari indikator">

                </label>


                {{-- Category --}}

                <select class="ai-select" name="category" aria-label="Kategori indikator">

                    <option value="">
                        Semua kategori
                    </option>

                    @foreach ($categories as $category)

                    <option value="{{ $category }}" @selected(request('category')===$category)>

                        {{ $category }}

                    </option>

                    @endforeach

                </select>


                {{-- Status --}}

                <select class="ai-select" name="status" aria-label="Status indikator">

                    <option value="">
                        Semua status
                    </option>

                    @foreach ([
                    'draft' => 'Draft',
                    'published' => 'Dipublikasikan',
                    'archived' => 'Diarsipkan'
                    ] as $value => $label)

                    <option value="{{ $value }}" @selected(request('status')===$value)>

                        {{ $label }}

                    </option>

                    @endforeach

                </select>

                <button class="ai-btn ai-outline" type="submit">

                    Filter

                </button>

                @if (request()->filled('q') ||
                request()->filled('category') ||
                request()->filled('status'))

                <a class="ai-text-btn" href="{{ route('admin.indicators.index') }}">

                    Reset

                </a>

                @endif

            </form>


            {{-- CREATE BUTTON --}}

            <a class="ai-btn ai-primary" href="{{ route('admin.indicators.create') }}">

                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" aria-hidden="true">

                    <path d="M12 5v14M5 12h14" />

                </svg>

                Tambah Tabel

            </a>

        </div>


        {{-- INDICATOR TABLE --}}

        <div class="ai-table-scroll">

            <table class="ai-table ai-index-table">

                <thead>

                    <tr>
                        <th class="ai-center">No.</th>
                        <th>Nama Tabel</th>
                        <th>Kategori</th>
                        <th>Periode Data</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($tables as $table)

                    @php
                    $range = $ranges[$table->id] ?? [];

                    $status = $table->archived
                    ? 'Diarsipkan'
                    : ($table->publication_count
                    ? 'Terbit'
                    : 'Draft');
                    @endphp

                    <tr>

                        <td class="ai-center">
                            {{ $tables->firstItem() + $loop->index }}
                        </td>

                        <td>

                            <strong class="ai-table-name">
                                {{ $table->name }}
                            </strong>

                            <span class="ai-table-code">
                                {{ $table->short }}
                            </span>

                        </td>

                        <td>
                            {{ $table->category }}
                        </td>

                        <td class="ai-nowrap">

                            @if (empty($range))

                            <span class="ai-muted">—</span>

                            @elseif (count($range) === 1)

                            {{ $range[0] }}

                            @else

                            {{ min($range) }}–{{ max($range) }}

                            @endif

                        </td>

                        <td>

                            <span class="ai-status" data-status="{{ $status }}">

                                {{ $status === 'Terbit'
                                ? 'Dipublikasikan'
                                : $status }}

                            </span>

                        </td>

                        <td>

                            <a class="ai-text-btn" href="{{ route(
                                        'admin.indicators.show',
                                        $table
                                    ) }}">

                                Detail

                                <x-icon name="chevron-right" />

                            </a>

                        </td>

                    </tr>

                    @empty

                    <tr>

                        <td colspan="6" class="ai-empty">

                            @if (request()->filled('q') ||
                            request()->filled('category') ||
                            request()->filled('status'))

                            <strong>
                                Tabel tidak ditemukan
                            </strong>

                            <p>
                                Coba ubah kata kunci atau filter.
                            </p>

                            @else

                            <strong>
                                Belum ada tabel indikator
                            </strong>

                            <p>
                                Tambahkan tabel untuk mulai
                                mengelola data statistik.
                            </p>

                            @endif

                        </td>

                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- TABLE FOOTER --}}

        <div class="ai-table-footer">

            <span>

                @if ($tables->total() > 0)

                Menampilkan
                {{ $tables->firstItem() }}–{{ $tables->lastItem() }}
                dari {{ $tables->total() }} tabel

                @else

                0 tabel

                @endif

            </span>

            @if ($tables->hasPages())

            {{ $tables->links() }}

            @endif

        </div>

    </div>

</section>

@endsection