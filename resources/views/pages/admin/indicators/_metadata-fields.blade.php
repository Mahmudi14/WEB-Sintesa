@php
$record = $indicator ?? null;

$fields = [
'category' => [
'label' => 'Kategori',
'placeholder' => 'Pilih kategori',
'values' => array_unique(array_filter([
...$categories,
$record?->category,
])),
],

'unit' => [
'label' => 'Satuan',
'placeholder' => 'Pilih satuan',
'values' => array_unique(array_filter([
...$units,
$record?->unit,
])),
],
];

$unitLocked = $record !== null && !empty($years ?? []);
@endphp

<div class="ai-form-grid">

    <label class="ai-field ai-span">

        <span>Nama Tabel *</span>

        <input type="text" name="name" maxlength="255" value="{{ old('name', $record?->name) }}"
            placeholder="Masukkan nama tabel" required>

        @error('name')
        <small class="text-red-600">{{ $message }}</small>
        @enderror

    </label>

    <label class="ai-field">

        <span>Singkatan *</span>

        <input type="text" name="short" maxlength="30" value="{{ old('short', $record?->short) }}"
            placeholder="Masukkan singkatan indikator" required>

        @error('short')
        <small class="text-red-600">{{ $message }}</small>
        @enderror

    </label>

    @foreach ($fields as $name => $field)

    @if ($name === 'unit' && $unitLocked)

    <label class="ai-field">

        <span>Satuan *</span>

        <input type="text" value="{{ $record->unit === '%' ? 'Persen (%)' : $record->unit }}" disabled>

        <input type="hidden" name="unit" value="{{ $record->unit }}">

        @error('unit')
        <small class="text-red-600">{{ $message }}</small>
        @enderror

    </label>

    @else

    @php
    $selected = old($name, $record?->{$name}) ?? '';

    $selected = is_string($selected) ? $selected : '';

    $options = array_merge(
    [['value' => '', 'label' => $field['placeholder']]],
    array_values(array_map(
    fn ($value) => [
    'value' => (string) $value,
    'label' => $value === '%' ? 'Persen (%)' : $value,
    ],
    $field['values']
    ))
    );

    $initial = collect($options)
    ->firstWhere('value', $selected)['label']
    ?? $field['placeholder'];
    @endphp

    <div class="ai-field ai-field-dropdown" x-data="{
                    options: @js($options),
                    selected: @js($selected),
                    invalid: false,

                    choose(value) {
                        this.selected = value;
                        this.$refs.native.value = value;
                        this.invalid = false;
                    }
                }">

        <label for="indicator-{{ $name }}">
            {{ $field['label'] }} *
        </label>

        <select class="ai-native-select" id="indicator-{{ $name }}" name="{{ $name }}" x-ref="native" x-model="selected"
            tabindex="-1" required x-on:invalid.prevent="
                        invalid = true;
                        $el.closest('.ai-field')
                            .querySelector('.st-trigger')
                            .focus();
                    ">

            @foreach ($options as $option)

            <option value="{{ $option['value'] }}" @selected($selected===$option['value'])>

                {{ $option['label'] }}

            </option>

            @endforeach

        </select>

        <x-stat-dropdown options="options" value="selected" select="choose" :label="$field['label']"
            :initial="$initial" />

        <small class="text-red-600" x-cloak x-show="invalid">

            {{ $field['label'] }} wajib dipilih.

        </small>

        @error($name)
        <small class="text-red-600">{{ $message }}</small>
        @enderror

    </div>

    @endif

    @endforeach

    <label class="ai-field">

        <span>Sumber Data *</span>

        <input type="text" name="source" maxlength="255" value="{{ old('source', $record?->source) }}"
            placeholder="Masukkan sumber data statistik" required>

        @error('source')
        <small class="text-red-600">{{ $message }}</small>
        @enderror

    </label>

    <label class="ai-field ai-span">

        <span>Link Spreadsheet</span>

        <input class="ai-url-input" type="url" name="spreadsheet_url" maxlength="2048" pattern="https://.+"
            value="{{ old('spreadsheet_url', $record?->spreadsheet_url) }}"
            placeholder="https://docs.google.com/spreadsheets/..." autocomplete="off">

        <small class="ai-field-hint">
            Opsional. Gunakan tautan HTTPS yang dapat diakses
            publik sebagai referensi data tambahan.
        </small>

        @error('spreadsheet_url')
        <small class="text-red-600">{{ $message }}</small>
        @enderror

    </label>

    <label class="ai-field ai-span">

        <span>Deskripsi / Definisi</span>

        <textarea name="description" rows="4" maxlength="10000"
            placeholder="Tuliskan definisi atau penjelasan indikator...">{{ old('description', $record?->description) }}</textarea>

        @error('description')
        <small class="text-red-600">{{ $message }}</small>
        @enderror

    </label>

</div>