@props([
'notice',
'inline' => [],
])

@php
$generalErrors = collect($errors->getMessages())
->reject(fn ($messages, $field) =>
\Illuminate\Support\Str::is($inline, $field)
)
->flatten()
->unique()
->values();
@endphp

@if (session()->has($notice))

<div hidden data-message="{{ session($notice) }}" x-init="$store.ui.success($el.dataset.message)">
</div>

<noscript>
    <p class="ai-inline-note" role="status">
        {{ session($notice) }}
    </p>
</noscript>

@endif

@if ($generalErrors->isNotEmpty())

<div class="ai-inline-note ai-db-errors" role="alert">

    <strong>Data belum dapat diproses.</strong>

    @foreach ($generalErrors as $message)

    <p>{{ $message }}</p>

    @endforeach

</div>

@endif