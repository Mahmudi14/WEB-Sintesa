@php
$metadataFields = [
'name' => 'Nama Tabel',
'short' => 'Singkatan',
'category' => 'Kategori',
'unit' => 'Satuan',
'source' => 'Sumber Data',
'description' => 'Deskripsi / Definisi',
];
@endphp

<div class="ai-tab-body">

    <div class="ai-section-head ai-flex">

        <div>
            <h2>Informasi Tabel</h2>
            <p>Identitas dan definisi indikator strategis.</p>
        </div>

        <button class="ai-btn ai-outline" type="button" x-show="!metadataEditing" x-on:click="metadataEditing = true">

            Edit Metadata

        </button>

    </div>

    <div class="ai-metadata" x-show="!metadataEditing">

        @foreach ($metadataFields as $key => $label)

        @php
        $value = $indicator->{$key};

        if ($key === 'unit' && $value === '%') {
        $value = 'Persen (%)';
        }
        @endphp

        <div>

            <span>{{ $label }}</span>

            <strong @class([ 'ai-metadata-description'=> $key === 'description',
                ])>
                {{ filled($value) ? $value : '—' }}
            </strong>

        </div>

        @endforeach

        <div class="ai-metadata-url">

            <span>Link Spreadsheet</span>

            <div class="ai-db-url">

                <strong>
                    {{ $hasSpreadsheet ? $spreadsheetUrl : 'Belum tersedia' }}
                </strong>

                @if ($hasSpreadsheet)

                <a class="ai-btn ai-primary ai-db-link" href="{{ $spreadsheetUrl }}" target="_blank"
                    rel="noopener noreferrer">

                    <x-icon name="table" />
                    Buka Link

                </a>

                @endif

            </div>

        </div>

        <div>

            <span>Status Publikasi</span>

            <div class="ai-metadata-status">
                <x-admin.status-badge :status="$status" />
            </div>

        </div>

    </div>

    <form method="POST" action="{{ route('admin.indicators.update', $indicator) }}" x-cloak x-show="metadataEditing">

        @csrf
        @method('PATCH')

        <input type="hidden" name="revision" value="{{ $indicator->revision }}">

        @if ($years)
        <div class="ai-inline-note">
            Satuan tidak dapat diubah setelah
            data statistik dimasukkan.
        </div>
        @endif

        @include('pages.admin.indicators._metadata-fields')

        <div class="ai-form-footer">

            <a class="ai-btn ai-outline" href="{{ route('admin.indicators.show', [
                    'indicator' => $indicator,
                    'tab' => 'metadata',
                    'year' => $year,
                ]) }}">

                Batal

            </a>

            <button class="ai-btn ai-primary" type="submit">
                Simpan Metadata
            </button>

        </div>

    </form>

    <div class="ai-publish" x-show="!metadataEditing">

        <span class="ai-muted">

            @if ($isPublished)

            Tabel telah tersedia pada portal publik.

            @elseif ($canPublish)

            Publikasikan tabel untuk menampilkan
            seluruh tahun data pada portal publik.

            @else

            Tambahkan nilai statistik sebelum
            mempublikasikan tabel.

            @endif

        </span>

        <div class="ai-toolbar-actions">

            @if ($isPublished)

            <form method="POST" action="{{ route('admin.indicators.archive', $indicator) }}" x-on:submit="$store.ui.confirmForm($event, {
                        type: 'warning',
                        title: 'Arsipkan tabel?',
                        message: 'Tabel tidak akan ditampilkan pada portal publik.',
                        confirmText: 'Arsipkan',
                        cancelText: 'Batal'
                    })">

                @csrf
                @method('PATCH')

                <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                <input type="hidden" name="archived" value="1">

                <button class="ai-btn ai-outline" type="submit">
                    Arsipkan
                </button>

            </form>

            @else

            <form method="POST" action="{{ route('admin.indicators.publish', $indicator) }}" x-on:submit="$store.ui.confirmForm($event, {
                        type: 'info',
                        title: 'Publikasikan tabel?',
                        message: 'Seluruh tahun data akan tersedia pada portal publik.',
                        confirmText: 'Publikasikan',
                        cancelText: 'Batal'
                    })">

                @csrf

                <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                <button class="ai-btn ai-primary" type="submit" @disabled(!$canPublish)>

                    Publikasikan

                </button>

            </form>

            @endif

            <form method="POST" action="{{ route('admin.indicators.destroy', $indicator) }}" x-on:submit="$store.ui.confirmForm($event, {
                    type: 'danger',
                    title: 'Hapus tabel?',
                    message: 'Metadata, seri, nilai statistik dan seluruh publikasi tabel ini akan dihapus permanen.',
                    confirmText: 'Hapus Tabel',
                    cancelText: 'Batal'
                })">

                @csrf
                @method('DELETE')

                <input type="hidden" name="revision" value="{{ $indicator->revision }}">

                <button class="ai-btn ai-danger" type="submit">
                    Hapus Tabel
                </button>

            </form>

        </div>

    </div>

</div>