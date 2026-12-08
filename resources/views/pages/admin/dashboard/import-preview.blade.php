@extends('pages.layout.admin')
@section('title', 'Preview Import Dataset')
@section('content')

<section class="ai-page" x-data="{}">
    <header class="ai-hero">
        <div>
            <p class="ai-kicker">{{ $dataset->category }}</p>
            <h1>Preview Import<span>.</span></h1>
            <p>{{ $dataset->name }}</p>
            <div class="ai-hero-meta">
                <span>{{ $dataset->unit === '%' ? 'Persen (%)' : $dataset->unit }}</span>
                <span>{{ count($preview['rows']) }} baris data</span>
                <span>{{ count($preview['series']) }} seri</span>
            </div>
        </div>
    </header>

    <div class="ai-panel ai-form-panel">
        <x-admin.feedback notice="dashboard_notice" />
        @include('pages.admin.dashboard._import-preview')
    </div>
</section>

@endsection
