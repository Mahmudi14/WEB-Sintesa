<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Indicator extends Model
{
    protected $fillable = ['name', 'short', 'category', 'unit', 'source', 'description', 'spreadsheet_url', 'period'];
    protected $casts = ['archived' => 'boolean', 'revision' => 'integer'];
}
