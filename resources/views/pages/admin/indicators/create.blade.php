@extends('pages.layout.admin')
@section('title', 'Tambah Tabel')
@section('content')
<section class="ai-page ai-create-page" x-data="{}">
    <div class="ai-crumb"><a href="{{ route('admin.indicators.index') }}">Indikator Strategis</a><span>/</span><span>Tambah Tabel</span></div>
    <header class="ai-hero"><div><p class="ai-kicker">Pengelolaan data statistik</p><h1>Tambah Tabel<span>.</span></h1><p>Lengkapi identitas tabel indikator strategis baru.</p></div></header>
    <form class="ai-panel ai-form-panel" method="POST" action="{{ route('admin.indicators.store') }}">
        @csrf
        <div class="ai-section-head"><h2>Informasi Tabel</h2><p>Kolom bertanda * wajib diisi.</p></div>
        @include('pages.admin.indicators._feedback')
        @include('pages.admin.indicators._metadata-fields')
        <div class="ai-form-footer"><a href="{{ route('admin.indicators.index') }}" class="ai-btn ai-outline">Batal</a><button type="submit" class="ai-btn ai-primary">Simpan Tabel</button></div>
    </form>
</section>
@endsection
