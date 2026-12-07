@php
$record = $indicator ?? null;

$categoryOptions = array_unique(
array_filter([
...$categories,
$record?->category,
])
);

$unitOptions = array_unique(
array_filter([
...$units,
$record?->unit,
])
);
@endphp

<div class="ai-form-grid">


    {{-- TABLE NAME --}}

    <label class="ai-field ai-span">

        <span>Nama Tabel *</span>

        <input type="text" name="name" maxlength="255" value="{{ old('name', $record?->name) }}"
            placeholder="Masukkan nama tabel" required>

        @error('name')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>


    {{-- SHORT NAME --}}

    <label class="ai-field">

        <span>Singkatan *</span>

        <input type="text" name="short" maxlength="30" value="{{ old('short', $record?->short) }}"
            placeholder="Masukkan singkatan indikator" required>

        @error('short')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>


    {{-- CATEGORY --}}

    <label class="ai-field">

        <span>Kategori *</span>

        <select name="category" required>

            <option value="">
                Pilih kategori
            </option>

            @foreach ($categoryOptions as $category)

            <option value="{{ $category }}" @selected( old('category', $record?->category)
                === $category
                )>

                {{ $category }}

            </option>

            @endforeach

        </select>

        @error('category')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>


    {{-- UNIT --}}

    <label class="ai-field">

        <span>Satuan *</span>

        <select name="unit" required>

            <option value="">
                Pilih satuan
            </option>

            @foreach ($unitOptions as $unit)

            <option value="{{ $unit }}" @selected( old('unit', $record?->unit)
                === $unit
                )>

                {{ $unit === '%' ? 'Persen (%)' : $unit }}

            </option>

            @endforeach

        </select>

        @error('unit')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>


    {{-- DATA SOURCE --}}

    <label class="ai-field">

        <span>Sumber Data *</span>

        <input type="text" name="source" maxlength="255" value="{{ old('source', $record?->source) }}"
            placeholder="Masukkan sumber data statistik" required>

        @error('source')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>


    {{-- PERIOD --}}

    <label class="ai-field ai-span">

        <span>Periode *</span>

        <input type="text" name="period" maxlength="50" value="{{ old(
                'period',
                $record?->period ?? 'Tahunan'
            ) }}" placeholder="Tahunan, Maret, Agustus, dan lainnya" required>

        <small class="ai-field-hint">
            Jenis periode pengukuran indikator.
            Tahun data dikelola melalui file Excel.
        </small>

        @error('period')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>


    {{-- SPREADSHEET URL --}}

    <label class="ai-field ai-span">

        <span>Link Spreadsheet</span>

        <input class="ai-url-input" type="url" name="spreadsheet_url" maxlength="2048" pattern="https://.+" value="{{ old(
                'spreadsheet_url',
                $record?->spreadsheet_url
            ) }}" placeholder="https://docs.google.com/spreadsheets/..." autocomplete="off">

        <small class="ai-field-hint">
            Gunakan tautan HTTPS yang dapat diakses publik.
            Opsional untuk draft, wajib sebelum publikasi.
        </small>

        @error('spreadsheet_url')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>


    {{-- DESCRIPTION --}}

    <label class="ai-field ai-span">

        <span>Deskripsi / Definisi</span>

        <textarea name="description" rows="4" maxlength="10000"
            placeholder="Tuliskan definisi atau penjelasan indikator...">{{ old('description', $record?->description) }}</textarea>

        @error('description')

        <small class="text-red-600">
            {{ $message }}
        </small>

        @enderror

    </label>

</div>