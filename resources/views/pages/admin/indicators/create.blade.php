@extends('pages.layout.admin')
@section('title', 'Tambah Tabel')
@section('content')
<section class="ai-page ai-create-page" x-data="adminIndicatorDemo">
    <div class="ai-crumb"><a href="{{ route('admin.indicators.index') }}">Indikator
            Strategis</a><span>/</span><span>Tambah Tabel</span></div>
    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>
            <h1>Tambah Tabel<span>.</span></h1>
            <p>Lengkapi identitas tabel indikator strategis baru.</p>
        </div>
    </header>
    <form class="ai-panel ai-form-panel"
        x-on:submit.prevent="notify('Mode pratinjau: metadata belum disimpan ke database.')">
        <div class="ai-section-head">
            <h2>Informasi Tabel</h2>
            <p>Kolom bertanda * wajib diisi.</p>
        </div>
        <div class="ai-form-grid">
            <label class="ai-field ai-span"><span>Nama tabel *</span><input name="name" required maxlength="255"
                    placeholder="Masukkan nama tabel" autofocus></label>
            <label class="ai-field"><span>Singkatan *</span><input name="short" required maxlength="30"
                    placeholder="Contoh: TPT"></label>
            <label class="ai-field"><span>Kategori *</span><select name="category" required>
                    <option value="">Pilih kategori</option>@foreach($categories as $category)<option>{{ $category }}
                    </option>@endforeach
                </select></label>
            <label class="ai-field"><span>Satuan *</span><select name="unit" required>
                    <option value="">Pilih satuan</option>@foreach($units as $unit)<option value="{{ $unit }}">{{ $unit
                        === '%' ? 'Persen (%)' : $unit }}</option>@endforeach
                </select></label>
            <label class="ai-field"><span>Sumber data *</span><input name="source" required maxlength="255"
                    placeholder="Masukkan sumber data"></label>
            <label class="ai-field ai-span"><span>Deskripsi / definisi</span><textarea name="description" rows="4"
                    placeholder="Tuliskan penjelasan singkat mengenai indikator..."></textarea></label>
        </div>
        <div class="ai-form-footer"><a href="{{ route('admin.indicators.index') }}"
                class="ai-btn ai-outline">Batal</a><button type="submit" class="ai-btn ai-primary">Simpan Tabel</button>
        </div>
        <p class="ai-inline-note" x-cloak x-show="notice" x-text="notice" role="status"></p>
    </form>
    <p class="ai-demo-note">Pratinjau antarmuka · Penyimpanan metadata belum diaktifkan.</p>
</section>
@endsection