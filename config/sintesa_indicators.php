
<?php

/*
|--------------------------------------------------------------------------
| SINTESA - Indikator Strategis
|--------------------------------------------------------------------------
|
| Konfigurasi data indikator untuk tahap pengembangan.
| Ganti dengan data statistik resmi sebelum publikasi.
|
| Urutan wilayah:
| Sulawesi Barat, Majene, Polewali Mandar, Mamasa,
| Mamuju, Pasangkayu, Mamuju Tengah.
|
| Warna visualisasi ditentukan secara otomatis melalui
| konfigurasi config/sintesa.php.
|
*/

$definitions = [

    /*
    |--------------------------------------------------------------------------
    | Persentase Penduduk Miskin
    |--------------------------------------------------------------------------
    */

    [
        'id' => 'poverty',
        'category' => 'Kemiskinan',
        'name' => 'Persentase Penduduk Miskin',
        'short' => 'P0',
        'period' => 'Maret',
        'unit' => '%',
        'decimals' => 2,
        'scale' => 20,

        'series' => [
            ['name' => 'Penduduk miskin'],
        ],

        'base' => [
            [10.20],
            [12.40],
            [15.20],
            [13.10],
            [6.80],
            [4.60],
            [7.20],
        ],

        'step' => -0.35,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tingkat Pengangguran Terbuka
    |--------------------------------------------------------------------------
    */

    [
        'id' => 'unemployment',
        'category' => 'Ketenagakerjaan',
        'name' => 'Tingkat Pengangguran Terbuka',
        'short' => 'TPT',
        'period' => 'Agustus',
        'unit' => '%',
        'decimals' => 2,
        'scale' => 5,

        'series' => [
            ['name' => 'Laki-laki'],
            ['name' => 'Perempuan'],
            ['name' => 'Total'],
        ],

        'base' => [
            [3.40, 2.70, 3.10],
            [3.20, 2.30, 2.80],
            [3.70, 3.00, 3.40],
            [2.50, 1.60, 2.10],
            [4.10, 3.40, 3.80],
            [3.40, 2.70, 3.10],
            [2.80, 2.30, 2.60],
        ],

        'step' => -0.15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Indeks Pembangunan Manusia
    |--------------------------------------------------------------------------
    */

    [
        'id' => 'hdi',
        'category' => 'Pembangunan Manusia',
        'name' => 'Indeks Pembangunan Manusia',
        'short' => 'IPM',
        'period' => 'Tahunan',
        'unit' => 'poin',
        'decimals' => 2,
        'scale' => 100,

        'series' => [
            ['name' => 'IPM'],
        ],

        'base' => [
            [70.70],
            [71.20],
            [70.80],
            [68.40],
            [72.10],
            [71.30],
            [69.50],
        ],

        'step' => 0.55,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tingkat Partisipasi Angkatan Kerja
    |--------------------------------------------------------------------------
    */

    [
        'id' => 'participation',
        'category' => 'Ketenagakerjaan',
        'name' => 'Tingkat Partisipasi Angkatan Kerja',
        'short' => 'TPAK',
        'period' => 'Agustus',
        'unit' => '%',
        'decimals' => 2,
        'scale' => 100,

        'series' => [
            ['name' => 'Laki-laki'],
            ['name' => 'Perempuan'],
            ['name' => 'Total'],
        ],

        'base' => [
            [82.40, 55.20, 68.90],
            [81.70, 54.20, 67.90],
            [83.10, 57.30, 70.20],
            [84.60, 59.80, 72.10],
            [81.10, 51.20, 66.20],
            [83.80, 53.40, 68.70],
            [82.20, 55.60, 69.00],
        ],

        'step' => 0.45,
    ],

    /*
    |--------------------------------------------------------------------------
    | Angka Partisipasi Sekolah
    |--------------------------------------------------------------------------
    */

    [
        'id' => 'school',
        'category' => 'Pendidikan',
        'name' => 'Angka Partisipasi Sekolah',
        'short' => 'APS',
        'period' => 'Tahunan',
        'unit' => '%',
        'decimals' => 2,
        'scale' => 100,

        'series' => [
            ['name' => '7–12 tahun'],
            ['name' => '13–15 tahun'],
            ['name' => '16–18 tahun'],
        ],

        'base' => [
            [98.20, 94.30, 73.50],
            [98.70, 95.60, 75.10],
            [98.40, 94.90, 74.70],
            [97.60, 92.40, 70.30],
            [98.90, 96.00, 77.30],
            [98.10, 93.90, 72.40],
            [97.70, 92.90, 71.50],
        ],

        'step' => 0.30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Umur Harapan Hidup
    |--------------------------------------------------------------------------
    */

    [
        'id' => 'life',
        'category' => 'Kesehatan',
        'name' => 'Umur Harapan Hidup',
        'short' => 'UHH',
        'period' => 'Tahunan',
        'unit' => 'tahun',
        'decimals' => 2,
        'scale' => 100,

        'series' => [
            ['name' => 'UHH'],
        ],

        'base' => [
            [71.30],
            [70.10],
            [71.20],
            [70.40],
            [72.10],
            [72.30],
            [71.10],
        ],

        'step' => 0.20,
    ],

];


/*
|--------------------------------------------------------------------------
| Reference Years
|--------------------------------------------------------------------------
*/

$years = [
    2023,
    2024,
    2025,
];

$baseYear = 2025;


/*
|--------------------------------------------------------------------------
| Administrative Regions
|--------------------------------------------------------------------------
*/

$regions = [
    'Sulawesi Barat',
    'Majene',
    'Polewali Mandar',
    'Mamasa',
    'Mamuju',
    'Pasangkayu',
    'Mamuju Tengah',
];


/*
|--------------------------------------------------------------------------
| Generate Indicator Values
|--------------------------------------------------------------------------
*/

$indicators = [];

foreach ($definitions as $definition) {

    $base = $definition['base'];
    $step = $definition['step'];

    unset(
        $definition['base'],
        $definition['step']
    );

    $definition['values'] = [];

    foreach ($years as $year) {

        $definition['values'][$year] = array_map(

            fn($row) => array_map(

                fn($value) => round(
                    $value + ($year - $baseYear) * $step,
                    $definition['decimals']
                ),

                $row

            ),

            $base

        );
    }

    $indicators[] = $definition;
}


/*
|--------------------------------------------------------------------------
| Return Configuration
|--------------------------------------------------------------------------
*/

return [

    'years' => $years,

    'regions' => $regions,

    'indicators' => $indicators,

];
