@extends('pages.layout.admin')
@section('title', 'Tambah Dataset')
@section('content')

<section class="ai-page ai-create-page" x-data="excelUpload">
    <div class="mb-4">
        <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.index') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="m12 19-7-7 7-7M5 12h14" />
            </svg>
            Kembali ke Dashboard Statistik
        </a>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>
            <h1>Tambah Dataset<span>.</span></h1>
            <p>Lengkapi informasi dataset statistik yang akan divisualisasikan.</p>
        </div>
    </header>

    <form class="ai-panel ai-form-panel" method="POST" enctype="multipart/form-data"
        action="{{ route('admin.dashboard.store') }}">
        @csrf

        <div class="ai-section-head">
            <h2>Informasi Dataset</h2>
            <p>Kolom bertanda * wajib diisi.</p>
        </div>

        <x-admin.feedback notice="dashboard_notice" />
        @include('pages.admin.dashboard._metadata-fields')

        <section class="ai-create-upload">
            <div class="ai-section-head ai-flex">
                <div>
                    <h2>Data Statistik</h2>
                    <p>Tambahkan dataset menggunakan file Excel.</p>
                </div>
                <span class="ai-optional-label">Opsional</span>
            </div>

            <div class="ai-template-box">
                <div class="ai-template-info">
                    <div class="ai-template-icon">
                        <x-icon name="table" />
                    </div>
                    <div>
                        <strong>Template Excel</strong>
                        <p>Sesuaikan tahun, periode, dimensi, dan nama seri sesuai kebutuhan dataset.</p>
                    </div>
                </div>
                <div class="ai-template-actions">
                    <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.create.template') }}">
                        <x-icon name="download" />
                        Unduh Template
                    </a>
                </div>
            </div>

            <x-admin.excel-upload title="Upload Dataset Excel"
                description="Gunakan workbook dengan satu worksheet dan header pada baris pertama." :max-mb="5" />
        </section>

        <div class="ai-form-footer">
            <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.index') }}">Batal</a>
            <button class="ai-btn ai-primary" type="submit">Simpan Dataset</button>
        </div>
    </form>
</section>

@endsection
