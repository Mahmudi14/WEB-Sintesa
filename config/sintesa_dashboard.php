
<?php

$years = [2023, 2024, 2025];

$regions = [
    'Majene',
    'Polewali Mandar',
    'Mamasa',
    'Mamuju',
    'Pasangkayu',
    'Mamuju Tengah',
];

/*
|--------------------------------------------------------------------------
| Helper
|--------------------------------------------------------------------------
*/

$series = static fn($name, $values) => [
    'name' => $name,
    'values' => $values,
];

$frame = static fn($region, $year, $labels, $series) => [
    'region' => $region,
    'year' => $year,
    'labels' => $labels,
    'series' => $series,
];

/*
|--------------------------------------------------------------------------
| Dataset Kependudukan
|--------------------------------------------------------------------------
*/

$population = [
    'Majene'          => [174, 177, 180],
    'Polewali Mandar' => [483, 492, 500],
    'Mamasa'          => [164, 167, 170],
    'Mamuju'          => [280, 287, 295],
    'Pasangkayu'      => [188, 194, 200],
    'Mamuju Tengah'   => [138, 144, 150],
];

$provincePopulation = [];

foreach (array_keys($years) as $index) {
    $provincePopulation[] = array_sum(
        array_column($population, $index)
    );
}

$population = [
    'Sulawesi Barat' => $provincePopulation,
    ...$population,
];

$populationTrends = [];

foreach ($population as $region => $values) {
    $populationTrends[] = $frame(
        $region,
        null,
        $years,
        [$series('Jumlah penduduk', $values)]
    );
}

$populationComparison = [];

foreach ($years as $index => $year) {
    $values = [];

    foreach ($regions as $region) {
        $values[] = $population[$region][$index];
    }

    $populationComparison[] = $frame(
        'Seluruh kabupaten',
        $year,
        $regions,
        [$series('Jumlah penduduk', $values)]
    );
}

$ageGroups = [
    '0–9',
    '10–19',
    '20–29',
    '30–39',
    '40–49',
    '50–59',
    '60–69',
    '70–79',
    '80+',
];

$populationPyramid = [
    $frame(
        'Sulawesi Barat',
        2025,
        $ageGroups,
        [
            $series('Laki-laki', [
                145,
                143,
                130,
                111,
                88,
                65,
                38,
                19,
                6,
            ]),
            $series('Perempuan', [
                139,
                138,
                126,
                110,
                89,
                68,
                43,
                27,
                10,
            ]),
        ]
    ),
];

/*
|--------------------------------------------------------------------------
| Dataset Ketenagakerjaan
|--------------------------------------------------------------------------
*/

$unemployment = [
    $frame(
        'Seluruh kabupaten',
        2025,
        $regions,
        [
            $series('Laki-laki', [
                3.20,
                3.70,
                2.50,
                4.10,
                3.40,
                2.80,
            ]),
            $series('Perempuan', [
                2.30,
                3.00,
                1.60,
                3.40,
                2.70,
                2.30,
            ]),
            $series('Total', [
                2.80,
                3.40,
                2.10,
                3.80,
                3.10,
                2.60,
            ]),
        ]
    ),
];

$formalWorkers = [25, 65, 18, 45, 30, 20];

$informalWorkers = [55, 170, 62, 90, 65, 50];

$employmentComposition = [
    $frame(
        'Seluruh kabupaten',
        2025,
        $regions,
        [
            $series('Formal', $formalWorkers),
            $series('Informal', $informalWorkers),
        ]
    ),
];

$employmentDonut = [
    $frame(
        'Sulawesi Barat',
        2025,
        ['Formal', 'Informal'],
        [
            $series('Penduduk bekerja', [
                array_sum($formalWorkers),
                array_sum($informalWorkers),
            ]),
        ]
    ),
];

/*
|--------------------------------------------------------------------------
| Dataset Kesejahteraan Rakyat
|--------------------------------------------------------------------------
*/

$poverty = [
    'Sulawesi Barat'  => [10.90, 10.55, 10.20],
    'Majene'          => [13.10, 12.80, 12.40],
    'Polewali Mandar' => [16.20, 15.80, 15.20],
    'Mamasa'          => [14.00, 13.50, 13.10],
    'Mamuju'          => [7.50, 7.10, 6.80],
    'Pasangkayu'      => [5.20, 4.90, 4.60],
    'Mamuju Tengah'   => [8.10, 7.60, 7.20],
];

$povertyTrends = [];

foreach ($poverty as $region => $values) {
    $povertyTrends[] = $frame(
        $region,
        null,
        $years,
        [$series('Persentase penduduk miskin', $values)]
    );
}

$povertyComparison = [];

foreach ($years as $index => $year) {
    $values = [];

    foreach ($regions as $region) {
        $values[] = $poverty[$region][$index];
    }

    $povertyComparison[] = $frame(
        'Seluruh kabupaten',
        $year,
        $regions,
        [$series('Penduduk miskin', $values)]
    );
}

/*
|--------------------------------------------------------------------------
| Konfigurasi Visualisasi Dashboard
|--------------------------------------------------------------------------
|
| enabled = true  : ditampilkan kepada pengunjung
| enabled = false : disembunyikan dari pengunjung
|
*/

return [

    'charts' => [

        [
            'id' => 'population-trend',
            'category' => 'Kependudukan',
            'title' => 'Perkembangan Jumlah Penduduk',
            'type' => 'line',
            'unit' => 'Ribu jiwa',
            'period' => 'Tahunan',
            'enabled' => true,
            'frames' => $populationTrends,
        ],

        [
            'id' => 'population-pyramid',
            'category' => 'Kependudukan',
            'title' => 'Piramida Penduduk',
            'type' => 'pyramid',
            'unit' => 'Ribu jiwa',
            'period' => 'Tahunan',
            'enabled' => true,
            'frames' => $populationPyramid,
        ],

        [
            'id' => 'population-distribution',
            'category' => 'Kependudukan',
            'title' => 'Distribusi Penduduk Menurut Kabupaten',
            'type' => 'horizontal',
            'unit' => 'Ribu jiwa',
            'period' => 'Tahunan',
            'enabled' => true,
            'frames' => $populationComparison,
        ],

        [
            'id' => 'unemployment-grouped',
            'category' => 'Ketenagakerjaan',
            'title' => 'Tingkat Pengangguran Terbuka',
            'type' => 'grouped',
            'unit' => '%',
            'period' => 'Agustus',
            'enabled' => true,
            'frames' => $unemployment,
        ],

        [
            'id' => 'employment-stacked',
            'category' => 'Ketenagakerjaan',
            'title' => 'Jumlah Pekerja Formal dan Informal',
            'type' => 'stacked',
            'unit' => 'Ribu jiwa',
            'period' => 'Agustus',
            'enabled' => true,
            'frames' => $employmentComposition,
        ],

        [
            'id' => 'employment-stacked100',
            'category' => 'Ketenagakerjaan',
            'title' => 'Persentase Pekerja Formal dan Informal',
            'type' => 'stacked100',
            'unit' => '%',
            'period' => 'Agustus',
            'enabled' => true,
            'frames' => $employmentComposition,
        ],

        [
            'id' => 'employment-donut',
            'category' => 'Ketenagakerjaan',
            'title' => 'Komposisi Penduduk Bekerja',
            'type' => 'donut',
            'unit' => 'Ribu jiwa',
            'period' => 'Agustus',
            'enabled' => true,
            'frames' => $employmentDonut,
        ],

        [
            'id' => 'poverty-trend',
            'category' => 'Kesejahteraan Rakyat',
            'title' => 'Perkembangan Kemiskinan',
            'type' => 'line',
            'unit' => '%',
            'period' => 'Maret',
            'enabled' => true,
            'frames' => $povertyTrends,
        ],

        [
            'id' => 'poverty-comparison',
            'category' => 'Kesejahteraan Rakyat',
            'title' => 'Kemiskinan Menurut Kabupaten',
            'type' => 'bar',
            'unit' => '%',
            'period' => 'Maret',
            'enabled' => false,
            'frames' => $povertyComparison,
        ],

    ],

];
