@extends('pages.layout.app')

@section('title', 'Dashboard')

@section('content')

<section class="si-page db-page">

    {{-- Header halaman --}}
    <header class="si-heading">
        <div class="si-heading-content">
            <p class="si-kicker">
                <span></span>
                Statistik sosial / Sulawesi Barat
            </p>

            <h1>Dashboard<span>.</span></h1>

            <p class="si-intro">
                Eksplorasi data dan dinamika sosial melalui
                visualisasi statistik yang interaktif.
            </p>
        </div>

        <div class="si-heading-summary">
            <div class="si-summary-icon">
                <x-icon name="dashboard" />
            </div>

            <div class="si-summary-content">
                <strong>
                    {{ str_pad($datasets->count(), 2, '0', STR_PAD_LEFT) }}
                </strong>

                <span>Dataset tersedia</span>
            </div>
        </div>
    </header>

    {{-- Area visualisasi --}}
    @if ($datasets->isEmpty())
    <div class="si-empty si-database-empty mt-4" role="status">
        <div class="si-empty-icon">
            <x-icon name="dashboard" />
        </div>

        <strong>
            Belum ada dataset yang dipublikasikan
        </strong>

        <p>
            Visualisasi statistik akan ditampilkan
            setelah dataset dipublikasikan oleh administrator.
        </p>
    </div>
    @else
    <div class="db-card">
        <div class="db-message" role="status">
            Visualisasi dataset belum dikonfigurasi.
        </div>
    </div>
    @endif

</section>

@endsection