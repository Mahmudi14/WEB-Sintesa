@php
$navigation = config('sintesa_admin.navigation', []);
$user = auth()->user();

$initials = collect(preg_split('/\s+/', trim($user->name)))
->filter()
->take(2)
->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
->implode('');
@endphp

<aside class="ad-sidebar" id="admin-sidebar" aria-label="Navigasi administrator" x-bind:inert="!desktop && !mobileOpen">

    {{-- BRAND IDENTITY --}}

    <div class="ad-brand-row">

        <a href="{{ route('admin.dashboard') }}" class="ad-brand" aria-label="SINTESA Admin">

            <span class="ad-brand-logo">
                <img src="{{ asset('images/logo-sintesa.png') }}" alt="" width="48" height="48">
            </span>

            <span class="ad-brand-copy ad-collapse-hide">
                <strong>SINTESA<span>.</span></strong>
                <small>ADMIN PANEL</small>
            </span>

        </a>

        <button type="button" class="ad-mobile-close ad-icon-button" x-ref="adminClose" x-on:click="closeMobile()"
            aria-label="Tutup navigasi">

            <x-icon name="close" />

        </button>

    </div>

    <div class="ad-sidebar-divider"></div>


    {{-- MAIN NAVIGATION --}}

    <nav class="ad-navigation" aria-label="Menu administrasi">

        @foreach ($navigation as $group)

        <div class="ad-nav-group">

            <p class="ad-nav-label ad-collapse-hide">
                {{ $group['label'] }}
            </p>

            @foreach ($group['items'] as $menu)

            @php
            $available = Route::has($menu['route']);

            $active = $available
            && request()->routeIs($menu['active']);
            @endphp

            <a @if ($available) href="{{ route($menu['route']) }}" @else role="link" aria-disabled="true" @endif
                @class([ 'ad-nav-link' , 'is-active'=> $active,
                'is-disabled' => !$available,
                ])

                @if ($active)
                aria-current="page"
                @endif

                title="{{ $menu['name'] }}{{ !$available ? ' — Dalam pengembangan' : '' }}"
                aria-label="{{ $menu['name'] }}">

                @if ($menu['icon'] === 'users')

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">

                    <circle cx="9" cy="8" r="3" />
                    <path d="M3 20v-2a6 6 0 0 1 12 0v2" />
                    <path d="M16 5a3 3 0 0 1 0 6M21 20v-2a6 6 0 0 0-4-5.7" />

                </svg>

                @else

                <x-icon :name="$menu['icon']" />

                @endif

                <span class="ad-nav-text ad-collapse-hide">
                    {{ $menu['name'] }}
                </span>

                @if ($active)
                <span class="ad-active-dot ad-collapse-hide"></span>
                @endif

            </a>

            @endforeach

        </div>

        @endforeach

    </nav>


    {{-- SIDEBAR FOOTER --}}

    <div class="ad-sidebar-bottom">

        {{-- Back to Public Portal --}}

        <a href="{{ route('beranda') }}" class="ad-portal-link" title="Lihat Portal Publik"
            aria-label="Lihat Portal Publik">

            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                aria-hidden="true">

                <circle cx="12" cy="12" r="9" />
                <ellipse cx="12" cy="12" rx="4" ry="9" />
                <path d="M3 12h18" />

            </svg>

            <span class="ad-collapse-hide">
                Portal Publik
            </span>

            <svg class="ad-portal-arrow ad-collapse-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" aria-hidden="true">

                <path d="M7 17 17 7M7 7h10v10" />

            </svg>

        </a>

        <div class="ad-sidebar-divider"></div>


        {{-- ADMINISTRATOR PROFILE --}}

        <div class="ad-profile">

            <div class="ad-avatar" aria-hidden="true">
                {{ $initials }}
            </div>

            <div class="ad-profile-copy ad-collapse-hide">

                <strong title="{{ $user->name }}">
                    {{ $user->name }}
                </strong>

                <small>Administrator</small>

            </div>


            <form action="{{ route('logout') }}" method="POST" class="ad-logout-form" x-on:submit="$store.ui.confirmForm($event, {
        type: 'logout',
        title: 'Keluar dari akun?',
        message: 'Anda perlu masuk kembali untuk mengakses panel admin.',
        confirmText: 'Keluar',
        cancelText: 'Batal'
    })">

                @csrf

                <button type="submit" class="ad-logout" title="Keluar dari akun" aria-label="Keluar dari akun">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">

                        <path d="M10 17l5-5-5-5M15 12H3" />

                        <path d="M15 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4" />

                    </svg>

                </button>

            </form>


        </div>

    </div>

</aside>