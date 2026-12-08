<?php

namespace App\Services;

use App\Models\DashboardDataset;
use App\Models\Indicator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportPreviewService
{
    public function remember(
        Session $session,
        Indicator|DashboardDataset $record,
        array $preview,
        string $userId
    ): void {
        $token = Str::random(48);

        $ttl = $record instanceof DashboardDataset
            ? (int) config('sintesa_dashboard.import.preview_ttl', 1800)
            : 1800;

        $preview['token'] = $token;
        $preview['user_id'] = $userId;
        $preview['expires'] = time() + $ttl;

        $cache = Cache::store('file');

        if (! $cache->put($this->cacheKey($record, $token), $preview, $ttl)) {
            $this->fail('Preview tidak dapat disimpan. Silakan coba kembali.');
        }

        $sessionKey = $this->sessionKey($record);
        $oldToken = $session->get($sessionKey);

        if (is_string($oldToken)) {
            $cache->forget(
                $this->cacheKey($record, $oldToken)
            );
        }

        $session->put($sessionKey, $token);
    }

    public function active(
        Session $session,
        Indicator|DashboardDataset $record,
        string $userId
    ): ?array {
        $token = $session->get(
            $this->sessionKey($record)
        );

        if (! is_string($token)) {
            return null;
        }

        $preview = Cache::store('file')->get(
            $this->cacheKey($record, $token)
        );

        $idField = $record instanceof Indicator
            ? 'indicator_id'
            : 'dataset_id';

        if (
            ! is_array($preview) ||
            ($preview['expires'] ?? 0) <= time() ||
            (int) ($preview[$idField] ?? 0) !== (int) $record->getKey() ||
            (int) ($preview['revision'] ?? -1) !== (int) $record->revision ||
            (string) ($preview['user_id'] ?? '') !== $userId ||
            ! is_string($preview['token'] ?? null) ||
            ! hash_equals($preview['token'], $token)
        ) {
            return null;
        }

        if ($record instanceof DashboardDataset && $record->archived) {
            return null;
        }

        return $preview;
    }

    public function requirePreview(
        Session $session,
        Indicator|DashboardDataset $record,
        string $userId,
        string $token
    ): array {
        $preview = $this->active(
            $session,
            $record,
            $userId
        );

        if (! $preview || ! hash_equals($preview['token'], $token)) {
            $this->fail(
                'Preview tidak tersedia, telah berubah, atau kedaluwarsa. Lakukan import ulang.',
                $record instanceof Indicator ? 'data' : 'file'
            );
        }

        return $preview;
    }

    public function cancel(
        Session $session,
        Indicator|DashboardDataset $record,
        string $token
    ): void {
        $activeToken = $session->get(
            $this->sessionKey($record)
        );

        if (
            ! is_string($activeToken) ||
            ! hash_equals($activeToken, $token)
        ) {
            $this->fail('Preview telah berubah. Muat ulang halaman.');
        }

        $this->clear($session, $record);
    }

    public function clear(
        Session $session,
        Indicator|DashboardDataset $record
    ): void {
        $token = $session->pull(
            $this->sessionKey($record)
        );

        if (is_string($token)) {
            Cache::store('file')->forget(
                $this->cacheKey($record, $token)
            );
        }
    }

    private function module(
        Indicator|DashboardDataset $record
    ): string {
        return $record instanceof Indicator
            ? 'indicator'
            : 'dashboard';
    }

    private function sessionKey(
        Indicator|DashboardDataset $record
    ): string {
        return $this->module($record)
            . '_import_'
            . $record->getKey();
    }

    private function cacheKey(
        Indicator|DashboardDataset $record,
        string $token
    ): string {
        return 'sintesa-'
            . $this->module($record)
            . '-preview-'
            . $token;
    }

    private function fail(
        string $message,
        string $field = 'file'
    ): never {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
