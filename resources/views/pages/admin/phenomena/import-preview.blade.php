@extends('pages.layout.admin')

@section('title', 'Preview Import Fenomena')

@section('content')

@php
$rows = $preview['rows'];

$duplicates = collect($rows)
->where('duplicate', true)
->count();

$newRows = count($rows) - $duplicates;
@endphp

<section class="ai-page">

    <div class="ai-crumb">

        <a href="{{ route('admin.phenomena.index') }}">
            Fenomena
        </a>

        <x-icon name="chevron-right" />

        <span>Preview Import</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan fenomena sosial
            </p>

            <h1>Preview Import<span>.</span></h1>

            <p>
                Periksa hasil analisis sebelum menyimpan data fenomena.
            </p>

        </div>

        <div class="ai-hero-count">

            <strong>{{ count($rows) }}</strong>

            <span>Data Dianalisis</span>

        </div>

    </header>

    <div class="ai-panel ai-form-panel ai-dashboard-import">

        <x-admin.feedback notice="phenomenon_notice" />

        <div class="ai-import-content">

            <div class="ai-section-head">

                <h2>Preview Data Fenomena</h2>

                <p>
                    Geser tabel secara horizontal untuk melihat
                    seluruh hasil analisis.
                </p>

            </div>

            <div class="ai-table-scroll" tabindex="0" role="region" aria-label="Preview data fenomena">

                <table class="ai-table ai-index-table ph-preview-table">

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>Judul Fenomena</th>
                            <th>Deskripsi</th>
                            <th>Wilayah</th>
                            <th>Kategori</th>
                            <th>Periode</th>
                            <th>Relevansi Statistik</th>
                            <th>Sumber Informasi</th>
                            <th>Hasil Analisis</th>
                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($rows as $row)

                        <tr>

                            <td>
                                {{ $loop->iteration }}
                            </td>

                            <td>

                                <strong class="ai-table-name">
                                    {{ $row['title'] }}
                                </strong>

                            </td>

                            <td class="ph-preview-description">

                                {{ $row['description'] }}

                            </td>

                            <td>

                                {{ implode(', ', array_map(
                                fn ($id) => $regionNames[$id] ?? $id,
                                $row['regions']
                                )) }}

                            </td>

                            <td>
                                {{ implode(', ', $row['categories']) }}
                            </td>

                            <td>

                                {{ \App\Services\PhenomenonService::periodLabel(
                                (int) $row['year'],
                                $row['months']
                                ) }}

                            </td>

                            <td>

                                @forelse ($row['relevances'] as $relevance)

                                <div class="ph-preview-item">

                                    <span>
                                        {{ $relevance['indicator_name'] }}
                                    </span>

                                    <strong class="ph-preview-direction">

                                        {{ \App\Services\PhenomenonService::DIRECTIONS[
                                        $relevance['direction']
                                        ] }}

                                    </strong>

                                </div>

                                @empty

                                <span class="ai-muted">—</span>

                                @endforelse

                            </td>

                            <td>

                                @foreach ($row['sources'] as $source)

                                <div class="ph-preview-source">

                                    <strong>
                                        {{ $source['name'] }}
                                    </strong>

                                    <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">

                                        {{ $source['url'] }}

                                    </a>

                                </div>

                                @endforeach

                            </td>

                            <td>

                                <span @class([ 'ph-preview-status' , 'is-new'=> !$row['duplicate'],
                                    'is-duplicate' => $row['duplicate'],
                                    ])>

                                    {{ $row['duplicate']
                                    ? 'Duplikat'
                                    : 'Data Baru' }}

                                </span>

                            </td>

                        </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            <div class="ai-import-table-footer">

                <span>

                    {{ count($rows) }} fenomena

                    · {{ $newRows }} data baru

                </span>

                <span>
                    {{ $duplicates }} duplikat
                </span>

            </div>

            <div class="ai-inline-note">

                Fenomena duplikat akan dilewati.

                Fenomena baru langsung tersedia pada portal
                setelah disimpan.

            </div>

            <form method="POST" action="{{ route('admin.phenomena.import.commit') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                <label class="ai-db-check">

                    <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>

                    <span>
                        Saya menyetujui hasil analisis
                        dan penyimpanan fenomena.
                    </span>

                </label>

                @error('confirm')

                <small class="text-red-600">
                    {{ $message }}
                </small>

                @enderror

                <div class="ai-form-footer">

                    <button type="submit" class="ai-btn ai-outline" form="cancel-phenomenon-import">

                        Batalkan Import

                    </button>

                    <button type="submit" class="ai-btn ai-primary" @disabled($newRows===0)>

                        Simpan Import

                    </button>

                </div>

            </form>

            <form id="cancel-phenomenon-import" method="POST" action="{{ route('admin.phenomena.import.cancel') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

            </form>

        </div>

    </div>

</section>

@endsection

@push('styles')

<style>
    .ph-preview-table {
        min-width: 1450px;
    }

    .ph-preview-table td {
        vertical-align: top;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .ph-preview-description {
        min-width: 260px;
        max-width: 380px;
        white-space: pre-wrap;
    }

    .ph-preview-item,
    .ph-preview-source {
        display: grid;
        gap: 4px;

        margin-bottom: 10px;
    }

    .ph-preview-item:last-child,
    .ph-preview-source:last-child {
        margin-bottom: 0;
    }

    .ph-preview-direction {
        color: var(--ai-blue);
        font-size: 11px;
        font-weight: 600;
    }

    .ph-preview-source a {
        color: var(--ai-blue);
        font-size: 11px;
        overflow-wrap: anywhere;
    }

    .ph-preview-source a:hover {
        text-decoration: underline;
    }

    .ph-preview-status {
        display: inline-flex;

        padding: 5px 9px;

        border-radius: 5px;

        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .ph-preview-status.is-new {
        color: #047857;
        background: #ecfdf5;
    }

    .ph-preview-status.is-duplicate {
        color: #b45309;
        background: #fffbeb;
    }
</style>

@endpush