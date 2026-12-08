@props(['status'])

<span {{ $attributes->class(['ai-status']) }} data-status="{{ $status }}">
    {{ $status === 'Terbit' ? 'Dipublikasikan' : $status }}
</span>
