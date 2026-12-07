{{-- =========================================
SUCCESS NOTIFICATION
========================================= --}}

@if (session()->has('indicator_notice'))

<div hidden data-message="{{ session('indicator_notice') }}" x-init="$store.ui.success($el.dataset.message)">

</div>

<noscript>

    <p class="ai-inline-note" role="status">

        {{ session('indicator_notice') }}

    </p>

</noscript>

@endif


{{-- =========================================
VALIDATION ERRORS
========================================= --}}

@if ($errors->any())

<div class="ai-inline-note ai-db-errors" role="alert" data-message="{{ $errors->first() }}"
    x-init="$store.ui.warning($el.dataset.message)">

    <strong>
        Data belum dapat diproses.
    </strong>

    @foreach ($errors->all() as $error)

    <p>{{ $error }}</p>

    @endforeach

</div>

@endif