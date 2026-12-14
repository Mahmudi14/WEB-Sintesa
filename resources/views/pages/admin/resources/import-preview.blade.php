@extends('pages.layout.admin')

@section('title', 'Preview Import Resources')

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

        <a href="{{ route('admin.resources.index') }}">
            Data &amp; Resources
        </a>

        <x-icon name="chevron-right" />

        <span>Preview Import</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan sumber data statistik
            </p>

            <h1>Preview Import<span>.</span></h1>

            <p>
                Periksa hasil analisis sebelum menyimpan
                data resource.
            </p>

        </div>

        <div class="ai-hero-count">

            <strong>{{ count($rows) }}</strong>

            <span>Data Dianalisis</span>

        </div>

    </header>

    <div class="ai-panel ai-form-panel ai-dashboard-import">

        <x-admin.feedback notice="resource_notice" />

        <div class="ai-import-content">

            <div class="ai-section-head">

                <h2>Preview Data Resources</h2>

                <p>
                    Geser tabel secara horizontal untuk melihat
                    seluruh hasil analisis.
                </p>

            </div>

            <div class="ai-table-scroll" tabindex="0" role="region" aria-label="Preview data resources">

                <table class="ai-table ai-index-table rs-preview-table">

                    <thead>

                        <tr>

                            <th>Baris Excel</th>

                            <th>Judul Resource</th>

                            <th>Deskripsi</th>

                            <th>Kategori</th>

                            <th>Tahun</th>

                            <th>Nama Sumber</th>

                            <th>URL</th>

                            <th>Hasil Analisis</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($rows as $row)

                        @php
                        $item = $row['data'];
                        @endphp

                        <tr>

                            <td>
                                {{ $row['line'] }}
                            </td>

                            <td class="rs-preview-title">

                                <strong class="ai-table-name">
                                    {{ $item['title'] }}
                                </strong>

                            </td>

                            <td class="rs-preview-description">
                                {{ $item['description'] }}
                            </td>

                            <td>
                                {{ $item['category'] }}
                            </td>

                            <td>
                                {{ $item['year'] }}
                            </td>

                            <td>
                                {{ $item['source_name'] }}
                            </td>

                            <td class="rs-preview-url">

                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer">

                                    {{ $item['url'] }}

                                </a>

                            </td>

                            <td>

                                <span @class([ 'rs-preview-status' , 'is-new'=> !$row['duplicate'],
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

                    {{ count($rows) }} resource

                    · {{ $newRows }} data baru

                </span>

                <span>
                    {{ $duplicates }} duplikat
                </span>

            </div>

            <div class="ai-inline-note">

                @if ($newRows === 0)

                Seluruh resource terdeteksi sebagai duplikat.
                Tidak terdapat data baru yang dapat disimpan.

                @else

                Resource duplikat akan dilewati.
                Resource baru langsung tersedia pada portal
                setelah import disimpan.

                @endif

            </div>

            <form method="POST" action="{{ route('admin.resources.import.commit') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                @if ($newRows > 0)

                <label class="ai-db-check">

                    <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>

                    <span>
                        Saya menyetujui hasil analisis
                        dan penyimpanan resource.
                    </span>

                </label>

                @error('confirm')

                <small class="text-red-600">
                    {{ $message }}
                </small>

                @enderror

                @endif

                <div class="ai-form-footer">

                    <button type="submit" class="ai-btn ai-outline" form="cancel-resource-import">

                        Batalkan Import

                    </button>

                    <button type="submit" class="ai-btn ai-primary" @disabled($newRows===0)>

                        Simpan Import

                    </button>

                </div>

            </form>

            <form id="cancel-resource-import" method="POST" action="{{ route('admin.resources.import.cancel') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

            </form>

        </div>

    </div>

</section>

@endsection