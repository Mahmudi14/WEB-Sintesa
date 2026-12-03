@extends('pages.layout.app')
@section('title', 'Dashboard')
@section('content')
<section class="db-page" x-data="dashboardPage"
    data-dashboard="{{ json_encode(array_values($charts ?? []), JSON_THROW_ON_ERROR) }}"
    data-chart-colors="{{ json_encode(config('sintesa.chart_colors'), JSON_THROW_ON_ERROR) }}"
    x-on:fullscreenchange.document="fullscreenChanged()">
    <header class="db-heading">
        <p class="si-kicker"><span></span> Statistik sosial / Sulawesi Barat</p>
        <h1>Dashboard<span>.</span></h1>
        <p>Eksplorasi data dan dinamika sosial melalui visualisasi statistik.</p>
    </header>
    @if(count($charts ?? []))
    <div class="db-toolbar">
        <div class="db-filter"><label>Kategori statistik</label>
            <x-stat-dropdown options="categoryOptions" value="category" select="setCategory"
                label="Kategori statistik" />
        </div>
        <div class="db-filter db-filter-chart"><label>Visualisasi</label>
            <x-stat-dropdown options="chartOptions" value="chartId" select="setChart" label="Visualisasi" />
        </div>
        <div class="db-filter"><label>Wilayah</label>
            <x-stat-dropdown options="regionOptions" value="region" select="setRegion" label="Wilayah" />
        </div>
        <div class="db-filter db-filter-period" x-cloak x-show="yearOptions.length"><label>Tahun</label>
            <x-stat-dropdown options="yearOptions" value="year" select="setYear" label="Tahun" :calendar="true" />
        </div>
        <div class="db-filter db-filter-period" x-cloak x-show="isTrend"><label>Tahun awal</label>
            <x-stat-dropdown options="fromOptions" value="from" select="setFrom" label="Tahun awal" :calendar="true" />
        </div>
        <div class="db-filter db-filter-period" x-cloak x-show="isTrend"><label>Tahun akhir</label>
            <x-stat-dropdown options="toOptions" value="to" select="setTo" label="Tahun akhir" :calendar="true" />
        </div>
    </div>
    <div class="db-workspace-info">
        <div><i></i><strong x-text="charts.length">{{ count($charts) }}</strong> visualisasi tersedia</div>
        <span>Eksplorasi statistik sosial</span>
    </div>
    <section class="db-card" x-ref="card">
        <header class="db-card-header">
            <div class="db-chart-heading">
                <p class="db-chart-category" x-text="active?.category ?? ''"></p>
                <h2 x-text="active?.title ?? 'Visualisasi statistik'"></h2>
                <p x-text="subtitle"></p>
            </div>
            <div class="db-actions">
                <button type="button" class="db-icon-button" x-on:click="reset()" title="Reset filter"
                    aria-label="Reset filter">
                    <x-icon name="refresh" />
                </button>
                <button type="button" class="db-icon-button" x-on:click="toggleFullscreen()"
                    x-bind:title="fullscreen?'Keluar dari layar penuh':'Perbesar grafik'"
                    aria-label="Ubah mode layar penuh">
                    <x-icon name="maximize" />
                </button>
                <button type="button" class="db-icon-button" x-on:click="download()"
                    x-bind:disabled="loading || !!error || !prepared" title="Unduh grafik PNG"
                    aria-label="Unduh grafik PNG">
                    <x-icon name="download" />
                </button>
            </div>
        </header>
        <div class="db-chart-body">
            <p class="db-message" x-show="loading">Memuat visualisasi…</p>
            <p class="db-message" x-cloak x-show="error" x-text="error" role="alert"></p>
            <p class="db-message" x-cloak x-show="!loading && !error && !prepared">Data tidak tersedia untuk pilihan
                ini.</p>
            <div class="db-chart" x-ref="canvas" x-cloak x-show="!loading && !error && prepared" role="img"
                x-bind:aria-label="active?.title ?? 'Visualisasi statistik'"></div>
        </div>
        <footer class="db-card-footer">
            <div class="db-chart-meta"><span x-text="'Satuan: ' + (prepared?.unit ?? '—')"></span><i></i><span
                    x-text="'Periode: ' + (active?.period ?? '—')"></span></div>
            <button type="button" class="db-table-button" x-on:click="tableOpen = !tableOpen"
                x-bind:aria-expanded="tableOpen.toString()" aria-controls="db-table-panel">
                <x-icon name="table" /><span x-text="tableOpen ? 'Sembunyikan tabel data' : 'Lihat tabel data'">Lihat
                    tabel data</span>
            </button>
        </footer>
        <div class="db-table-panel" id="db-table-panel" x-cloak x-show="tableOpen && prepared">
            <table class="db-table">
                <thead>
                    <tr>
                        <th scope="col" x-text="tableHeading"></th><template
                            x-for="(item,i) in (prepared?.series ?? [])" x-bind:key="i">
                            <th scope="col" x-text="item.name + ' (' + prepared.unit + ')'"></th>
                        </template>
                    </tr>
                </thead>
                <tbody><template x-for="(label,index) in (prepared?.labels ?? [])" x-bind:key="index">
                        <tr>
                            <th scope="row" x-text="label"></th><template x-for="(item,i) in (prepared?.series ?? [])"
                                x-bind:key="i">
                                <td x-text="format(item.values[index])"></td>
                            </template>
                        </tr>
                    </template></tbody>
            </table>
        </div>
    </section>
    @else
    <div class="db-empty">
        <h2>Belum ada visualisasi</h2>
        <p>Visualisasi statistik belum tersedia.</p>
    </div>
    @endif
</section>
@endsection