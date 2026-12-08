<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\DashboardDataset;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // Halaman dashboard statistik
    public function index(): View
    {
        $datasets = DashboardDataset::query()
            ->published()
            ->orderBy('category')
            ->orderBy('name')
            ->orderBy('id')
            ->get([
                'id',
                'name',
                'category',
                'unit',
            ]);

        return view('pages.portal.dashboard', compact('datasets'));
    }
}
