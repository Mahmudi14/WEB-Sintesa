<?php

namespace App\Services;

use App\Models\DataResource;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Cache\LockProvider;

class ResourceImportService
{
    private const SESSION_KEY = 'resource_import_preview';

    private const PREVIEW_TTL = 1800;

    public function rememberPreview(
        Session $session,
        array $rows,
        string $userId
    ): void {
        $known = $this->existingKeys();

        foreach ($rows as &$row) {
            $key = $this->identity($row['data']);

            $row['duplicate'] = isset($known[$key]);

            $known[$key] = true;
        }

        unset($row);

        $token = Str::random(48);

        $preview = [
            'token' => $token,
            'user_id' => $userId,
            'rows' => $rows,
        ];

        $cache = Cache::store('file');

        if (! $cache->put(
            $this->cacheKey($token),
            $preview,
            self::PREVIEW_TTL
        )) {
            $this->fail(
                'Preview tidak dapat disimpan.'
            );
        }

        $oldToken = $session->get(
            self::SESSION_KEY
        );

        $session->put(
            self::SESSION_KEY,
            $token
        );

        if (is_string($oldToken)) {
            $cache->forget(
                $this->cacheKey($oldToken)
            );
        }
    }

    public function activePreview(
        Session $session,
        string $userId
    ): ?array {
        $token = $session->get(
            self::SESSION_KEY
        );

        if (! is_string($token)) {
            return null;
        }

        $preview = Cache::store('file')->get(
            $this->cacheKey($token)
        );

        return is_array($preview)
            && ($preview['user_id'] ?? null) === $userId
            && ($preview['token'] ?? null) === $token
            && is_array($preview['rows'] ?? null)
            ? $preview
            : null;
    }


    public function commitImport(
        Session $session,
        string $userId,
        string $token
    ): array {
        $store = Cache::store('file')->getStore();

        if (! $store instanceof LockProvider) {
            $this->fail(
                'Cache driver tidak mendukung atomic lock.'
            );
        }

        try {
            return $store
                ->lock('sintesa-resource-import', 120)
                ->block(5, function () use (
                    $session,
                    $userId,
                    $token
                ) {
                    $preview = $this->requirePreview(
                        $session,
                        $userId,
                        $token
                    );

                    $result = DB::transaction(
                        function () use ($preview) {
                            $known = $this->existingKeys();

                            $created = 0;

                            foreach ($preview['rows'] as $row) {
                                $data = $row['data'];

                                $key = $this->identity($data);

                                if (
                                    $row['duplicate']
                                    || isset($known[$key])
                                ) {
                                    continue;
                                }

                                DataResource::create($data);

                                $known[$key] = true;

                                $created++;
                            }

                            return [
                                $created,
                                count($preview['rows']) - $created,
                            ];
                        }
                    );

                    $this->clearPreview(
                        $session,
                        $token
                    );

                    return $result;
                });
        } catch (LockTimeoutException) {
            $this->fail(
                'Import lain sedang diproses. Silakan coba kembali.'
            );
        }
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

        $this->clearPreview(
            $session,
            $token
        );
    }

    private function existingKeys(): array
    {
        $keys = [];

        $resources = DataResource::query()
            ->select([
                'id',
                'title',
                'category',
                'year',
                'source_name',
                'url',
            ])
            ->lazyById(500);

        foreach ($resources as $resource) {
            $keys[$this->identity($resource->toArray())] = true;
        }

        return $keys;
    }

    private function identity(array $data): string
    {
        return hash('sha256', json_encode([
            Str::lower(Str::squish($data['title'])),
            Str::lower(Str::squish($data['category'])),
            (int) $data['year'],
            Str::lower(Str::squish($data['source_name'])),
            trim($data['url']),
        ], JSON_THROW_ON_ERROR));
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
            ! $preview
            || ! hash_equals($preview['token'], $token)
        ) {
            $this->fail(
                'Preview tidak tersedia atau telah kedaluwarsa. Lakukan import ulang.'
            );
        }

        return $preview;
    }

    private function clearPreview(
        Session $session,
        string $token
    ): void {
        Cache::store('file')->forget(
            $this->cacheKey($token)
        );

        if (
            $session->get(self::SESSION_KEY) === $token
        ) {
            $session->forget(self::SESSION_KEY);
        }
    }

    private function cacheKey(string $token): string
    {
        return 'sintesa-resource-preview-' . $token;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
