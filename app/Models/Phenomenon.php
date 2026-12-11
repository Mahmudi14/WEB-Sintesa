<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Phenomenon extends Model
{
    protected $table = 'phenomena';

    protected $fillable = [
        'title',
        'description',
        'year',
        'identity_key',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
        ];
    }
}
