@props(['notice'])

@if (session()->has($notice))
    <div hidden data-message="{{ session($notice) }}" x-init="$store.ui.success($el.dataset.message)"></div>

    <noscript>
        <p class="ai-inline-note" role="status">{{ session($notice) }}</p>
    </noscript>
@endif

@if ($errors->any())
    <div class="ai-inline-note ai-db-errors" role="alert" data-message="{{ $errors->first() }}"
        x-init="$store.ui.warning($el.dataset.message)">
        <strong>Data belum dapat diproses.</strong>

        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
