@extends('pages.layout.admin')

@section('title', 'Dashboard Statistik')

@section('content')

<x-admin.catalog-index title="Dashboard Statistik" description="Kelola dataset dan visualisasi statistik sosial."
    notice="dashboard_notice" item-name="dataset" column-title="Nama Dataset" search-placeholder="Cari dataset..."
    create-label="Tambah Dataset" :create-url="route('admin.dashboard.create')" :catalog="$catalog"
    :categories="$categories" :initial-filters="$initialFilters" />

@endsection