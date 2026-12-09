<?php

return [
    // Jenis grafik yang didukung
    'charts' => [
        'line' => 'Line Chart',
        'bar' => 'Bar Chart',
        'horizontal' => 'Horizontal Bar',
        'grouped' => 'Grouped Bar',
        'stacked' => 'Stacked Bar',
        'stacked100' => '100% Stacked Bar',
        'donut' => 'Donut Chart',
        'pyramid' => 'Piramida Penduduk',
    ],

    // Referensi urutan periode
    'periods' => [
        'annual' => [
            'Tahunan',
        ],

        'monthly' => [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ],

        'quarterly' => [
            'Triwulan I',
            'Triwulan II',
            'Triwulan III',
            'Triwulan IV',
        ],

        'semester' => [
            'Semester I',
            'Semester II',
        ],
    ],

    // Batas import Excel
    'import' => [
        'max_file_kb' => 5120,
        'max_rows' => 10000,
        'max_columns' => 30,
        'max_cells' => 60000,
        'max_series' => 20,
        'max_dimensions' => 3,
        'max_zip_entries' => 2000,
        'max_uncompressed_bytes' => 32 * 1024 * 1024,
        'preview_ttl' => 1800,
    ],
];
