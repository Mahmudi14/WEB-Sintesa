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
        $currentYear = now('Asia/Makassar')->year;

        $events = CalendarEvent::query()
            ->select([
                'id',
                'title',
                'start_date',
                'end_date',
                'location',
            ])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $year = array_key_exists('year', $filters)
            ? (string) ($filters['year'] ?? '')
            : (string) $currentYear;

        $month = $year !== ''
            ? (string) ($filters['month'] ?? '')
            : '';

        $firstYear = min(
            $currentYear,
            $events->min(
                fn($event) => $event->start_date->year
            ) ?? $currentYear,
            (int) ($year ?: $currentYear)
        );

        $lastYear = max(
            $currentYear,
            $events->max(
                fn($event) => (
                    $event->end_date ?? $event->start_date
                )->year
            ) ?? $currentYear,
            (int) ($year ?: $currentYear)
        );

        $years = range($lastYear, $firstYear);

        $catalog = $events->map(function (CalendarEvent $event) {
            return [
                'id' => $event->id,

                'name' => $event->title,

                'startDate' => $event->start_date
                    ->toDateString(),

                'endDate' => (
                    $event->end_date ?? $event->start_date
                )->toDateString(),

                'period' => $event->dateLabel(),

                'location' => $event->location,

                'url' => route(
                    'admin.calendar.show',
                    $event
                ),

                'edit_url' => route('admin.calendar.show', [
                    'event' => $event->id,
                    'edit' => 1,
                ]),

                'destroy_url' => route(
                    'admin.calendar.destroy',
                    $event
                ),
            ];
        })->all();

        $yearOptions = [
            [
                'value' => '',
                'label' => 'Semua Tahun',
            ],

            ...array_map(
                fn($year) => [
                    'value' => (string) $year,
                    'label' => (string) $year,
                ],
                $years
            ),
        ];

        $monthOptions = [
            [
                'value' => '',
                'label' => 'Semua Bulan',
            ],
        ];

        foreach (self::MONTHS as $index => $label) {
            $monthOptions[] = [
                'value' => (string) ($index + 1),
                'label' => $label,
            ];
        }

        $initialFilters = [
            'q' => $filters['q'] ?? '',
            'year' => $year,
            'month' => $month,
        ];

        return compact(
            'catalog',
            'yearOptions',
            'monthOptions',
            'initialFilters'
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

        $weeks = $this->calendarWeeks(
            $days,
            $events,
            $monthStart,
            $monthEnd
        );

        return compact(
            'today',
            'q',
            'month',
            'monthStart',
            'monthEnd',
            'events',
            'results',
            'days',
            'weeks',
            'weekCount',
            'selectedDate',
            'selectedEvent'
        );
    }

    private function calendarWeeks(
        array $days,
        iterable $events,
        string $monthStart,
        string $monthEnd
    ): array {
        $weeks = [];

        foreach (array_chunk($days, 7) as $week) {
            $first = max(
                $week[0]['date'],
                $monthStart
            );

            $last = min(
                $week[6]['date'],
                $monthEnd
            );

            $positions = array_flip(
                array_column($week, 'date')
            );

            $segments = [];
            $laneEnds = [];

            foreach ($events as $event) {
                $eventStart = $event->start_date->toDateString();

                $eventEnd = (
                    $event->end_date ?? $event->start_date
                )->toDateString();

                if (
                    $eventStart > $last ||
                    $eventEnd < $first
                ) {
                    continue;
                }

                $start = max($eventStart, $first);
                $end = min($eventEnd, $last);

                $startColumn = $positions[$start] + 1;
                $endColumn = $positions[$end] + 1;

                $lane = 0;

                while (
                    isset($laneEnds[$lane]) &&
                    $laneEnds[$lane] >= $startColumn
                ) {
                    $lane++;
                }

                $laneEnds[$lane] = $endColumn;

                $segments[] = [
                    'id' => $event->id,
                    'title' => $event->title,
                    'label' => $event->dateLabel(),

                    'column' => $startColumn,
                    'span' => $endColumn - $startColumn + 1,
                    'row' => $lane + 2,

                    'multiple' => $eventStart !== $eventEnd,

                    'startsHere' => $start === $eventStart,
                    'endsHere' => $end === $eventEnd,

                    'url' => route('kalender', [
                        'event' => $event->id,
                        'date' => $start,
                    ]),
                ];
            }

            $weeks[] = [
                'days' => $week,
                'segments' => $segments,
                'lanes' => max(2, count($laneEnds)),
            ];
        }

        return $weeks;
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

            $isYear = preg_match('/^\d{4}$/D', $q);

            $label = match (true) {
                $isExactDate => $date->translatedFormat('j F Y'),
                (bool) $isYear => $date->format('Y'),
                default => $date->translatedFormat('F Y'),
            };

            $items[] = [
                'title' => $label,

                'label' => 'Buka kalender',

                'url' => route(
                    'kalender',
                    $isExactDate
                        ? ['date' => $range[0]]
                        : ['month' => $date->format('Y-m')]
                ),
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
            '/^(\d{4})-(\d{1,2})$/D',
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
        $titles = [];
        $fileKeys = [];

        foreach ($rows as $row) {
            $titles[$this->titleKey($row['title'])] = true;
            $fileKeys[$row['identity_key']] = true;
        }

        $existing = [];
        $byTitle = [];

        foreach (CalendarEvent::query()->lazyById(500) as $event) {
            $title = $this->titleKey($event->title);

            if (! isset($titles[$title])) {
                continue;
            }

            $data = $this->eventData($event);

            $entry = [
                'id' => $event->id,
                'title' => $event->title,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'location' => $event->location,
                'identity_key' => $event->identity_key,
                'signature' => $this->signature($data),
            ];

            $existing[$event->identity_key] = $entry;
            $byTitle[$title][] = $entry;
        }

        $seen = [];

        foreach ($rows as $index => &$row) {
            $data = $this->importData($row);

            $key = $data['identity_key'];
            $signature = $this->signature($data);

            $row['status'] = 'new';
            $row['target'] = null;
            $row['candidates'] = [];

            if (isset($seen[$key])) {
                if ($seen[$key] !== $signature) {
                    $number = $index + 1;

                    $this->fail(
                        "Agenda ke-{$number} memiliki judul dan tanggal yang sama dengan agenda lain dalam Excel, tetapi informasinya berbeda."
                    );
                }

                $row['status'] = 'duplicate';

                continue;
            }

            $seen[$key] = $signature;

            if (isset($existing[$key])) {
                $row['target'] = $existing[$key];

                $row['status'] =
                    $existing[$key]['signature'] === $signature
                    ? 'unchanged'
                    : 'update';

                continue;
            }

            $title = $this->titleKey($data['title']);

            $candidates = collect($byTitle[$title] ?? [])
                ->reject(
                    fn($item) => isset(
                        $fileKeys[$item['identity_key']]
                    )
                )
                ->sortBy(
                    fn($item) => abs(
                        strtotime($item['start_date'])
                            - strtotime($data['start_date'])
                    )
                )
                ->take(5)
                ->values()
                ->all();

            if ($candidates) {
                $row['status'] = 'conflict';
                $row['candidates'] = $candidates;
            }
        }

        unset($row);

        $token = Str::random(48);

        $preview = [
            'version' => 2,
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
            && ($preview['version'] ?? null) === 2
            && ($preview['user_id'] ?? null) === $userId
            && ($preview['token'] ?? null) === $token
            ? $preview
            : null;
    }



    public function commitImport(
        Session $session,
        string $userId,
        string $token,
        array $choices = []
    ): array {
        $preview = $this->requirePreview(
            $session,
            $userId,
            $token
        );

        try {
            $result = DB::transaction(function () use (
                $preview,
                $choices
            ) {
                $created = 0;
                $updated = 0;
                $unchanged = 0;
                $skipped = 0;
                $used = [];

                foreach ($preview['rows'] as $index => $row) {
                    $data = $this->importData($row);

                    $status = $row['status'];
                    $target = $row['target'];

                    if ($status === 'duplicate') {
                        $skipped++;

                        continue;
                    }

                    if ($status === 'conflict') {
                        $choice = $choices[$index] ?? null;

                        if ($choice === 'skip') {
                            $skipped++;

                            continue;
                        }

                        if ($choice === 'new') {
                            $status = 'new';
                        } else {
                            $target = collect($row['candidates'])
                                ->first(
                                    fn($item) =>
                                    'update:' . $item['id'] === $choice
                                );

                            if (! $target) {
                                $this->fail(
                                    'Tentukan keputusan yang valid untuk setiap agenda yang memerlukan konfirmasi.'
                                );
                            }

                            $status = 'update';
                        }
                    }

                    if ($status === 'new') {
                        CalendarEvent::create($data);

                        $created++;

                        continue;
                    }

                    if (
                        ! $target ||
                        isset($used[$target['id']])
                    ) {
                        $this->fail(
                            'Satu agenda lama tidak dapat ditimpa oleh beberapa agenda sekaligus.'
                        );
                    }

                    $event = CalendarEvent::query()
                        ->lockForUpdate()
                        ->find($target['id']);

                    if (
                        ! $event ||
                        $this->signature(
                            $this->eventData($event)
                        ) !== $target['signature']
                    ) {
                        $this->fail(
                            'Data agenda telah berubah setelah preview. Silakan lakukan import ulang.'
                        );
                    }

                    $used[$event->id] = true;

                    $event->fill($data);

                    if (! $event->isDirty()) {
                        $unchanged++;

                        continue;
                    }

                    $event->save();

                    $updated++;
                }

                return [
                    $created,
                    $updated,
                    $unchanged,
                    $skipped,
                ];
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->fail(
                'Terdapat agenda dengan identitas yang sama atau data telah berubah. Periksa kembali file Excel dan lakukan import ulang.'
            );
        }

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


    private function titleKey(string $title): string
    {
        return Str::lower(
            Str::squish($title)
        );
    }

    private function importData(array $row): array
    {
        return [
            'title' => $row['title'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'] ?? null,
            'location' => $row['location'] ?? null,
            'description' => $row['description'] ?? null,
            'identity_key' => $row['identity_key'],
        ];
    }

    private function eventData(CalendarEvent $event): array
    {
        return [
            'title' => $event->title,
            'start_date' => $event->start_date->toDateString(),
            'end_date' => $event->end_date?->toDateString(),
            'location' => $event->location,
            'description' => $event->description,
            'identity_key' => $event->identity_key,
        ];
    }

    private function signature(array $data): string
    {
        return hash(
            'sha256',
            json_encode($data, JSON_THROW_ON_ERROR)
        );
    }
}
