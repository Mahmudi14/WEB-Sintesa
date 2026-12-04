@extends('pages.layout.admin')

@section('title', 'Ringkasan')

@section('content')

@php
$modules = config('sintesa_admin.navigation.content.items', []);

$totalModules = count($modules);

$activeModules = collect($modules)
->filter(fn ($module) => Route::has($module['route']))
->count();

$summaries = [
[
'label' => 'Modul Pengelolaan',
'value' => $totalModules,
'icon' => 'dashboard',
],
[
'label' => 'Modul Tersedia',
'value' => $activeModules,
'icon' => 'indicator',
],
[
'label' => 'Dalam Pengembangan',
'value' => $totalModules - $activeModules,
'icon' => 'folder',
],
[
'label' => 'Hak Akses',
'value' => 'Admin',
'icon' => 'home',
],
];
@endphp


{{-- =====================================
WELCOME HEADER
===================================== --}}

<header class="ad-hero">

    <div>

        <p class="ad-hero-kicker">
            <span></span>
            Administration Portal
        </p>

        <h1>
            Selamat datang, {{ auth()->user()->name }}.
        </h1>

        <p class="ad-hero-description">
            Kelola data dan informasi statistik sosial
            Sulawesi Barat melalui satu panel terintegrasi.
        </p>

    </div>

    <div class="ad-hero-logo">

        <img src="{{ asset('images/logo-sintesa.png') }}" alt="" width="54" height="54">

    </div>

</header>


{{-- =====================================
ADMIN SUMMARY
===================================== --}}

<section class="ad-stat-grid" aria-label="Ringkasan administrasi">

    @foreach ($summaries as $summary)

    <article class="ad-stat-card">

        <div class="ad-stat-icon">
            <x-icon :name="$summary['icon']" />
        </div>

        <div>

            <strong>{{ $summary['value'] }}</strong>

            <p>{{ $summary['label'] }}</p>

        </div>

    </article>

    @endforeach

</section>


{{-- =====================================
MANAGEMENT MODULES
===================================== --}}

<section class="ad-panel">

    <header class="ad-panel-header">

        <h2>Modul Pengelolaan</h2>

        <p>
            Pilih modul untuk mengelola konten
            dan data statistik SINTESA.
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

                <div class="ad-module-icon">
                    <x-icon :name="$module['icon']" />
                </div>

                <div class="ad-module-copy">

                    <h3>{{ $module['name'] }}</h3>

                    <p>{{ $module['description'] }}</p>

                    <span @class([ 'ad-module-status' , 'is-ready'=> $available
                        ])>

                        {{ $available
                        ? 'Tersedia'
                        : 'Dalam pengembangan' }}

                    </span>

                </div>

                @if ($available)

        </a>

        @else

        </article>

        @endif

        @endforeach

    </div>

</section>

@endsection