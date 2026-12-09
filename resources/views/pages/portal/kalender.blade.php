@extends('pages.layout.app')

@section('title', 'Kalender')

@section('content')

<section class="si-page cal-page" x-data="calendarPage" data-calendar-page="{{ json_encode([
        'url' => route('kalender'),
        'year' => $month->format('Y'),
        'month' => $month->format('m'),
        'months' => \App\Services\CalendarService::MONTHS,
        'query' => $q,
    ], JSON_THROW_ON_ERROR) }}">

    <header class="si-heading">

        <div class="si-heading-content">

            <p class="si-kicker">
                <span></span>
                Statistik sosial / Sulawesi Barat
            </p>

            <h1>Kalender Statistik<span>.</span></h1>

            <p class="si-intro">
                Jadwal rilis dan kegiatan statistik Sulawesi Barat.
            </p>

        </div>

    </header>

    <div class="si-toolbar cal-toolbar">

        <label class="si-search">

            <x-icon name="search" />

            <input type="search" x-model="query" x-on:input.debounce.300ms="search()" maxlength="255"
                placeholder="Cari kegiatan atau tanggal..." aria-label="Cari kegiatan atau tanggal" autocomplete="off">

        </label>

        <div class="si-global-control cal-filters">

            <div class="cal-filter">

                <span>Tahun</span>

                <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Pilih tahun"
                    :initial="$month->format('Y')" :calendar="true" :compact="true" />

            </div>

            <div class="cal-filter">

                <span>Bulan</span>

                <x-stat-dropdown options="monthOptions" value="month" select="setMonth" label="Pilih bulan"
                    :initial="$month->locale('id')->translatedFormat('F')" :calendar="true" :compact="true" />

            </div>

        </div>

    </div>

    <div class="cal-results" x-cloak x-show="query.trim()">

        <div class="cal-heading-row">

            <h2>Hasil Pencarian</h2>

            <button class="cal-btn" type="button" x-on:click="clearSearch()" aria-label="Hapus pencarian">

                <x-icon name="close" />

            </button>

        </div>

        <p class="cal-muted" x-show="searching" role="status">

            Mencari agenda...

        </p>

        <p class="cal-muted" x-show="!searching && error" x-text="error" role="alert">

        </p>

        <div x-show="!searching && !error">

            <div class="cal-result-list">

                <template x-for="item in items" x-bind:key="item.url">

                    <a class="cal-result" x-bind:href="item.url">

                        <x-icon name="calendar" />

                        <div class="cal-result-copy">

                            <strong x-text="item.title"></strong>

                            <small x-text="item.label"></small>

                        </div>

                        <x-icon name="chevron-right" />

                    </a>

                </template>

            </div>

            <div class="cal-empty" x-show="items.length === 0">

                <strong>Agenda tidak ditemukan</strong>

                <p>Coba gunakan kata kunci lainnya.</p>

            </div>

            <p class="cal-muted cal-result-note" x-show="hasMore">

                Persempit kata kunci untuk melihat
                hasil pencarian lainnya.

            </p>

        </div>

    </div>

    @if ($results !== null)

    <noscript>

        <div class="cal-results">

            <h2>Hasil Pencarian</h2>

            @forelse ($results as $event)

            <a class="cal-result" href="{{ route('kalender', [
                            'event' => $event->id,
                        ]) }}">

                {{ $event->title }}

                <small>{{ $event->dateLabel() }}</small>

            </a>

            @empty

            <p>Agenda tidak ditemukan.</p>

            @endforelse

            {{ $results->links() }}

        </div>

    </noscript>

    @endif

    <div class="cal-layout" style="--cal-weeks: {{ $weekCount }};">

        <div class="cal-panel cal-calendar">

            <div class="cal-heading-row">

                <h2>

                    {{ $month->locale('id')->translatedFormat('F Y') }}

                </h2>

                <nav class="cal-navigation" aria-label="Navigasi kalender">

                    @if ($month->format('Y-m') !== '1900-01')

                    <a class="cal-btn cal-prev" aria-label="Bulan sebelumnya" href="{{ route('kalender', [
                                'month' => $month->subMonth()->format('Y-m'),
                            ]) }}">

                        <x-icon name="chevron-right" />

                    </a>

                    @endif

                    <a class="cal-btn cal-today" href="{{ route('kalender', [
                            'date' => $today->toDateString(),
                        ]) }}" title="Kembali ke tanggal sekarang">

                        <x-icon name="calendar" />

                        {{ $today->locale('id')->translatedFormat('j F Y') }}

                    </a>

                    @if ($month->format('Y-m') !== '2100-12')

                    <a class="cal-btn" aria-label="Bulan berikutnya" href="{{ route('kalender', [
                                'month' => $month->addMonth()->format('Y-m'),
                            ]) }}">

                        <x-icon name="chevron-right" />

                    </a>

                    @endif

                </nav>

            </div>

            <div class="cal-grid">

                @foreach ([
                'Sen',
                'Sel',
                'Rab',
                'Kam',
                'Jum',
                'Sab',
                'Min',
                ] as $label)

                <div @class([ 'cal-weekday' , 'is-weekend'=> $loop->index >= 5,
                    ])>

                    {{ $label }}

                </div>

                @endforeach

                @foreach ($days as $day)

                @if ($day['inMonth'])

                <a href="{{ route('kalender', [
                                'date' => $day['date'],
                            ]) }}" @class([ 'cal-day' , 'is-weekend'=> $day['weekend'],
                    'is-today' => $day['today'],
                    'is-selected' => $day['date'] === $selectedDate,
                    ])
                    @if ($day['today'])
                    aria-current="date"
                    @endif
                    aria-label="{{ \Carbon\CarbonImmutable::parse(
                    $day['date']
                    )->locale('id')->translatedFormat('j F Y') }},
                    {{ $day['count'] }} agenda">

                    <span class="cal-day-number">
                        {{ $day['number'] }}
                    </span>

                    @if ($day['count'])

                    <span class="cal-marker">

                        <i></i>

                        {{ $day['count'] }} agenda

                    </span>

                    @endif

                </a>

                @else

                <div class="cal-day is-outside" aria-hidden="true">

                    <span class="cal-day-number">
                        {{ $day['number'] }}
                    </span>

                </div>

                @endif

                @endforeach

            </div>

            <div class="cal-legend">

                <span class="cal-dot"></span>

                Terdapat agenda

            </div>

        </div>

        <aside class="cal-panel cal-agenda" aria-label="Agenda bulan aktif">

            <div class="cal-heading-row">

                <div>

                    <h2>Agenda Bulan Ini</h2>

                    <p>
                        {{ $month->locale('id')->translatedFormat('F Y') }}
                    </p>

                </div>

                <x-icon name="calendar" />

            </div>

            <div class="cal-agenda-list">

                @forelse ($events as $event)

                @php
                $visibleDate = max(
                $event->start_date->toDateString(),
                $monthStart
                );

                $eventDate = $selectedDate
                && $event->occursOn($selectedDate)
                ? $selectedDate
                : $visibleDate;

                $badgeDate = \Carbon\CarbonImmutable::parse(
                $visibleDate
                )->locale('id');
                @endphp

                <a @class([ 'cal-agenda-item' , 'is-selected'=> $selectedDate
                    && $event->occursOn($selectedDate),
                    ])
                    href="{{ route('kalender', [
                    'event' => $event->id,
                    'date' => $eventDate,
                    ]) }}">

                    <span class="cal-date-badge">

                        <strong>
                            {{ $badgeDate->format('d') }}
                        </strong>

                        <small>
                            {{ mb_strtoupper(
                            $badgeDate->translatedFormat('M')
                            ) }}
                        </small>

                    </span>

                    <span class="cal-agenda-copy">

                        <strong>{{ $event->title }}</strong>

                        <small>{{ $event->dateLabel() }}</small>

                        @if ($event->location)

                        <small>{{ $event->location }}</small>

                        @endif

                    </span>

                    <x-icon name="chevron-right" />

                </a>

                @empty

                <div class="cal-empty">

                    <x-icon name="calendar" />

                    <p>Belum ada agenda bulan ini.</p>

                </div>

                @endforelse

            </div>

            <div class="cal-agenda-footer">

                {{ $events->count() }} agenda bulan ini

            </div>

        </aside>

    </div>

    @if ($selectedEvent)

    <dialog class="cal-dialog" x-data="{}" x-init="$el.showModal()" x-on:click.self="$el.close()"
        aria-labelledby="cal-event-title">

        <div class="cal-heading-row">

            <h2>Detail Agenda</h2>

            <button type="button" class="cal-btn" aria-label="Tutup detail" x-on:click="$el.closest('dialog').close()">

                <x-icon name="close" />

            </button>

        </div>

        <h3 id="cal-event-title">

            {{ $selectedEvent->title }}

        </h3>

        <p class="cal-detail-date">

            <x-icon name="calendar" />

            {{ $selectedEvent->dateLabel() }}

        </p>

        @if ($selectedEvent->location)

        <p>

            <strong>Lokasi:</strong>

            {{ $selectedEvent->location }}

        </p>

        @endif

        @if ($selectedEvent->description)

        <p class="cal-description">

            {{ $selectedEvent->description }}

        </p>

        @endif

    </dialog>

    <noscript>

        <div class="cal-panel">

            <h2>{{ $selectedEvent->title }}</h2>

            <p>{{ $selectedEvent->dateLabel() }}</p>

            <p>{{ $selectedEvent->location }}</p>

            <p>{{ $selectedEvent->description }}</p>

        </div>

    </noscript>

    @endif

</section>

@endsection