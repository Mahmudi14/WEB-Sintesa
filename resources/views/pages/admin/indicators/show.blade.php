@extends('pages.layout.admin')
@section('title', 'Detail Tabel')
@section('content')
<section class="ai-page" x-data="adminIndicatorDetail(@js($indicator), @js($regions), @js($periods), @js($palette))">
    <div class="ai-crumb"><a href="{{ route('admin.indicators.index') }}">Indikator Strategis</a><span>/</span><span>Detail Tabel</span></div>
    <header class="ai-hero">
        <div><p class="ai-kicker" x-text="meta.category + ' / ' + meta.short"></p><h1><span class="ai-title-text" x-text="meta.name"></span><span>.</span></h1>
            <div class="ai-hero-meta"><span x-text="meta.unit === '%' ? 'Persen (%)' : meta.unit"></span><span>{{ count($indicator['series']) }} seri</span><span>2023–2025</span><span>{{ $indicator['status'] }}</span></div>
        </div>
    </header>
    <div class="ai-panel ai-detail-panel">
        <nav class="ai-tabs" aria-label="Bagian detail tabel">
            @foreach(['data'=>'Data Statistik','metadata'=>'Metadata','preview'=>'Preview'] as $key=>$label)
                <button type="button" x-on:click="switchTab('{{ $key }}')" x-bind:class="{'is-active': tab === '{{ $key }}'}" x-bind:aria-pressed="tab === '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </nav>
        <div class="ai-tab-body" x-show="tab === 'data'">
            <div class="ai-toolbar ai-detail-toolbar">
                <div class="ai-period"><label for="ai-year">Tahun</label><select id="ai-year" class="ai-select" x-model="year" x-bind:disabled="editing">@foreach(array_keys($periods) as $year)<option value="{{ $year }}">{{ $year }}</option>@endforeach</select></div>
                <div class="ai-toolbar-actions" x-show="!editing">
                    <button type="button" class="ai-btn ai-outline" x-on:click="notify('Download template akan diaktifkan pada tahap integrasi Excel.')"><x-icon name="download"/> Template Excel</button>
                    <button type="button" class="ai-btn ai-outline" x-on:click="beginEdit()">Edit Data</button>
                    <button type="button" class="ai-btn ai-primary" x-on:click="importOpen = !importOpen">Import Excel</button>
                </div>
                <span class="ai-edit-label" x-show="editing" x-cloak>Mode edit aktif</span>
            </div>
            <div class="ai-import" x-cloak x-show="importOpen && !editing">
                <div class="ai-section-head"><h2>Import Excel</h2><p>Pilih file .xlsx. Deteksi kolom dan validasi akan diaktifkan pada tahap backend.</p></div>
                <label class="ai-file-zone" x-on:dragover.prevent x-on:drop.prevent="selectFile($event.dataTransfer.files[0])">
                    <x-icon name="table"/><strong x-text="fileName || 'Pilih atau tarik file Excel ke sini'"></strong><span>Format .xlsx</span>
                    <input type="file" accept=".xlsx" x-on:change="selectFile($event.target.files[0])">
                </label>
                <div class="ai-form-footer"><button type="button" class="ai-btn ai-outline" x-on:click="importOpen = false; fileName = ''">Tutup</button><button type="button" class="ai-btn ai-primary" x-bind:disabled="!fileName" x-on:click="notify('File dipilih. Pembacaan isi Excel belum diimplementasikan.')">Preview Import</button></div>
            </div>
            <div class="ai-table-scroll">
                <table class="ai-table ai-value-table">
                    <thead><tr><th scope="col">No.</th><th scope="col">Wilayah</th>@foreach($indicator['series'] as $i=>$series)<th scope="col" class="ai-right"><span class="ai-series-dot" style="--ai-series: {{ $palette[$i % count($palette)] }}"></span>{{ $series }}</th>@endforeach</tr></thead>
                    <tbody>
                    @foreach($regions as $r=>$region)
                        <tr @class(['ai-province-row'=>$r===0])><td class="ai-muted">{{ $r+1 }}</td><th scope="row">{{ $region }}</th>
                            @foreach($indicator['series'] as $c=>$series)
                            <td class="ai-right" x-bind:class="{'ai-changed': editing && changed({{ $r }},{{ $c }})}">
                                <span x-show="!editing" x-text="format(rows[{{ $r }}][{{ $c }}])"></span>
                                <template x-if="editing"><input class="ai-cell-input" type="text" inputmode="decimal" aria-label="{{ $region }} - {{ $series }}" x-model="draft[{{ $r }}][{{ $c }}]" x-bind:aria-invalid="!valid(draft[{{ $r }}][{{ $c }}])"></template>
                            </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="ai-table-footer" x-show="!editing"><span>{{ count($regions) }} wilayah · {{ count($regions)*count($indicator['series']) }} nilai</span><button class="ai-text-btn" type="button" x-on:click="notify('Export Excel belum diaktifkan.')"><x-icon name="download"/> Export Excel</button></div>
            <div class="ai-edit-footer" x-cloak x-show="editing"><span x-text="`${changeCount} sel berubah`"></span><div class="ai-toolbar-actions"><button type="button" class="ai-btn ai-outline" x-on:click="cancelEdit()">Batal</button><button type="button" class="ai-btn ai-primary" x-bind:disabled="!changeCount || !allValid" x-on:click="saveEdit()">Simpan Perubahan</button></div></div>
            <div class="ai-publish" x-show="!editing"><span class="ai-muted">Publikasi data periode terpilih</span><button type="button" class="ai-btn ai-outline" x-on:click="requestAction('publish')">Publikasikan</button></div>
        </div>
        <div class="ai-tab-body" x-cloak x-show="tab === 'metadata'">
            <div class="ai-section-head ai-flex"><div><h2>Informasi Tabel</h2><p>Identitas indikator strategis.</p></div><button type="button" class="ai-btn ai-outline" x-show="!metadataEditing" x-on:click="beginMetadata()">Edit Metadata</button></div>
            <div x-show="!metadataEditing" class="ai-metadata">
                @foreach(['name'=>'Nama tabel','short'=>'Singkatan','category'=>'Kategori','unit'=>'Satuan','source'=>'Sumber data','description'=>'Deskripsi / definisi'] as $key=>$label)
                <div><span>{{ $label }}</span><strong x-text="meta.{{ $key }} || '—'"></strong></div>
                @endforeach
                <div><span>Seri data (otomatis)</span><strong>{{ implode(', ', $indicator['series']) }}</strong></div>
            </div>
            <form x-cloak x-show="metadataEditing" x-on:submit.prevent="saveMetadata()">
                <div class="ai-form-grid">
                    <label class="ai-field ai-span"><span>Nama tabel *</span><input required x-model="metaDraft.name"></label>
                    <label class="ai-field"><span>Singkatan *</span><input required x-model="metaDraft.short"></label>
                    <label class="ai-field"><span>Kategori *</span><select required x-model="metaDraft.category">@foreach($categories as $category)<option>{{ $category }}</option>@endforeach</select></label>
                    <label class="ai-field"><span>Satuan *</span><select required x-model="metaDraft.unit">@foreach($units as $unit)<option>{{ $unit }}</option>@endforeach</select></label>
                    <label class="ai-field"><span>Sumber data *</span><input required x-model="metaDraft.source"></label>
                    <label class="ai-field ai-span"><span>Deskripsi / definisi</span><textarea rows="3" x-model="metaDraft.description"></textarea></label>
                </div>
                <div class="ai-form-footer"><button type="button" class="ai-btn ai-outline" x-on:click="metadataEditing = false">Batal</button><button type="submit" class="ai-btn ai-primary">Simpan Metadata</button></div>
            </form>
            <div class="ai-publish" x-show="!metadataEditing"><span class="ai-muted">Pengelolaan tabel</span><div class="ai-toolbar-actions"><button type="button" class="ai-btn ai-outline" x-on:click="requestAction('archive')">Arsipkan</button><button type="button" class="ai-btn ai-danger" x-on:click="requestAction('delete')">Hapus Tabel</button></div></div>
        </div>
        <div class="ai-tab-body" x-cloak x-show="tab === 'preview'">
            <div class="ai-section-head ai-flex"><div><h2>Preview Indikator</h2><p>Visualisasi otomatis berdasarkan nilai statistik.</p></div><select class="ai-select" x-model="year" aria-label="Tahun preview">@foreach(array_keys($periods) as $year)<option value="{{ $year }}">{{ $year }}</option>@endforeach</select></div>
            <article class="ai-preview">
                <p class="ai-preview-category" x-text="meta.category"></p><h3 x-text="meta.name"></h3>
                <div class="ai-preview-province"><p>Provinsi Sulawesi Barat · <span x-text="year"></span></p>
                    <div class="ai-preview-series">
                    @foreach($indicator['series'] as $c=>$series)
                        <div><strong><span x-text="format(rows[0][{{ $c }}])"></span><small x-text="meta.unit"></small></strong><span><i class="ai-series-dot" style="--ai-series: {{ $palette[$c % count($palette)] }}"></i>{{ $series }}</span></div>
                    @endforeach
                    </div>
                </div>
                @foreach(array_slice($regions,1) as $r=>$region)
                    <div class="ai-preview-row"><span>{{ $region }}</span><div class="ai-preview-bars">
                        @foreach($indicator['series'] as $c=>$series)
                        <div class="ai-bar-line"><div class="ai-bar-track"><div class="ai-bar-fill" style="--ai-series: {{ $palette[$c % count($palette)] }}" x-bind:style="{width: barWidth(rows[{{ $r+1 }}][{{ $c }}]) + '%'}"></div></div><span x-text="format(rows[{{ $r+1 }}][{{ $c }}])"></span></div>
                        @endforeach
                    </div></div>
                @endforeach
                <div class="ai-preview-source">Sumber: <span x-text="meta.source"></span></div>
            </article>
        </div>
        <p class="ai-inline-note" x-cloak x-show="notice" x-text="notice" role="status"></p>
    </div>
    <p class="ai-demo-note">Pratinjau antarmuka · Data contoh. Perubahan hanya berlaku sementara pada halaman ini.</p>
</section>
@endsection
