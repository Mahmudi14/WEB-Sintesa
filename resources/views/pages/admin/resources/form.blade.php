@extends('pages.layout.admin')

@section('title', $resource ? 'Detail Resource' : 'Tambah Resource')

@section('content')

@php
$editing = $resource !== null;

$title = $editing
? 'Detail Resource'
: 'Tambah Resource';

$submitted = old('_manual') === '1';

$readOnly = $editing
&& !request()->boolean('edit')
&& !$submitted;

$mode = !$editing && !$submitted && (
request()->query('mode') === 'excel'
|| $errors->has('file')
) ? 'excel' : 'manual';
@endphp

@if ($readOnly)

<x-admin.record-detail module="Data &amp; Resources" :title="$resource->title"
    :index-url="route('admin.resources.index')" :edit-url="route('admin.resources.show', [
        'resource' => $resource->id,
        'edit' => 1,
    ])" notice="resource_notice" :fields="[
        [
            'label' => 'Nama Resource',
            'value' => $resource->title,
            'full' => true,
        ],
        [
            'label' => 'Deskripsi',
            'value' => $resource->description,
            'full' => true,
        ],
        [
            'label' => 'Kategori',
            'value' => $resource->category,
        ],
        [
            'label' => 'Tahun',
            'value' => $resource->year,
        ],
        [
            'label' => 'Nama Sumber',
            'value' => $resource->source_name,
            'full' => true,
        ],
        [
            'label' => 'URL Resource',
            'value' => $resource->url,
            'full' => true,
        ],
    ]" :links="[
        [
            'name' => 'Kunjungi Resource',
            'url' => $resource->url,
        ],
    ]" />

@else

<section class="ai-page ai-create-page" x-data="{ mode: @js($mode) }">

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

        <x-admin.feedback notice="resource_notice" :inline="$mode === 'excel'
        ? ['file']
        : [
            'title',
            'description',
            'category',
            'year',
            'source_name',
            'url',
        ]" />

        @unless ($editing)

        <nav class="ai-tabs rs-admin-tabs" aria-label="Metode input resource">

            <button type="button" class="ai-db-tab" x-bind:class="{ 'is-active': mode === 'manual' }"
                x-bind:aria-pressed="mode === 'manual'" x-on:click="mode = 'manual'">

                Input Manual

            </button>

            <button type="button" class="ai-db-tab" x-bind:class="{ 'is-active': mode === 'excel' }"
                x-bind:aria-pressed="mode === 'excel'" x-on:click="mode = 'excel'">

                Import Excel

            </button>

        </nav>

        @endunless

        <div x-show="mode === 'manual'" @if ($mode==='excel' ) x-cloak @endif>

            <form method="POST" action="{{ $editing
                    ? route('admin.resources.update', $resource)
                    : route('admin.resources.store') }}">

                @csrf

                @if ($editing)
                @method('PATCH')
                @endif

                <input type="hidden" name="_manual" value="1">

                <div class="ai-section-head">

                    <h2>Informasi Resource</h2>

                    <p>
                        Lengkapi informasi resource.
                        Kolom bertanda * wajib diisi.
                    </p>

                </div>

                <div class="ai-form-grid">

                    <label class="ai-field ai-span">

                        <span>Judul Resource *</span>

                        <input type="text" name="title" maxlength="255" value="{{ old('title', $resource?->title) }}"
                            placeholder="Masukkan judul resource" required>

                        <x-ui.field-error :field="'title'" />

                    </label>

                    <label class="ai-field ai-span">

                        <span>Deskripsi *</span>

                        <textarea name="description" maxlength="10000" rows="5"
                            placeholder="Jelaskan isi dan kegunaan resource"
                            required>{{ old('description', $resource?->description) }}</textarea>

                        <x-ui.field-error :field="'description'" />

                    </label>


                    @php
                    $selected = old('category', $resource?->category) ?? '';

                    $selected = is_string($selected) ? $selected : '';

                    $options = [
                    [
                    'value' => '',
                    'label' => 'Pilih kategori',
                    ],

                    ...array_map(
                    fn ($category) => [
                    'value' => $category,
                    'label' => $category,
                    ],
                    array_keys($categories)
                    ),
                    ];

                    $initial = collect($options)
                    ->firstWhere('value', $selected)['label']
                    ?? 'Pilih kategori';
                    @endphp

                    <div class="ai-field ai-field-dropdown" x-data="{
        options: @js($options),
        selected: @js($selected),
        invalid: false,

        choose(value) {
            this.selected = value;
            this.$refs.native.value = value;
            this.invalid = false;
        }
    }">

                        <label for="resource-category">
                            Kategori *
                        </label>

                        <select class="ai-native-select" id="resource-category" name="category" x-ref="native"
                            x-model="selected" tabindex="-1" required x-on:invalid.prevent="
            invalid = true;
            $el.closest('.ai-field')
                .querySelector('.st-trigger')
                .focus();
        ">

                            @foreach ($options as $option)

                            <option value="{{ $option['value'] }}" @selected($selected===$option['value'])>

                                {{ $option['label'] }}

                            </option>

                            @endforeach

                        </select>

                        <x-stat-dropdown options="options" value="selected" select="choose" label="Kategori"
                            :initial="$initial" />

                        <small class="text-red-600" x-cloak x-show="invalid">

                            Kategori wajib dipilih.

                        </small>

                        <x-ui.field-error :field="'category'" />

                    </div>


                    <label class="ai-field">

                        <span>Tahun *</span>

                        <input type="number" name="year" min="1900" max="2100"
                            value="{{ old('year', $resource?->year ?? now('Asia/Makassar')->year) }}" required>

                        <x-ui.field-error :field="'year'" />

                    </label>

                </div>

                <section class="rs-admin-section">

                    <div class="ai-section-head">

                        <h2>Sumber Informasi *</h2>

                        <p>
                            Cantumkan nama sumber informasi
                            beserta URL resource.
                        </p>

                    </div>

                    <div class="ai-form-grid">

                        <label class="ai-field ai-span">

                            <span>Nama Sumber *</span>

                            <input type="text" name="source_name" maxlength="255"
                                value="{{ old('source_name', $resource?->source_name) }}"
                                placeholder="Contoh: BPS Provinsi Sulawesi Barat" required>

                            <x-ui.field-error :field="'source_name'" />

                        </label>

                        <label class="ai-field ai-span">

                            <span>URL Resource *</span>

                            <input type="url" name="url" maxlength="2048" value="{{ old('url', $resource?->url) }}"
                                placeholder="https://..." required>

                            <x-ui.field-error :field="'url'" />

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

            <form id="delete-resource" method="POST" action="{{ route('admin.resources.destroy', $resource) }}"
                x-on:submit="$store.ui.confirmForm($event, {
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

        @unless ($editing)

        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.resources.import.preview') }}"
            x-data="excelUpload" x-show="mode === 'excel'" x-cloak>

            @csrf

            <div class="ai-section-head">

                <h2>Import Resources</h2>

                <p>
                    Tambahkan beberapa resource sekaligus
                    menggunakan file Excel.
                </p>

            </div>

            @if ($hasPreview ?? false)

            <div class="ai-inline-note rs-preview-notice">

                <span>
                    Masih terdapat preview import yang aktif.
                </span>

                <a class="ai-text-btn" href="{{ route('admin.resources.import.show') }}">

                    Lanjutkan Preview

                    <x-icon name="chevron-right" />

                </a>

            </div>

            @endif

            <div class="ai-template-box">

                <div class="ai-template-info">

                    <div class="ai-template-icon">
                        <x-icon name="table" />
                    </div>

                    <div>

                        <strong>Template Excel</strong>

                        <p>
                            Unduh template dan isi data resource
                            sesuai format yang tersedia.
                        </p>

                    </div>

                </div>

                <div class="ai-template-actions">

                    <a class="ai-btn ai-outline" href="{{ route('admin.resources.template') }}">

                        <x-icon name="download" />

                        Download Template

                    </a>

                </div>

            </div>

            <x-admin.excel-upload description="Gunakan template yang telah diisi dengan daftar resource." :max-mb="4" />

            <div class="ai-inline-note">

                <strong>Ketentuan file Excel</strong>

                <ul class="ai-import-rules">

                    <li>
                        Gunakan satu sheet dengan enam kolom
                        sesuai template.
                    </li>

                    <li>
                        Satu baris mewakili satu resource.
                        Maksimal 1.000 baris data.
                    </li>

                    <li>
                        Header dan urutan kolom tidak boleh diubah.
                    </li>

                    <li>
                        Seluruh kolom wajib diisi.
                    </li>

                    <li>
                        Kategori yang tersedia:
                        {{ implode(', ', array_keys($categories)) }}.
                    </li>

                    <li>
                        Gunakan tahun antara 1900 sampai 2100.
                    </li>

                    <li>
                        URL harus menggunakan HTTP atau HTTPS.
                    </li>

                    <li>
                        Jangan menggunakan rumus atau merge cell.
                    </li>

                    <li>
                        Data duplikat akan dilewati saat import.
                    </li>

                </ul>

            </div>

            <div class="ai-form-footer">

                <a class="ai-btn ai-outline" href="{{ route('admin.resources.index') }}">

                    Batal

                </a>

                <button type="submit" class="ai-btn ai-primary" x-bind:disabled="!fileName">

                    Preview Data

                </button>

            </div>

        </form>

        @endunless

        <noscript>

            <p class="ai-inline-note">
                Aktifkan JavaScript untuk mengelola resource.
            </p>

        </noscript>

    </div>

</section>
@endif

@endsection