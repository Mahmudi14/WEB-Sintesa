@extends('pages.layout.admin')

@section('title', 'Indikator Strategis')

@section('content')

<x-admin.catalog-index title="Indikator Strategis" description="Kelola tabel dan data indikator statistik sosial."
    notice="indicator_notice" item-name="tabel" column-title="Nama Tabel" search-placeholder="Cari indikator..."
    create-label="Tambah Tabel" :create-url="route('admin.indicators.create')" :catalog="$catalog"
    :categories="$categories" :initial-filters="$initialFilters" :show-short="true" />

@endsection