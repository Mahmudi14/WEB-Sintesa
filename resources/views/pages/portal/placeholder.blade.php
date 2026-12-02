@extends('pages.layout.app')

@section('title', $title)

@section('content')

<div class="mb-6">

    <h1 class="text-2xl font-semibold tracking-tight
                   text-sintesa-primary">

        {{ $title }}

    </h1>

    <p class="mt-1 text-sm text-gray-500">
        Sistem Informasi Terpadu Statistik Sosial
    </p>

</div>

<div class="flex min-h-80 flex-col items-center
                justify-center rounded-xl border
                border-dashed border-gray-300
                bg-white p-8 text-center">

    <div class="mb-4 flex h-14 w-14 items-center
                    justify-center rounded-xl
                    bg-sintesa-background
                    text-sintesa-secondary">

        <x-icon name="folder" class="h-7 w-7" />

    </div>

    <h2 class="font-semibold text-sintesa-primary">

        Modul {{ $title }}

    </h2>

    <p class="mt-2 text-sm text-gray-500">

        Halaman ini sedang dalam tahap pengembangan.

    </p>

</div>

@endsection