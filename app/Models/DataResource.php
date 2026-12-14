<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataResource extends Model
{
    protected $fillable = [
        'title',
        'description',
        'category',
        'year',
        'source_name',
        'url',
    ];

    protected $casts = [
        'year' => 'integer',
    ];
}
