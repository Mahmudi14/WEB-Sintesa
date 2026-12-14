@extends('pages.layout.admin')

@section('title', 'Fenomena')

@section('content')

<section class="ai-page">

    <div class="ai-crumb">
        <span>Fenomena</span>
    </div>

    <header class="ai-hero">

        <div>
            <p class="ai-kicker">Pengelolaan fenomena sosial</p>

            <h1>Fenomena<span>.</span></h1>

            <p>
                Kelola catatan fenomena sebagai informasi
                pendukung analisis statistik.
            </p>
        </div>

        <div class="ai-hero-count">

            <strong>
                {{ str_pad($pagination->total(), 2, '0', STR_PAD_LEFT) }}
            </strong>

            <span>Fenomena Ditemukan</span>

        </div>

    </header>

    <div class="ai-panel ai-catalog-index">

        <x-admin.feedback notice="phenomenon_notice" />

        <form method="GET" action="{{ route('admin.phenomena.index') }}" class="ai-toolbar ai-detail-toolbar">

            <div class="ai-db-filter ai-index-filter">

                <label class="ai-search">

                    <x-icon name="search" />

                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari fenomena..."
                        aria-label="Cari fenomena" maxlength="255" autocomplete="off">

                </label>

                <select class="ai-select" name="region" aria-label="Filter wilayah">

                    <option value="">Semua Wilayah</option>

                    @foreach ($regions as $region)

                    <option value="{{ $region->id }}" @selected( (string) ($filters['region'] ?? '' )===(string)
                        $region->id
                        )>

                        {{ $region->name }}

                    </option>

                    @endforeach

                </select>

                <select class="ai-select" name="category" aria-label="Filter kategori">

                    <option value="">Semua Kategori</option>

                    @foreach ($categories as $category)

                    <option value="{{ $category }}" @selected(($filters['category'] ?? '' )===$category)>

                        {{ $category }}

                    </option>

                    @endforeach

                </select>

                <select class="ai-select" name="year" aria-label="Filter tahun">

                    <option value="">Semua Tahun</option>

                    @foreach ($years as $year)

                    <option value="{{ $year }}" @selected( (string) ($filters['year'] ?? '' )===(string) $year )>

                        {{ $year }}

                    </option>

                    @endforeach

                </select>

                <select class="ai-select" name="month" aria-label="Filter bulan">

                    <option value="">Semua Bulan</option>

                    @foreach ($months as $number => $label)

                    <option value="{{ $number }}" @selected( (string) ($filters['month'] ?? '' )===(string) $number )>

                        {{ $label }}

                    </option>

                    @endforeach

                </select>

            </div>

            <div class="ai-toolbar-actions">

                <a class="ai-btn ai-outline" href="{{ route('admin.phenomena.index') }}">

                    Reset

                </a>

                <button class="ai-btn ai-outline" type="submit">
                    Filter
                </button>

                <a class="ai-btn ai-primary" href="{{ route('admin.phenomena.create') }}">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                        aria-hidden="true">

                        <path d="M12 5v14M5 12h14" />

                    </svg>

                    Tambah Fenomena

                </a>

            </div>

        </form>

        <div class="ai-table-scroll">

            <table class="ai-table ai-index-table">

                <thead>

                    <tr>
                        <th class="ai-center">No.</th>
                        <th>Judul Fenomena</th>
                        <th>Wilayah</th>
                        <th>Kategori</th>
                        <th>Periode</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($rows as $index => $row)

                    <tr>

                        <td class="ai-center">
                            {{ $pagination->firstItem() + $index }}
                        </td>

                        <td>

                            <strong class="ai-table-name">
                                {{ $row['title'] }}
                            </strong>

                            <span class="ai-table-code">

                                {{ \Illuminate\Support\Str::limit(
                                $row['description'],
                                90
                                ) }}

                            </span>

                        </td>

                        <td>
                            {{ implode(', ', $row['regions']) }}
                        </td>

                        <td>
                            {{ implode(', ', $row['categories']) }}
                        </td>

                        <td>
                            {{ $row['period'] }}
                        </td>

                        <td>

                            <a class="ai-text-btn" href="{{ route(
                                    'admin.phenomena.show',
                                    $row['id']
                                ) }}">

                                Detail

                                <x-icon name="chevron-right" />

                            </a>

                        </td>

                    </tr>

                    @empty

                    <tr>

                        <td colspan="6" class="ai-empty">

                            <strong>
                                Fenomena tidak ditemukan
                            </strong>

                            <p>
                                Tambahkan fenomena atau ubah filter pencarian.
                            </p>

                        </td>

                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="ai-table-footer">

            <span>

                @if ($pagination->total())

                Menampilkan
                {{ $pagination->firstItem() }}–{{ $pagination->lastItem() }}
                dari {{ $pagination->total() }} fenomena

                @else

                0 fenomena

                @endif

            </span>

            @if ($pagination->hasPages())

            <nav class="ai-live-pagination" aria-label="Navigasi halaman fenomena">

                @if ($pagination->onFirstPage())

                <button class="ai-pagination-btn" type="button" aria-label="Halaman sebelumnya" disabled>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                        aria-hidden="true">

                        <path d="m15 18-6-6 6-6" />

                    </svg>

                </button>

                @else

                <a class="ai-pagination-btn" href="{{ $pagination->previousPageUrl() }}"
                    aria-label="Halaman sebelumnya">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                        aria-hidden="true">

                        <path d="m15 18-6-6 6-6" />

                    </svg>

                </a>

                @endif

                <span class="ai-pagination-info">

                    <strong>
                        {{ $pagination->currentPage() }}
                    </strong>

                    /

                    {{ $pagination->lastPage() }}

                </span>

                @if ($pagination->hasMorePages())

                <a class="ai-pagination-btn" href="{{ $pagination->nextPageUrl() }}" aria-label="Halaman berikutnya">

                    <x-icon name="chevron-right" />

                </a>

                @else

                <button class="ai-pagination-btn" type="button" aria-label="Halaman berikutnya" disabled>

                    <x-icon name="chevron-right" />

                </button>

                @endif

            </nav>

            @endif

        </div>

    </div>

</section>

@endsection