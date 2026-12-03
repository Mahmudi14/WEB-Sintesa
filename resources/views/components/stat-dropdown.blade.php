@props([
    'options', 'value', 'select', 'label' => 'Pilih',
    'initial' => 'Pilih', 'calendar' => false, 'compact' => false,
])
<div @class(['st-dropdown', 'st-dropdown-compact' => $compact])
    x-data="dropdown" x-id="['st-menu']"
    x-bind:data-open="open ? 'true' : 'false'"
    x-on:click.outside="closeOptions()"
    x-on:focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) closeOptions()"
    x-on:keydown.escape.stop="if (open) closeOptions(true)">
    <button type="button" class="st-trigger" x-ref="trigger"
        aria-label="{{ $label }}" x-bind:aria-expanded="open.toString()"
        x-bind:aria-controls="$id('st-menu')"
        x-on:click="toggleOptions()"
        x-on:keydown.arrow-down.prevent="showOptions()"
        x-on:keydown.arrow-up.prevent="showOptions()">
        @if($calendar)<x-icon name="calendar" />@endif
        <span class="st-value" x-text="({{ $options }}).find(item => item.value === String({{ $value }}))?.label ?? 'Pilih'">{{ $initial }}</span>
        <x-icon name="chevron-down" class="st-chevron" />
    </button>
    <div class="st-menu" x-cloak x-show="open" x-ref="options" x-bind:id="$id('st-menu')"
        role="group" aria-label="{{ $label }}"
        x-on:keydown.arrow-down.prevent="moveFocus(1)"
        x-on:keydown.arrow-up.prevent="moveFocus(-1)"
        x-on:keydown.home.prevent="moveFocus('first')"
        x-on:keydown.end.prevent="moveFocus('last')">
        <p class="st-caption">{{ $label }}</p>
        <template x-for="option in ({{ $options }})" x-bind:key="option.value">
            <button type="button" class="st-option"
                x-bind:aria-pressed="(option.value === String({{ $value }})).toString()"
                x-on:click="closeOptions(true); {{ $select }}(option.value)">
                <span><span x-text="option.label"></span><small x-show="option.note" x-text="option.note"></small></span>
                <x-icon name="check" class="st-check" />
            </button>
        </template>
    </div>
</div>
