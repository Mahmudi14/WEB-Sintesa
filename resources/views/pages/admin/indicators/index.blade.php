@extends('pages.layout.admin')
@section('title', 'Indikator Strategis')
@section('content')
<section class="ai-page" x-data="{}">
    <div class="ai-crumb"><span>Indikator Strategis</span></div>
    <header class="ai-hero"><div><p class="ai-kicker">Pengelolaan data statistik</p><h1>Indikator Strategis<span>.</span></h1><p>Kelola tabel dan data indikator statistik sosial.</p></div></header>
    <div class="ai-panel">
        @include('pages.admin.indicators._feedback')
        <div class="ai-toolbar ai-detail-toolbar">
            <form class="ai-db-filter" method="GET" action="{{ route('admin.indicators.index') }}">
                <input class="ai-select" type="search" name="q" value="{{ request('q') }}" placeholder="Cari indikator..." aria-label="Cari indikator">
                <select class="ai-select" name="category" aria-label="Kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>@endforeach</select>
                <select class="ai-select" name="status" aria-label="Status"><option value="">Semua status</option>@foreach(['draft'=>'Draft','published'=>'Dipublikasikan','archived'=>'Diarsipkan'] as $value=>$label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
                <button class="ai-btn ai-outline" type="submit">Filter</button>
            </form>
            <a class="ai-btn ai-primary" href="{{ route('admin.indicators.create') }}">Tambah Tabel</a>
        </div>
        <div class="ai-table-scroll"><table class="ai-table"><thead><tr><th>No.</th><th>Nama tabel</th><th>Kategori</th><th>Periode data</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
            @forelse($tables as $table)
            @php($range = $ranges[$table->id])
            <tr><td>{{ $tables->firstItem() + $loop->index }}</td><th scope="row">{{ $table->name }} <small>{{ $table->short }}</small></th><td>{{ $table->category }}</td><td>{{ !$range ? '—' : (count($range) === 1 ? $range[0] : min($range).'–'.max($range)) }}</td><td>{{ $table->archived ? 'Diarsipkan' : ($table->publication_count ? 'Dipublikasikan' : 'Draft') }}</td><td><a class="ai-btn ai-outline" href="{{ route('admin.indicators.show', $table) }}">Detail</a></td></tr>
            @empty<tr><td colspan="6">Belum ada tabel yang sesuai.</td></tr>@endforelse
        </tbody></table></div>
        <div class="ai-table-footer"><span>{{ $tables->total() }} tabel</span>{{ $tables->links() }}</div>
    </div>
</section>
@endsection
