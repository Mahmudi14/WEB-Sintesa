<div>
    <!-- Simplicity is the ultimate sophistication. - Leonardo da Vinci -->
</div>
@extends('pages.layout.admin')

@section('title', 'Kalender')

@section('content')

<section class="ai-page" x-data="{}">

    <div class="ai-crumb">
        <span>Kalender</span>
    </div>

    <header class="ai-hero">

        <div>
            <p class="ai-kicker">Pengelolaan agenda statistik</p>

            <h1>Kalender<span>.</span></h1>

            <p>Kelola jadwal rilis dan kegiatan statistik.</p>
        </div>

        <div class="ai-hero-count">
            <strong>
                {{ str_pad($events->total(), 2, '0', STR_PAD_LEFT) }}
            </strong>

            <span>Agenda Ditampilkan</span>
        </div>

    </header>

    <div class="ai-panel ai-catalog-index">

        <x-admin.feedback notice="calendar_notice" />

        <div class="ai-toolbar ai-detail-toolbar">

            <form class="ai-db-filter ai-index-filter" method="GET" action="{{ route('admin.calendar.index') }}" x-data="{
                    selectedYear: @js((string) ($year ?? ''))
                }">

                <label class="ai-search">

                    <x-icon name="search" />

                    <input type="search" name="q" value="{{ $q }}" maxlength="255"
                        placeholder="Cari kegiatan atau tanggal..." aria-label="Cari agenda">

                </label>

                <select class="ai-select" name="year" aria-label="Tahun" x-model="selectedYear" x-on:change="
                        selectedYear = $el.value;

                        if (!selectedYear) {
                            $refs.month.value = '';
                        }

                        $el.form.requestSubmit();
                    ">

                    <option value="">Semua Tahun</option>

                    @foreach ($years as $item)

                    <option value="{{ $item }}" @selected((string) $year===(string) $item)>

                        {{ $item }}

                    </option>

                    @endforeach

                </select>

                <select class="ai-select" name="month" aria-label="Bulan" x-ref="month" x-bind:disabled="!selectedYear"
                    x-on:change="$el.form.requestSubmit()">

                    <option value="">Semua Bulan</option>

                    @foreach ($months as $index => $label)

                    <option value="{{ $index + 1 }}" @selected((string) $month===(string) ($index + 1))>

                        {{ $label }}

                    </option>

                    @endforeach

                </select>

                <button class="ai-btn ai-outline" type="submit">
                    Cari
                </button>

                @if ($q !== '' || $year || $month)

                <a class="ai-btn ai-outline" href="{{ route('admin.calendar.index') }}">

                    Reset

                </a>

                @endif

            </form>

            <a class="ai-btn ai-primary" href="{{ route('admin.calendar.create') }}">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    aria-hidden="true">

                    <path d="M12 5v14M5 12h14" />

                </svg>

                Tambah Agenda

            </a>

        </div>

        <div class="ai-table-scroll">

            <table class="ai-table ai-index-table">

                <thead>

                    <tr>
                        <th class="ai-center">No.</th>
                        <th>Judul Agenda</th>
                        <th>Tanggal</th>
                        <th>Lokasi</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($events as $event)

                    <tr>

                        <td class="ai-center">
                            {{ $events->firstItem() + $loop->index }}
                        </td>

                        <td>

                            <strong class="ai-table-name">
                                {{ $event->title }}
                            </strong>

                        </td>

                        <td class="ai-nowrap">
                            {{ $event->dateLabel() }}
                        </td>

                        <td>
                            {{ $event->location ?? '—' }}
                        </td>

                        <td>

                            <a class="ai-text-btn" href="{{ route('admin.calendar.show', $event) }}">

                                Detail

                                <x-icon name="chevron-right" />

                            </a>

                        </td>

                    </tr>

                    @empty

                    <tr>

                        <td colspan="5" class="ai-empty">

                            <strong>Agenda tidak ditemukan</strong>

                            <p>
                                Tambahkan agenda atau ubah pencarian.
                            </p>

                        </td>

                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="ai-table-footer">

            <span>

                @if ($events->count())

                Menampilkan
                {{ $events->firstItem() }}–{{ $events->lastItem() }}
                dari {{ $events->total() }} agenda

                @else

                0 agenda

                @endif

            </span>

            @if ($events->hasPages())
            {{ $events->links() }}
            @endif

        </div>

    </div>

</section>

@endsection