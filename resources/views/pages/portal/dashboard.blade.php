@extends('pages.layout.app')

@section('title', 'Dashboard')

@section('content')

<section class="si-page db-page">

    <header class="si-heading">

        <div class="si-heading-content">

            <p class="si-kicker">
                <span></span>
                Statistik sosial / Sulawesi Barat
            </p>

            <h1>Dashboard<span>.</span></h1>

            <p class="si-intro">
                Eksplorasi data dan dinamika sosial melalui
                visualisasi statistik yang interaktif.
            </p>

        </div>

        <div class="si-heading-summary">

            <div class="si-summary-icon">

                <x-icon name="dashboard" />

            </div>

            <div class="si-summary-content">

                <strong>
                    {{ str_pad($datasets->count(), 2, '0', STR_PAD_LEFT) }}
                </strong>

                <span>Dataset tersedia</span>

            </div>

        </div>

    </header>

    @if ($datasets->isEmpty())

    <div class="si-empty si-database-empty mt-4" role="status">

        <div class="si-empty-icon">

            <x-icon name="dashboard" />

        </div>

        <strong>
            Belum ada dataset yang dipublikasikan
        </strong>

        <p>
            Visualisasi statistik akan ditampilkan setelah
            dataset dipublikasikan oleh administrator.
        </p>

    </div>

    @else

    <form class="db-toolbar db-main-filters" method="GET" action="{{ route('dashboard') }}">

        @foreach ($mainFilters as $name => $filter)

        <div class="db-filter" x-data="{
                options: @js($filter['options']),
                selected: @js($filter['selected']),

                choose(value) {
                    this.selected = value;

                    const field = this.$refs.field;
                    const form = field.form;

                    field.value = value;

                    if (field.name === 'category') {
                        form.elements.namedItem('dataset').disabled = true;
                    }

                    form.requestSubmit();
                }
            }">

            <label>{{ $filter['label'] }}</label>

            <input type="hidden" name="{{ $name }}" value="{{ $filter['selected'] }}" x-ref="field">

            <x-stat-dropdown options="options" value="selected" select="choose" :label="$filter['label']"
                :initial="$filter['initial']" />

        </div>

        @endforeach

    </form>

    <div class="db-card-region" x-data="dashboardCard" x-on:submit.prevent="refreshCard($event)">

        <div class="db-refresh-indicator" x-show="refreshing" x-cloak role="status">

            <x-icon name="refresh" />

            Memperbarui grafik...

        </div>

        <div x-ref="content" x-bind:class="{ 'is-refreshing': refreshing }" x-bind:aria-busy="refreshing.toString()"
            x-bind:inert="refreshing">

            @include('pages.portal.dashboard._card')

        </div>

        <p class="db-refresh-error" x-show="refreshError" x-text="refreshError" x-cloak role="alert">
        </p>

    </div>

    @endif

</section>

@endsection