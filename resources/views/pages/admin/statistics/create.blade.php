@extends('pages.layout.admin')

@section('title', 'Tambah Dataset')

@section('content')

<section class="ai-page ai-create-page" x-data="{ fileName: '' }">
    {{-- Navigasi kembali --}}
    <div class="mb-4">
        <a class="ai-btn ai-outline" href="{{ route('admin.statistics.index') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                stroke-linejoin="round" aria-hidden="true">
                <path d="m12 19-7-7 7-7M5 12h14" />
            </svg>
            Kembali ke Dashboard Statistik
        </a>
    </div>

    {{-- Header halaman --}}
    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>
            <h1>Tambah Dataset<span>.</span></h1>
            <p>Lengkapi informasi dataset statistik yang akan divisualisasikan.</p>
        </div>
    </header>

    {{-- Form metadata --}}
    <form class="ai-panel ai-form-panel" method="POST" enctype="multipart/form-data"
        action="{{ route('admin.statistics.store') }}">
        @csrf

        <div class="ai-section-head">
            <h2>Informasi Dataset</h2>
            <p>Kolom bertanda * wajib diisi.</p>
        </div>

        @include('pages.admin.statistics._feedback')

        <div class="ai-form-grid">
            <label class="ai-field ai-span">
                <span>Nama Dataset *</span>

                <input type="text" name="name" maxlength="255" value="{{ old('name') }}"
                    placeholder="Masukkan nama dataset" required>

                @error('name')
                <small class="text-red-600">{{ $message }}</small>
                @enderror
            </label>

            <label class="ai-field">
                <span>Kategori *</span>

                <select name="category" required>
                    <option value="">Pilih kategori</option>

                    @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('category')===$category)>
                        {{ $category }}
                    </option>
                    @endforeach
                </select>

                @error('category')
                <small class="text-red-600">{{ $message }}</small>
                @enderror
            </label>

            <label class="ai-field">
                <span>Satuan *</span>

                <select name="unit" required>
                    <option value="">Pilih satuan</option>

                    @foreach ($units as $unit)
                    <option value="{{ $unit }}" @selected(old('unit')===$unit)>
                        {{ $unit === '%' ? 'Persen (%)' : $unit }}
                    </option>
                    @endforeach
                </select>

                @error('unit')
                <small class="text-red-600">{{ $message }}</small>
                @enderror
            </label>
        </div>


        {{-- Data statistik --}}
        <section class="ai-create-upload">
            <div class="ai-section-head ai-flex">
                <div>
                    <h2>Data Statistik</h2>
                    <p>Tambahkan dataset menggunakan file Excel.</p>
                </div>
                <span class="ai-optional-label">Opsional</span>
            </div>

            {{-- Template Excel --}}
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
                    <a class="ai-btn ai-outline" href="{{ route('admin.statistics.create.template') }}">
                        <x-icon name="download" />
                        Unduh Template
                    </a>
                </div>
            </div>

            {{-- Upload Excel --}}
            <div class="ai-upload-box">
                <div class="ai-upload-icon">
                    <x-icon name="table" />
                </div>

                <strong>Upload Dataset Excel</strong>
                <p>Gunakan workbook dengan satu worksheet dan header pada baris pertama.</p>

                <input class="ai-upload-input" type="file" name="file"
                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" x-ref="excelFile"
                    aria-label="Pilih file Excel" x-on:change="fileName = $el.files[0]?.name || ''">

                <span class="ai-field-hint">Format .xlsx · Maksimal 5 MB</span>

                <div class="ai-upload-selected" x-cloak x-show="fileName">
                    <x-icon name="table" />
                    <span x-text="fileName"></span>

                    <button class="ai-upload-remove" type="button" aria-label="Hapus file yang dipilih"
                        x-on:click="$refs.excelFile.value = ''; fileName = ''">
                        <x-icon name="close" />
                    </button>
                </div>

                @error('file')
                <small class="text-red-600">{{ $message }}</small>
                @enderror
            </div>
        </section>


        <div class="ai-form-footer">
            <a class="ai-btn ai-outline" href="{{ route('admin.statistics.index') }}">
                Batal
            </a>

            <button class="ai-btn ai-primary" type="submit">
                Simpan Dataset
            </button>
        </div>
    </form>
</section>

@endsection