@extends('pages.layout.admin')

@section('title', $event ? 'Detail Agenda' : 'Tambah Agenda')

@section('content')

@php
$title = $event
? 'Detail Agenda'
: 'Tambah Agenda';

$mode = !$event && (
request()->query('mode') === 'excel'
|| $errors->has('file')
) ? 'excel' : 'manual';

$editing = !$event || $errors->hasAny([
'title',
'start_date',
'end_date',
'location',
'description',
]);
@endphp

<section class="ai-page ai-create-page" x-data="{
        mode: @js($mode),
        editing: @js($editing)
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

            <p class="ai-kicker">
                Pengelolaan agenda statistik
            </p>

            <h1>{{ $title }}<span>.</span></h1>

            <p>
                {{ $event?->title ?? 'Tambahkan jadwal kegiatan statistik.' }}
            </p>

        </div>

    </header>

    <div class="ai-panel ai-form-panel">

        <x-admin.feedback notice="calendar_notice" />

        @unless ($event)

        <nav class="ai-tabs" aria-label="Metode input agenda">

            <button type="button" class="ai-db-tab" x-bind:class="{
                        'is-active': mode === 'manual'
                    }" x-on:click="mode = 'manual'">

                Input Manual

            </button>

            <button type="button" class="ai-db-tab" x-bind:class="{
                        'is-active': mode === 'excel'
                    }" x-on:click="mode = 'excel'">

                Import Excel

            </button>

        </nav>

        @endunless

        <div class="cal-admin-form" x-show="mode === 'manual'">

            @if ($event)

            <div x-show="!editing" x-cloak>

                <div class="ai-section-head ai-flex">

                    <div>

                        <h2>Informasi Agenda</h2>

                        <p>
                            Agenda sudah tersedia pada portal publik.
                        </p>

                    </div>

                    <button type="button" class="ai-btn ai-outline" x-on:click="editing = true">

                        Edit Agenda

                    </button>

                </div>

                <dl class="cal-admin-detail">

                    <div>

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

                    <div>

                        <dt>Deskripsi</dt>

                        <dd>{{ $event->description ?? '—' }}</dd>

                    </div>

                </dl>

                <div class="ai-form-footer">

                    <a class="ai-btn ai-outline" href="{{ route('kalender', [
                                'event' => $event->id,
                            ]) }}">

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

                    <h2>Informasi Agenda</h2>

                    <p>Kolom bertanda * wajib diisi.</p>

                </div>

                <div class="ai-form-grid" x-data="{
                        startDate: @js(old(
                            'start_date',
                            $event?->start_date?->toDateString()
                        ))
                    }">

                    <label class="ai-field ai-span">

                        <span>Judul Agenda *</span>

                        <input type="text" name="title" value="{{ old('title', $event?->title) }}" maxlength="255"
                            required placeholder="Masukkan judul agenda">

                        @error('title')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <label class="ai-field">

                        <span>Tanggal Mulai *</span>

                        <input type="date" name="start_date" value="{{ old(
                                'start_date',
                                $event?->start_date?->toDateString()
                            ) }}" min="1900-01-01" max="2100-12-31" x-model="startDate" required>

                        @error('start_date')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <label class="ai-field">

                        <span>Tanggal Selesai</span>

                        <input type="date" name="end_date" value="{{ old(
                                'end_date',
                                $event?->end_date?->toDateString()
                            ) }}" x-bind:min="startDate || '1900-01-01'" max="2100-12-31">

                        <small class="ai-field-hint">
                            Kosongkan jika hanya satu hari.
                        </small>

                        @error('end_date')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <label class="ai-field ai-span">

                        <span>Lokasi</span>

                        <input type="text" name="location" value="{{ old('location', $event?->location) }}"
                            maxlength="255" placeholder="Masukkan lokasi kegiatan (opsional)">

                        @error('location')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                    <label class="ai-field ai-span">

                        <span>Deskripsi</span>

                        <textarea name="description" rows="4" maxlength="5000"
                            placeholder="Masukkan informasi agenda (opsional)">{{ old('description', $event?->description) }}</textarea>

                        @error('description')
                        <small class="text-red-600">{{ $message }}</small>
                        @enderror

                    </label>

                </div>

                <div class="ai-form-footer">

                    <a class="ai-btn ai-outline" href="{{ $event
                            ? route('admin.calendar.show', $event)
                            : route('admin.calendar.index') }}">

                        Batal

                    </a>

                    <button class="ai-btn ai-primary" type="submit">

                        {{ $event
                        ? 'Simpan Perubahan'
                        : 'Simpan Agenda' }}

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
                    Tambahkan beberapa agenda sekaligus
                    menggunakan file Excel.
                </p>

            </div>

            @if ($hasPreview)

            <div class="ai-inline-note">

                Masih terdapat preview import yang aktif.

                <a class="ai-text-btn" href="{{ route('admin.calendar.import.show') }}">

                    Lanjutkan Preview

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
                            Unduh template, kemudian isi daftar agenda.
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
                        Gunakan satu sheet dengan lima kolom sesuai template.
                    </li>

                    <li>
                        Satu baris mewakili satu agenda.
                        Maksimal 1.000 baris data.
                    </li>

                    <li>
                        Judul Agenda dan Tanggal Mulai wajib diisi.
                    </li>

                    <li>
                        Gunakan tanggal Excel atau format
                        DD/MM/YYYY maupun YYYY-MM-DD.
                    </li>

                    <li>
                        Tanggal selesai tidak boleh mendahului tanggal mulai.
                    </li>

                    <li>
                        Lokasi, deskripsi, dan tanggal selesai
                        boleh dikosongkan.
                    </li>

                    <li>
                        Jangan menggunakan rumus atau merge cell.
                    </li>

                    <li>
                        Agenda dengan judul dan rentang tanggal
                        yang sama akan dilewati.
                    </li>

                </ul>

            </div>

            <div class="ai-form-footer">

                <a class="ai-btn ai-outline" href="{{ route('admin.calendar.index') }}">

                    Batal

                </a>

                <button class="ai-btn ai-primary" type="submit" x-bind:disabled="!fileName">

                    Preview Import

                </button>

            </div>

        </form>

        @endunless

    </div>

</section>

@endsection