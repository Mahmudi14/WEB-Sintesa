@extends('pages.layout.admin')

@section('title', $event ? 'Detail Agenda' : 'Tambah Agenda')

@section('content')

@php
$title = $event ? 'Detail Agenda' : 'Tambah Agenda';

$manualErrors = $errors->hasAny([
'title',
'start_date',
'end_date',
'location',
'description',
]);

$mode = !$event && !$manualErrors && (
request()->query('mode') === 'excel'
|| $errors->has('file')
) ? 'excel' : 'manual';

$editing = !$event || $manualErrors;

$startDate = old(
'start_date',
$event?->start_date?->toDateString() ?? ''
);

$endDate = old(
'end_date',
$event?->end_date?->toDateString() ?? ''
);
@endphp

<section class="ai-page ai-create-page cal-form-page" x-data="{
        mode: @js($mode),
        editing: @js($editing),
        startDate: @js($startDate)
    }">

    <div class="ai-crumb">
        <a href="{{ route('admin.calendar.index') }}">
            Kalender
        </a>

        <x-icon name="chevron-right" />

        <span>{{ $title }}</span>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">Pengelolaan agenda statistik</p>

            <h1>{{ $title }}<span>.</span></h1>

            <p>
                {{ $event?->title ?? 'Tambahkan jadwal rilis dan kegiatan statistik.' }}
            </p>
        </div>
    </header>

    <div class="ai-panel ai-form-panel">

        <x-admin.feedback notice="calendar_notice" />

        @unless ($event)

        <nav class="ai-tabs cal-admin-tabs" aria-label="Metode input agenda">

            <button type="button" class="ai-db-tab" x-bind:class="{ 'is-active': mode === 'manual' }"
                x-bind:aria-pressed="mode === 'manual'" x-on:click="mode = 'manual'">

                <x-icon name="calendar" />

                Input Manual

            </button>

            <button type="button" class="ai-db-tab" x-bind:class="{ 'is-active': mode === 'excel' }"
                x-bind:aria-pressed="mode === 'excel'" x-on:click="mode = 'excel'">

                <x-icon name="table" />

                Import Excel

            </button>

        </nav>

        @endunless

        <div class="cal-admin-form" x-show="mode === 'manual'" @if ($mode==='excel' ) x-cloak @endif>

            @if ($event)

            <div x-show="!editing" x-cloak>

                <div class="ai-section-head ai-flex">
                    <div>
                        <h2>Informasi Agenda</h2>

                        <p>
                            Kelola informasi agenda yang tersedia pada portal.
                        </p>
                    </div>

                    <button type="button" class="ai-btn ai-outline" x-on:click="editing = true">

                        Edit Agenda

                    </button>
                </div>

                <dl class="cal-admin-detail">

                    <div class="ai-span">
                        <dt>Judul Agenda</dt>
                        <dd>{{ $event->title }}</dd>
                    </div>

                    <div>
                        <dt>Tanggal</dt>
                        <dd>{{ $event->dateLabel() }}</dd>
                    </div>

                    <div>
                        <dt>Lokasi</dt>
                        <dd>{{ $event->location ?? '—' }}</dd>
                    </div>

                    <div class="ai-span">
                        <dt>Deskripsi</dt>
                        <dd>{{ $event->description ?? '—' }}</dd>
                    </div>

                </dl>

                <div class="ai-form-footer">

                    <a class="ai-btn ai-outline" href="{{ route('kalender', ['event' => $event->id]) }}">

                        Lihat di Portal

                    </a>

                    <form method="POST" action="{{ route('admin.calendar.destroy', $event) }}" x-on:submit="$store.ui.confirmForm($event, {
                            type: 'danger',
                            title: 'Hapus agenda?',
                            message: 'Agenda akan dihapus dari kalender publik secara permanen.',
                            confirmText: 'Hapus Agenda',
                            cancelText: 'Batal'
                        })">

                        @csrf
                        @method('DELETE')

                        <button class="ai-btn ai-danger" type="submit">
                            Hapus Agenda
                        </button>

                    </form>

                </div>

            </div>

            @endif

            <form method="POST" action="{{ $event
                    ? route('admin.calendar.update', $event)
                    : route('admin.calendar.store') }}" x-show="editing" @if ($event) x-cloak @endif>

                @csrf

                @if ($event)
                @method('PATCH')
                @endif

                <div class="ai-section-head">
                    <h2>
                        {{ $event ? 'Edit Agenda' : 'Informasi Agenda' }}
                    </h2>

                    <p>
                        Lengkapi informasi agenda. Kolom bertanda * wajib diisi.
                    </p>
                </div>

                <div class="ai-form-grid cal-form-grid">

                    <label class="ai-field ai-span">

                        <span>Judul Agenda *</span>

                        <input type="text" name="title" value="{{ old('title', $event?->title) }}" maxlength="255"
                            placeholder="Masukkan judul agenda" required>

                        @error('title')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <label class="ai-field">

                        <span>Tanggal Mulai *</span>

                        <input type="date" name="start_date" value="{{ $startDate }}" min="1900-01-01" max="2100-12-31"
                            x-model="startDate" required>

                        @error('start_date')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <label class="ai-field">

                        <span>
                            Tanggal Selesai
                            <small class="cal-field-optional">(Opsional)</small>
                        </span>

                        <input type="date" name="end_date" value="{{ $endDate }}" min="1900-01-01" max="2100-12-31"
                            x-bind:min="startDate || '1900-01-01'">

                        @error('end_date')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <p class="ai-field-hint ai-span cal-date-hint">
                        Kosongkan tanggal selesai jika agenda berlangsung satu hari.
                    </p>

                    <label class="ai-field ai-span">

                        <span>
                            Lokasi
                            <small class="cal-field-optional">(Opsional)</small>
                        </span>

                        <input type="text" name="location" value="{{ old('location', $event?->location) }}"
                            maxlength="255" placeholder="Masukkan lokasi kegiatan">

                        @error('location')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <label class="ai-field ai-span">

                        <span>
                            Deskripsi
                            <small class="cal-field-optional">(Opsional)</small>
                        </span>

                        <textarea name="description" rows="3" maxlength="5000"
                            placeholder="Masukkan deskripsi agenda">{{ old('description', $event?->description) }}</textarea>

                        @error('description')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                </div>

                <div class="ai-inline-note">

                    {{ $event
                    ? 'Perubahan agenda langsung ditampilkan pada kalender publik setelah disimpan.'
                    : 'Agenda langsung ditampilkan pada kalender publik setelah disimpan.' }}

                </div>

                <div class="ai-form-footer">

                    <a class="ai-btn ai-outline" href="{{ $event
                            ? route('admin.calendar.show', $event)
                            : route('admin.calendar.index') }}">

                        Batal

                    </a>

                    <button class="ai-btn ai-primary" type="submit">

                        {{ $event ? 'Simpan Perubahan' : 'Simpan Agenda' }}

                    </button>

                </div>

            </form>

        </div>

        @unless ($event)

        <form class="cal-admin-form" method="POST" enctype="multipart/form-data"
            action="{{ route('admin.calendar.import.preview') }}" x-data="excelUpload" x-cloak
            x-show="mode === 'excel'">

            @csrf

            <div class="ai-section-head">
                <h2>Import Agenda</h2>

                <p>
                    Tambahkan beberapa agenda sekaligus menggunakan file Excel.
                </p>
            </div>

            @if ($hasPreview ?? false)

            <div class="ai-inline-note cal-preview-notice">

                <span>Masih terdapat preview import yang aktif.</span>

                <a class="ai-text-btn" href="{{ route('admin.calendar.import.show') }}">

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
                            Unduh template, kemudian isi daftar agenda
                            sesuai format yang tersedia.
                        </p>
                    </div>

                </div>

                <div class="ai-template-actions">

                    <a class="ai-btn ai-outline" href="{{ route('admin.calendar.template') }}">

                        <x-icon name="download" />

                        Download Template

                    </a>

                </div>

            </div>

            <x-admin.excel-upload description="Gunakan template yang telah diisi dengan daftar agenda." :max-mb="4" />

            <div class="ai-inline-note">

                <strong>Ketentuan file Excel</strong>

                <ul class="ai-import-rules">

                    <li>
                        Gunakan satu sheet dengan header pada baris pertama.
                    </li>

                    <li>
                        Header wajib sesuai dengan lima kolom pada template.
                    </li>

                    <li>
                        Satu baris mewakili satu agenda.
                        Maksimal {{ number_format(
                        \App\Services\Excel\CalendarExcel::MAX_ROWS,
                        0,
                        ',',
                        '.'
                        ) }} baris data.
                    </li>

                    <li>
                        Judul Agenda dan Tanggal Mulai wajib diisi.
                    </li>

                    <li>
                        Gunakan tanggal Excel atau format DD/MM/YYYY
                        maupun YYYY-MM-DD.
                    </li>

                    <li>
                        Tanggal selesai tidak boleh mendahului tanggal mulai.
                    </li>

                    <li>
                        Tanggal selesai, lokasi, dan deskripsi
                        dapat dikosongkan.
                    </li>

                    <li>
                        Jangan menggunakan rumus atau merge cell.
                    </li>


                    <li>
                        Agenda dengan judul dan rentang tanggal yang sama
                        akan diperbarui apabila terdapat perubahan informasi.
                    </li>

                    <li>
                        Agenda dengan judul sama tetapi tanggal berbeda
                        dapat memerlukan konfirmasi pada halaman preview.
                    </li>

                    <li>
                        Agenda lama yang tidak tercantum dalam Excel
                        tidak akan dihapus.
                    </li>

                    <li>
                        Lokasi dan deskripsi yang dikosongkan pada Excel
                        akan mengosongkan informasi tersebut pada agenda
                        yang diperbarui.
                    </li>


                </ul>

            </div>

            <div class="ai-form-footer">

                <a class="ai-btn ai-outline" href="{{ route('admin.calendar.index') }}">

                    Batal

                </a>

                <button class="ai-btn ai-primary" type="submit" x-bind:disabled="!fileName">

                    Preview Data

                </button>

            </div>

        </form>

        @endunless

    </div>

</section>

@endsection