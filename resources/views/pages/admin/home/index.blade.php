@extends('pages.layout.admin')

@section('title', 'Pengaturan Beranda')

@section('content')

@php
$sections = [
'show_featured' => [
'model' => 'showFeatured',
'label' => 'Indikator Unggulan',
'description' => 'Ringkasan nilai indikator strategis.',
],
'show_chart' => [
'model' => 'showChart',
'label' => 'Grafik Tren Indikator',
'description' => 'Perkembangan indikator antarwaktu.',
],
'show_modules' => [
'model' => 'showModules',
'label' => 'Ruang Eksplorasi',
'description' => 'Akses cepat menuju seluruh modul.',
],
'show_calendar' => [
'model' => 'showCalendar',
'label' => 'Agenda Mendatang',
'description' => 'Agenda kegiatan yang akan berlangsung.',
],
'show_phenomena' => [
'model' => 'showPhenomena',
'label' => 'Fenomena Terbaru',
'description' => 'Catatan fenomena sosial terbaru.',
],
'show_resources' => [
'model' => 'showResources',
'label' => 'Resources Terbaru',
'description' => 'Sumber data yang terakhir ditambahkan.',
],
];

$formSettings = $settings;

foreach ($sections as $name => $section) {
$formSettings[$name] = (bool) old(
$name,
$settings[$name]
);
}

$formSettings['chart_years'] = (int) old(
'chart_years',
$settings['chart_years']
);

$submitted = old('_settings') === '1';
@endphp

<section class="ai-page ai-create-page hm-admin-page" x-data="homeSettings" data-home-settings="{{ json_encode([
        'settings' => $formSettings,
        'catalog' => $catalog,
        'featured' => old(
            'featured',
            $submitted ? [] : $featured
        ),
        'charts' => old(
            'charts',
            $submitted ? [] : $charts
        ),
        'defaultSeries' => old(
            'default_series_id',
            $defaultSeries
        ),
    ], JSON_THROW_ON_ERROR) }}">

    <div class="ai-crumb">

        <span>Pengaturan</span>

        <x-icon name="chevron-right" />

        <span>Beranda</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan tampilan portal
            </p>

            <h1>Pengaturan Beranda<span>.</span></h1>

            <p>
                Kelola indikator unggulan, grafik tren,
                dan informasi yang ditampilkan pada beranda.
            </p>

        </div>

        <a class="ai-btn ai-outline" href="{{ route('beranda') }}" target="_blank" rel="noopener noreferrer">

            <x-icon name="home" />

            Lihat Beranda

        </a>

    </header>

    <div class="ai-panel ai-form-panel">

        <x-admin.feedback notice="home_notice" :inline="[
        ...array_keys($sections),
        'featured',
        'featured.*',
        'charts',
        'charts.*',
        'default_series_id',
        'chart_years',
    ]" />

        <form method="POST" action="{{ route('admin.home.update') }}" x-cloak>

            @csrf
            @method('PATCH')

            <input type="hidden" name="_settings" value="1">

            <div class="ai-section-head">

                <h2>Visibilitas Beranda</h2>

                <p>
                    Pilih bagian yang ingin ditampilkan pada portal.
                </p>

            </div>

            <div class="hm-visibility-grid">

                @foreach ($sections as $name => $section)

                <div class="hm-visibility">

                    <input type="hidden" name="{{ $name }}" x-bind:value="{{ $section['model'] }} ? '1' : '0'">

                    <label class="hm-visibility-label">

                        <input type="checkbox" x-model="{{ $section['model'] }}">

                        <span>

                            <strong>
                                {{ $section['label'] }}
                            </strong>

                            <small>
                                {{ $section['description'] }}
                            </small>

                        </span>

                    </label>
                    <x-ui.field-error :field="$name" />
                </div>

                @endforeach

            </div>

            <template x-for="group in groups" x-bind:key="group.type">

                <section class="hm-admin-section">

                    <div class="ai-section-head ai-flex">

                        <div>

                            <h2 x-text="group.title"></h2>

                            <p x-text="group.description"></p>

                        </div>

                        <button type="button" class="ai-btn ai-outline" x-on:click="addRow(group.type)" x-bind:disabled="
                                group.rows.length >= group.limit
                                || catalog.length === 0
                            ">

                            + Tambah Indikator

                        </button>

                    </div>

                    <div class="hm-section-info">

                        <span x-text="`${group.rows.length} dari ${group.limit} pilihan`"></span>

                        <span x-show="!group.enabled">
                            Bagian ini tidak ditampilkan pada portal.
                        </span>

                    </div>

                    <div class="ai-inline-note" x-show="catalog.length === 0">

                        Belum ada indikator terpublikasi
                        yang memiliki data Provinsi Sulawesi Barat.

                    </div>

                    <div class="hm-empty" x-show="catalog.length > 0 && group.rows.length === 0">

                        Belum ada indikator yang dipilih.

                    </div>

                    <div x-cloak x-show="group.type === 'featured'">

                        <x-ui.field-error :field="[
        'featured',
        'featured.*',
    ]" />

                    </div>

                    <div x-cloak x-show="group.type === 'charts'">

                        <x-ui.field-error :field="[
        'charts',
        'charts.*',
    ]" />

                    </div>
                    <div class="hm-selection-list">

                        <template x-for="(row, index) in group.rows" x-bind:key="row.key">

                            <div class="hm-selection">

                                <div class="hm-selection-head">

                                    <strong x-text="
                                        (group.type === 'featured'
                                            ? 'Card '
                                            : 'Grafik ')
                                        + (index + 1)
                                    "></strong>

                                    <div class="hm-row-actions">

                                        <button type="button" class="hm-icon-button" aria-label="Pindahkan ke atas"
                                            x-on:click="
                                                moveRow(group.type, index, -1)
                                            " x-bind:disabled="index === 0">

                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                aria-hidden="true">

                                                <path d="M12 19V5m-6 6 6-6 6 6" />

                                            </svg>

                                        </button>

                                        <button type="button" class="hm-icon-button" aria-label="Pindahkan ke bawah"
                                            x-on:click="
                                                moveRow(group.type, index, 1)
                                            " x-bind:disabled="
                                                index === group.rows.length - 1
                                            ">

                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                aria-hidden="true">

                                                <path d="M12 5v14m-6-6 6 6 6-6" />

                                            </svg>

                                        </button>

                                        <button type="button" class="hm-icon-button hm-remove"
                                            aria-label="Hapus pilihan" x-on:click="
                                                removeRow(group.type, index)
                                            ">

                                            <x-icon name="close" />

                                        </button>

                                    </div>

                                </div>

                                <input type="hidden" x-bind:name="
                                        `${group.type}[${index}][series_id]`
                                    " x-bind:value="row.series_id">

                                <div class="ai-form-grid">

                                    <div class="ai-field ai-field-dropdown">

                                        <span>Indikator *</span>

                                        <x-stat-dropdown options="indicatorOptions" value="row.indicator_id"
                                            select="(value => setIndicator(group.type, row, value))"
                                            label="Pilih indikator" initial="Pilih indikator" />

                                    </div>

                                    <div class="ai-field ai-field-dropdown">

                                        <span>Seri Data *</span>

                                        <x-stat-dropdown options="seriesOptions(group.type, row)" value="row.series_id"
                                            select="(value => setSeries(group.type, row, value))"
                                            label="Pilih seri data" initial="Pilih seri data" />

                                    </div>

                                    <label class="ai-field ai-span">

                                        <span>Judul Tampilan</span>

                                        <input type="text" maxlength="255" x-model="row.label" x-bind:name="
                                                `${group.type}[${index}][label]`
                                            " placeholder="Gunakan nama indikator">

                                        <small class="ai-field-hint">
                                            Opsional. Kosongkan untuk menggunakan
                                            nama indikator.
                                        </small>

                                    </label>

                                </div>

                                <div class="hm-selection-value" x-show="findSeries(row.series_id)">

                                    <span>Data terbaru</span>

                                    <strong x-text="[
                                        findSeries(row.series_id)?.formatted_value,
                                        findSeries(row.series_id)?.unit
                                    ].filter(Boolean).join(' ')"></strong>

                                    <small x-text="
                                        findSeries(row.series_id)?.period_label
                                    "></small>

                                </div>

                            </div>

                        </template>

                    </div>

                </section>

            </template>

            <section class="hm-admin-section">

                <div class="ai-section-head">

                    <h2>Pengaturan Grafik</h2>

                    <p>
                        Atur pilihan awal grafik tren
                        dan rentang tahun yang ditampilkan.
                    </p>

                </div>

                <div class="ai-form-grid">

                    <div class="ai-field ai-field-dropdown">

                        <span>Grafik Default</span>

                        <input type="hidden" name="default_series_id" x-bind:value="defaultSeries">

                        <x-stat-dropdown options="defaultOptions" value="defaultSeries" select="setDefault"
                            label="Grafik default" initial="Pilih grafik default" />

                        <x-ui.field-error field="default_series_id" />

                    </div>

                    <div class="ai-field ai-field-dropdown">

                        <span>Rentang Tahun</span>

                        <input type="hidden" name="chart_years" x-bind:value="chartYears">

                        <x-stat-dropdown options="chartYearOptions" value="chartYears" select="setChartYears"
                            label="Rentang tahun grafik" initial="5 tahun terakhir" :calendar="true" />
                        <x-ui.field-error field="chart_years" />

                    </div>

                    <label class="ai-field">

                        <span>Jenis Grafik</span>

                        <input type="text" value="Line Chart" disabled>

                    </label>

                    <label class="ai-field">

                        <span>Wilayah</span>

                        <input type="text" value="Provinsi Sulawesi Barat" disabled>

                    </label>

                </div>

            </section>

            <section class="hm-admin-section">

                <div class="ai-section-head">

                    <h2>Preview Beranda</h2>

                    <p>
                        Pratinjau indikator unggulan dan grafik
                        sebelum pengaturan disimpan.
                    </p>

                </div>

                <div class="hm-preview-grid" x-show="previewFeatured.length > 0">

                    <template x-for="item in previewFeatured" x-bind:key="item.id">

                        <article class="hm-preview-card">

                            <div class="hm-preview-label">

                                <span x-text="item.label"></span>

                                <x-icon name="indicator" />

                            </div>

                            <div class="hm-preview-value">

                                <strong x-text="item.formatted_value"></strong>

                                <small x-text="item.unit"></small>

                            </div>

                            <p x-text="
                                `${item.series_name} · ${item.period_label}`
                            "></p>

                        </article>

                    </template>

                </div>

                <div class="hm-preview-chart" x-show="previewTrend" x-effect="renderPreview(previewTrend)">

                    <div class="hm-preview-chart-head">

                        <strong x-text="
                            previewTrend?.label ?? ''
                        "></strong>

                        <small x-text="
                            previewTrend?.series_name ?? ''
                        "></small>

                    </div>

                    <div class="hb-chart-canvas" x-ref="canvas" role="img" aria-label="Preview grafik tren indikator">

                    </div>

                    <p class="text-red-600" x-show="chartError" x-text="chartError">

                    </p>

                </div>

                <div class="hm-empty" x-show="
                        previewFeatured.length === 0
                        && !previewTrend
                    ">

                    Pilih indikator untuk menampilkan preview.

                </div>

            </section>

            <div class="ai-form-footer">

                <a class="ai-btn ai-outline" href="{{ route('admin.home.index') }}">

                    Reset Perubahan

                </a>

                <button type="submit" class="ai-btn ai-primary">

                    Simpan Pengaturan

                </button>

            </div>

        </form>

        <noscript>

            <p class="ai-inline-note">
                Aktifkan JavaScript untuk mengatur beranda.
            </p>

        </noscript>

    </div>

</section>

@endsection