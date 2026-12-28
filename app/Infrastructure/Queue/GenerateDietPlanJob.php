<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue;

use App\Application\Diet\GenerateDietPlan;
use App\Application\Diet\RenderDietPlanPdf;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Diet\DietPlanStatus;
use App\Domain\Diet\ValueObjects\DietPlan;
use App\Domain\Diet\ValueObjects\DietPlanId;
use App\Domain\Shared\Exceptions\DomainException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class GenerateDietPlanJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 30];

    public bool $failOnTimeout = false;

    public function __construct(
        public readonly int $dietPlanId,
    ) {}

    public function handle(
        GenerateDietPlan $generate,
        RenderDietPlanPdf $render,
        DietPlanRepository $plans,
        DietPlanPdfStore $files,
    ): void {
        try {
            $plan = $generate->handle(new DietPlanId($this->dietPlanId));
        } catch (AiStructuredOutputFailed $exception) {
            throw $exception;
        } catch (DomainException $exception) {
            $this->fail($exception);

            throw $exception;
        }

        if ($plan->status !== DietPlanStatus::Ready || $plan->id === null) {
            return;
        }

        if ($plan->pdfPath === null || ! $files->exists($plan->pdfPath)) {
            $document = $render->handle($plan->id);
            $path = 'diet-plans/'.$plan->householdId->value.'/'.$plan->id->value.'.pdf';
            $files->put($path, $document->binary);
            $plan = $plans->save($this->withPdf($plan, $path));
        }

        $this->forgetSupersededPdfs($plan, $plans, $files);
    }

    private function forgetSupersededPdfs(
        DietPlan $plan,
        DietPlanRepository $plans,
        DietPlanPdfStore $files,
    ): void {
        $latest = $plans->findLatestReadyByHousehold($plan->householdId);

        if ($latest?->id === null || $plan->id === null || $latest->id->value !== $plan->id->value) {
            return;
        }

        foreach ($plans->findByHousehold($plan->householdId) as $other) {
            if ($other->pdfPath === null || $other->pdfPath === $plan->pdfPath) {
                continue;
            }

            $files->delete($other->pdfPath);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->abandonPending(app(DietPlanRepository::class));
    }

    public function abandonPending(DietPlanRepository $plans): void
    {
        $plan = $plans->findById(new DietPlanId($this->dietPlanId));

        if ($plan === null || $plan->id === null || $plan->status !== DietPlanStatus::Pending) {
            return;
        }

        $plans->save(new DietPlan(
            $plan->householdId,
            $plan->inputHash,
            $plan->durationDays,
            $plan->weekdays,
            DietPlanStatus::Failed,
            null,
            null,
            [],
            $plan->id,
        ));
    }

    private function withPdf(DietPlan $plan, string $path): DietPlan
    {
        return new DietPlan(
            $plan->householdId,
            $plan->inputHash,
            $plan->durationDays,
            $plan->weekdays,
            DietPlanStatus::Ready,
            $plan->menuJson,
            $path,
            $plan->servings,
            $plan->id,
        );
    }
}
