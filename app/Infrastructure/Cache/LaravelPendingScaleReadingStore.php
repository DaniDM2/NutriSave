<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Profile\PendingScaleReadingStatus;
use App\Domain\Profile\ValueObjects\PendingScaleReading;
use App\Domain\Shared\ValueObjects\UserId;
use Illuminate\Contracts\Cache\Repository;

final class LaravelPendingScaleReadingStore implements PendingScaleReadingStore
{
    private const TTL_SECONDS = 900;

    public function __construct(
        private readonly Repository $cache,
    ) {}

    public function put(UserId $userId, PendingScaleReading $reading): void
    {
        $this->cache->put($this->key($userId), [
            'status' => $reading->status->value,
            'weightKg' => $reading->weightKg,
            'bodyFat' => $reading->bodyFat,
            'muscle' => $reading->muscle,
            'water' => $reading->water,
        ], self::TTL_SECONDS);
    }

    public function find(UserId $userId): ?PendingScaleReading
    {
        $payload = $this->cache->get($this->key($userId));

        if (! is_array($payload) || ! is_string($payload['status'] ?? null)) {
            return null;
        }

        return new PendingScaleReading(
            PendingScaleReadingStatus::from($payload['status']),
            $this->nullableFloat($payload['weightKg'] ?? null),
            $this->nullableFloat($payload['bodyFat'] ?? null),
            $this->nullableFloat($payload['muscle'] ?? null),
            $this->nullableFloat($payload['water'] ?? null),
        );
    }

    public function forget(UserId $userId): void
    {
        $this->cache->forget($this->key($userId));
    }

    private function key(UserId $userId): string
    {
        return 'pending-scale-reading:'.$userId->value;
    }

    private function nullableFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
