@extends('pages.layout.admin')

@section('title', 'Ringkasan')

@section('content')

<section class="ad-summary-page">

    {{-- WELCOME HEADER --}}

    <header class="ad-hero">
        <div>
            <p class="ad-hero-kicker">
                <span></span>
                Administration Portal
            </p>

            <h1>Selamat datang, {{ auth()->user()->name }}.</h1>

            <p class="ad-hero-description">
                Pantau pengelolaan data dan informasi statistik sosial
                Sulawesi Barat melalui satu panel terintegrasi.
            </p>
        </div>

        <div class="ad-hero-logo">
            <img src="{{ asset('images/logo-sintesa.png') }}" alt="" width="54" height="54">
        </div>
    </header>


    {{-- SUMMARY CARDS --}}

    <section class="ad-stat-grid" aria-label="Ringkasan data SINTESA">

        @foreach ($cards as $card)

        <a href="{{ $card['url'] }}" class="ad-stat-card ad-stat-link">

            <span class="ad-stat-icon">
                <x-icon :name="$card['icon']" />
            </span>

            <span class="ad-stat-copy">
                <strong>{{ number_format($card['value']) }}</strong>
                <span>{{ $card['label'] }}</span>
                <small>{{ $card['description'] }}</small>
            </span>

            <span class="ad-stat-arrow" aria-hidden="true">↗</span>

        </a>

        @endforeach

    </section>


    {{-- PUBLICATION STATUS --}}

    <section class="ad-panel">

        <header class="ad-panel-header">
            <h2>Status Pengelolaan</h2>
            <p>
                Ringkasan status indikator strategis dan dataset dashboard.
            </p>
        </header>

        <div class="ad-summary-table-wrap">

            <table class="ad-summary-table">

                <thead>
                    <tr>
                        <th scope="col">Modul</th>
                        <th scope="col">Total</th>
                        <th scope="col">Dipublikasikan</th>
                        <th scope="col">Draft</th>
                        <th scope="col">Diarsipkan</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ([
                    ['label' => 'Indikator Strategis', 'data' => $indicators],
                    ['label' => 'Dashboard Statistik', 'data' => $datasets],
                    ] as $row)

                    <tr>

                        <th scope="row">
                            {{ $row['label'] }}
                        </th>

                        <td>
                            {{ number_format($row['data']['total']) }}
                        </td>

                        <td>
                            <span class="ad-status-pill is-published">
                                {{ number_format($row['data']['published']) }}
                            </span>
                        </td>

                        <td>
                            <span class="ad-status-pill is-draft">
                                {{ number_format($row['data']['draft']) }}
                            </span>
                        </td>

                        <td>
                            <span class="ad-status-pill is-archived">
                                {{ number_format($row['data']['archived']) }}
                            </span>
                        </td>

                    </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    </section>


    {{-- RECENT DATA AND UPCOMING EVENTS --}}

    <div class="ad-summary-grid">

        {{-- RECENT DATA --}}

        <section class="ad-panel">

            <header class="ad-panel-header">
                <h2>Data Terbaru Ditambahkan</h2>
                <p>Enam data terakhir dari seluruh modul pengelolaan.</p>
            </header>

            <div class="ad-summary-list">

                @forelse ($recent as $item)

                <a href="{{ $item['url'] }}" class="ad-summary-item">

                    <span class="ad-summary-item-icon">
                        <x-icon :name="$item['icon']" />
                    </span>

                    <span class="ad-summary-item-copy">

                        <strong>{{ $item['title'] }}</strong>

                        <small>
                            {{ $item['module'] }}
                            ·
                            {{ $item['created_at']->locale('id')->diffForHumans() }}
                        </small>

                    </span>

                    <span class="ad-summary-item-arrow" aria-hidden="true">
                        ↗
                    </span>

                </a>

                @empty

                <div class="ad-summary-empty">
                    Belum ada data yang ditambahkan.
                </div>

                @endforelse

            </div>

        </section>


        {{-- UPCOMING EVENTS --}}

        <section class="ad-panel">

            <header class="ad-panel-header">
                <h2>Agenda Mendatang</h2>

                <p>
                    {{ number_format($events->count()) }}
                    agenda terdekat ditampilkan.
                </p>
            </header>

            <div class="ad-summary-list">

                @forelse ($events as $event)

                <a href="{{ route('admin.calendar.show', $event) }}" class="ad-summary-item ad-agenda-item">

                    <span class="ad-agenda-date">

                        <strong>
                            {{ $event->start_date->format('d') }}
                        </strong>

                        <small>
                            {{ $event->start_date->locale('id')->translatedFormat('M') }}
                        </small>

                    </span>

                    <span class="ad-summary-item-copy">

                        <strong>{{ $event->title }}</strong>

                        <small>{{ $event->dateLabel() }}</small>

                        @if ($event->location)
                        <small>{{ $event->location }}</small>
                        @endif

                    </span>

                    <span class="ad-summary-item-arrow" aria-hidden="true">
                        ↗
                    </span>

                </a>

                @empty

                <div class="ad-summary-empty">
                    Belum ada agenda yang akan berlangsung.
                </div>

                @endforelse

            </div>

            <a href="{{ route('admin.calendar.index') }}" class="ad-summary-footer-link">
                Kelola kalender
                <span aria-hidden="true">↗</span>
            </a>

        </section>

    </div>


    {{-- MANAGEMENT MODULES --}}

    <section class="ad-panel">

        <header class="ad-panel-header">
            <h2>Modul Pengelolaan</h2>

            <p>
                Akses cepat untuk mengelola konten dan data statistik SINTESA.
            </p>
        </header>

        <div class="ad-module-grid">

            @foreach ($modules as $module)

            @php
            $available = Route::has($module['route']);
            @endphp

            @if ($available)

            <a href="{{ route($module['route']) }}" class="ad-module-card">

                @else

                <article class="ad-module-card">

                    @endif

                    <span class="ad-module-icon">
                        <x-icon :name="$module['icon']" />
                    </span>

                    <span class="ad-module-copy">

                        <h3>{{ $module['name'] }}</h3>

                        <p>{{ $module['description'] }}</p>

                        <span @class([ 'ad-module-status' , 'is-ready'=> $available,
                            ])>
                            {{ $available ? 'Tersedia' : 'Dalam pengembangan' }}
                        </span>

                    </span>

                    @if ($available)

            </a>

            @else

            </article>

            @endif

            @endforeach

        </div>

    </section>

</section>

@endsection