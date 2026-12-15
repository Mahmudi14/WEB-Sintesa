@php
$types = [
'error' => 'Terjadi kesalahan.',
'warning' => 'Perhatian.',
'info' => 'Informasi.',
];
@endphp

@foreach ($types as $type => $title)

@if (
session()->has($type)
&& !in_array(session($type), $errors->all(), true)
)

<div class="su-alert" data-type="{{ $type }}" role="{{ $type === 'info' ? 'status' : 'alert' }}"
    x-data="{ visible: true }" x-show="visible">

    <div class="su-alert-copy">

        <strong>{{ $title }}</strong>

        <p>{{ session($type) }}</p>

    </div>

    <button class="su-alert-close" type="button" aria-label="Tutup pesan" x-on:click="visible = false">

        <x-icon name="close" />

    </button>

</div>

@endif

@endforeach

<div class="su-alert" x-data x-cloak x-show="$store.ui.alertMessage !== null"
    x-bind:data-type="$store.ui.alertMessage?.type ?? 'error'"
    x-bind:role="$store.ui.alertMessage?.type === 'info' ? 'status' : 'alert'" x-effect="
        if ($store.ui.alertMessage) {
            $nextTick(() => {
                $el.scrollIntoView({ block: 'nearest' });
            });
        }
    ">

    <div class="su-alert-copy">

        <strong x-text="{
            error: 'Terjadi kesalahan.',
            warning: 'Perhatian.',
            info: 'Informasi.'
        }[$store.ui.alertMessage?.type]">
        </strong>

        <p x-text="$store.ui.alertMessage?.message"></p>

    </div>

    <button class="su-alert-close" type="button" aria-label="Tutup pesan" x-on:click="$store.ui.clearAlert()">

        <x-icon name="close" />

    </button>

</div>