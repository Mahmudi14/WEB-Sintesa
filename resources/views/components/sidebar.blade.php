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
<aside class="sd-sidebar" id="portal-sidebar" aria-label="Navigasi SINTESA" :inert="!desktop && !mobileOpen">
    <div class="sd-brand-row">
        <a class="sd-brand" href="{{ route('beranda') }}" aria-label="SINTESA — Beranda">
            <span class="sd-mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" fill="none"><path d="M28 10H16a6 6 0 0 0 0 12h8a4 4 0 0 1 0 8H12" stroke="currentColor" stroke-width="4.5" stroke-linecap="round"/><circle cx="30" cy="10" r="2.5" fill="#5F9598"/><circle cx="10" cy="30" r="2.5" fill="#5F9598"/></svg>
            </span>
            <span class="sd-brand-copy sd-collapse-hide"><strong>SINTESA<span>.</span></strong><small>STATISTIK SOSIAL</small></span>
        </a>
        <button class="sd-mobile-close sd-icon-button" type="button" @click="mobileOpen = false" aria-label="Tutup navigasi"><x-icon name="close" /></button>
    </div>
    <div class="sd-sidebar-divider"></div>
    <nav class="sd-navigation" aria-label="Menu utama">
        <p class="sd-nav-label sd-collapse-hide">RUANG KERJA</p>
        @foreach ($menus as $menu)
            @php($active = request()->routeIs($menu['route']))
            <a href="{{ route($menu['route']) }}" @class(['sd-nav-link', 'is-active' => $active])
                @if($active) aria-current="page" @endif title="{{ $menu['name'] }}" aria-label="{{ $menu['name'] }}">
                <x-icon :name="$menu['icon']" />
                <span class="sd-collapse-hide sd-nav-text">{{ $menu['name'] }}</span>
                @if($active)<span class="sd-active-dot sd-collapse-hide" aria-hidden="true"></span>@endif
            </a>
        @endforeach
    </nav>
    <div class="sd-sidebar-bottom">
        <div class="sd-institution sd-collapse-hide"><span class="sd-institution-kicker"><span></span> WILAYAH KERJA</span><strong>Sulawesi Barat</strong><small>Badan Pusat Statistik</small></div>
        @if (Route::has('login'))
            <a href="{{ route('login') }}" class="sd-nav-link sd-login" title="Login Admin" aria-label="Login Admin"><x-icon name="login" /><span class="sd-collapse-hide">Login Admin</span></a>
        @else
            <span class="sd-nav-link sd-login sd-disabled" title="Login admin belum tersedia" aria-disabled="true"><x-icon name="login" /><span class="sd-collapse-hide">Login Admin</span></span>
        @endif
        <p class="sd-version sd-collapse-hide">SINTESA <span> / </span> PORTAL STATISTIK</p>
    </div>
</aside>
