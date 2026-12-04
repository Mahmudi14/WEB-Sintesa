<?php

// Data ilustrasi untuk prototipe UI. Bukan statistik resmi.
return [
    'regions' => ['Sulawesi Barat', 'Majene', 'Polewali Mandar', 'Mamasa', 'Mamuju', 'Pasangkayu', 'Mamuju Tengah'],
    'categories' => ['Kemiskinan', 'Ketenagakerjaan', 'Pembangunan Manusia', 'Pendidikan', 'Kesehatan', 'Kependudukan', 'Lainnya'],
    'units' => ['%', 'Tahun', 'Jiwa', 'Rupiah', 'Poin', 'Indeks', 'Rasio', 'Orang'],
    'palette' => ['#2563EB', '#D97706', '#059669', '#7C3AED', '#DC2626', '#0891B2', '#DB2777', '#854D0E', '#65A30D', '#061E29'],
    'tables' => [
        ['id'=>'p0','name'=>'Persentase Penduduk Miskin','short'=>'P0','category'=>'Kemiskinan','unit'=>'%','source'=>'Susenas','description'=>'Persentase penduduk di bawah garis kemiskinan.','status'=>'Terbit','series'=>['Nilai'],'base'=>[[11.2],[12.3],[15.1],[12.8],[7.4],[5.1],[7.3]]],
        ['id'=>'tpt','name'=>'Tingkat Pengangguran Terbuka','short'=>'TPT','category'=>'Ketenagakerjaan','unit'=>'%','source'=>'Sakernas','description'=>'Persentase pengangguran terhadap angkatan kerja.','status'=>'Terbit','series'=>['Laki-laki','Perempuan','Total'],'base'=>[[3.4,2.7,3.1],[3.2,2.3,2.8],[3.7,3.0,3.4],[2.5,1.6,2.1],[4.1,3.4,3.8],[3.4,2.7,3.1],[2.8,2.3,2.6]]],
        ['id'=>'ipm','name'=>'Indeks Pembangunan Manusia','short'=>'IPM','category'=>'Pembangunan Manusia','unit'=>'Poin','source'=>'BPS','description'=>'Indeks capaian pembangunan manusia.','status'=>'Terbit','series'=>['Nilai'],'base'=>[[68.5],[69.2],[67.5],[65.7],[72.1],[70.3],[68.2]]],
        ['id'=>'tpak','name'=>'Tingkat Partisipasi Angkatan Kerja','short'=>'TPAK','category'=>'Ketenagakerjaan','unit'=>'%','source'=>'Sakernas','description'=>'Persentase angkatan kerja terhadap penduduk usia kerja.','status'=>'Terbit','series'=>['Laki-laki','Perempuan','Total'],'base'=>[[84,55,69.5],[83,53,68],[85,56,70],[82,58,70],[86,54,70],[84,51,67],[85,57,71]]],
        ['id'=>'aps','name'=>'Angka Partisipasi Sekolah','short'=>'APS','category'=>'Pendidikan','unit'=>'%','source'=>'Susenas','description'=>'Persentase penduduk yang bersekolah menurut kelompok umur.','status'=>'Terbit','series'=>['7–12 Tahun','13–15 Tahun','16–18 Tahun'],'base'=>[[99.2,95.4,73.5],[99.1,94.2,74.2],[99.3,95.1,72.5],[99.4,96.2,75.1],[99.1,95.2,74.8],[98.8,94.9,72.3],[99.2,95.5,73.1]]],
        ['id'=>'uhh','name'=>'Umur Harapan Hidup','short'=>'UHH','category'=>'Kesehatan','unit'=>'Tahun','source'=>'BPS','description'=>'Rata-rata perkiraan tahun hidup sejak lahir.','status'=>'Draft','series'=>['Nilai'],'base'=>[[70.2],[70.1],[69.8],[69.5],[71.2],[70.7],[70.0]]],
    ],
];
