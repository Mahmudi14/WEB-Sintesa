@props([
'dialogId',
'chartTitle',
'unit',
'series',
'regions',
'values',
'scale',
'formatValue',
'syncYear' => false,
])

<dialog class="si-chart-dialog" x-ref="chartDialog" aria-labelledby="{{ $dialogId }}-title">

    {{-- DIALOG HEADER --}}

    <header class="si-dialog-header">

        <div>

            <p class="si-dialog-kicker">
                Visualisasi Data Statistik
            </p>

            <h2 id="{{ $dialogId }}-title">
                {{ $chartTitle }}
            </h2>

            <p class="si-dialog-subtitle">
                Perbandingan antarwilayah
            </p>

        </div>

        <button type="button" class="si-dialog-close" aria-label="Tutup grafik" autofocus
            x-on:click="$el.closest('dialog').close()">

            <x-icon name="close" />

        </button>

    </header>


    {{-- CHART CONTENT --}}

    <div class="si-dialog-body">

        @foreach ($values as $chartYear => $rows)

        <section @if ($syncYear) x-show="selectedYear === '{{ $chartYear }}'" @endif>

            <div class="si-dialog-information">

                <span>
                    Tahun {{ $chartYear }}
                </span>

                <span>
                    Satuan:
                    {{ $unit === '%' ? 'Persen (%)' : $unit }}
                </span>

            </div>


            {{-- REGIONAL CHART --}}

            <div class="si-dialog-regions">

                @foreach ($regions as $regionIndex => $region)

                <section @class([ 'si-dialog-region' , 'is-province'=> $loop->first,
                    ])>

                    <h3>{{ $region }}</h3>

                    <div class="si-dialog-series">

                        @foreach ($series as $seriesIndex => $item)

                        @php

                        $value = $rows[$regionIndex][$seriesIndex]
                        ?? null;

                        $width = $value === null
                        ? 0
                        : max(
                        0,
                        min(
                        100,
                        (float) $value
                        / max(1, $scale)
                        * 100
                        )
                        );

                        @endphp

                        <div class="si-dialog-bar-row">

                            <span class="si-dialog-series-name">

                                <i style="--series-color: {{ $item['color'] }}"></i>

                                {{ $item['name'] }}

                            </span>

                            <div class="si-dialog-track" aria-hidden="true">

                                <div class="si-dialog-fill" style="
                                                    --series-color: {{ $item['color'] }};
                                                    width: {{ $width }}%;
                                                ">
                                </div>

                            </div>

                            <strong class="si-dialog-value">

                                {{ $formatValue($value) }}

                                @if ($value !== null)
                                <small>{{ $unit }}</small>
                                @endif

                            </strong>

                        </div>

                        @endforeach

                    </div>

                </section>

                @endforeach

            </div>

            <p class="si-dialog-note">
                Tanda — menunjukkan bahwa data belum tersedia.
            </p>

        </section>

        @endforeach

    </div>


    {{-- DIALOG FOOTER --}}

    <footer class="si-dialog-footer">

        <button type="button" class="si-dialog-button" x-on:click="$el.closest('dialog').close()">

            Tutup Grafik

        </button>

    </footer>

</dialog>