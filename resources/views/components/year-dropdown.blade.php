@props([
'model',
'years',
'label' => 'Pilih tahun',
'availableYears' => null,
'broadcast' => false,
'initialYear' => null,
])

@php
$options = collect($years)
->map(fn ($year) => (int) $year)
->unique()
->sortDesc()
->values();

$available = $availableYears === null
? null
: array_map('intval', $availableYears);
@endphp

<div class="si-year-dropdown" x-data="{
        open: false,

        showOptions() {
            this.open = true;

            this.$nextTick(() => {
                const current = this.$refs.options
                    .querySelector('[aria-pressed=true]');

                (current || this.$refs.options
                    .querySelector('button'))?.focus();
            });
        },

        closeOptions(returnFocus = false) {
            this.open = false;

            if (returnFocus) {
                this.$refs.trigger.focus();
            }
        },

        moveFocus(direction) {
            const buttons = Array.from(
                this.$refs.options.querySelectorAll('button')
            );

            const index = buttons.indexOf(document.activeElement);

            const next = direction === 'first'
                ? 0
                : direction === 'last'
                    ? buttons.length - 1
                    : (index + direction + buttons.length)
                        % buttons.length;

            buttons[next]?.focus();
        }
    }" x-on:click.outside="closeOptions()" x-on:focusout="
        if (!$el.contains($event.relatedTarget)) {
            closeOptions();
        }
    " x-id="['si-year-options']" :data-open="open ? 'true' : 'false'">

    {{-- Dropdown Trigger --}}
    <button type="button" class="si-year-trigger" x-ref="trigger" x-on:click="
            if (open) {
                closeOptions(true);
            } else {
                showOptions();
            }
        " x-on:keydown.arrow-down.prevent="showOptions()" x-on:keydown.arrow-up.prevent="showOptions()"
        x-on:keydown.escape="if (open) closeOptions(true)" aria-label="{{ $label }}" :aria-expanded="open.toString()"
        :aria-controls="$id('si-year-options')">

        {{-- Calendar Icon --}}
        <svg class="si-year-calendar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18" />
        </svg>

        {{-- Selected Year --}}
        {{-- Selected Year --}}
        <span class="si-year-text" x-text="{{ $model }}">
            {{ $initialYear ?? $options->first() ?? '—' }}
        </span>

        {{-- Chevron Icon --}}
        <svg class="si-year-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6" />
        </svg>

    </button>

    {{-- Dropdown Menu --}}
    <div class="si-year-popover" x-ref="options" x-cloak x-show="open" x-transition:enter="si-dropdown-enter"
        x-transition:enter-start="si-dropdown-enter-start" x-transition:enter-end="si-dropdown-enter-end"
        x-transition:leave="si-dropdown-leave" x-transition:leave-start="si-dropdown-enter-end"
        x-transition:leave-end="si-dropdown-enter-start" :id="$id('si-year-options')" role="group"
        aria-label="{{ $label }}" x-on:keydown.escape.stop.prevent="closeOptions(true)"
        x-on:keydown.arrow-down.prevent="moveFocus(1)" x-on:keydown.arrow-up.prevent="moveFocus(-1)"
        x-on:keydown.home.prevent="moveFocus('first')" x-on:keydown.end.prevent="moveFocus('last')">

        <p class="si-year-caption">
            Pilih tahun
        </p>

        <div class="si-year-options">

            @foreach ($options as $year)

            <button type="button" class="si-year-option" :aria-pressed="
                        ({{ $model }} === {{ $year }}).toString()
                    " x-on:click="
                        {{ $model }} = {{ $year }};

                        @if ($broadcast)
                            $dispatch('indicator-year', {{ $year }});
                        @endif

                        closeOptions(true);
                    ">

                <span class="si-year-option-label">

                    <span>{{ $year }}</span>

                    @if (
                    $available !== null &&
                    !in_array($year, $available, true)
                    )
                    <small>Belum tersedia</small>
                    @endif

                </span>

                {{-- Check Icon --}}
                <svg class="si-year-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m5 12 4 4L19 6" />
                </svg>

            </button>

            @endforeach

        </div>

    </div>

</div>