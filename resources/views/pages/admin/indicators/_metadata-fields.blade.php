@php($record = $indicator ?? null)
<div class="ai-form-grid">
    <label class="ai-field ai-span"><span>Nama tabel *</span><input name="name" required maxlength="255" value="{{ old('name', $record?->name) }}" placeholder="Masukkan nama tabel"></label>
    <label class="ai-field"><span>Singkatan *</span><input name="short" required maxlength="30" value="{{ old('short', $record?->short) }}" placeholder="Contoh: TPT"></label>
    <label class="ai-field"><span>Kategori *</span><select name="category" required>
        <option value="">Pilih kategori</option>
        @foreach(array_unique(array_filter([...$categories, $record?->category])) as $category)<option value="{{ $category }}" @selected(old('category', $record?->category) === $category)>{{ $category }}</option>@endforeach
    </select></label>
    <label class="ai-field"><span>Satuan *</span><select name="unit" required>
        <option value="">Pilih satuan</option>
        @foreach(array_unique(array_filter([...$units, $record?->unit])) as $unit)<option value="{{ $unit }}" @selected(old('unit', $record?->unit) === $unit)>{{ $unit === '%' ? 'Persen (%)' : $unit }}</option>@endforeach
    </select></label>
    <label class="ai-field"><span>Sumber data *</span><input name="source" required maxlength="255" value="{{ old('source', $record?->source) }}" placeholder="Badan Pusat Statistik"></label>
    <label class="ai-field ai-span"><span>Periode *</span><input name="period" required maxlength="50" value="{{ old('period', $record?->period ?? 'Tahunan') }}" placeholder="Tahunan, Maret, Agustus, dan lainnya"><small class="ai-field-hint">Satu jenis periode per indikator. Tahun dikelola melalui Excel.</small></label>
    <label class="ai-field ai-span"><span>Link Spreadsheet</span><input type="url" name="spreadsheet_url" maxlength="2048" pattern="https://.+" value="{{ old('spreadsheet_url', $record?->spreadsheet_url) }}" placeholder="https://docs.google.com/spreadsheets/..."><small class="ai-field-hint">Opsional untuk draft, wajib sebelum publikasi. Gunakan tautan HTTPS yang dapat dibaca publik.</small></label>
    <label class="ai-field ai-span"><span>Deskripsi / definisi</span><textarea name="description" rows="3" maxlength="10000" placeholder="Tuliskan penjelasan singkat mengenai indikator...">{{ old('description', $record?->description) }}</textarea></label>
</div>
