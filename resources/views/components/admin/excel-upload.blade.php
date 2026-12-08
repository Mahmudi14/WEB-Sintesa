@props(['title' => 'Upload File Excel', 'description', 'maxMb' => 4])

<div class="ai-upload-box">
    <div class="ai-upload-icon">
        <x-icon name="table" />
    </div>

    <strong>{{ $title }}</strong>
    <p>{{ $description }}</p>

    <input class="ai-upload-input" type="file" name="file"
        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
        x-ref="excelFile" aria-label="Pilih file Excel" x-on:change="selectFile($event)">

    <span class="ai-field-hint">Format .xlsx · Maksimal {{ $maxMb }} MB</span>

    <div class="ai-upload-selected" x-cloak x-show="fileName">
        <x-icon name="table" />
        <span x-text="fileName"></span>

        <button class="ai-upload-remove" type="button" aria-label="Hapus file yang dipilih" x-on:click="clearFile()">
            <x-icon name="close" />
        </button>
    </div>

    @error('file')
        <small class="text-red-600">{{ $message }}</small>
    @enderror
</div>
