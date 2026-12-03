@props(['title' => 'Beranda'])
<header class="sd-topbar">
    <div class="sd-topbar-left">
        <button type="button" class="sd-icon-button sd-toggle" x-on:click="toggle()"
            x-bind:aria-expanded="desktop ? !collapsed : mobileOpen" aria-controls="portal-sidebar"
            aria-label="Buka atau perkecil navigasi">
            <x-icon name="panel" />
        </button>
        <span class="sd-topbar-divider" aria-hidden="true"></span>
        <div class="sd-breadcrumb"><span>Portal statistik</span>
            <x-icon name="chevron-right" /><strong>{{ $title }}</strong>
        </div>
    </div>
    <div class="sd-topbar-right">
        <span class="sd-date">
            <x-icon name="calendar" /><span>{{ now('Asia/Makassar')->locale('id')->translatedFormat('d F Y') }}</span>
        </span>
        <span class="sd-topbar-divider sd-date-divider" aria-hidden="true"></span>
        <span class="sd-region"><span class="sd-region-mark" aria-hidden="true">SB</span><span><strong>Sulawesi
                    Barat</strong><small>Statistik Sosial</small></span></span>
    </div>
</header>