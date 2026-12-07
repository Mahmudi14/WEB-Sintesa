@extends('pages.layout.admin')
@section('title', 'Detail Tabel')
@section('content')
@php
    $fmt = static fn($v) => $v === null ? '—' : number_format((float)$v, max(2, strlen(rtrim(explode('.', (string)$v, 2)[1] ?? '', '0'))), ',', '.');
    $status = $indicator->archived ? 'Diarsipkan' : ($publishedYears ? 'Dipublikasikan' : 'Draft');
    $url = filter_var($indicator->spreadsheet_url, FILTER_VALIDATE_URL) && parse_url($indicator->spreadsheet_url, PHP_URL_SCHEME) === 'https' ? $indicator->spreadsheet_url : null;
@endphp
<section class="ai-page" x-data="{ editing: false, metadataEditing: false, importOpen: false, confirmAction(form, title, message, type) { const ui = this.$store?.ui; if (!ui?.ask) { this.$refs.feedback.textContent = 'UI Feedback SINTESA belum tersedia. Tindakan dibatalkan.'; return; } ui.ask({ title, message, type, confirmText: 'Lanjutkan', onConfirm: () => form.submit() }); } }">
    <div class="ai-crumb"><a href="{{ route('admin.indicators.index') }}">Indikator Strategis</a><span>/</span><span>Detail Tabel</span></div>
    <header class="ai-hero"><div><p class="ai-kicker">{{ $indicator->category }} / {{ $indicator->short }}</p><h1><span class="ai-title-text">{{ $indicator->name }}</span><span>.</span></h1><div class="ai-hero-meta"><span>{{ $indicator->unit === '%' ? 'Persen (%)' : $indicator->unit }}</span><span>{{ count($series) }} seri</span><span>{{ $years ? min($years).'–'.max($years) : 'Belum ada data' }}</span><span>{{ $status }}</span></div></div></header>
    <div class="ai-panel ai-detail-panel">
        <nav class="ai-tabs" aria-label="Bagian detail tabel">
            @foreach(['data'=>'Data Statistik','metadata'=>'Metadata','preview'=>'Preview'] as $key=>$label)
                <a class="ai-db-tab {{ $tab === $key ? 'is-active' : '' }}" href="{{ route('admin.indicators.show', ['indicator'=>$indicator,'tab'=>$key,'year'=>$year]) }}" @if($tab === $key) aria-current="page" @endif x-on:click="if(editing || metadataEditing) { $event.preventDefault(); $store.ui?.warning?.('Simpan atau batalkan perubahan terlebih dahulu.'); }">{{ $label }}</a>
            @endforeach
        </nav>
        @include('pages.admin.indicators._feedback')
        <p class="ai-inline-note" x-ref="feedback" role="status"></p>
        @if($tab === 'data')
        <div class="ai-tab-body">
            <div class="ai-toolbar ai-detail-toolbar">
                <form class="ai-period" method="GET" action="{{ route('admin.indicators.show',$indicator) }}"><label for="ai-year">Tahun</label><input class="ai-select" id="ai-year" name="year" type="number" min="1900" max="2100" value="{{ $year }}" required x-bind:disabled="editing"><button type="submit" class="ai-btn ai-outline" x-bind:disabled="editing">Tampilkan</button></form>
                <div class="ai-toolbar-actions" x-show="!editing">
                    <a class="ai-btn ai-outline" href="{{ route('admin.indicators.template',['indicator'=>$indicator,'year'=>$year]) }}"><x-icon name="download"/> Template Excel</a>
                    @if(in_array($year,$years,true))<button type="button" class="ai-btn ai-outline" x-on:click="editing = true; importOpen = false">Edit Data</button>@endif
                    <button type="button" class="ai-btn ai-primary" x-on:click="importOpen = !importOpen">Import Excel</button>
                </div>
            </div>
            <div class="ai-import" x-cloak x-show="importOpen && !editing">
                <div class="ai-section-head"><h2>Import Excel</h2><p>Gunakan satu sheet. Header: Wilayah, Tahun, dan nama seri. Isi ketujuh wilayah untuk setiap tahun.</p></div>
                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.indicators.import.preview',$indicator) }}">
                    @csrf
                    <label class="ai-field"><span>File Excel (.xlsx)</span><input type="file" name="file" accept=".xlsx" required></label>
                    <div class="ai-form-footer"><button type="button" class="ai-btn ai-outline" x-on:click="importOpen = false">Tutup</button><button class="ai-btn ai-primary" type="submit">Preview Import</button></div>
                </form>
            </div>
            @if($preview)
            <div class="ai-import" x-show="!editing">
                <div class="ai-section-head"><h2>Preview Import</h2><p>{{ count($preview['data']) }} tahun · {{ count($preview['columns']) }} seri · {{ $preview['overwrites'] }} sel lama akan berubah. Nilai kosong berarti tidak tersedia.</p></div>
                <div class="ai-table-scroll ai-db-import-preview"><table class="ai-table"><thead><tr><th>Tahun</th><th>Wilayah</th>@foreach($preview['columns'] as $s)<th class="ai-right">{{ $s['name'] }}</th>@endforeach</tr></thead><tbody>
                    @foreach($preview['data'] as $y=>$rows)@foreach($regions as $r)<tr><td>{{ $y }}</td><th scope="row">{{ $r->name }}</th>@foreach($preview['columns'] as $s)<td class="ai-right">{{ $fmt($rows[$r->id][$s['key']] ?? null) }}</td>@endforeach</tr>@endforeach @endforeach
                </tbody></table></div>
                <form method="POST" action="{{ route('admin.indicators.import.commit',$indicator) }}">@csrf<input type="hidden" name="revision" value="{{ $indicator->revision }}"><input type="hidden" name="token" value="{{ $preview['token'] }}">
                    @if($preview['new'])<label class="ai-db-check"><input type="checkbox" name="approve_series" value="1" required> Setujui seri baru: {{ implode(', ',array_column($preview['new'],'name')) }}</label>@endif
                    @if($preview['overwrites'])<label class="ai-db-check"><input type="checkbox" name="approve_overwrite" value="1" required> Setujui perubahan {{ $preview['overwrites'] }} sel lama.</label>@endif
                    <div class="ai-form-footer"><button class="ai-btn ai-primary" type="submit">Simpan Import</button></div>
                </form>
                <form method="POST" action="{{ route('admin.indicators.import.cancel',$indicator) }}">@csrf<button class="ai-btn ai-outline" type="submit">Batalkan Import</button></form>
            </div>
            @endif
            @if(in_array($year,$years,true))
                <form method="POST" action="{{ route('admin.indicators.values',$indicator) }}">
                    @csrf @method('PATCH')<input type="hidden" name="revision" value="{{ $indicator->revision }}"><input type="hidden" name="year" value="{{ $year }}">
                    <div class="ai-table-scroll"><table class="ai-table ai-value-table"><thead><tr><th>No.</th><th>Wilayah</th>@foreach($series as $s)<th class="ai-right"><span class="ai-series-dot" style="--ai-series: {{ $s->color }}"></span>{{ $s->name }}</th>@endforeach</tr></thead><tbody>
                    @foreach($regions as $i=>$r)<tr @class(['ai-province-row'=>$r->is_province])><td>{{ $i+1 }}</td><th scope="row">{{ $r->name }}</th>@foreach($series as $s)
                        @php($value = $cells[$r->id][$s->id] ?? null)
                        <td class="ai-right"><span x-show="!editing">{{ $fmt($value) }}</span><input x-cloak x-show="editing" x-bind:disabled="!editing" class="ai-cell-input" type="text" inputmode="decimal" maxlength="22" name="cells[{{ $r->id }}][{{ $s->id }}]" value="{{ $value }}" aria-label="{{ $r->name }} - {{ $s->name }}" x-on:input="$el.closest('td').classList.toggle('ai-changed', $el.value !== $el.defaultValue)"></td>
                    @endforeach</tr>@endforeach
                    </tbody></table></div>
                    <div class="ai-edit-footer" x-cloak x-show="editing"><span>Mode edit aktif</span><div class="ai-toolbar-actions"><button type="button" class="ai-btn ai-outline" x-on:click="$el.form.reset(); $el.form.querySelectorAll('.ai-changed').forEach(c => c.classList.remove('ai-changed')); editing = false">Batal</button><button type="submit" class="ai-btn ai-primary">Simpan Perubahan</button></div></div>
                </form>
                <div class="ai-table-footer" x-show="!editing"><span>{{ count($regions) }} wilayah · {{ count($regions)*count($series) }} sel</span><a class="ai-text-btn" href="{{ route('admin.indicators.export',['indicator'=>$indicator,'year'=>$year]) }}"><x-icon name="download"/> Export Excel</a></div>
                <div class="ai-publish" x-show="!editing"><span class="ai-muted">{{ in_array($year,$publishedYears,true) ? 'Sudah pernah dipublikasikan. Publikasi ulang menerapkan perubahan.' : 'Data periode ini belum dipublikasikan.' }}</span>
                    <form method="POST" action="{{ route('admin.indicators.publish',$indicator) }}" x-on:submit.prevent="confirmAction($el, 'Publikasikan data?', 'Data draft tahun terpilih akan menggantikan publikasi periode ini.', 'info')">@csrf<input type="hidden" name="revision" value="{{ $indicator->revision }}"><input type="hidden" name="year" value="{{ $year }}"><button class="ai-btn ai-primary" type="submit" @disabled($indicator->archived)>Publikasikan</button></form>
                </div>
            @else<div class="ai-inline-note">Belum ada data tahun {{ $year }}. Unduh template dan import file Excel untuk mulai mengisi.</div>@endif
        </div>
        @elseif($tab === 'metadata')
        <div class="ai-tab-body">
            <div class="ai-section-head ai-flex"><div><h2>Informasi Tabel</h2><p>Identitas indikator strategis.</p></div><button type="button" class="ai-btn ai-outline" x-show="!metadataEditing" x-on:click="metadataEditing = true">Edit Metadata</button></div>
            <div class="ai-metadata" x-show="!metadataEditing">
                @foreach(['name'=>'Nama tabel','short'=>'Singkatan','category'=>'Kategori','unit'=>'Satuan','source'=>'Sumber data','period'=>'Periode','description'=>'Deskripsi / definisi'] as $key=>$label)<div><span>{{ $label }}</span><strong>{{ $indicator->$key ?: '—' }}</strong></div>@endforeach
                <div><span>Seri data (otomatis)</span><strong>{{ implode(', ',array_column($series,'name')) ?: '—' }}</strong></div>
                <div class="ai-metadata-url"><span>Link Spreadsheet</span><div class="ai-db-url"><strong>{{ $url ?: 'Belum tersedia' }}</strong>@if($url)<a class="ai-btn ai-primary ai-db-link" href="{{ $url }}" target="_blank" rel="noopener noreferrer">Buka Link</a>@endif</div></div>
            </div>
            <form method="POST" action="{{ route('admin.indicators.update',$indicator) }}" x-cloak x-show="metadataEditing">@csrf @method('PATCH')<input type="hidden" name="revision" value="{{ $indicator->revision }}">
                @include('pages.admin.indicators._metadata-fields')
                <div class="ai-form-footer"><button type="button" class="ai-btn ai-outline" x-on:click="$el.form.reset(); metadataEditing = false">Batal</button><button class="ai-btn ai-primary" type="submit">Simpan Metadata</button></div>
            </form>
            <div class="ai-publish" x-show="!metadataEditing"><span class="ai-muted">Pengelolaan tabel</span><div class="ai-toolbar-actions">
                <form method="POST" action="{{ route('admin.indicators.archive',$indicator) }}" x-on:submit.prevent="confirmAction($el, 'Ubah status arsip?', 'Tabel yang diarsipkan tidak akan muncul di portal publik.', 'warning')">@csrf @method('PATCH')<input type="hidden" name="revision" value="{{ $indicator->revision }}"><input type="hidden" name="archived" value="{{ $indicator->archived ? 0 : 1 }}"><button class="ai-btn ai-outline" type="submit">{{ $indicator->archived ? 'Aktifkan Kembali' : 'Arsipkan' }}</button></form>
                <form method="POST" action="{{ route('admin.indicators.destroy',$indicator) }}" x-on:submit.prevent="confirmAction($el, 'Hapus tabel?', 'Metadata, nilai, seri, dan semua publikasi akan dihapus permanen.', 'danger')">@csrf @method('DELETE')<input type="hidden" name="revision" value="{{ $indicator->revision }}"><button class="ai-btn ai-danger" type="submit">Hapus Tabel</button></form>
            </div></div>
        </div>
        @else
        <div class="ai-tab-body">
            <div class="ai-section-head ai-flex"><div><h2>Preview Indikator</h2><p>Data draft yang tersimpan, bukan salinan publikasi.</p></div><form method="GET" action="{{ route('admin.indicators.show',$indicator) }}"><input type="hidden" name="tab" value="preview"><select class="ai-select" name="year" aria-label="Tahun preview" x-on:change="$el.form.submit()">@foreach($years ?: [$year] as $y)<option @selected($y===$year)>{{ $y }}</option>@endforeach</select></form></div>
            @if(in_array($year,$years,true))
            <article class="ai-preview"><p class="ai-preview-category">{{ $indicator->category }}</p><h3>{{ $indicator->name }}</h3>
                @foreach($regions as $r)
                    @if($r->is_province)<div class="ai-preview-province"><p>Provinsi Sulawesi Barat · {{ $year }}</p><div class="ai-preview-series">@foreach($series as $s)<div><strong>{{ $fmt($cells[$r->id][$s->id] ?? null) }}<small>{{ $indicator->unit }}</small></strong><span><i class="ai-series-dot" style="--ai-series: {{ $s->color }}"></i>{{ $s->name }}</span></div>@endforeach</div></div>
                    @else<div class="ai-preview-row"><span>{{ $r->name }}</span><div class="ai-preview-bars">@foreach($series as $s)@php($v=$cells[$r->id][$s->id]??null)<div class="ai-bar-line"><div class="ai-bar-track"><div class="ai-bar-fill" style="--ai-series: {{ $s->color }}; width: {{ max(0,min(100,(float)$v/$chartMax*100)) }}%"></div></div><span>{{ $fmt($v) }}</span></div>@endforeach</div></div>@endif
                @endforeach
                <footer class="ai-db-preview-footer"><div class="ai-preview-source">Sumber: {{ $indicator->source }}</div>@if($url)<a class="ai-btn ai-primary ai-db-link" href="{{ $url }}" target="_blank" rel="noopener noreferrer"><x-icon name="table"/> Lihat Data</a>@else<span class="ai-muted">Link Belum Tersedia</span>@endif</footer>
            </article>
            @else<p class="ai-inline-note">Belum ada data tahun ini.</p>@endif
        </div>
        @endif
    </div>
</section>
@endsection
