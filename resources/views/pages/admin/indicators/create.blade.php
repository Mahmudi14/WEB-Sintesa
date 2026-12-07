@extends('pages.layout.admin')

@section('title', 'Tambah Tabel')

@section('content')

<section class="ai-page ai-create-page" x-data="{}">

    {{-- BREADCRUMB --}}

    <div class="ai-crumb">

        <a href="{{ route('admin.indicators.index') }}">
            Indikator Strategis
        </a>

        <x-icon name="chevron-right" />

        <span>Tambah Tabel</span>

    </div>


    {{-- PAGE HEADER --}}

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan data statistik
            </p>

            <h1>Tambah Tabel<span>.</span></h1>

            <p>
                Lengkapi identitas tabel indikator strategis baru.
            </p>

        </div>

    </header>


    {{-- METADATA FORM --}}

    <form class="ai-panel ai-form-panel" method="POST" action="{{ route('admin.indicators.store') }}">

        @csrf

        <div class="ai-section-head">

            <h2>Informasi Tabel</h2>

            <p>
                Lengkapi informasi berikut.
                Kolom bertanda * wajib diisi.
            </p>

        </div>


        {{-- VALIDATION FEEDBACK --}}

        @include('pages.admin.indicators._feedback')


        {{-- SHARED METADATA FIELDS --}}

        @include('pages.admin.indicators._metadata-fields')


        {{-- FORM INFORMATION --}}

        <div class="ai-inline-note">

            Setelah tabel disimpan, Anda dapat mengunggah
            data Excel melalui halaman Detail Tabel.
            Seri data dan warna grafik akan ditentukan
            secara otomatis.

        </div>


        {{-- FORM ACTIONS --}}

        <div class="ai-form-footer">

            <a href="{{ route('admin.indicators.index') }}" class="ai-btn ai-outline">

                Batal

            </a>

            <button type="submit" class="ai-btn ai-primary">

                Simpan Tabel

            </button>

        </div>

    </form>

</section>

@endsection