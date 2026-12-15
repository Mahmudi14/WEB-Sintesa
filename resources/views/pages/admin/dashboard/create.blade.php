@extends('pages.layout.admin')

@section('title', 'Tambah Dataset')

@section('content')

@php
$limits = config('sintesa_dashboard.import');

$maxMb = $limits['max_file_kb'] / 1024;
@endphp

<section class="ai-page ai-create-page" x-data="excelUpload">

    <div class="ai-crumb">
        <a href="{{ route('admin.dashboard.index') }}">
            Dashboard Statistik
        </a>

        <x-icon name="chevron-right" />

        <span>Tambah Dataset</span>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>

            <h1>Tambah Dataset<span>.</span></h1>

            <p>Lengkapi metadata dan data statistik baru.</p>
        </div>
    </header>

    <form class="ai-panel ai-form-panel" method="POST" enctype="multipart/form-data"
        action="{{ route('admin.dashboard.store') }}">

        @csrf

        <div class="ai-section-head">
            <h2>Informasi Dataset</h2>

            <p>Lengkapi identitas dataset. Kolom bertanda * wajib diisi.</p>
        </div>

        <x-admin.feedback notice="dashboard_notice" :inline="[
        'name',
        'category',
        'unit',
        'file',
    ]" />

        @include('pages.admin.dashboard._metadata-fields')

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

                        <p>
                            Unduh template, sesuaikan tahun, periode,
                            dimensi, dan nama seri, kemudian isi data statistik.
                        </p>
                    </div>

                </div>

                <div class="ai-template-actions">

                    <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.create.template') }}">

                        <x-icon name="download" />

                        Download Template

                    </a>

                </div>

            </div>

            <x-admin.excel-upload description="Gunakan template yang telah diisi dengan data statistik."
                :max-mb="$maxMb" />

            <div class="ai-inline-note">

                <strong>Ketentuan file Excel</strong>

                <ul class="ai-import-rules">

                    <li>
                        Gunakan satu sheet dengan header pada baris pertama.
                    </li>

                    <li>
                        Header wajib memuat Wilayah, Tahun,
                        dan minimal satu nama seri.
                    </li>

                    <li>
                        Kolom Periode bersifat opsional.
                        Jika tidak tersedia, data dianggap tahunan.
                    </li>

                    <li>
                        Gunakan nama bulan, triwulan, semester,
                        atau format 01 - Nama Periode untuk periode khusus.
                    </li>

                    <li>
                        Gunakan awalan Dimensi: pada header
                        untuk menentukan dimensi tambahan numerik.
                    </li>

                    <li>
                        Maksimal {{ $limits['max_series'] }} seri data
                        dan {{ $limits['max_dimensions'] }} dimensi tambahan.
                    </li>

                    <li>
                        Maksimal
                        {{ number_format($limits['max_rows'], 0, ',', '.') }}
                        baris data,
                        {{ $limits['max_columns'] }} kolom,
                        dan
                        {{ number_format($limits['max_cells'] ?? 60000, 0, ',', '.') }}
                        sel termasuk header.
                    </li>

                    <li>
                        Kombinasi wilayah, tahun, periode,
                        dan dimensi tidak boleh duplikat.
                    </li>

                    <li>
                        Gunakan nilai angka pada seri,
                        bukan rumus Excel.
                    </li>

                    <li>
                        Jangan menggunakan merge cell.
                    </li>

                    <li>
                        Periode, dimensi, dan seri statistik
                        dianalisis secara otomatis.
                    </li>

                </ul>

            </div>

        </section>

        <div class="ai-form-footer">

            <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.index') }}">

                Batal

            </a>

            <button class="ai-btn ai-primary" type="submit"
                x-text="fileName ? 'Simpan & Preview Data' : 'Simpan Dataset'">

                Simpan Dataset

            </button>

        </div>

    </form>

</section>

@endsection