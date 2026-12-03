@extends('pages.layout.app')
@section('title', 'Beranda')
@section('content')
    <section class="sd-welcome" aria-labelledby="welcome-title">
        <div class="sd-welcome-copy"><p class="sd-eyebrow"><span></span> STATISTIK SOSIAL / SULAWESI BARAT</p><h1 id="welcome-title">Ruang kerja statistik,<br><em>dalam satu tempat.</em></h1><p>Telusuri indikator, pahami fenomena sosial, dan pantau agenda kegiatan Statistik Sosial BPS Provinsi Sulawesi Barat.</p><a class="sd-primary-link" href="{{ route('indikator') }}">Jelajahi indikator <span aria-hidden="true">↗</span></a></div>
        <div class="sd-welcome-art" aria-hidden="true"><svg viewBox="0 0 340 230" fill="none"><g stroke="#fff" stroke-opacity=".11"><circle cx="224" cy="108" r="102"/><circle cx="224" cy="108" r="76"/><circle cx="224" cy="108" r="50"/><path d="M0 190H340M0 150H340M0 110H340M0 70H340M0 30H340"/></g><g fill="#5F9598" fill-opacity=".28"><rect x="54" y="145" width="25" height="61" rx="4"/><rect x="96" y="120" width="25" height="86" rx="4"/><rect x="138" y="132" width="25" height="74" rx="4"/><rect x="180" y="88" width="25" height="118" rx="4"/><rect x="222" y="59" width="25" height="147" rx="4"/><rect x="264" y="38" width="25" height="168" rx="4"/></g><path d="M42 156L108 127L151 142L193 96L235 70L277 46" stroke="#A5CDCC" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><g fill="#D5E8E7"><circle cx="42" cy="156" r="4"/><circle cx="108" cy="127" r="4"/><circle cx="151" cy="142" r="4"/><circle cx="193" cy="96" r="4"/><circle cx="235" cy="70" r="4"/><circle cx="277" cy="46" r="4"/></g></svg></div>
    </section>
    <section class="sd-section" aria-labelledby="indicator-heading">
        <div class="sd-section-head"><div><h2 id="indicator-heading">Indikator strategis</h2><p>Ringkasan indikator Provinsi Sulawesi Barat</p></div><a href="{{ route('indikator') }}" class="sd-text-link">Lihat semua <span aria-hidden="true">↗</span></a></div>
        <div class="sd-kpi-grid">
            @php
                $homeIndicators = collect(config('sintesa_indicators.indicators', []))->keyBy('short');
                $homeItems = ['P0' => 'Kemiskinan', 'TPT' => 'Pengangguran (TPT)', 'IPM' => 'IPM', 'UHH' => 'Umur Harapan Hidup'];
            @endphp
            @foreach ($homeItems as $code => $label)
                @php
                    $item = $homeIndicators->get($code);
                    $values = $item['values'] ?? [];
                    $year = count($values) ? max(array_map('intval', array_keys($values))) : null;
                    $series = collect($item['series'] ?? []);
                    $index = $series->search(fn ($s) => strtolower($s['name']) === 'total');
                    $index = $index === false ? ($series->count() === 1 ? 0 : null) : $index;
                    $value = $year !== null && $index !== null ? ($values[$year][0][$index] ?? null) : null;
                @endphp
                <article class="sd-card sd-kpi">
                    <div class="sd-kpi-label"><span>{{ $label }}</span><span class="sd-kpi-icon"><x-icon name="indicator" /></span></div>
                    <div class="sd-kpi-value">{{ $value === null ? '—' : number_format($value, $item['decimals'] ?? 2, ',', '.') }} <small>{{ $item['unit'] ?? '' }}</small></div>
                    <p>{{ $value === null ? 'Data belum tersedia' : (($item['period'] ?? '') === 'Tahunan' ? $year : ($item['period'] ?? '').' '.$year) }}</p>
                </article>
            @endforeach
        </div>
    </section>
    <section class="sd-section" aria-labelledby="module-heading">
        <div class="sd-section-head"><div><h2 id="module-heading">Ruang eksplorasi</h2><p>Informasi dan referensi dalam satu ruang kerja.</p></div></div>
        <div class="sd-module-grid">
            @foreach ([['indikator', 'Indikator Strategis', 'Bandingkan capaian statistik antarwilayah.', 'indicator'], ['dashboard', 'Dashboard', 'Eksplorasi visualisasi statistik sosial.', 'dashboard'], ['kalender', 'Kalender kegiatan', 'Pantau jadwal kegiatan dan tahapan survei.', 'calendar'], ['fenomena', 'Fenomena sosial', 'Telusuri catatan dan konteks perubahan sosial.', 'phenomenon'], ['resources', 'Data & Resources', 'Akses publikasi, dataset, dan referensi.', 'folder']] as $module)
                <a href="{{ route($module[0]) }}" class="sd-card sd-module"><span class="sd-module-icon"><x-icon :name="$module[3]" /></span><span class="sd-module-copy"><strong>{{ $module[1] }}</strong><small>{{ $module[2] }}</small></span><span class="sd-module-arrow" aria-hidden="true">↗</span></a>
            @endforeach
        </div>
    </section>
@endsection
