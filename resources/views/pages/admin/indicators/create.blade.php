@extends('pages.layout.admin')

@section('title', 'Tambah Tabel')

@section('content')

<section class="ai-page ai-create-page" x-data="{
        fileName: '',
        templateYear: {{ now()->year }}
    }">


    {{-- =========================================
    BREADCRUMB
    ========================================== --}}

    <div class="ai-crumb">

        <a href="{{ route('admin.indicators.index') }}">
            Indikator Strategis
        </a>

        <x-icon name="chevron-right" />

        <span>Tambah Tabel</span>

    </div>


    {{-- =========================================
    PAGE HEADER
    ========================================== --}}

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan data statistik
            </p>

            <h1>Tambah Tabel<span>.</span></h1>

            <p>
                Lengkapi metadata dan data indikator
                strategis baru.
            </p>

        </div>

    </header>


    {{-- =========================================
    CREATE INDICATOR FORM
    ========================================== --}}

    <form class="ai-panel ai-form-panel" method="POST" enctype="multipart/form-data"
        action="{{ route('admin.indicators.store') }}">

        @csrf


        {{-- =====================================
        METADATA
        ====================================== --}}

        <div class="ai-section-head">

            <h2>Informasi Tabel</h2>

            <p>
                Lengkapi identitas indikator.
                Kolom bertanda * wajib diisi.
            </p>

        </div>


        {{-- VALIDATION FEEDBACK --}}

        @include('pages.admin.indicators._feedback')


        {{-- METADATA FIELDS --}}

        @include('pages.admin.indicators._metadata-fields')


        {{-- =====================================
        STATISTICAL DATA
        ====================================== --}}

        <section class="ai-create-upload">


            {{-- SECTION HEADER --}}

            <div class="ai-section-head ai-flex">

                <div>

                    <h2>Data Statistik</h2>

                    <p>
                        Tambahkan data statistik
                        menggunakan file Excel.
                    </p>

                </div>

                <span class="ai-optional-label">
                    Opsional
                </span>

            </div>


            {{-- =================================
            TEMPLATE DOWNLOAD
            ================================== --}}

            <div class="ai-template-box">

                <div class="ai-template-info">

                    <div class="ai-template-icon">

                        <x-icon name="table" />

                    </div>

                    <div>

                        <strong>Template Excel</strong>

                        <p>
                            Template berisi wilayah,
                            tahun, dan kolom seri data.
                        </p>

                    </div>

                </div>


                <div class="ai-template-actions">

                    <label class="ai-template-year">

                        <span>Tahun</span>

                        <input class="ai-select" type="number" min="1900" max="2100" x-model.number="templateYear"
                            aria-label="Tahun template Excel">

                    </label>

                    <a class="ai-btn ai-outline" href="{{ route(
                            'admin.indicators.create.template',
                            ['year' => now()->year]
                        ) }}" data-template-url="{{ route(
                            'admin.indicators.create.template'
                        ) }}" x-bind:href="
                            $el.dataset.templateUrl
                            + '?year='
                            + encodeURIComponent(templateYear)
                        " x-on:click="
                            if (
                                !Number.isInteger(templateYear)
                                || templateYear < 1900
                                || templateYear > 2100
                            ) {
                                $event.preventDefault();

                                $store.ui.warning(
                                    'Masukkan tahun antara 1900 dan 2100.'
                                );
                            }
                        ">

                        <x-icon name="download" />

                        Download Template

                    </a>

                </div>

            </div>


            {{-- =================================
            UPLOAD EXCEL
            ================================== --}}

            <div class="ai-upload-box">

                <div class="ai-upload-icon">

                    <x-icon name="table" />

                </div>

                <strong>
                    Upload File Excel
                </strong>

                <p>
                    Gunakan template yang telah
                    diisi dengan data statistik.
                </p>


                {{-- FILE INPUT --}}

                <input class="ai-upload-input" type="file" name="file"
                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" x-ref="excelFile"
                    aria-label="Pilih file Excel" x-on:change="
                        fileName = $el.files[0]?.name || '';
                    ">


                <span class="ai-field-hint">

                    Format .xlsx · Maksimal 4 MB

                </span>


                {{-- SELECTED FILE --}}

                <div class="ai-upload-selected" x-cloak x-show="fileName">

                    <x-icon name="table" />

                    <span x-text="fileName"></span>

                    <button type="button" class="ai-upload-remove" aria-label="Hapus file yang dipilih" x-on:click="
                            $refs.excelFile.value = '';
                            fileName = '';
                        ">

                        <x-icon name="close" />

                    </button>

                </div>


                {{-- FILE ERROR --}}

                @error('file')

                <small class="text-red-600">

                    {{ $message }}

                </small>

                @enderror

            </div>


            {{-- =================================
            IMPORT INFORMATION
            ================================== --}}

            <div class="ai-inline-note">

                <strong>Ketentuan file Excel</strong>

                <ul class="ai-import-rules">

                    <li>
                        Gunakan satu sheet.
                    </li>

                    <li>
                        Header wajib memuat Wilayah,
                        Tahun, dan minimal satu nama seri.
                    </li>

                    <li>
                        Sertakan seluruh tujuh wilayah
                        untuk setiap tahun.
                    </li>

                    <li>
                        Maksimal 10 seri data dan
                        700 baris data.
                    </li>

                    <li>
                        Gunakan nilai angka,
                        bukan rumus Excel.
                    </li>

                    <li>
                        Seri, tahun, dan warna grafik
                        ditentukan secara otomatis.
                    </li>

                </ul>

            </div>

        </section>


        {{-- =====================================
        FORM FOOTER
        ====================================== --}}

        <div class="ai-form-footer">

            <a href="{{ route('admin.indicators.index') }}" class="ai-btn ai-outline">

                Batal

            </a>

            <button type="submit" class="ai-btn ai-primary" x-text="
                    fileName
                        ? 'Simpan & Preview Data'
                        : 'Simpan Tabel'
                ">

                Simpan Tabel

            </button>

        </div>

    </form>

</section>

@endsection