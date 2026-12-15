@extends('pages.layout.admin')

@section('title', 'Preview Import Agenda')

@section('content')

@php
$rows = $preview['rows'];

$inlineErrors = collect($rows)
->filter(fn ($row) => $row['status'] === 'conflict')
->keys()
->map(fn ($index) => "choices.$index")
->push('confirm')
->all();

$statuses = [
'new' => [
'label' => 'Agenda Baru',
'class' => 'cal-new',
],
'update' => [
'label' => 'Diperbarui',
'class' => 'cal-updated',
],
'unchanged' => [
'label' => 'Tidak Berubah',
'class' => 'cal-unchanged',
],
'conflict' => [
'label' => 'Perlu Konfirmasi',
'class' => 'cal-conflict',
],
'duplicate' => [
'label' => 'Duplikat File',
'class' => 'cal-duplicate',
],
];

$counts = array_count_values(
array_column($rows, 'status')
);

$canCommit =
($counts['new'] ?? 0)
+ ($counts['update'] ?? 0)
+ ($counts['conflict'] ?? 0) > 0;
@endphp

<section class="ai-page" x-data="{}">

    <div class="ai-crumb">

        <a href="{{ route('admin.calendar.index') }}">
            Kalender
        </a>

        <x-icon name="chevron-right" />

        <span>Preview Import</span>

    </div>

    <header class="ai-hero">

        <div>

            <p class="ai-kicker">
                Pengelolaan agenda statistik
            </p>

            <h1>Preview Import<span>.</span></h1>

            <p>
                Periksa hasil analisis sebelum menyimpan agenda.
            </p>

        </div>

    </header>

    <div class="ai-panel ai-form-panel ai-dashboard-import">

        <x-admin.feedback notice="calendar_notice" :inline="$inlineErrors" />

        <div class="ai-import-content">

            <div class="ai-section-head">

                <h2>Preview Data Agenda</h2>

                <p>
                    Sistem mendeteksi agenda baru, perubahan,
                    dan kemungkinan kesamaan kegiatan.
                </p>

            </div>

            <div class="cal-import-summary">

                <div class="cal-import-stat">

                    <span>Total Agenda</span>

                    <strong>{{ count($rows) }}</strong>

                </div>

                @foreach ($statuses as $key => $status)

                <div class="cal-import-stat">

                    <span>{{ $status['label'] }}</span>

                    <strong class="{{ $status['class'] }}">
                        {{ $counts[$key] ?? 0 }}
                    </strong>

                </div>

                @endforeach

            </div>

            <div class="sid-table-scroll ai-import-series-scroll" tabindex="0" role="region"
                aria-label="Preview agenda">

                <table class="sid-table ai-import-series-table cal-preview-table">
                    <colgroup>
                        <col class="cal-col-title">
                        <col class="cal-col-date">
                        <col class="cal-col-date">
                        <col class="cal-col-location">
                        <col class="cal-col-description">
                        <col class="cal-col-result">
                    </colgroup>

                    <thead>

                        <tr>

                            <th scope="col" class="sid-region-col">
                                Judul Agenda
                            </th>

                            <th scope="col">Tanggal Mulai</th>

                            <th scope="col">Tanggal Selesai</th>

                            <th scope="col">Lokasi</th>

                            <th scope="col">Deskripsi</th>

                            <th scope="col">Hasil Analisis</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($rows as $index => $row)

                        @php
                        $status = $statuses[$row['status']];
                        @endphp

                        <tr class="sid-year-tone-{{ $loop->index % 2 }}">

                            <th scope="row" class="sid-region-name">

                                {{ $row['title'] }}

                            </th>

                            <td>

                                {{ \Carbon\CarbonImmutable::parse(
                                $row['start_date']
                                )->locale('id')->translatedFormat('j M Y') }}

                            </td>

                            <td>

                                {{ $row['end_date']
                                ? \Carbon\CarbonImmutable::parse(
                                $row['end_date']
                                )->locale('id')->translatedFormat('j M Y')
                                : '—' }}

                            </td>

                            <td>

                                {{ $row['location'] ?? '—' }}

                            </td>

                            <td class="cal-preview-description">

                                {{ $row['description'] ?? '—' }}

                            </td>


                            <td>

                                <div class="cal-import-result">

                                    <span class="{{ $status['class'] }}">
                                        {{ $status['label'] }}
                                    </span>

                                    @if ($row['status'] === 'conflict')

                                    @php
                                    $options = [
                                    [
                                    'value' => '',
                                    'label' => 'Pilih tindakan',
                                    ],
                                    [
                                    'value' => 'new',
                                    'label' => 'Tambahkan agenda baru',
                                    ],
                                    ];

                                    foreach ($row['candidates'] as $candidate) {
                                    $start = \Carbon\CarbonImmutable::parse(
                                    $candidate['start_date']
                                    )->locale('id');

                                    $end = \Carbon\CarbonImmutable::parse(
                                    $candidate['end_date']
                                    ?? $candidate['start_date']
                                    )->locale('id');

                                    $period = $start->isSameDay($end)
                                    ? $start->translatedFormat('j M Y')
                                    : $start->translatedFormat('j M Y')
                                    . ' – '
                                    . $end->translatedFormat('j M Y');

                                    $options[] = [
                                    'value' => 'update:' . $candidate['id'],
                                    'label' => 'Timpa ' . $period,
                                    'note' => $candidate['location'] ?? '',
                                    ];
                                    }

                                    $options[] = [
                                    'value' => 'skip',
                                    'label' => 'Lewati agenda',
                                    ];

                                    $selected = old("choices.$index", '');

                                    $selected = is_string($selected)
                                    ? $selected
                                    : '';

                                    $initial = collect($options)
                                    ->firstWhere('value', $selected)['label']
                                    ?? 'Pilih tindakan';
                                    @endphp

                                    <small>
                                        Terdapat agenda dengan judul sama
                                        pada tanggal berbeda.
                                    </small>

                                    <div class="cal-import-dropdown" x-data="{
                options: @js($options),
                selected: @js($selected),
                invalid: false,

                choose(value) {
                    this.selected = value;
                    this.$refs.native.value = value;
                    this.invalid = false;
                }
            }">

                                        <select class="cal-native-select" name="choices[{{ $index }}]"
                                            form="calendar-import" x-ref="native" x-model="selected" tabindex="-1"
                                            aria-label="Keputusan untuk {{ $row['title'] }}" x-on:invalid.prevent="
                    invalid = true;
                    $el.parentElement.querySelector('.st-trigger')?.focus();
                " required>

                                            @foreach ($options as $option)

                                            <option value="{{ $option['value'] }}"
                                                @selected($selected===$option['value'])>

                                                {{ $option['label'] }}

                                            </option>

                                            @endforeach

                                        </select>

                                        <x-stat-dropdown options="options" value="selected" select="choose"
                                            label="Pilih tindakan" :initial="$initial" />

                                        <small class="cal-import-error" x-show="invalid" x-cloak>

                                            Tindakan wajib dipilih.

                                        </small>

                                        <x-ui.field-error :field="'choices.' . $index" class="cal-import-error" />

                                    </div>

                                    @elseif ($row['status'] === 'update')

                                    <small>
                                        Informasi agenda lama akan diperbarui.
                                    </small>

                                    @elseif ($row['status'] === 'unchanged')

                                    <small>
                                        Tidak ada perubahan informasi.
                                    </small>

                                    @elseif ($row['status'] === 'duplicate')

                                    <small>
                                        Agenda identik berulang dalam file.
                                    </small>

                                    @endif

                                </div>

                            </td>


                        </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            <div class="ai-import-table-footer">

                <span>
                    {{ count($rows) }} agenda dianalisis
                </span>

                <span>
                    {{ $counts['conflict'] ?? 0 }}
                    memerlukan konfirmasi
                </span>

            </div>

            <div class="ai-inline-note">

                Agenda yang cocok akan diperbarui secara otomatis.
                Tentukan tindakan untuk agenda yang memerlukan konfirmasi.
                Agenda lama yang tidak tercantum dalam Excel
                tidak akan dihapus.

            </div>

            @if (!$canCommit)

            <div class="ai-inline-note">

                Tidak terdapat agenda baru atau perubahan
                yang perlu disimpan.

            </div>

            @endif

            <form id="calendar-import" method="POST" action="{{ route('admin.calendar.import.commit') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

                <label class="ai-db-check">

                    <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) required>

                    <span>
                        Saya menyetujui hasil analisis
                        dan penyimpanan agenda.
                    </span>

                </label>

                <x-ui.field-error field="confirm" />

                <div class="ai-form-footer">

                    <button class="ai-btn ai-outline" type="submit" form="cancel-import">

                        Batalkan Import

                    </button>

                    <button class="ai-btn ai-primary" type="submit" @disabled(!$canCommit)>

                        Simpan Import

                    </button>

                </div>

            </form>

            <form id="cancel-import" method="POST" action="{{ route('admin.calendar.import.cancel') }}">

                @csrf

                <input type="hidden" name="token" value="{{ $preview['token'] }}">

            </form>

        </div>

    </div>

</section>

@endsection