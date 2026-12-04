<div class="su-root" x-data>

    {{-- =====================================
    TOAST NOTIFICATION
    ====================================== --}}

    <div class="su-toast-container" aria-live="polite" aria-relevant="additions">

        <template x-for="toast in $store.ui.toasts" x-bind:key="toast.id">

            <div class="su-toast" x-bind:data-type="toast.type" x-bind:data-paused="toast.paused"
                x-on:mouseenter="$store.ui.pause(toast.id)" x-on:mouseleave="$store.ui.resume(toast.id)"
                x-on:focusin="$store.ui.pause(toast.id, 'focus')"
                x-on:focusout="if (!$el.contains($event.relatedTarget)) $store.ui.resume(toast.id, 'focus')">

                <div class="su-toast-body">

                    <div class="su-toast-icon">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">

                            <path x-show="toast.type === 'success'" d="m5 12 4 4L19 6" />

                            <path x-show="toast.type === 'error'" d="m6 6 12 12M18 6 6 18" />

                            <path x-show="toast.type === 'warning'" d="M12 3 2 21h20L12 3ZM12 9v5m0 3h.01" />

                            <path x-show="toast.type === 'info'" d="M12 11v7m0-11h.01" />

                            <circle x-show="toast.type === 'info'" cx="12" cy="12" r="10" />

                        </svg>

                    </div>

                    <p class="su-toast-message" x-text="toast.message">
                    </p>

                    <button type="button" class="su-close" x-on:click="$store.ui.dismiss(toast.id)"
                        aria-label="Tutup notifikasi">

                        <x-icon name="close" />

                    </button>

                </div>

                {{-- Auto-dismiss progress --}}

                <template x-if="toast.duration > 0">

                    <div class="su-progress" aria-hidden="true">

                        <div class="su-progress-fill" x-bind:style="{
                                animationDuration: toast.duration + 'ms'
                            }">
                        </div>

                    </div>

                </template>

            </div>

        </template>

    </div>


    {{-- =====================================
    CONFIRMATION & LOADING DIALOG
    ====================================== --}}

    <dialog class="su-dialog" x-bind:aria-labelledby="$store.ui.loading
            ? 'su-loading-title'
            : 'su-confirm-title'" x-bind:aria-describedby="$store.ui.loading
            ? 'su-loading-description'
            : 'su-confirm-message'" x-effect="
            if (($store.ui.confirmation || $store.ui.loading) && !$el.open) {
                $el.showModal();
            } else if (!$store.ui.confirmation && !$store.ui.loading && $el.open) {
                $el.close();
            }
        " x-on:keydown.escape.stop x-on:cancel.prevent="if (!$store.ui.loading) $store.ui.cancel()">

        {{-- CONFIRMATION --}}

        <div class="su-modal" x-show="$store.ui.confirmation && !$store.ui.loading"
            x-bind:data-type="$store.ui.confirmation?.type ?? 'warning'">

            <button type="button" class="su-close su-modal-close" x-on:click="$store.ui.cancel()"
                aria-label="Tutup konfirmasi">

                <x-icon name="close" />

            </button>


            {{-- Confirmation icon --}}

            <div class="su-modal-icon">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">

                    {{-- Logout --}}

                    <path x-show="$store.ui.confirmation?.type === 'logout'"
                        d="M10 17l5-5-5-5M15 12H3M15 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4" />

                    {{-- Delete --}}

                    <path x-show="$store.ui.confirmation?.type === 'danger'"
                        d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7" />

                    {{-- Information / Publish --}}

                    <g x-show="$store.ui.confirmation?.type === 'info'">

                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 11v6m0-10h.01" />

                    </g>

                    {{-- General warning --}}

                    <path x-show="!['logout', 'danger', 'info'].includes($store.ui.confirmation?.type)"
                        d="M12 3 2 21h20L12 3ZM12 9v5m0 3h.01" />

                </svg>

            </div>


            {{-- Confirmation content --}}

            <h2 id="su-confirm-title" x-text="$store.ui.confirmation?.title">
            </h2>

            <p id="su-confirm-message" x-text="$store.ui.confirmation?.message">
            </p>


            {{-- Actions --}}

            <div class="su-modal-actions">

                <button type="button" class="su-button su-button-secondary" x-on:click="$store.ui.cancel()" autofocus
                    x-text="$store.ui.confirmation?.cancelText">
                </button>

                <button type="button" class="su-button su-button-primary" x-on:click="$store.ui.accept()"
                    x-text="$store.ui.confirmation?.confirmText">
                </button>

            </div>

        </div>


        {{-- LOADING --}}

        <div class="su-loading" x-cloak x-show="$store.ui.loading" role="status" aria-live="polite">

            <div class="su-spinner" aria-hidden="true">
            </div>

            <h2 id="su-loading-title" x-text="$store.ui.loading?.message">
            </h2>

            <p id="su-loading-description">
                Mohon tunggu sebentar.
            </p>

        </div>

    </dialog>


    {{-- =====================================
    LARAVEL FLASH NOTIFICATIONS
    ====================================== --}}

    @foreach (['success', 'error', 'warning', 'info'] as $type)

    @if (session()->has($type))

    <div hidden data-type="{{ $type }}" data-message="{{ session($type) }}" x-init="$store.ui[$el.dataset.type](
                    $el.dataset.message
                )">

    </div>

    @endif

    @endforeach

</div>