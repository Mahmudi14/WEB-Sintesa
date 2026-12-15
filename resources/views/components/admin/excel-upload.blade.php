@props([
'title' => 'Upload File Excel',
'description',
'maxMb' => 4,
])

@php
$hasError = $errors->has('file');
$errorId = 'excel-upload-error-' . \Illuminate\Support\Str::uuid();
@endphp

<div class="ai-upload-box">

    <div class="ai-upload-icon">

        <x-icon name="table" />

    </div>

    <strong>{{ $title }}</strong>

    <p>{{ $description }}</p>

    <input class="ai-upload-input" type="file" name="file"
        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" x-ref="excelFile"
        x-on:change="selectFile($event)" aria-label="Pilih file Excel" aria-invalid="{{ $hasError ? 'true' : 'false' }}"
        @if ($hasError) aria-describedby="{{ $errorId }}" @endif>

    <span class="ai-field-hint">

        Format .xlsx · Maksimal {{ $maxMb }} MB

    </span>

    <div class="ai-upload-selected" x-cloak x-show="fileName">

        <x-icon name="table" />

        <span x-text="fileName"></span>

        <button class="ai-upload-remove" type="button" aria-label="Hapus file yang dipilih" x-on:click="clearFile()">

            <x-icon name="close" />

        </button>

    </div>

    <x-ui.field-error field="file" :id="$errorId" />

</div>