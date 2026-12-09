<?php

namespace App\Services;

use App\Models\CalendarEvent;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CalendarService
{
    public const MONTHS = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
    ];

    private const SESSION_KEY = 'calendar_import_token';

    public static function eventRules(): array
    {
        return [
            'title' => 'required|string|max:255',

            'start_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:1900-01-01',
                'before_or_equal:2100-12-31',
            ],

            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
                'before_or_equal:2100-12-31',
            ],

            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
        ];
    }

    public static function attributes(): array
    {
        return [
            'title' => 'judul agenda',
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal selesai',
            'location' => 'lokasi',
            'description' => 'deskripsi',
        ];
    }

    public static function normalize(array $data): array
    {
        $data = array_merge([
            'end_date' => null,
            'location' => null,
            'description' => null,
        ], $data);

        $data['title'] = Str::squish($data['title']);

        $data['end_date'] =
            $data['end_date'] === $data['start_date']
            ? null
            : $data['end_date'];

        $data['identity_key'] = CalendarEvent::identity($data);

        return $data;
    }

    public function create(array $data): CalendarEvent
    {
        $data = self::normalize($data);

        $event = CalendarEvent::createOrFirst(
            ['identity_key' => $data['identity_key']],
            $data
        );

        if (! $event->wasRecentlyCreated) {
            $this->duplicate();
        }

        return $event;
    }

    public function update(
        CalendarEvent $event,
        array $data
    ): void {
        try {
            $event->update(self::normalize($data));
        } catch (UniqueConstraintViolationException) {
            $this->duplicate();
        }
    }

    public function getIndexData(array $filters): array
    {
        $query = CalendarEvent::query();

        $q = trim($filters['q'] ?? '');
        $year = $filters['year'] ?? null;
        $month = $filters['month'] ?? null;

        if ($q !== '') {
            $this->search($query, $q);
        }

        if ($year) {
            $start = CarbonImmutable::create(
                (int) $year,
                (int) ($month ?: 1),
                1
            );

            $end = $month
                ? $start->endOfMonth()
                : $start->endOfYear();

            $query->overlapping(
                $start->toDateString(),
                $end->toDateString()
            );
        }

        $bounds = CalendarEvent::query()
            ->selectRaw(
                'MIN(start_date) as first_date,
                MAX(COALESCE(end_date, start_date)) as last_date'
            )
            ->first();

        $currentYear = now('Asia/Makassar')->year;

        $first = $bounds->first_date
            ? (int) substr($bounds->first_date, 0, 4)
            : $currentYear;

        $last = $bounds->last_date
            ? (int) substr($bounds->last_date, 0, 4)
            : $currentYear;

        $years = range(
            max(
                $last,
                $currentYear,
                (int) ($year ?: $currentYear)
            ),
            min(
                $first,
                $currentYear,
                (int) ($year ?: $currentYear)
            )
        );

        $events = $query
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $months = self::MONTHS;

        return compact(
            'events',
            'q',
            'year',
            'month',
            'years',
            'months'
        );
    }

    public function getPortalData(array $input): array
    {
        $today = CarbonImmutable::now(
            'Asia/Makassar'
        )->startOfDay();

        $q = trim($input['q'] ?? '');

        $selectedDate = $input['date'] ?? null;

        $selectedEvent = isset($input['event'])
            ? CalendarEvent::findOrFail($input['event'])
            : null;

        $range = $q !== ''
            ? $this->dateRange($q)
            : null;

        if ($selectedEvent) {
            if (
                ! $selectedDate ||
                ! $selectedEvent->occursOn($selectedDate)
            ) {
                $selectedDate = $selectedEvent
                    ->start_date
                    ->toDateString();
            }
        } elseif ($range && $range[0] === $range[1]) {
            $selectedDate = $range[0];
        }

        $month = CarbonImmutable::parse(
            $selectedDate
                ?? (
                    isset($input['month'])
                    ? $input['month'] . '-01'
                    : ($range[0] ?? $today->toDateString())
                ),
            'Asia/Makassar'
        )->startOfMonth();

        $monthStart = $month->toDateString();

        $monthEnd = $month
            ->endOfMonth()
            ->toDateString();

        $events = CalendarEvent::query()
            ->overlapping($monthStart, $monthEnd)
            ->orderBy('start_date')
            ->orderBy('id')
            ->get();

        $results = null;

        if (
            $q !== '' &&
            ! ($range && $range[0] === $range[1])
        ) {
            $query = CalendarEvent::query();

            $this->search($query, $q);

            $results = $query
                ->orderBy('start_date')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString();
        }

        $offset = $month->dayOfWeekIso - 1;

        $weekCount = (int) ceil(
            ($offset + $month->daysInMonth) / 7
        );

        $days = [];

        for ($i = 0; $i < $weekCount * 7; $i++) {
            $date = $month->addDays($i - $offset);

            $iso = $date->toDateString();

            $inMonth = $date->isSameMonth($month);

            $days[] = [
                'date' => $iso,
                'number' => $date->day,
                'inMonth' => $inMonth,
                'weekend' => $date->isWeekend(),
                'today' => $date->isSameDay($today),

                'count' => $inMonth
                    ? $events->filter(
                        fn($event) => $event->occursOn($iso)
                    )->count()
                    : 0,
            ];
        }

        return compact(
            'today',
            'q',
            'month',
            'monthStart',
            'monthEnd',
            'events',
            'results',
            'days',
            'weekCount',
            'selectedDate',
            'selectedEvent'
        );
    }

    public function searchPortal(string $q): array
    {
        $q = trim($q);

        if ($q === '') {
            return [
                'items' => [],
                'hasMore' => false,
            ];
        }

        $range = $this->dateRange($q);

        $query = CalendarEvent::query();

        $this->search($query, $q);

        $events = $query
            ->orderBy('start_date')
            ->orderBy('id')
            ->limit(21)
            ->get();

        $items = [];

        if ($range) {
            $date = CarbonImmutable::parse($range[0])
                ->locale('id');

            $isExactDate = $range[0] === $range[1];

            $items[] = [
                'title' => $isExactDate
                    ? $date->translatedFormat('j F Y')
                    : $date->translatedFormat('F Y'),

                'label' => 'Buka kalender',

                'url' => route('kalender', $isExactDate
                    ? ['date' => $range[0]]
                    : ['month' => $date->format('Y-m')]),
            ];
        }

        foreach ($events->take(20) as $event) {
            $date = $event->start_date->toDateString();

            if ($range) {
                $date = max($date, $range[0]);
            }

            $items[] = [
                'title' => $event->title,
                'label' => $event->dateLabel(),
                'url' => route('kalender', [
                    'event' => $event->id,
                    'date' => $date,
                ]),
            ];
        }

        return [
            'items' => $items,
            'hasMore' => $events->count() > 20,
        ];
    }

    private function search(
        Builder $query,
        string $q
    ): void {
        $range = $this->dateRange($q);

        if ($range) {
            $query->overlapping(...$range);

            return;
        }

        $words = preg_split(
            '/\s+/u',
            $q,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        foreach ($words as $word) {
            $query->where(
                'title',
                'like',
                '%' . $word . '%'
            );
        }
    }

    public static function parseDate(string $value): ?string
    {
        $value = trim($value);

        if (preg_match(
            '/^(\d{4})-(\d{1,2})-(\d{1,2})$/D',
            $value,
            $matches
        )) {
            [, $year, $month, $day] = $matches;
        } elseif (preg_match(
            '/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})$/D',
            $value,
            $matches
        )) {
            [, $day, $month, $year] = $matches;
        } elseif (preg_match(
            '/^(\d{1,2})\s+(\p{L}+)\s+(\d{4})$/uD',
            $value,
            $matches
        )) {
            [, $day, $name, $year] = $matches;

            $index = array_search(
                Str::lower($name),
                array_map('strtolower', self::MONTHS),
                true
            );

            $month = $index === false
                ? 0
                : $index + 1;
        } else {
            return null;
        }

        return (int) $year >= 1900
            && (int) $year <= 2100
            && checkdate(
                (int) $month,
                (int) $day,
                (int) $year
            )
            ? sprintf(
                '%04d-%02d-%02d',
                $year,
                $month,
                $day
            )
            : null;
    }

    private function dateRange(string $q): ?array
    {
        if ($date = self::parseDate($q)) {
            return [$date, $date];
        }

        if (
            preg_match('/^(\d{4})$/D', $q, $matches) &&
            (int) $matches[1] >= 1900 &&
            (int) $matches[1] <= 2100
        ) {
            return [
                $matches[1] . '-01-01',
                $matches[1] . '-12-31',
            ];
        }

        if (preg_match(
            '/^(\d{4})-(\d{2})$/D',
            $q
        )) {
            $date = self::parseDate($q . '-01');
        } elseif (preg_match(
            '/^(\p{L}+)\s+(\d{4})$/uD',
            $q
        )) {
            $date = self::parseDate('1 ' . $q);
        } else {
            return null;
        }

        return $date
            ? [
                $date,
                CarbonImmutable::parse($date)
                    ->endOfMonth()
                    ->toDateString(),
            ]
            : null;
    }

    public function rememberPreview(
        Session $session,
        array $rows,
        string $userId
    ): void {
        $keys = array_column($rows, 'identity_key');

        $existing = [];

        foreach (array_chunk($keys, 500) as $chunk) {
            $records = CalendarEvent::whereIn(
                'identity_key',
                $chunk
            )->pluck('identity_key');

            foreach ($records as $key) {
                $existing[$key] = true;
            }
        }

        $seen = [];

        foreach ($rows as &$row) {
            $key = $row['identity_key'];

            $row['duplicate'] =
                isset($existing[$key]) ||
                isset($seen[$key]);

            $seen[$key] = true;
        }

        unset($row);

        $token = Str::random(48);

        $preview = [
            'token' => $token,
            'user_id' => $userId,
            'rows' => $rows,
        ];

        if (! Cache::store('file')->put(
            $this->cacheKey($token),
            $preview,
            1800
        )) {
            $this->fail(
                'Preview tidak dapat disimpan. Silakan coba kembali.'
            );
        }

        $this->clearPreview($session);

        $session->put(self::SESSION_KEY, $token);
    }

    public function activePreview(
        Session $session,
        string $userId
    ): ?array {
        $token = $session->get(self::SESSION_KEY);

        if (! is_string($token)) {
            return null;
        }

        $preview = Cache::store('file')->get(
            $this->cacheKey($token)
        );

        return is_array($preview)
            && ($preview['user_id'] ?? null) === $userId
            && ($preview['token'] ?? null) === $token
            ? $preview
            : null;
    }

    public function commitImport(
        Session $session,
        string $userId,
        string $token
    ): array {
        $preview = $this->requirePreview(
            $session,
            $userId,
            $token
        );

        $result = DB::transaction(function () use ($preview) {
            $created = 0;

            foreach ($preview['rows'] as $row) {
                if ($row['duplicate']) {
                    continue;
                }

                unset($row['duplicate']);

                $event = CalendarEvent::createOrFirst(
                    ['identity_key' => $row['identity_key']],
                    $row
                );

                $created += (int) $event->wasRecentlyCreated;
            }

            return [
                $created,
                count($preview['rows']) - $created,
            ];
        });

        $this->clearPreview($session, $token);

        return $result;
    }

    public function cancelImport(
        Session $session,
        string $userId,
        string $token
    ): void {
        $this->requirePreview(
            $session,
            $userId,
            $token
        );

        $this->clearPreview($session, $token);
    }

    private function requirePreview(
        Session $session,
        string $userId,
        string $token
    ): array {
        $preview = $this->activePreview(
            $session,
            $userId
        );

        if (
            ! $preview ||
            ! hash_equals($preview['token'], $token)
        ) {
            $this->fail(
                'Preview tidak tersedia atau telah kedaluwarsa. Lakukan import ulang.'
            );
        }

        return $preview;
    }

    private function clearPreview(
        Session $session,
        ?string $expected = null
    ): void {
        $token = $session->get(self::SESSION_KEY);

        if (
            is_string($token) &&
            (
                $expected === null ||
                hash_equals($expected, $token)
            )
        ) {
            $session->forget(self::SESSION_KEY);

            Cache::store('file')->forget(
                $this->cacheKey($token)
            );
        }
    }

    private function cacheKey(string $token): string
    {
        return 'sintesa-calendar-preview-' . $token;
    }

    private function duplicate(): never
    {
        throw ValidationException::withMessages([
            'title' => 'Agenda dengan judul dan rentang tanggal yang sama sudah tersedia.',
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
