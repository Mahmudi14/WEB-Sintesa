<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DashboardDataset extends Model
{
    protected $fillable = [
        'name',
        'category',
        'unit',
    ];

    protected $casts = [
        'dimensions' => 'array',
        'composition_axes' => 'array',
        'allowed_charts' => 'array',
        'published_at' => 'datetime',
        'archived' => 'boolean',
        'revision' => 'integer',
    ];

    // Dataset yang tersedia untuk publik
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('archived', false)
            ->whereNotNull('published_at');
    }
}
