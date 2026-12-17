@extends('pages.layout.admin')

@section('title', 'Pengaturan Beranda')

@section('content')

<section class="ai-page ai-create-page hm-admin-page" x-data="homeSettings"
    data-update-url="{{ route('admin.home.update') }}" data-preview-url="{{ route('admin.home.index') }}"
    data-csrf="{{ csrf_token() }}" data-home-settings="{{ json_encode([
        'settings' => $settings,
        'catalog' => $catalog,
        'dashboardCatalog' => $dashboardCatalog,
        'featured' => $featured,
        'charts' => $charts,
    ], JSON_THROW_ON_ERROR) }}">

    {{-- =================================================
    BREADCRUMB
    ================================================= --}}

    <div class="ai-crumb">

        <span>Pengaturan</span>

        <x-icon name="chevron-right" />

        <span>Beranda</span>

    </div>

    {{-- =================================================
    HEADER
    ================================================= --}}

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan konten portal
            </p>

            <h1>Pengaturan Beranda<span>.</span></h1>

            <p>
                Kelola indikator unggulan dan visualisasi
                statistik yang ditampilkan pada beranda.
            </p>

        </div>

        <a class="ai-btn ai-outline" href="{{ route('beranda') }}" target="_blank" rel="noopener noreferrer">

            <x-icon name="home" />

            Lihat Beranda

        </a>

    </header>

    <div class="ai-panel ai-form-panel hm-tabs-panel" x-cloak>

        {{-- =============================================
        TAB NAVIGATION
        ============================================= --}}

        <nav class="hm-tabs" role="tablist" aria-label="Pengaturan beranda" x-on:keydown.right.prevent="
                switchTab(
                    activeTab === 'featured'
                        ? 'charts'
                        : 'featured'
                );

                $nextTick(
                    () => $refs[activeTab + 'Tab'].focus()
                )
            " x-on:keydown.left.prevent="
                switchTab(
                    activeTab === 'featured'
                        ? 'charts'
                        : 'featured'
                );

                $nextTick(
                    () => $refs[activeTab + 'Tab'].focus()
                )
            " x-on:keydown.home.prevent="
                switchTab('featured');

                $nextTick(
                    () => $refs.featuredTab.focus()
                )
            " x-on:keydown.end.prevent="
                switchTab('charts');

                $nextTick(
                    () => $refs.chartsTab.focus()
                )
            ">

            @foreach ([
            'featured' => 'Indikator Unggulan',
            'charts' => 'Grafik Tren',
            ] as $type => $label)

            <button type="button" id="hm-tab-{{ $type }}" class="hm-tab" role="tab" x-ref="{{ $type }}Tab"
                aria-controls="hm-panel-{{ $type }}" x-bind:aria-selected="
                        activeTab === '{{ $type }}'
                            ? 'true'
                            : 'false'
                    " x-bind:tabindex="
                        activeTab === '{{ $type }}'
                            ? 0
                            : -1
                    " x-bind:class="{
                        'is-active': activeTab === '{{ $type }}'
                    }" x-on:click="switchTab('{{ $type }}')">

                @if ($type === 'featured')

                <x-icon name="indicator" />

                @else

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">

                    <path d="M3 3v18h18" />

                    <path d="m6 15 5-5 4 3 6-7" />

                </svg>

                @endif

                {{ $label }}

                <span class="hm-tab-dot" x-show="isDirty('{{ $type }}')" aria-label="Belum disimpan"
                    title="Ada perubahan belum disimpan"></span>

            </button>

            @endforeach

        </nav>

        {{-- =============================================
        TAB CONTENT
        ============================================= --}}

        @foreach ([
        'featured' => 'Indikator Unggulan',
        'charts' => 'Grafik Tren Statistik',
        ] as $type => $label)

        <section class="hm-tab-content" id="hm-panel-{{ $type }}" role="tabpanel" aria-labelledby="hm-tab-{{ $type }}"
            x-show="activeTab === '{{ $type }}'" x-cloak>

            {{-- =====================================
            SECTION HEADER
            ===================================== --}}

            <div class="ai-section-head hm-panel-heading">

                <div>

                    <h2>{{ $label }}</h2>

                    <p>

                        {{ $type === 'featured'
                        ? 'Pilih indikator strategis untuk ringkasan statistik beranda.'
                        : 'Pilih visualisasi tren dari Dashboard Statistik.'
                        }}

                    </p>

                </div>

                <span class="hm-count" x-text="
                            {{ $type }}.length
                            + ' dari '
                            + limit('{{ $type }}')
                            + ' pilihan'
                        "></span>

            </div>

            {{-- =====================================
            INFORMATION
            ===================================== --}}

            <p class="hm-note" x-show="
                        !settings.{{ $type === 'featured'
                            ? 'show_featured'
                            : 'show_chart'
                        }}
                    ">

                Bagian ini sedang tidak ditampilkan
                pada portal. Konten tetap dapat diatur.

            </p>

            <p class="hm-note" x-show="
                        {{ $type === 'featured'
                            ? 'catalog'
                            : 'dashboardCatalog'
                        }}.length === 0
                    ">

                Belum tersedia data yang terpublikasi.

            </p>

            {{-- =====================================
            SAVE FEEDBACK
            ===================================== --}}

            <div class="hm-feedback" role="status" x-show="messages.{{ $type }}" x-bind:class="
                        messages.{{ $type }}?.kind
                    " x-text="
                        messages.{{ $type }}?.text
                    "></div>

            <template x-for="(items, field) in errors.{{ $type }}" x-bind:key="field">

                <p class="hm-error" x-text="
                            Array.isArray(items)
                                ? items.join(' ')
                                : items
                        "></p>

            </template>

            {{-- =====================================
            CONTENT GRID
            ===================================== --}}

            <div class="{{ $type === 'featured'
                        ? 'hm-featured-grid'
                        : 'hm-dashboard-grid'
                    }}">

                <template x-for="(row, index) in {{ $type }}" x-bind:key="row.key">

                    <article class="hm-content-card" x-on:dragover.prevent x-on:drop.prevent="
                                dropRow('{{ $type }}', index)
                            ">

                        {{-- CARD HEADER --}}

                        <div class="hm-item-head">

                            <span class="hm-index" x-text="
                                        String(index + 1)
                                            .padStart(2, '0')
                                    "></span>

                            <span class="hm-item-caption">

                                {{ $type === 'featured'
                                ? 'Indikator'
                                : 'Grafik Dashboard'
                                }}

                            </span>

                            <button type="button" class="hm-icon-button hm-drag" title="Seret untuk mengatur urutan"
                                aria-label="Seret untuk mengatur urutan" x-bind:draggable="
                                        !pending.{{ $type }}
                                    " x-bind:disabled="
                                        pending.{{ $type }}
                                    " x-on:dragstart="
                                        startDrag(
                                            '{{ $type }}',
                                            index,
                                            $event
                                        )
                                    " x-on:dragend="dragItem = null">

                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">

                                    <circle cx="9" cy="5" r="1.5" />

                                    <circle cx="15" cy="5" r="1.5" />

                                    <circle cx="9" cy="12" r="1.5" />

                                    <circle cx="15" cy="12" r="1.5" />

                                    <circle cx="9" cy="19" r="1.5" />

                                    <circle cx="15" cy="19" r="1.5" />

                                </svg>

                            </button>

                        </div>

                        @if ($type === 'featured')

                        {{-- =====================
                        FEATURED CARD
                        ===================== --}}

                        <div class="hm-card-body">

                            <h3 x-text="featuredTitle(row)"></h3>

                            <div class="hm-card-value">

                                <strong x-text="
                                                findSeries(row.series_id)
                                                    ?.formatted_value
                                                    ?? '—'
                                            "></strong>

                                <small x-text="
                                                findSeries(row.series_id)
                                                    ?.unit
                                                    ?? ''
                                            "></small>

                            </div>

                            <p x-text="[
                                            findSeries(row.series_id)
                                                ?.series_name,

                                            findSeries(row.series_id)
                                                ?.period_label
                                        ].filter(Boolean).join(' · ')"></p>

                            <p class="hm-error" x-show="
                                            !findSeries(row.series_id)
                                        ">

                                Seri data tidak lagi tersedia.

                            </p>

                        </div>

                        @else

                        {{-- =====================
                        DASHBOARD CHART CARD
                        ===================== --}}

                        <div class="hm-card-body">

                            <span class="hm-category" x-text="
                                            findDataset(row.dataset_id)
                                                ?.category
                                                ?? ''
                                        "></span>

                            <h3 x-text="chartTitle(row)"></h3>

                            <p x-text="[
                                            row.preview?.region,

                                            row.preview?.dimension !== 'Tanpa dimensi'
                                                ? row.preview?.dimension
                                                : '',

                                            row.preview?.unit
                                        ].filter(Boolean).join(' · ')"></p>

                        </div>

                        {{-- LOADING STATE --}}

                        <div class="hm-chart-loading" x-show="row.loading">

                            Memuat grafik...

                        </div>

                        {{-- EMPTY / ERROR STATE --}}

                        <div class="hm-chart-loading" x-show="
                                        !row.loading
                                        && !row.preview
                                    ">

                            <p x-text="
                                            row.error
                                            || 'Grafik belum tersedia.'
                                        "></p>

                        </div>

                        {{-- CHART RENDERER --}}

                        <div class="hm-chart-wrapper" x-data="homeTrend" x-show="
                                        !row.loading
                                        && row.preview
                                    " x-effect="
                                        draw(
                                            activeTab === 'charts'
                                                ? row.preview
                                                : null
                                        )
                                    ">

                            <div class="hm-chart-canvas" x-ref="canvas" role="img" x-bind:aria-label="
                                            chartTitle(row)
                                        "></div>

                            <p class="hm-error" x-show="error" x-text="error"></p>

                        </div>

                        {{-- CHART METADATA --}}

                        <div class="hm-chart-meta">

                            <span>Line Chart</span>

                            <span x-text="yearRangeLabel(row)"></span>

                        </div>

                        @endif

                        {{-- =========================
                        CARD ACTIONS
                        ========================= --}}

                        <div class="hm-item-actions">

                            {{-- EDIT --}}

                            <button type="button" class="hm-edit-button" x-on:click="
                                        openEditor(
                                            '{{ $type }}',
                                            index
                                        )
                                    " x-bind:disabled="
                                        pending.{{ $type }}
                                    ">

                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                                    <path d="m16 4 4 4" />

                                    <path d="m4 20 4-1L21 6l-4-4L4 15z" />

                                </svg>

                                Edit {{ $type === 'featured'
                                ? 'Indikator'
                                : 'Grafik'
                                }}

                            </button>

                            <div class="hm-order-actions">

                                {{-- MOVE UP --}}

                                <button type="button" class="hm-icon-button" title="Pindahkan ke atas"
                                    aria-label="Pindahkan ke atas" x-on:click="
                                            moveRow(
                                                '{{ $type }}',
                                                index,
                                                -1
                                            )
                                        " x-bind:disabled="
                                            pending.{{ $type }}
                                            || index === 0
                                        ">

                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                                        <path d="M12 19V5m-6 6 6-6 6 6" />

                                    </svg>

                                </button>

                                {{-- MOVE DOWN --}}

                                <button type="button" class="hm-icon-button" title="Pindahkan ke bawah"
                                    aria-label="Pindahkan ke bawah" x-on:click="
                                            moveRow(
                                                '{{ $type }}',
                                                index,
                                                1
                                            )
                                        " x-bind:disabled="
                                            pending.{{ $type }}
                                            || index === {{ $type }}.length - 1
                                        ">

                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                                        <path d="M12 5v14m-6-6 6 6 6-6" />

                                    </svg>

                                </button>

                                {{-- DELETE --}}

                                <button type="button" class="hm-icon-button hm-remove" title="Hapus pilihan"
                                    aria-label="Hapus pilihan" x-on:click="
                                            removeRow(
                                                '{{ $type }}',
                                                index
                                            )
                                        " x-bind:disabled="
                                            pending.{{ $type }}
                                        ">

                                    <x-icon name="close" />

                                </button>

                            </div>

                        </div>

                    </article>

                </template>

                {{-- =================================
                ADD CARD
                ================================= --}}

                <button type="button" class="hm-add-card" x-show="
                            {{ $type }}.length
                            < limit('{{ $type }}')
                        " x-on:click="
                            openEditor('{{ $type }}')
                        " x-bind:disabled="
                            pending.{{ $type }}
                            || !ready
                            || !{{ $type === 'featured'
                                ? 'catalog'
                                : 'dashboardCatalog'
                            }}.length
                        ">

                    <span class="hm-add-icon" aria-hidden="true">

                        +

                    </span>

                    <strong>

                        Tambah {{ $type === 'featured'
                        ? 'Indikator'
                        : 'Grafik'
                        }}

                    </strong>

                    <small x-text="
                                (
                                    limit('{{ $type }}')
                                    - {{ $type }}.length
                                )
                                + ' slot tersedia'
                            "></small>

                </button>

            </div>

            {{-- HELPER TEXT --}}

            <p class="hm-helper">

                {{ $type === 'featured'
                ? 'Urutan card mengikuti urutan indikator pada beranda. Seret atau gunakan tombol naik dan turun untuk
                mengatur posisi.'
                : 'Maksimal dua grafik dari Dashboard Statistik. Grafik ditampilkan berdampingan pada desktop dan
                tersusun vertikal pada perangkat mobile.'
                }}

            </p>

            {{-- =====================================
            INDEPENDENT SAVE FOOTER
            ===================================== --}}

            <footer class="hm-tab-footer">

                <div class="hm-save-status" aria-live="polite">

                    <span class="hm-status-dot" x-bind:class="{
                                'is-dirty': isDirty('{{ $type }}')
                            }"></span>

                    <span x-text="
                                pending.{{ $type }}
                                    ? 'Menyimpan pengaturan...'
                                    : (
                                        isDirty('{{ $type }}')
                                            ? 'Ada perubahan belum disimpan'
                                            : 'Tidak ada perubahan'
                                    )
                            "></span>

                </div>

                <div class="hm-footer-actions">

                    <button type="button" class="ai-btn ai-outline" x-on:click="
                                resetTab('{{ $type }}')
                            " x-bind:disabled="
                                !isDirty('{{ $type }}')
                                || pending.{{ $type }}
                            ">

                        Reset Perubahan

                    </button>

                    <button type="button" class="ai-btn ai-primary" x-on:click="
                                saveTab('{{ $type }}')
                            " x-bind:disabled="
                                !isDirty('{{ $type }}')
                                || pending.{{ $type }}
                            " x-text="
                                pending.{{ $type }}
                                    ? 'Menyimpan...'
                                    : '{{ $type === 'featured'
                                        ? 'Simpan Indikator'
                                        : 'Simpan Grafik'
                                    }}'
                            "></button>

                </div>

            </footer>

        </section>

        @endforeach

    </div>

    {{-- =================================================
    EDITOR MODAL
    ================================================= --}}

    <dialog class="hm-editor" x-ref="editorDialog" aria-labelledby="hm-editor-title" x-on:cancel.prevent="closeEditor()"
        x-on:click="
            if ($event.target === $el) {
                closeEditor()
            }
        ">

        <template x-if="editor">

            <form class="hm-editor-body" x-on:submit.prevent="applyEditor()">

                {{-- =====================================
                MODAL HEADER
                ===================================== --}}

                <header class="hm-editor-head">

                    <div>

                        <h2 id="hm-editor-title" x-text="
                                (editor.isNew ? 'Tambah ' : 'Edit ')
                                + (
                                    editor.type === 'featured'
                                        ? 'Indikator'
                                        : 'Grafik Dashboard'
                                )
                            "></h2>

                        <p x-text="
                                editor.type === 'featured'
                                    ? 'Pilih indikator strategis dan seri data.'
                                    : 'Pilih dataset dashboard dan konfigurasi grafik.'
                            "></p>

                    </div>

                    <button type="button" class="hm-icon-button" aria-label="Tutup modal" title="Tutup modal"
                        x-on:click="closeEditor()">

                        <x-icon name="close" />

                    </button>

                </header>

                <div class="hm-editor-fields">

                    {{-- =================================
                    FEATURED EDITOR
                    ================================= --}}

                    <template x-if="editor.type === 'featured'">

                        <div class="hm-editor-group">

                            {{-- INDICATOR --}}

                            <div class="ai-field ai-field-dropdown">

                                <span>Indikator *</span>

                                <x-stat-dropdown options="indicatorOptions" value="editor.row.indicator_id"
                                    select="setIndicator" label="Pilih indikator" initial="Pilih indikator" />

                            </div>

                            {{-- SERIES --}}

                            <div class="ai-field ai-field-dropdown">

                                <span>Seri Data *</span>

                                <div x-bind:inert="
                                        !editor.row.indicator_id
                                    ">

                                    <x-stat-dropdown options="editorSeriesOptions" value="editor.row.series_id"
                                        select="setSeries" label="Pilih seri data" initial="Pilih seri data" />

                                </div>

                                <small class="ai-field-hint" x-show="
                                        !editor.row.indicator_id
                                    ">

                                    Pilih indikator terlebih dahulu.

                                </small>

                            </div>

                        </div>

                    </template>

                    {{-- =================================
                    DASHBOARD CHART EDITOR
                    ================================= --}}

                    <template x-if="editor.type === 'charts'">

                        <div class="hm-editor-group">

                            {{-- CATEGORY --}}

                            <div class="ai-field ai-field-dropdown">

                                <span>Kategori Dashboard *</span>

                                <x-stat-dropdown options="categoryOptions" value="editor.category" select="setCategory"
                                    label="Pilih kategori" initial="Pilih kategori" />

                            </div>

                            {{-- DATASET --}}

                            <div class="ai-field ai-field-dropdown">

                                <span>Dataset *</span>

                                <div x-bind:inert="
                                        !editor.category
                                    ">

                                    <x-stat-dropdown options="datasetOptions" value="editor.row.dataset_id"
                                        select="setDataset" label="Pilih dataset" initial="Pilih dataset" />

                                </div>

                                <small class="ai-field-hint" x-show="!editor.category">

                                    Pilih kategori dashboard terlebih dahulu.

                                </small>

                            </div>

                            {{-- DIMENSION --}}

                            <div class="ai-field ai-field-dropdown" x-show="
                                    editor.dimensions.length > 1
                                ">

                                <span>Dimensi Statistik *</span>

                                <div x-bind:inert="editor.loading">

                                    <x-stat-dropdown options="editor.dimensions" value="editor.row.dimension_key"
                                        select="setDimension" label="Pilih dimensi" initial="Pilih dimensi" />

                                </div>

                            </div>

                            {{-- REGION --}}

                            <div class="ai-field ai-field-dropdown" x-show="
                                    editor.regions.length > 0
                                ">

                                <span>Wilayah *</span>

                                <div x-bind:inert="editor.loading">

                                    <x-stat-dropdown options="editor.regions" value="editor.row.region_id"
                                        select="setRegion" label="Pilih wilayah" initial="Pilih wilayah" />

                                </div>

                            </div>

                            {{-- DYNAMIC YEAR RANGE --}}

                            <div class="hm-year-section" x-show="editor.row.dataset_id">

                                <div class="hm-year-heading">

                                    <span>Rentang Tahun *</span>

                                    <button type="button" class="hm-year-reset" x-on:click="useAllYears()"
                                        x-bind:disabled="
                editor.loading
                || !editor.years.length
            ">
                                        Semua tahun
                                    </button>

                                </div>

                                <div class="hm-year-grid">

                                    <div class="ai-field ai-field-dropdown">

                                        <span>Tahun Awal</span>

                                        <div x-bind:inert="
                    editor.loading
                    || !editor.years.length
                ">

                                            <x-stat-dropdown options="startYearOptions" value="editor.row.start_year"
                                                select="setStartYear" label="Tahun awal" initial="Pilih tahun awal"
                                                :calendar="true" />

                                        </div>

                                    </div>

                                    <div class="ai-field ai-field-dropdown">

                                        <span>Tahun Akhir</span>

                                        <div x-bind:inert="
                    editor.loading
                    || !editor.years.length
                ">

                                            <x-stat-dropdown options="endYearOptions" value="editor.row.end_year"
                                                select="setEndYear" label="Tahun akhir" initial="Pilih tahun akhir"
                                                :calendar="true" />

                                        </div>

                                    </div>

                                </div>

                                <p class="hm-year-hint" x-show="editor.years.length > 0">

                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        aria-hidden="true">

                                        <circle cx="12" cy="12" r="9" />

                                        <path d="M12 11v5" />

                                        <path d="M12 7h.01" />

                                    </svg>

                                    <span x-text="
                'Data tersedia: '
                + availableYearRange
                + ' ('
                + editor.years.length
                + ' tahun)'
            "></span>

                                </p>

                                <p class="hm-year-hint" x-show="
            !editor.loading
            && !editor.years.length
        ">

                                    Belum tersedia tahun data untuk pilihan ini.

                                </p>

                            </div>

                        </div>

                    </template>

                    {{-- =================================
                    CUSTOM DISPLAY TITLE
                    ================================= --}}

                    <label class="ai-field">

                        <span>

                            Judul Tampilan

                            <small>(opsional)</small>

                        </span>

                        <input type="text" maxlength="255" x-model="editor.row.label" placeholder="Gunakan judul asli">

                        <small class="ai-field-hint">

                            Kosongkan untuk menggunakan
                            nama indikator atau dataset asli.

                        </small>

                    </label>

                    {{-- =================================
                    FEATURED PREVIEW
                    ================================= --}}

                    <template x-if="
                            editor.type === 'featured'
                            && findSeries(editor.row.series_id)
                        ">

                        <div class="hm-editor-preview">

                            <span class="hm-category">

                                Pratinjau indikator

                            </span>

                            <strong x-text="
                                    featuredTitle(editor.row)
                                "></strong>

                            <div class="hm-card-value">

                                <strong x-text="
                                        findSeries(editor.row.series_id)
                                            ?.formatted_value
                                            ?? '—'
                                    "></strong>

                                <small x-text="
                                        findSeries(editor.row.series_id)
                                            ?.unit
                                            ?? ''
                                    "></small>

                            </div>

                            <small x-text="[
                                    findSeries(editor.row.series_id)
                                        ?.series_name,

                                    findSeries(editor.row.series_id)
                                        ?.period_label
                                ].filter(Boolean).join(' · ')"></small>

                        </div>

                    </template>

                    {{-- =================================
                    DASHBOARD CHART PREVIEW
                    ================================= --}}

                    <template x-if="editor.type === 'charts'">

                        <div class="hm-editor-preview">

                            <span class="hm-category">

                                Pratinjau grafik

                            </span>

                            {{-- LOADING --}}

                            <p class="hm-chart-loading" x-show="editor.loading">

                                Memuat data dashboard...

                            </p>

                            {{-- EMPTY STATE --}}

                            <p class="hm-helper" x-show="
                                    !editor.loading
                                    && !editor.preview
                                    && !editor.error
                                ">

                                Pilih dataset yang memiliki data
                                perkembangan antarwaktu.

                            </p>

                            {{-- CHART --}}

                            <div x-show="
                                    !editor.loading
                                    && editor.preview
                                " x-data="homeTrend" x-effect="
                                    draw(editor?.preview ?? null)
                                ">

                                <strong x-text="
                                        chartTitle(editor.row)
                                    "></strong>

                                <p class="hm-helper" x-text="[
                                        editor.preview?.region,
                                        editor.preview?.unit
                                    ].filter(Boolean).join(' · ')"></p>

                                <div class="hm-chart-canvas" x-ref="canvas" role="img"
                                    aria-label="Pratinjau grafik dashboard"></div>

                                <p class="hm-error" x-show="error" x-text="error"></p>

                            </div>

                        </div>

                    </template>

                    {{-- MODAL ERROR --}}

                    <p class="hm-error" role="alert" x-show="editor.error" x-text="editor.error"></p>

                </div>

                {{-- =====================================
                MODAL FOOTER
                ===================================== --}}

                <footer class="hm-editor-footer">

                    <button type="button" class="ai-btn ai-outline" x-on:click="closeEditor()">

                        Batal

                    </button>

                    <button type="submit" class="ai-btn ai-primary" x-bind:disabled="
                            editor.loading
                            || (
                                editor.type === 'charts'
                                && !editor.preview
                            )
                            || (
                                editor.type === 'featured'
                                && !editor.row.series_id
                            )
                        ">

                        Terapkan Perubahan

                    </button>

                </footer>

            </form>

        </template>

    </dialog>

    {{-- =================================================
    JAVASCRIPT FALLBACK
    ================================================= --}}

    <noscript>

        <p class="ai-inline-note">

            Aktifkan JavaScript untuk mengatur beranda.

        </p>

    </noscript>

</section>

@endsection