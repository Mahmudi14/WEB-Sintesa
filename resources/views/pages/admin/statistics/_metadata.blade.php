<div class="ai-tab-body" x-data="{ editing: @js($errors->any()) }">
    <div class="ai-section-head ai-flex">
        <div>
            <h2>Metadata Dataset</h2>
            <p>Informasi umum dan identitas dataset statistik.</p>
        </div>

        @unless ($dataset->archived)
        <button type="button" class="ai-btn ai-outline" x-show="!editing" x-on:click="editing = true">
            Edit Metadata
        </button>
        @endunless
    </div>

    <div class="ai-form-grid" x-show="!editing">
        <label class="ai-field ai-span">
            <span>Nama Dataset</span>
            <input type="text" value="{{ $dataset->name }}" readonly>
        </label>

        <label class="ai-field">
            <span>Kategori</span>
            <input type="text" value="{{ $dataset->category }}" readonly>
        </label>

        <label class="ai-field">
            <span>Satuan</span>
            <input type="text" value="{{ $dataset->unit === '%' ? 'Persen (%)' : $dataset->unit }}" readonly>
        </label>
    </div>

    @unless ($dataset->archived)
    <form method="POST" action="{{ route('admin.statistics.update', $dataset) }}" x-cloak x-show="editing">
        @csrf
        @method('PATCH')

        <input type="hidden" name="revision" value="{{ $dataset->revision }}">

        <div class="ai-form-grid">
            <label class="ai-field ai-span">
                <span>Nama Dataset *</span>
                <input type="text" name="name" maxlength="255" value="{{ old('name', $dataset->name) }}" required>
            </label>

            <label class="ai-field">
                <span>Kategori *</span>
                <select name="category" required>
                    @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('category', $dataset->category) === $category)>
                        {{ $category }}
                    </option>
                    @endforeach
                </select>
            </label>

            <label class="ai-field">
                <span>Satuan *</span>
                <select name="unit" required>
                    @foreach ($units as $unit)
                    <option value="{{ $unit }}" @selected(old('unit', $dataset->unit) === $unit)>
                        {{ $unit === '%' ? 'Persen (%)' : $unit }}
                    </option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="ai-inline-note">
            Perubahan satuan memerlukan pemeriksaan ulang visualisasi.
        </div>

        <div class="ai-form-footer">
            <a class="ai-btn ai-outline"
                href="{{ route('admin.statistics.show', ['dataset' => $dataset, 'tab' => 'metadata']) }}">
                Batal
            </a>

            <button class="ai-btn ai-primary" type="submit">Simpan Metadata</button>
        </div>
    </form>
    @endunless
</div>