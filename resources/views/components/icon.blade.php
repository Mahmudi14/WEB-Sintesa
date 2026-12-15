@props(['name'])
<svg {{ $attributes->merge(['viewBox'=>'0 0 24
    24','fill'=>'none','stroke'=>'currentColor','stroke-width'=>'1.7','stroke-linecap'=>'round','stroke-linejoin'=>'round','aria-hidden'=>'true'])
    }}>
    @switch($name)
    @case('home')
    <path d="m3 10 9-7 9 7v10H3zM9 20v-7h6v7" /> @break
    @case('indicator')
    <path d="M4 19V5m0 14h16M8 15v-4m4 4V8m4 7V5" /> @break
    @case('dashboard')
    <rect x="3" y="3" width="7" height="7" rx="1.5" />
    <rect x="14" y="3" width="7" height="11" rx="1.5" />
    <rect x="3" y="14" width="7" height="7" rx="1.5" />
    <rect x="14" y="18" width="7" height="3" rx="1" /> @break
    @case('calendar')
    <rect x="3" y="5" width="18" height="16" rx="2" />
    <path d="M16 3v4M8 3v4M3 10h18" /> @break
    @case('phenomenon')
    <path d="M5 3h10l4 4v14H5zM14 3v5h5M8 12h8M8 16h6" /> @break
    @case('folder')
    <path d="M3 6h7l2 2h9v12H3z" /> @break
    @case('login')
    <path d="M14 4h6v16h-6M3 12h13m-5-5 5 5-5 5" /> @break
    @case('panel')
    <rect x="3" y="4" width="18" height="16" rx="2" />
    <path d="M9 4v16" /> @break
    @case('close')
    <path d="m6 6 12 12M18 6 6 18" /> @break
    @case('chevron-right')
    <path d="m9 6 6 6-6 6" /> @break
    @case('chevron-down')
    <path d="m6 9 6 6 6-6" /> @break
    @case('check')
    <path d="m5 12 4 4 10-10" /> @break
    @case('search')
    <circle cx="10.5" cy="10.5" r="6.5" />
    <path d="m16 16 4 4" /> @break
    @case('refresh')
    <path d="M20 7v5h-5M4 17v-5h5M6 7a7 7 0 0 1 12-1l2 3M4 15l2 3a7 7 0 0 0 12-1" /> @break
    @case('maximize')
    <path d="M9 3H3v6m12-6h6v6M3 15v6h6m12-6v6h-6" /> @break
    @case('download')
    <path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5" /> @break
    @case('table')
    <rect x="3" y="4" width="18" height="16" rx="2" />
    <path d="M3 9h18M3 14h18M10 4v16" /> @break
    @case('eye')
    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z" />
    <circle cx="12" cy="12" r="3" />
    @break

    @case('edit')
    <path d="m16 3 5 5M4 20l5-1L21 7l-5-5L4 14z" />
    @break

    @case('trash')
    <path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7" />
    @break
    @default
    <circle cx="12" cy="12" r="8" />
    @endswitch
</svg>