@extends('pages.layout.admin')

@section('title', 'Preview Import Dataset')

@section('content')

<section class="ai-page" x-data="{}">

    <div class="ai-crumb">
        <a href="{{ route('admin.dashboard.index') }}">
            Dashboard Statistik
        </a>

        <x-icon name="chevron-right" />

        <span>Preview Import</span>
    </div>

    <header class="ai-hero">
        <div>
            <p class="ai-kicker">{{ $dataset->category }}</p>

            <h1>Preview Import<span>.</span></h1>

            <p>{{ $dataset->name }}</p>
        </div>
    </header>

    <div class="ai-panel ai-form-panel ai-dashboard-import">

        <x-admin.feedback notice="dashboard_notice" :inline="['confirm']" />

        @include('pages.admin.dashboard._import-preview')

    </div>

</section>

@endsection