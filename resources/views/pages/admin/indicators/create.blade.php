@extends('pages.layout.admin')
@section('title', 'Tambah Tabel')
@section('content')

<section class="ai-page ai-create-page" x-data="excelUpload">
    <div class="ai-crumb">
        <a href="{{ route('admin.indicators.index') }}">Indikator Strategis</a>
        <x-icon name="chevron-right" />
        <span>Tambah Tabel</span>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>
            <h1>Tambah Tabel<span>.</span></h1>
            <p>Lengkapi metadata dan data indikator strategis baru.</p>
        </div>
    </header>

    <form class="ai-panel ai-form-panel" method="POST" enctype="multipart/form-data"
        action="{{ route('admin.indicators.store') }}">
        @csrf

        <div class="ai-section-head">
            <h2>Informasi Tabel</h2>
            <p>Lengkapi identitas indikator. Kolom bertanda * wajib diisi.</p>
        </div>

        <x-admin.feedback notice="indicator_notice" :inline="[
        'name',
        'short',
        'category',
        'unit',
        'source',
        'spreadsheet_url',
        'description',
        'file',
    ]" />
        @include('pages.admin.indicators._metadata-fields')

        <section class="ai-create-upload">
            <div class="ai-section-head ai-flex">
                <div>
                    <h2>Data Statistik</h2>
                    <p>Tambahkan data statistik menggunakan file Excel.</p>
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
                        <p>Unduh template, sesuaikan tahun dan nama seri, kemudian isi data statistik.</p>
                    </div>
                </div>
                <div class="ai-template-actions">
                    <a class="ai-btn ai-outline"
                        href="{{ route('admin.indicators.create.template', ['year' => now()->year]) }}">
                        <x-icon name="download" />
                        Download Template
                    </a>
                </div>
            </div>

            <x-admin.excel-upload description="Gunakan template yang telah diisi dengan data statistik." :max-mb="4" />

            <div class="ai-inline-note">
                <strong>Ketentuan file Excel</strong>
                <ul class="ai-import-rules">
                    <li>Gunakan satu sheet.</li>
                    <li>Header wajib memuat Wilayah, Tahun, dan minimal satu nama seri.</li>
                    <li>Sertakan seluruh tujuh wilayah untuk setiap tahun.</li>
                    <li>Maksimal 10 seri data dan 700 baris data.</li>
                    <li>Gunakan nilai angka, bukan rumus Excel.</li>
                    <li>Seri, tahun, dan warna grafik ditentukan secara otomatis.</li>
                </ul>
            </div>
        </section>

        <div class="ai-form-footer">
            <a href="{{ route('admin.indicators.index') }}" class="ai-btn ai-outline">Batal</a>
            <button type="submit" class="ai-btn ai-primary"
                x-text="fileName ? 'Simpan & Preview Data' : 'Simpan Tabel'">
                Simpan Tabel
            </button>
        </div>
    </form>
</section>

@endsection