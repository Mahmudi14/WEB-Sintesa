@props(['name'])

<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'h-5 w-5
    shrink-0']) }}
    >
    @switch($name)

    @case('home')
    <path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
    <path d="M9 21v-8h6v8" />
    @break

    @case('indicator')
    <path d="M3 3v18h18" />
    <path d="M8 16v-3" />
    <path d="M13 16V8" />
    <path d="M18 16V5" />
    @break

    @case('dashboard')
    <rect x="3" y="3" width="7" height="9" rx="1" />
    <rect x="14" y="3" width="7" height="5" rx="1" />
    <rect x="14" y="12" width="7" height="9" rx="1" />
    <rect x="3" y="16" width="7" height="5" rx="1" />
    @break

    @case('calendar')
    <rect x="3" y="5" width="18" height="16" rx="2" />
    <path d="M16 3v4M8 3v4M3 10h18" />
    @break

    @case('phenomenon')
    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
    <path d="M14 2v6h6M8 13h8M8 17h8" />
    @break

    @case('folder')
    <path d="M3 7a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
    @break

    @case('panel')
    <rect x="3" y="3" width="18" height="18" rx="2" />
    <path d="M9 3v18" />
    @break

    @case('login')
    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
    <path d="m10 17 5-5-5-5M15 12H3" />
    @break

    @case('close')
    <path d="m18 6-12 12M6 6l12 12" />
    @break

    @case('chevron-right')
    <path d="m9 18 6-6-6-6" />
    @break

    @endswitch
</svg>