@php
    $record = $dataset ?? null;
    $categoryOptions = array_unique(array_filter([...$categories, $record?->category]));
    $unitOptions = array_unique(array_filter([...$units, $record?->unit]));
@endphp

<div class="ai-form-grid">
    <label class="ai-field ai-span">
        <span>Nama Dataset *</span>
        <input type="text" name="name" maxlength="255" value="{{ old('name', $record?->name) }}"
            placeholder="Masukkan nama dataset" required>
        @error('name')
            <small class="text-red-600">{{ $message }}</small>
        @enderror
    </label>

    <label class="ai-field">
        <span>Kategori *</span>
        <select name="category" required>
            <option value="">Pilih kategori</option>
            @foreach ($categoryOptions as $category)
                <option value="{{ $category }}" @selected(old('category', $record?->category) === $category)>{{ $category }}</option>
            @endforeach
        </select>
        @error('category')
            <small class="text-red-600">{{ $message }}</small>
        @enderror
    </label>

    <label class="ai-field">
        <span>Satuan *</span>
        <select name="unit" required>
            <option value="">Pilih satuan</option>
            @foreach ($unitOptions as $unit)
                <option value="{{ $unit }}" @selected(old('unit', $record?->unit) === $unit)>
                    {{ $unit === '%' ? 'Persen (%)' : $unit }}
                </option>
            @endforeach
        </select>
        @error('unit')
            <small class="text-red-600">{{ $message }}</small>
        @enderror
    </label>
</div>
