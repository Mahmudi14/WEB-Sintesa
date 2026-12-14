@extends('pages.layout.admin')

@section('title', $resource ? 'Detail Resource' : 'Tambah Resource')

@section('content')

@php
$editing = $resource !== null;

$title = $editing
? 'Detail Resource'
: 'Tambah Resource';
@endphp

<section class="ai-page ai-create-page" x-data>

    <div class="ai-crumb">

        <a href="{{ route('admin.resources.index') }}">
            Data &amp; Resources
        </a>

        <x-icon name="chevron-right" />

        <span>{{ $title }}</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan sumber data statistik
            </p>

            <h1>{{ $title }}<span>.</span></h1>

            <p>
                {{ $resource?->title
                ?? 'Tambahkan sumber data dan referensi statistik sosial.' }}
            </p>

        </div>

    </header>

    <div class="ai-panel ai-form-panel">

        <x-admin.feedback notice="resource_notice" />

        <form method="POST" action="{{ $editing
                ? route('admin.resources.update', $resource)
                : route('admin.resources.store') }}">

            @csrf

            @if ($editing)
            @method('PATCH')
            @endif

            <div class="ai-section-head">

                <h2>Informasi Resource</h2>

                <p>
                    Lengkapi informasi sumber data.
                    Kolom bertanda * wajib diisi.
                </p>

            </div>

            <div class="ai-form-grid">

                <label class="ai-field ai-span">

                    <span>Nama Resource *</span>

                    <input type="text" name="title" maxlength="255" value="{{ old('title', $resource?->title) }}"
                        placeholder="Masukkan nama resource" required>

                    @error('title')
                    <small class="text-red-600">
                        {{ $message }}
                    </small>
                    @enderror

                </label>

                <label class="ai-field ai-span">

                    <span>Deskripsi *</span>

                    <textarea name="description" maxlength="10000" rows="5"
                        placeholder="Jelaskan isi dan kegunaan resource"
                        required>{{ old('description', $resource?->description) }}</textarea>

                    @error('description')
                    <small class="text-red-600">
                        {{ $message }}
                    </small>
                    @enderror

                </label>

                <label class="ai-field">

                    <span>Kategori *</span>

                    <select name="category" required>

                        <option value="">
                            Pilih kategori
                        </option>

                        @foreach ($categories as $category => $config)

                        <option value="{{ $category }}" @selected( old('category', $resource?->category)
                            === $category
                            )>

                            {{ $category }}

                        </option>

                        @endforeach

                    </select>

                    @error('category')
                    <small class="text-red-600">
                        {{ $message }}
                    </small>
                    @enderror

                </label>

                <label class="ai-field">

                    <span>Tahun *</span>

                    <input type="number" name="year" min="1900" max="2100" value="{{ old(
                            'year',
                            $resource?->year ?? now('Asia/Makassar')->year
                        ) }}" required>

                    @error('year')
                    <small class="text-red-600">
                        {{ $message }}
                    </small>
                    @enderror

                </label>

            </div>

            <section class="rs-admin-section">

                <div class="ai-section-head">

                    <h2>Sumber Informasi</h2>

                    <p>
                        Cantumkan nama sumber dan tautan
                        yang dapat diakses pengguna.
                    </p>

                </div>

                <div class="ai-form-grid">

                    <label class="ai-field ai-span">

                        <span>Nama Sumber *</span>

                        <input type="text" name="source_name" maxlength="255"
                            value="{{ old('source_name', $resource?->source_name) }}"
                            placeholder="Contoh: BPS Provinsi Sulawesi Barat" required>

                        @error('source_name')
                        <small class="text-red-600">
                            {{ $message }}
                        </small>
                        @enderror

                    </label>

                    <label class="ai-field ai-span">

                        <span>URL Resource *</span>

                        <input type="url" name="url" maxlength="2048" value="{{ old('url', $resource?->url) }}"
                            placeholder="https://..." required>

                        @error('url')
                        <small class="text-red-600">
                            {{ $message }}
                        </small>
                        @enderror

                    </label>

                </div>

                @if ($editing)

                <a class="ai-text-btn rs-admin-visit" href="{{ $resource->url }}" target="_blank"
                    rel="noopener noreferrer">

                    Kunjungi Resource

                    <x-icon name="chevron-right" />

                </a>

                @endif

            </section>

            <div class="ai-inline-note">

                <strong>Informasi Publikasi</strong>

                <p>
                    Resource langsung tersedia pada portal
                    setelah data disimpan. Pastikan tautan
                    dan informasi yang dimasukkan sudah benar.
                </p>

            </div>

            <div class="ai-form-footer">

                <a class="ai-btn ai-outline" href="{{ route('admin.resources.index') }}">

                    Batal

                </a>

                @if ($editing)

                <button type="submit" class="ai-btn ai-danger" form="delete-resource">

                    Hapus Resource

                </button>

                @endif

                <button type="submit" class="ai-btn ai-primary">

                    {{ $editing
                    ? 'Simpan Perubahan'
                    : 'Simpan Resource' }}

                </button>

            </div>

        </form>

        @if ($editing)

        <form id="delete-resource" method="POST" action="{{ route('admin.resources.destroy', $resource) }}" x-on:submit="$store.ui.confirmForm($event, {
                    type: 'danger',
                    title: 'Hapus resource?',
                    message: 'Resource akan dihapus secara permanen dari katalog.',
                    confirmText: 'Hapus Resource',
                    cancelText: 'Batal'
                })">

            @csrf
            @method('DELETE')

        </form>

        @endif

    </div>

</section>

@endsection