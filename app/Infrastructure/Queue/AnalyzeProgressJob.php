<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Progress\AnalyzeProgress;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Profile\ValueObjects\BodySnapshotId;
use App\Domain\Shared\Exceptions\DomainException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class AnalyzeProgressJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 30];

    public function __construct(
        public readonly int $bodySnapshotId,
    ) {}

    public function handle(AnalyzeProgress $analyze): void
    {
        try {
            $analyze->handle(new BodySnapshotId($this->bodySnapshotId));
        } catch (AiStructuredOutputFailed $exception) {
            throw $exception;
        } catch (DomainException $exception) {
            $analyze->markFailed(new BodySnapshotId($this->bodySnapshotId));
            $this->fail($exception);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(AnalyzeProgress::class)->markFailed(new BodySnapshotId($this->bodySnapshotId));
    }
}
