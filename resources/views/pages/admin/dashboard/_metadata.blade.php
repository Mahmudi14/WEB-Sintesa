@php
$spreadsheetUrl = trim($dataset->spreadsheet_url ?? '');

$hasSpreadsheet = filter_var($spreadsheetUrl, FILTER_VALIDATE_URL)
&& strtolower(parse_url($spreadsheetUrl, PHP_URL_SCHEME) ?? '') === 'https';

$isPublished = !$dataset->archived && $dataset->published_at !== null;

$editMetadata = !$dataset->archived && (
request()->boolean('edit')
|| $errors->hasAny([
'name',
'category',
'unit',
])
);

$status = $dataset->archived
? 'Diarsipkan'
: ($isPublished ? 'Terbit' : 'Draft');

$metadataFields = [
'name' => 'Nama Dataset',
'category' => 'Kategori',
'unit' => 'Satuan',
'source' => 'Sumber Data',
'description' => 'Deskripsi / Definisi',
];

$needsRestore = $dataset->archived && !$canPublish;
@endphp

<div class="ai-tab-body" x-data="{ editing: @js($editMetadata) }">

    <div class="ai-section-head ai-flex">

        <div>
            <h2>Informasi Dataset</h2>
            <p>Identitas dan definisi dataset statistik.</p>
        </div>

        @unless ($dataset->archived)
        <button class="ai-btn ai-outline" type="button" x-show="!editing" x-on:click="editing = true">

            Edit Metadata

        </button>
        @endunless

    </div>

    <div class="ai-metadata" x-show="!editing">

        @foreach ($metadataFields as $key => $label)

        @php
        $value = $dataset->{$key};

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

    @unless ($dataset->archived)

    <form method="POST" action="{{ route('admin.dashboard.update', $dataset) }}" x-cloak x-show="editing">

        @csrf
        @method('PATCH')

        <input type="hidden" name="revision" value="{{ $dataset->revision }}">

        @include('pages.admin.dashboard._metadata-fields')

        <div class="ai-form-footer">

            <a class="ai-btn ai-outline" href="{{ route('admin.dashboard.show', [
                        'dataset' => $dataset,
                        'tab' => 'metadata',
                    ]) }}">

                Batal

            </a>

            <button class="ai-btn ai-primary" type="submit">
                Simpan Metadata
            </button>

        </div>

    </form>

    @endunless

    <div class="ai-publish" x-show="!editing">

        <span class="ai-muted">

            @if ($isPublished)
            Dataset telah tersedia pada portal publik.
            @elseif ($needsRestore)
            Aktifkan kembali dataset untuk menambahkan data statistik.
            @elseif ($canPublish)
            Publikasikan dataset agar dapat ditampilkan pada portal.
            @else
            Tambahkan data statistik sebelum mempublikasikan dataset.
            @endif

        </span>

        <div class="ai-toolbar-actions">

            @if ($isPublished || $needsRestore)

            <form method="POST" action="{{ route('admin.dashboard.archive', $dataset) }}" x-on:submit="$store.ui.confirmForm($event, {
                        type: 'warning',
                        title: @js($needsRestore
                            ? 'Aktifkan kembali dataset?'
                            : 'Arsipkan dataset?'),
                        message: @js($needsRestore
                            ? 'Dataset dapat dikelola kembali.'
                            : 'Dataset tidak akan ditampilkan pada portal publik.'),
                        confirmText: @js($needsRestore
                            ? 'Aktifkan Kembali'
                            : 'Arsipkan'),
                        cancelText: 'Batal'
                    })">

                @csrf
                @method('PATCH')

                <input type="hidden" name="revision" value="{{ $dataset->revision }}">

                <input type="hidden" name="archived" value="{{ $needsRestore ? 0 : 1 }}">

                <button class="ai-btn ai-outline" type="submit">
                    {{ $needsRestore ? 'Aktifkan Kembali' : 'Arsipkan' }}
                </button>

            </form>

            @else

            <form method="POST" action="{{ route('admin.dashboard.publish', $dataset) }}" x-on:submit="$store.ui.confirmForm($event, {
                        type: 'info',
                        title: 'Publikasikan dataset?',
                        message: 'Dataset akan tersedia pada dashboard portal publik.',
                        confirmText: 'Publikasikan',
                        cancelText: 'Batal'
                    })">

                @csrf

                <input type="hidden" name="revision" value="{{ $dataset->revision }}">

                <button class="ai-btn ai-primary" type="submit" @disabled(!$canPublish)>

                    Publikasikan

                </button>

            </form>

            @endif

            <form method="POST" action="{{ route('admin.dashboard.destroy', $dataset) }}" x-on:submit="$store.ui.confirmForm($event, {
                    type: 'danger',
                    title: 'Hapus dataset?',
                    message: 'Metadata, periode, seri, dan seluruh nilai statistik dataset ini akan dihapus secara permanen.',
                    confirmText: 'Hapus Dataset',
                    cancelText: 'Batal'
                })">

                @csrf
                @method('DELETE')

                <input type="hidden" name="revision" value="{{ $dataset->revision }}">

                <button class="ai-btn ai-danger" type="submit">
                    Hapus Dataset
                </button>

            </form>

        </div>

    </div>

</div>