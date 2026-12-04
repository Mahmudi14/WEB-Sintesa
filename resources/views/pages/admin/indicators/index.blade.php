@extends('pages.layout.admin')
@section('title', 'Indikator Strategis')
@section('content')
<section class="ai-page" x-data="adminIndicatorIndex(@js($tables))">
    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan data statistik</p>
            <h1>Indikator Strategis<span>.</span></h1>
            <p>Kelola tabel indikator statistik sosial Sulawesi Barat.</p>
        </div>
        <div class="ai-hero-count"><strong>{{ str_pad(count($tables), 2, '0', STR_PAD_LEFT) }}</strong><span>Total tabel</span></div>
    </header>
    <div class="ai-panel">
        <div class="ai-toolbar">
            <label class="ai-search"><x-icon name="search"/><input type="search" x-model="query" placeholder="Cari nama tabel..." aria-label="Cari nama tabel"></label>
            <select class="ai-select" x-model="category" aria-label="Filter kategori">
                <option value="">Semua kategori</option>
                @foreach($categories as $category)<option>{{ $category }}</option>@endforeach
            </select>
            <select class="ai-select" x-model="status" aria-label="Filter status">
                <option value="">Semua status</option>
                @foreach(['Terbit','Draft','Belum Ada Data','Diarsipkan'] as $status)<option>{{ $status }}</option>@endforeach
            </select>
            <a class="ai-btn ai-primary" href="{{ route('admin.indicators.create') }}"><span aria-hidden="true">+</span> Tambah Tabel</a>
        </div>
        <div class="ai-table-scroll">
            <table class="ai-table ai-index-table">
                <thead><tr><th scope="col">No.</th><th scope="col">Nama Tabel</th><th scope="col">Kategori</th><th scope="col">Periode</th><th scope="col">Status</th><th scope="col" class="ai-center">Aksi</th></tr></thead>
                <tbody>
                    @foreach($tables as $table)
                    <tr x-show="matches(@js($table['id']))">
                        <td class="ai-muted" x-text="number(@js($table['id']))">{{ $loop->iteration }}</td>
                        <td><strong class="ai-table-name">{{ $table['name'] }}</strong><small class="ai-table-code">{{ $table['short'] }}</small></td>
                        <td>{{ $table['category'] }}</td><td class="ai-nowrap">2023–2025</td>
                        <td><span class="ai-status" data-status="{{ $table['status'] }}">{{ $table['status'] }}</span></td>
                        <td class="ai-center"><a class="ai-btn ai-outline ai-small" href="{{ route('admin.indicators.show', $table['id']) }}">Detail</a></td>
                    </tr>
                    @endforeach
                    <tr x-cloak x-show="filtered.length === 0"><td colspan="6" class="ai-empty">Tidak ada tabel yang sesuai dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="ai-table-footer"><span x-text="`Menampilkan ${filtered.length} dari ${tables.length} tabel`">Menampilkan {{ count($tables) }} tabel</span><span class="ai-page-number">1</span></div>
    </div>
    <p class="ai-demo-note">Pratinjau antarmuka · Data contoh, bukan statistik resmi.</p>
</section>
@endsection
