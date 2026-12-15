<?php

namespace App\Services\Admin;

use App\Models\CalendarEvent;
use App\Models\DataResource;
use App\Models\Phenomenon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SummaryService
{
    public function getData(): array
    {
        $indicators = $this->indicatorStats();
        $datasets = $this->datasetStats();

        $today = now('Asia/Makassar')->toDateString();

        $upcomingQuery = CalendarEvent::query()
            ->whereRaw(
                'COALESCE(end_date, start_date) >= ?',
                [$today]
            );

        $upcomingEventCount = (clone $upcomingQuery)->count();

        $events = (clone $upcomingQuery)
            ->orderByRaw(
                'CASE WHEN start_date < ? THEN 0 ELSE 1 END',
                [$today]
            )
            ->orderBy('start_date')
            ->orderBy('id')
            ->limit(5)
            ->get([
                'id',
                'title',
                'start_date',
                'end_date',
                'location',
            ]);

        $phenomenaCount = Phenomenon::query()->count();
        $resourcesCount = DataResource::query()->count();

        $cards = [
            [
                'label' => 'Indikator Strategis',
                'value' => $indicators['active'],
                'description' => "{$indicators['published']} dipublikasikan · {$indicators['draft']} draft",
                'icon' => 'indicator',
                'url' => route('admin.indicators.index'),
            ],
            [
                'label' => 'Dashboard Statistik',
                'value' => $datasets['active'],
                'description' => "{$datasets['published']} dipublikasikan · {$datasets['draft']} draft",
                'icon' => 'dashboard',
                'url' => route('admin.dashboard.index'),
            ],
            [
                'label' => 'Agenda Mendatang',
                'value' => $upcomingEventCount,
                'description' => 'Agenda berlangsung atau akan datang',
                'icon' => 'calendar',
                'url' => route('admin.calendar.index'),
            ],
            [
                'label' => 'Fenomena Sosial',
                'value' => $phenomenaCount,
                'description' => 'Catatan fenomena tersimpan',
                'icon' => 'phenomenon',
                'url' => route('admin.phenomena.index'),
            ],
            [
                'label' => 'Data & Resources',
                'value' => $resourcesCount,
                'description' => 'Dokumen dan sumber data tersimpan',
                'icon' => 'folder',
                'url' => route('admin.resources.index'),
            ],
        ];

        $recent = collect()
            ->concat($this->recentRecords(
                'indicators',
                'name',
                'Indikator Strategis',
                'indicator',
                'admin.indicators.show'
            ))
            ->concat($this->recentRecords(
                'dashboard_datasets',
                'name',
                'Dashboard Statistik',
                'dashboard',
                'admin.dashboard.show'
            ))
            ->concat($this->recentRecords(
                'calendar_events',
                'title',
                'Kalender',
                'calendar',
                'admin.calendar.show'
            ))
            ->concat($this->recentRecords(
                'phenomena',
                'title',
                'Fenomena',
                'phenomenon',
                'admin.phenomena.show'
            ))
            ->concat($this->recentRecords(
                'data_resources',
                'title',
                'Data & Resources',
                'folder',
                'admin.resources.show'
            ))
            ->sortByDesc(
                fn(array $item) => $item['created_at']->timestamp
            )
            ->take(6)
            ->values();

        $modules = config(
            'sintesa_admin.navigation.content.items',
            []
        );

        return compact(
            'indicators',
            'datasets',
            'cards',
            'events',
            'recent',
            'modules'
        );
    }

    private function indicatorStats(): array
    {
        $total = DB::table('indicators')->count();

        $archived = DB::table('indicators')
            ->where('archived', true)
            ->count();

        $published = DB::table('indicators as i')
            ->where('i.archived', false)
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('indicator_publications as p')
                    ->whereColumn('p.indicator_id', 'i.id');
            })
            ->count();

        return [
            'total' => $total,
            'active' => max(0, $total - $archived),
            'published' => $published,
            'draft' => max(0, $total - $archived - $published),
            'archived' => $archived,
        ];
    }

    private function datasetStats(): array
    {
        $total = DB::table('dashboard_datasets')->count();

        $archived = DB::table('dashboard_datasets')
            ->where('archived', true)
            ->count();

        $published = DB::table('dashboard_datasets')
            ->where('archived', false)
            ->whereNotNull('published_at')
            ->count();

        return [
            'total' => $total,
            'active' => max(0, $total - $archived),
            'published' => $published,
            'draft' => max(0, $total - $archived - $published),
            'archived' => $archived,
        ];
    }

    private function recentRecords(
        string $table,
        string $titleColumn,
        string $module,
        string $icon,
        string $route
    ): Collection {
        return DB::table($table)
            ->select([
                'id',
                "{$titleColumn} as title",
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn(object $record) => [
                'title' => $record->title,
                'module' => $module,
                'icon' => $icon,
                'created_at' => Carbon::parse($record->created_at),
                'url' => route($route, $record->id),
            ]);
    }
}
