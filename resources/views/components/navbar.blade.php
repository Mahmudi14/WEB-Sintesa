@props(['title' => 'Beranda'])

@php
$user = auth()->user();

$initial = $user
? mb_strtoupper(mb_substr($user->name, 0, 2))
: 'SB';
@endphp

<header class="sd-topbar">

    <div class="sd-topbar-left">

        <button type="button" class="sd-icon-button sd-toggle" x-on:click="toggle()"
            x-bind:aria-expanded="desktop ? !collapsed : mobileOpen" aria-controls="portal-sidebar"
            aria-label="Buka atau perkecil navigasi">

            <x-icon name="panel" />

        </button>

        <span class="sd-topbar-divider" aria-hidden="true">
        </span>

        <div class="sd-breadcrumb">

            <span>Portal statistik</span>

            <x-icon name="chevron-right" />

            <strong>{{ html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</strong>

        </div>

    </div>

    <div class="sd-topbar-right">

        <span class="sd-date">

            <x-icon name="calendar" />

            <span>
                {{ now('Asia/Makassar')->locale('id')->translatedFormat('d F Y') }}
            </span>

        </span>

        <span class="sd-topbar-divider sd-date-divider" aria-hidden="true">
        </span>

        <div class="sd-profile" x-data="{ open: false }" x-id="['profile-menu']" x-on:click.outside="open = false"
            x-on:keydown.escape.stop="
                if (open) {
                    open = false;
                    $refs.profileTrigger.focus();
                }
            " x-on:focusout="
                if ($event.relatedTarget && !$el.contains($event.relatedTarget)) {
                    open = false;
                }
            ">

            <button type="button" class="sd-profile-trigger" x-ref="profileTrigger" x-bind:class="{ 'is-open': open }"
                x-bind:aria-expanded="open.toString()" x-bind:aria-controls="$id('profile-menu')"
                x-on:click="open = !open" aria-label="Buka menu profil">

                <span class="sd-region-mark" aria-hidden="true">

                    {{ $initial }}

                </span>

                <span class="sd-profile-copy">

                    <strong>
                        {{ $user?->name ?? 'Sulawesi Barat' }}
                    </strong>

                    <small>
                        @auth
                        @can('access-admin')
                        Administrator
                        @else
                        Pengguna
                        @endcan
                        @else
                        Statistik Sosial
                        @endauth
                    </small>

                </span>

                <x-icon name="chevron-down" class="sd-profile-chevron" />

            </button>

            <div class="sd-profile-menu" x-bind:id="$id('profile-menu')" x-show="open" x-cloak>

                <div class="sd-profile-header">

                    @auth

                    <strong>{{ $user->name }}</strong>

                    <small>{{ $user->email }}</small>

                    @else

                    <strong>SINTESA</strong>

                    <small>Akses pengelolaan statistik</small>

                    @endauth

                </div>

                <div class="sd-profile-actions">

                    @guest

                    <a class="sd-profile-item" href="{{ route('login') }}">

                        <span class="sd-profile-item-icon">

                            <x-icon name="login" />

                        </span>

                        <span class="sd-profile-item-copy">

                            <strong>Login Administrator</strong>

                            <small>Masuk ke panel pengelolaan</small>

                        </span>

                        <x-icon name="chevron-right" class="sd-profile-item-arrow" />

                    </a>

                    @else

                    @can('access-admin')

                    <a class="sd-profile-item" href="{{ route('admin.dashboard') }}">

                        <span class="sd-profile-item-icon">

                            <x-icon name="dashboard" />

                        </span>

                        <span class="sd-profile-item-copy">

                            <strong>Panel Admin</strong>

                            <small>Kelola data statistik</small>

                        </span>

                        <x-icon name="chevron-right" class="sd-profile-item-arrow" />

                    </a>

                    @endcan

                    <form method="POST" action="{{ route('logout') }}" class="sd-profile-logout">

                        @csrf

                        <button type="submit" class="sd-profile-item is-danger">

                            <span class="sd-profile-item-icon">

                                <x-icon name="login" />

                            </span>

                            <span class="sd-profile-item-copy">

                                <strong>Keluar</strong>

                                <small>Keluar dari akun Anda</small>

                            </span>

                        </button>

                    </form>

                    @endguest

                </div>

            </div>

        </div>

    </div>

</header>