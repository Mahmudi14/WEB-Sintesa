@extends('pages.layout.admin')

@section('title', 'Preview Import Agenda')

@section('content')

@php
$rows = $preview['rows'];

$duplicates = count(
array_filter(
$rows,
fn ($row) => $row['duplicate']
)
);
@endphp

<section class="ai-page" x-data="{}">

    <div class="ai-crumb">

        <a href="{{ route('admin.calendar.index') }}">
            Kalender
        </a>

        <x-icon name="chevron-right" />

        <span>Preview Import</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan agenda statistik
            </p>

            <h1>Preview Import<span>.</span></h1>

            <p>Periksa agenda sebelum menyimpan.</p>

        </div>

    </header>

    <div class="ai-panel ai-form-panel ai-dashboard-import">

        <x-admin.feedback notice="calendar_notice" />

        <div class="ai-import-content">

            <div class="ai-section-head">

                <h2>Preview Data Agenda</h2>

                <p>
                    Geser tabel untuk melihat seluruh hasil analisis.
                </p>

            </div>

            <div class="sid-table-scroll ai-import-series-scroll" tabindex="0" role="region"
                aria-label="Preview agenda">

                <table class="sid-table ai-import-series-table cal-preview-table" style="--sid-table-min: 940px;">

                    <thead>

                        <tr>

                            <th scope="col" class="sid-region-col">
                                Judul Agenda
                            </th>

                            <th scope="col">Tanggal Mulai</th>

                            <th scope="col">Tanggal Selesai</th>

                            <th scope="col">Lokasi</th>

                            <th scope="col">Deskripsi</th>

                            <th scope="col">Hasil Analisis</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($rows as $row)

                        <tr class="sid-year-tone-{{ $loop->index % 2 }}">

                            <th scope="row" class="sid-region-name">

                                {{ $row['title'] }}

                            </th>

                            <td>

                                {{ \Carbon\CarbonImmutable::parse(
                                $row['start_date']
                                )->locale('id')->translatedFormat('j M Y') }}

                            </td>

                            <td>

                                {{ $row['end_date']
                                ? \Carbon\CarbonImmutable::parse(
                                $row['end_date']
                                )->locale('id')->translatedFormat('j M Y')
                                : '—' }}

                            </td>

                            <td>
                                {{ $row['location'] ?? '—' }}
                            </td>

                            <td class="cal-preview-description">
                                {{ $row['description'] ?? '—' }}
                            </td>

                            <td>

                                <span @class([ 'cal-duplicate'=> $row['duplicate'],
                                    'cal-new' => !$row['duplicate'],
                                    ])>

                                    {{ $row['duplicate']
                                    ? 'Duplikat'
                                    : 'Agenda Baru' }}

                                </span>

                            </td>

                        </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            <div class="ai-import-table-footer">

                <span>

                    {{ count($rows) }} agenda

                    · {{ count($rows) - $duplicates }} agenda baru

                </span>

                <span>{{ $duplicates }} duplikat</span>

            </div>

            <div class="ai-inline-note">

                Agenda duplikat akan dilewati.

                Agenda baru langsung tersedia pada kalender publik
                setelah disimpan.

            </div>

            <form method="POST" action="{{ route('admin.calendar.import.commit') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                <label class="ai-db-check">

                    <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>

                    <span>
                        Saya menyetujui hasil analisis
                        dan penyimpanan agenda.
                    </span>

                </label>

                <div class="ai-form-footer">

                    <button class="ai-btn ai-outline" type="submit" form="cancel-import">

                        Batalkan Import

                    </button>

                    <button class="ai-btn ai-primary" type="submit" @disabled(count($rows)===$duplicates)>

                        Simpan Import

                    </button>

                </div>

            </form>

            <form id="cancel-import" method="POST" action="{{ route('admin.calendar.import.cancel') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

            </form>

        </div>

    </div>

</section>

@endsection