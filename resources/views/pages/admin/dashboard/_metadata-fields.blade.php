@php
$record = $dataset ?? null;

$categoryValues = $categories ?? [];
$unitValues = $units ?? [];

if ($record?->category) {
$categoryValues[] = $record->category;
}

if ($record?->unit) {
$unitValues[] = $record->unit;
}

$fields = [
'category' => [
'label' => 'Kategori',
'placeholder' => 'Pilih kategori',
'values' => array_values(array_unique($categoryValues)),
],
'unit' => [
'label' => 'Satuan',
'placeholder' => 'Pilih satuan',
'values' => array_values(array_unique($unitValues)),
],
];
@endphp

<div class="ai-form-grid">

    <label class="ai-field ai-span">

        <span>Nama Dataset *</span>

        <input type="text" name="name" maxlength="255" value="{{ old('name', $record?->name) }}"
            placeholder="Masukkan nama dataset" required>

        <x-ui.field-error :field="'name'" />

    </label>

    @foreach ($fields as $name => $field)

    @php
    $selected = old($name, $record?->{$name}) ?? '';
    $selected = is_string($selected) ? $selected : '';

    $label = $field['label'];
    $placeholder = $field['placeholder'];

    $options = [];
    $options[] = [
    'value' => '',
    'label' => $placeholder,
    ];

    $initial = $placeholder;

    foreach ($field['values'] as $value) {
    $value = (string) $value;

    if ($value === '') {
    continue;
    }

    $optionLabel = $value === '%'
    ? 'Persen (%)'
    : $value;

    $options[] = [
    'value' => $value,
    'label' => $optionLabel,
    ];

    if ($selected === $value) {
    $initial = $optionLabel;
    }
    }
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

            {{ $label }} *

        </label>

        <select class="ai-native-select" id="dataset-{{ $name }}" name="{{ $name }}" x-ref="native" x-model="selected"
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

        <x-stat-dropdown options="options" value="selected" select="choose" :label="$label" :initial="$initial" />

        <small class="text-red-600" x-cloak x-show="invalid">
            {{ $label }} wajib dipilih.
        </small>

        <x-ui.field-error :field="$name" />

    </div>

    @endforeach

</div>