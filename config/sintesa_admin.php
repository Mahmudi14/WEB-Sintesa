<?php

return [

    'navigation' => [

        'main' => [
            'label' => 'Menu Utama',
            'items' => [
                [
                    'name' => 'Ringkasan',
                    'route' => 'admin.dashboard',
                    'active' => 'admin.dashboard',
                    'icon' => 'dashboard',
                ],
            ],
        ],

        'content' => [
            'label' => 'Pengelolaan Data',
            'items' => [
                [
                    'name' => 'Indikator Strategis',
                    'route' => 'admin.indicators.index',
                    'active' => 'admin.indicators.*',
                    'icon' => 'indicator',
                    'description' => 'Kelola indikator, seri, periode, dan nilai statistik.',
                ],
                [
                    'name' => 'Dashboard Statistik',
                    'route' => 'admin.dashboard.index',
                    'active' => 'admin.dashboard.*',
                    'icon' => 'dashboard',
                    'description' => 'Kelola dataset dan publikasi visualisasi statistik.',
                ],
                [
                    'name' => 'Kalender',
                    'route' => 'admin.calendar.index',
                    'active' => 'admin.calendar.*',
                    'icon' => 'calendar',
                    'description' => 'Kelola jadwal kegiatan dan agenda statistik.',
                ],
                [
                    'name' => 'Fenomena',
                    'route' => 'admin.phenomena.index',
                    'active' => 'admin.phenomena.*',
                    'icon' => 'phenomenon',
                    'description' => 'Kelola catatan fenomena sosial antarwilayah.',
                ],
                [
                    'name' => 'Data & Resources',
                    'route' => 'admin.resources.index',
                    'active' => 'admin.resources.*',
                    'icon' => 'folder',
                    'description' => 'Kelola dokumen, publikasi, dan sumber data.',
                ],
            ],
        ],

        'settings' => [
            'label' => 'Pengaturan',
            'items' => [
                [
                    'name' => 'Pengaturan Beranda',
                    'route' => 'admin.home.index',
                    'active' => 'admin.home.*',
                    'icon' => 'home',
                    'description' => 'Kelola indikator unggulan dan tampilan beranda.',
                ],
            ],
        ],

    ],

];
