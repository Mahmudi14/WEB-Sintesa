@php
$record = $dataset ?? null;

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

    @foreach ($fields as $name => $field)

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

        <label for="dataset-{{ $name }}">
            {{ $field['label'] }} *
        </label>

        <select class="ai-native-select" id="dataset-{{ $name }}" name="{{ $name }}" x-ref="native" x-model="selected"
            tabindex="-1" required x-on:invalid.prevent="
                    invalid = true;
                    $el.closest('.ai-field').querySelector('.st-trigger').focus();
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

    @endforeach

</div>