@props(['title' => 'Ringkasan'])

<header class="ad-topbar">

    <div class="ad-topbar-left">

        <button type="button" class="ad-icon-button ad-toggle" x-ref="adminToggle" x-on:click="toggle()"
            x-bind:aria-expanded="desktop ? !collapsed : mobileOpen" aria-controls="admin-sidebar"
            aria-label="Buka atau perkecil navigasi">

            <x-icon name="panel" />

        </button>

        <span class="ad-topbar-divider"></span>

        <div class="ad-breadcrumb">

            <span>Admin</span>

            <x-icon name="chevron-right" />

            <strong>{{ $title }}</strong>

        </div>

    </div>


    <div class="ad-topbar-right">

        <div class="ad-date">

            <x-icon name="calendar" />

            <span>
                {{ now('Asia/Makassar')->locale('id')->translatedFormat('d F Y') }}
            </span>

        </div>

        <span class="ad-topbar-divider ad-date-divider"></span>

        <div class="ad-topbar-user">

            <span class="ad-user-status"></span>

            <div>
                <strong>{{ auth()->user()->name }}</strong>
                <small>Administrator</small>
            </div>

        </div>

    </div>

</header>