<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CalendarEvent extends Model
{
    protected $fillable = [
        'title',
        'start_date',
        'end_date',
        'location',
        'description',
        'identity_key',
    ];

    protected $casts = [
        'start_date' => 'immutable_date',
        'end_date' => 'immutable_date',
    ];

    public static function identity(array $data): string
    {
        return hash('sha256', json_encode([
            Str::lower(Str::squish($data['title'])),
            $data['start_date'],
            $data['end_date'] ?? $data['start_date'],
        ], JSON_THROW_ON_ERROR));
    }

    public function scopeOverlapping(
        Builder $query,
        string $start,
        string $end
    ): Builder {
        return $query
            ->where('start_date', '<=', $end)
            ->where(function (Builder $query) use ($start) {
                $query->where('end_date', '>=', $start)
                    ->orWhere(function (Builder $query) use ($start) {
                        $query->whereNull('end_date')
                            ->where('start_date', '>=', $start);
                    });
            });
    }

    public function occursOn(string $date): bool
    {
        return $this->start_date->toDateString() <= $date
            && ($this->end_date ?? $this->start_date)
            ->toDateString() >= $date;
    }

    public function dateLabel(): string
    {
        $start = $this->start_date->locale('id');
        $end = ($this->end_date ?? $start)->locale('id');

        if ($start->isSameDay($end)) {
            return $start->translatedFormat('j F Y');
        }

        if ($start->isSameMonth($end)) {
            return $start->day
                . '–'
                . $end->translatedFormat('j F Y');
        }

        return $start->translatedFormat('j F Y')
            . ' – '
            . $end->translatedFormat('j F Y');
    }
}
