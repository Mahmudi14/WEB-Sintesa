<?php

// Development fixtures only. Replace with approved statistical data before deployment.
// Row order: province, Majene, Polewali Mandar, Mamasa, Mamuju, Pasangkayu, Mamuju Tengah.
// Each row contains one value per series, in the order defined in 'series'.
$definitions = [
    [
        'id' => 'poverty', 'category' => 'Kemiskinan', 'name' => 'Persentase Penduduk Miskin',
        'short' => 'P0', 'period' => 'Maret', 'unit' => '%', 'decimals' => 2,
        'scale' => 20, 'series' => [['name' => 'Penduduk miskin', 'color' => '#5F9598']],
        'base' => [[10.20], [12.40], [15.20], [13.10], [6.80], [4.60], [7.20]],
        'step' => -0.35,
    ],
    [
        'id' => 'unemployment', 'category' => 'Ketenagakerjaan', 'name' => 'Tingkat Pengangguran Terbuka',
        'short' => 'TPT', 'period' => 'Agustus', 'unit' => '%', 'decimals' => 2,
        'scale' => 5, 'series' => [
            ['name' => 'Laki-laki', 'color' => '#1D546D'], ['name' => 'Perempuan', 'color' => '#5F9598'],
            ['name' => 'Total', 'color' => '#061E29'],
        ],
        'base' => [[3.4,2.7,3.1], [3.2,2.3,2.8], [3.7,3.0,3.4], [2.5,1.6,2.1], [4.1,3.4,3.8], [3.4,2.7,3.1], [2.8,2.3,2.6]],
        'step' => -0.15,
    ],
    [
        'id' => 'hdi', 'category' => 'Pembangunan Manusia', 'name' => 'Indeks Pembangunan Manusia',
        'short' => 'IPM', 'period' => 'Tahunan', 'unit' => 'poin', 'decimals' => 2,
        'scale' => 100, 'series' => [['name' => 'IPM', 'color' => '#5F9598']],
        'base' => [[70.70], [71.20], [70.80], [68.40], [72.10], [71.30], [69.50]],
        'step' => 0.55,
    ],
    [
        'id' => 'participation', 'category' => 'Ketenagakerjaan', 'name' => 'Tingkat Partisipasi Angkatan Kerja',
        'short' => 'TPAK', 'period' => 'Agustus', 'unit' => '%', 'decimals' => 2,
        'scale' => 100, 'series' => [
            ['name' => 'Laki-laki', 'color' => '#1D546D'], ['name' => 'Perempuan', 'color' => '#5F9598'],
            ['name' => 'Total', 'color' => '#061E29'],
        ],
        'base' => [[82.4,55.2,68.9], [81.7,54.2,67.9], [83.1,57.3,70.2], [84.6,59.8,72.1], [81.1,51.2,66.2], [83.8,53.4,68.7], [82.2,55.6,69.0]],
        'step' => 0.45,
    ],
    [
        'id' => 'school', 'category' => 'Pendidikan', 'name' => 'Angka Partisipasi Sekolah',
        'short' => 'APS', 'period' => 'Tahunan', 'unit' => '%', 'decimals' => 2,
        'scale' => 100, 'series' => [
            ['name' => '7–12 tahun', 'color' => '#1D546D'], ['name' => '13–15 tahun', 'color' => '#5F9598'],
            ['name' => '16–18 tahun', 'color' => '#061E29'],
        ],
        'base' => [[98.2,94.3,73.5], [98.7,95.6,75.1], [98.4,94.9,74.7], [97.6,92.4,70.3], [98.9,96.0,77.3], [98.1,93.9,72.4], [97.7,92.9,71.5]],
        'step' => 0.3,
    ],
    [
        'id' => 'life', 'category' => 'Kesehatan', 'name' => 'Umur Harapan Hidup',
        'short' => 'UHH', 'period' => 'Tahunan', 'unit' => 'tahun', 'decimals' => 2,
        'scale' => 100, 'series' => [['name' => 'UHH', 'color' => '#5F9598']],
        'base' => [[71.3], [70.1], [71.2], [70.4], [72.1], [72.3], [71.1]],
        'step' => 0.2,
    ],
];

$years = [2023, 2024, 2025];
$indicators = [];
foreach ($definitions as $definition) {
    $base = $definition['base'];
    $step = $definition['step'];
    unset($definition['base'], $definition['step']);
    foreach ($years as $year) {
        $definition['values'][$year] = array_map(
            fn ($row) => array_map(fn ($value) => round($value + ($year - 2025) * $step, 2), $row),
            $base
        );
    }
    $indicators[] = $definition;
}

return [
    'years' => $years,
    'regions' => ['Sulawesi Barat', 'Majene', 'Polewali Mandar', 'Mamasa', 'Mamuju', 'Pasangkayu', 'Mamuju Tengah'],
    'indicators' => $indicators,
];
