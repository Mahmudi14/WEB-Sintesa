@php
$menus = [
['name' => 'Beranda', 'route' => 'beranda', 'icon' => 'home'],
['name' => 'Indikator', 'route' => 'indikator', 'icon' => 'indicator'],
['name' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'dashboard'],
['name' => 'Kalender', 'route' => 'kalender', 'icon' => 'calendar'],
['name' => 'Fenomena', 'route' => 'fenomena', 'icon' => 'phenomenon'],
['name' => 'Data & Resources', 'route' => 'resources', 'icon' => 'folder'],
];
@endphp

<aside class="sd-sidebar" id="portal-sidebar" aria-label="Navigasi SINTESA" x-bind:inert="!desktop && !mobileOpen">

    {{-- =====================================
    SINTESA BRAND
    ====================================== --}}

    <div class="sd-brand-row">

        <a class="sd-brand" href="{{ route('beranda') }}" aria-label="SINTESA — Beranda">
            {{-- Logo SINTESA --}}
            <span class="sd-brand-logo">
                <img src="{{ asset('images/logo-sintesa.png') }}" alt="" width="52" height="52">
            </span>

            {{-- Brand Identity --}}
            <span class="sd-brand-copy sd-collapse-hide">

                <strong>
                    SINTESA<span>.</span>
                </strong>

                <small>
                    Sistem Informasi Terpadu<br>
                    Statistik Sosial
                </small>

            </span>

        </a>

        {{-- Mobile Close Button --}}
        <button class="sd-mobile-close sd-icon-button" type="button" x-on:click="mobileOpen = false"
            aria-label="Tutup navigasi">

            <x-icon name="close" />

        </button>

    </div>




    <div class="sd-sidebar-divider"></div>


    {{-- MAIN NAVIGATION --}}
    <nav class="sd-navigation" aria-label="Menu utama">

        @foreach ($menus as $menu)

        @php
        $active = request()->routeIs($menu['route']);
        @endphp

        <a href="{{ route($menu['route']) }}" @class([ 'sd-nav-link' , 'is-active'=> $active
            ])
            @if ($active) aria-current="page" @endif
            title="{{ $menu['name'] }}"
            aria-label="{{ $menu['name'] }}"
            >

            <x-icon :name="$menu['icon']" />

            <span class="sd-collapse-hide sd-nav-text">

                {{ $menu['name'] }}

            </span>

            @if ($active)

            <span class="sd-active-dot sd-collapse-hide" aria-hidden="true"></span>

            @endif

        </a>

        @endforeach

    </nav>


    {{-- SIDEBAR FOOTER --}}
    <div class="sd-sidebar-bottom">

        {{-- ADMIN ACCESS --}}
        @can('access-admin')

        @if (Route::has('admin.dashboard'))

        <a href="{{ route('admin.dashboard') }}" class="sd-admin-link" title="Panel Admin"
            aria-label="Buka Panel Admin">

            <svg class="sd-admin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11" />

                <path d="m9 12 2 2 4-4" />

            </svg>

            <span class="sd-collapse-hide">

                Panel Admin

            </span>

            <svg class="sd-admin-arrow sd-collapse-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                <path d="M7 17 17 7M7 7h10v10" />

            </svg>

        </a>

        @endif

        @endcan


        {{-- INSTITUTION IDENTITY --}}
        <div class="sd-institution">

            <div class="sd-institution-icon">

                <img src="{{ asset('images/logo-bps.png') }}" alt="Logo BPS" width="38" height="38">

            </div>

            <div class="sd-institution-copy sd-collapse-hide">

                <strong>BPS Provinsi Sulawesi Barat</strong>

                <small>Statistik Sosial</small>

            </div>

        </div>

    </div>

</aside>