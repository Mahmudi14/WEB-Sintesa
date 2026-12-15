@props(['field'])

@php
$messages = collect($errors->getMessages())
->filter(fn ($messages, $key) =>
\Illuminate\Support\Str::is(
(array) $field,
$key
)
)
->flatten()
->unique()
->values();
@endphp

@if ($messages->isNotEmpty())

<span {{ $attributes->class(['su-field-errors']) }} role="alert">

    @foreach ($messages as $message)

    <small>{{ $message }}</small>

    @endforeach

</span>

@endif