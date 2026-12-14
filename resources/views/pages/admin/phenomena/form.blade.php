@extends('pages.layout.admin')

@section('title', $phenomenon ? 'Detail Fenomena' : 'Tambah Fenomena')

@section('content')

@php
$editing = $phenomenon !== null;

$title = $editing
? 'Detail Fenomena'
: 'Tambah Fenomena';

$submitted = old('_manual') === '1';

$mode = !$editing && !$submitted && (
request()->query('mode') === 'excel'
|| $errors->has('file')
) ? 'excel' : 'manual';

$selectedRegions = array_map(
'intval',
(array) old(
'regions',
$submitted ? [] : ($record['region_ids'] ?? [])
)
);

$selectedCategories = (array) old(
'categories',
$submitted ? [] : ($record['categories'] ?? [])
);

$selectedMonths = array_map(
'intval',
(array) old(
'months',
$submitted ? [] : ($record['months'] ?? [])
)
);

$relevances = array_values((array) old(
'relevances',
$submitted ? [] : ($record['relevances'] ?? [])
));

$sources = array_values((array) old(
'sources',
$record['sources'] ?? []
));

if (!$sources) {
$sources = [
['name' => '', 'url' => ''],
];
}
@endphp

<section class="ai-page ai-create-page ph-admin-page" x-data="{
        mode: @js($mode),

        relevances: @js($relevances),
        sources: @js($sources),

        addRelevance() {
            if (this.relevances.length >= 30) return;

            this.relevances.push({
                indicator_name: '',
                direction: 'naik'
            });
        },

        removeRelevance(index) {
            this.relevances.splice(index, 1);
        },

        addSource() {
            if (this.sources.length >= 30) return;

            this.sources.push({
                name: '',
                url: ''
            });
        },

        removeSource(index) {
            if (this.sources.length > 1) {
                this.sources.splice(index, 1);
            }
        }
    }">

    <div class="ai-crumb">

        <a href="{{ route('admin.phenomena.index') }}">
            Fenomena
        </a>

        <x-icon name="chevron-right" />

        <span>{{ $title }}</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan fenomena sosial
            </p>

            <h1>{{ $title }}<span>.</span></h1>

            <p>
                {{ $record['title']
                ?? 'Tambahkan fenomena sebagai konteks pendukung analisis statistik.' }}
            </p>

        </div>

    </header>

    <div class="ai-panel ai-form-panel">

        <x-admin.feedback notice="phenomenon_notice" />

        @unless ($editing)

        <nav class="ai-tabs ph-admin-tabs" aria-label="Metode input fenomena">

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
                    ? route('admin.phenomena.update', $phenomenon)
                    : route('admin.phenomena.store') }}">

                @csrf

                @if ($editing)
                @method('PATCH')
                @endif

                <input type="hidden" name="_manual" value="1">

                <div class="ai-section-head">

                    <h2>Informasi Fenomena</h2>

                    <p>
                        Lengkapi informasi fenomena.
                        Kolom bertanda * wajib diisi.
                    </p>

                </div>

                <div class="ai-form-grid">

                    <label class="ai-field ai-span">

                        <span>Judul Fenomena *</span>

                        <input type="text" name="title" maxlength="255"
                            value="{{ old('title', $record['title'] ?? '') }}" placeholder="Masukkan judul fenomena"
                            required>

                        @error('title')
                        <small class="text-red-600">
                            {{ $message }}
                        </small>
                        @enderror

                    </label>

                    <label class="ai-field ai-span">

                        <span>Deskripsi *</span>

                        <textarea name="description" maxlength="10000" rows="5"
                            placeholder="Jelaskan fenomena yang terjadi"
                            required>{{ old('description', $record['description'] ?? '') }}</textarea>

                        @error('description')
                        <small class="text-red-600">
                            {{ $message }}
                        </small>
                        @enderror

                    </label>

                    <label class="ai-field">

                        <span>Tahun *</span>

                        <input type="number" name="year" min="1900" max="2100" value="{{ old(
                                'year',
                                $record['year'] ?? now('Asia/Makassar')->year
                            ) }}" required>

                        @error('year')
                        <small class="text-red-600">
                            {{ $message }}
                        </small>
                        @enderror

                    </label>

                </div>

                <section class="ph-admin-section">

                    <div class="ai-section-head">

                        <h2>Wilayah *</h2>

                        <p>Pilih satu atau beberapa wilayah.</p>

                    </div>

                    <div class="ph-choice-grid">

                        @foreach ($regions as $region)

                        <label class="ph-choice">

                            <input type="checkbox" name="regions[]" value="{{ $region->id }}" @checked(in_array( (int)
                                $region->id,
                            $selectedRegions,
                            true
                            ))>

                            <span>{{ $region->name }}</span>

                        </label>

                        @endforeach

                    </div>

                    @error('regions')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                    @error('regions.*')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                </section>

                <section class="ph-admin-section">

                    <div class="ai-section-head">

                        <h2>Kategori *</h2>

                        <p>Pilih satu atau beberapa kategori statistik.</p>

                    </div>

                    <div class="ph-choice-grid">

                        @foreach ($categories as $category)

                        <label class="ph-choice">

                            <input type="checkbox" name="categories[]" value="{{ $category }}" @checked(in_array(
                                $category, $selectedCategories, true ))>

                            <span>{{ $category }}</span>

                        </label>

                        @endforeach

                    </div>

                    @error('categories')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                    @error('categories.*')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                </section>

                <section class="ph-admin-section">

                    <div class="ai-section-head">

                        <h2>Bulan *</h2>

                        <p>Pilih bulan terjadinya fenomena.</p>

                    </div>

                    <div class="ph-choice-grid ph-month-grid">

                        @foreach ($months as $number => $label)

                        <label class="ph-choice">

                            <input type="checkbox" name="months[]" value="{{ $number }}" @checked(in_array( (int)
                                $number, $selectedMonths, true ))>

                            <span>{{ $label }}</span>

                        </label>

                        @endforeach

                    </div>

                    @error('months')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                    @error('months.*')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                </section>

                <section class="ph-admin-section">

                    <div class="ai-section-head ai-flex">

                        <div>

                            <h2>Relevansi terhadap Statistik</h2>

                            <p>
                                Opsional. Masukkan nama indikator
                                dan arah perubahannya.
                            </p>

                        </div>

                        <button type="button" class="ai-btn ai-outline" x-on:click="addRelevance()"
                            x-bind:disabled="relevances.length >= 30">

                            + Tambah Indikator

                        </button>

                    </div>

                    <div class="ai-inline-note" x-show="relevances.length === 0">

                        Belum ada relevansi statistik yang ditambahkan.

                    </div>

                    <div class="ph-repeater" x-cloak>

                        <template x-for="(item, index) in relevances" x-bind:key="index">

                            <div class="ph-repeater-row">

                                <label class="ai-field">

                                    <span>Nama Indikator</span>

                                    <input type="text" maxlength="255"
                                        placeholder="Contoh: Tingkat Pengangguran Terbuka (TPT)"
                                        x-model="item.indicator_name"
                                        x-bind:name="`relevances[${index}][indicator_name]`" required>

                                </label>

                                <label class="ai-field">

                                    <span>Arah Perubahan</span>

                                    <select x-model="item.direction" x-bind:name="`relevances[${index}][direction]`"
                                        required>

                                        @foreach ($directions as $value => $label)

                                        <option value="{{ $value }}">
                                            {{ $label }}
                                        </option>

                                        @endforeach

                                    </select>

                                </label>

                                <button type="button" class="ph-remove-btn" x-on:click="removeRelevance(index)"
                                    aria-label="Hapus indikator">

                                    <x-icon name="close" />

                                </button>

                            </div>

                        </template>

                    </div>

                    @error('relevances')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                    @error('relevances.*.indicator_name')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                    @error('relevances.*.direction')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                </section>

                <section class="ph-admin-section">

                    <div class="ai-section-head ai-flex">

                        <div>

                            <h2>Sumber Informasi *</h2>

                            <p>
                                Minimal satu sumber informasi
                                beserta URL wajib dicantumkan.
                            </p>

                        </div>

                        <button type="button" class="ai-btn ai-outline" x-on:click="addSource()"
                            x-bind:disabled="sources.length >= 30">

                            + Tambah Sumber

                        </button>

                    </div>

                    <div class="ph-repeater" x-cloak>

                        <template x-for="(item, index) in sources" x-bind:key="index">

                            <div class="ph-repeater-row ph-source-row">

                                <label class="ai-field">

                                    <span>Nama Sumber *</span>

                                    <input type="text" maxlength="255" placeholder="Masukkan nama sumber"
                                        x-model="item.name" x-bind:name="`sources[${index}][name]`" required>

                                </label>

                                <label class="ai-field">

                                    <span>URL Sumber *</span>

                                    <input type="url" maxlength="2048" placeholder="https://..." x-model="item.url"
                                        x-bind:name="`sources[${index}][url]`" required>

                                </label>

                                <button type="button" class="ph-remove-btn" x-on:click="removeSource(index)"
                                    x-bind:disabled="sources.length <= 1" aria-label="Hapus sumber">

                                    <x-icon name="close" />

                                </button>

                            </div>

                        </template>

                    </div>

                    @error('sources')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                    @error('sources.*.name')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                    @error('sources.*.url')
                    <small class="text-red-600">{{ $message }}</small>
                    @enderror

                </section>

                <div class="ai-form-footer">

                    <a class="ai-btn ai-outline" href="{{ route('admin.phenomena.index') }}">

                        Batal

                    </a>

                    @if ($editing)

                    <button type="submit" class="ai-btn ai-danger" form="delete-phenomenon">

                        Hapus Fenomena

                    </button>

                    @endif

                    <button type="submit" class="ai-btn ai-primary">

                        {{ $editing
                        ? 'Simpan Perubahan'
                        : 'Simpan Fenomena' }}

                    </button>

                </div>

            </form>

            @if ($editing)

            <form id="delete-phenomenon" method="POST" action="{{ route('admin.phenomena.destroy', $phenomenon) }}"
                x-on:submit="$store.ui.confirmForm($event, {
                    type: 'danger',
                    title: 'Hapus fenomena?',
                    message: 'Fenomena dan seluruh informasi terkait akan dihapus secara permanen.',
                    confirmText: 'Hapus Fenomena',
                    cancelText: 'Batal'
                })">

                @csrf
                @method('DELETE')

            </form>

            @endif

        </div>

        @unless ($editing)

        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.phenomena.import.preview') }}"
            x-data="excelUpload" x-show="mode === 'excel'" x-cloak>

            @csrf

            <div class="ai-section-head">

                <h2>Import Fenomena</h2>

                <p>
                    Tambahkan beberapa fenomena sekaligus
                    menggunakan file Excel.
                </p>

            </div>

            @if ($hasPreview ?? false)

            <div class="ai-inline-note ph-preview-notice">

                <span>
                    Masih terdapat preview import yang aktif.
                </span>

                <a class="ai-text-btn" href="{{ route('admin.phenomena.import.show') }}">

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
                            Unduh template dan isi data fenomena
                            sesuai format yang tersedia.
                        </p>

                    </div>

                </div>

                <div class="ai-template-actions">

                    <a class="ai-btn ai-outline" href="{{ route('admin.phenomena.template') }}">

                        <x-icon name="download" />

                        Download Template

                    </a>

                </div>

            </div>

            <x-admin.excel-upload description="Gunakan template yang telah diisi dengan daftar fenomena." :max-mb="4" />

            <div class="ai-inline-note">

                <strong>Ketentuan file Excel</strong>

                <ul class="ai-import-rules">

                    <li>
                        Gunakan satu sheet dengan delapan kolom
                        sesuai template.
                    </li>

                    <li>
                        Satu baris mewakili satu fenomena.
                        Maksimal 1.000 baris data.
                    </li>

                    <li>
                        Pisahkan wilayah dan kategori dengan
                        titik koma (;).
                    </li>

                    <li>
                        Gunakan angka 1–12 untuk bulan.
                        Contoh: 10; 11; 12.
                    </li>

                    <li>
                        Relevansi menggunakan format
                        Nama Indikator | Naik/Turun/Tetap.
                    </li>

                    <li>
                        Sumber menggunakan format
                        Nama Sumber | URL.
                    </li>

                    <li>
                        Gunakan Alt + Enter untuk menambahkan
                        relevansi atau sumber berikutnya
                        dalam satu sel.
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

                <a class="ai-btn ai-outline" href="{{ route('admin.phenomena.index') }}">

                    Batal

                </a>

                <button class="ai-btn ai-primary" type="submit" x-bind:disabled="!fileName">

                    Preview Data

                </button>

            </div>

        </form>

        @endunless

        <noscript>
            <p class="ai-inline-note">
                Aktifkan JavaScript untuk mengelola fenomena.
            </p>
        </noscript>

    </div>

</section>

@endsection

@push('styles')

<style>
    .ph-admin-tabs {
        padding: 0;
        margin-bottom: 22px;
    }

    .ph-admin-section {
        margin-top: 22px;
        padding-top: 20px;
        border-top: 1px solid var(--ai-line);
    }

    .ph-choice-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }

    .ph-choice {
        display: flex;
        align-items: center;
        gap: 9px;

        min-width: 0;
        padding: 11px 12px;

        background: #fafcfc;
        border: 1px solid var(--ai-line);
        border-radius: 8px;

        font-size: 12px;
        font-weight: 500;

        cursor: pointer;
    }

    .ph-choice:hover,
    .ph-choice:has(input:checked) {
        background: #edf4f4;
        border-color: var(--ai-teal);
    }

    .ph-choice input {
        flex-shrink: 0;

        width: 15px;
        height: 15px;
        margin: 0;

        accent-color: var(--ai-blue);
    }

    .ph-choice span {
        overflow-wrap: anywhere;
    }

    .ph-month-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .ph-repeater {
        display: grid;
        gap: 10px;
    }

    .ph-repeater-row {
        display: grid;

        grid-template-columns:
            minmax(0, 1fr) minmax(140px, .45fr) 38px;

        align-items: end;
        gap: 10px;

        padding: 12px;

        background: #fafcfc;
        border: 1px solid var(--ai-line);
        border-radius: 8px;
    }

    .ph-source-row {
        grid-template-columns:
            minmax(0, 1fr) minmax(0, 1.5fr) 38px;
    }

    .ph-remove-btn {
        display: grid;
        place-items: center;

        width: 38px;
        height: 38px;

        background: #fff;
        border: 1px solid #fecaca;
        border-radius: 8px;

        color: #b91c1c;

        cursor: pointer;
    }

    .ph-remove-btn:hover:not(:disabled) {
        background: #fef2f2;
    }

    .ph-remove-btn:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    .ph-preview-notice {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;

        margin-bottom: 16px;
    }

    @media (max-width: 768px) {

        .ph-choice-grid,
        .ph-month-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .ph-repeater-row,
        .ph-source-row {
            grid-template-columns: minmax(0, 1fr) 38px;
        }

        .ph-repeater-row .ai-field:first-child {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 480px) {
        .ph-choice-grid {
            grid-template-columns: 1fr;
        }

        .ph-month-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>

@endpush