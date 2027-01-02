<?php

namespace Tests\Unit\Architecture;

use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Diet\Contracts\DietPlanGenerationQueue;
use App\Domain\Diet\Contracts\DietPlanPdfStore;
use App\Domain\Diet\Contracts\DietPlanRepository;
use App\Domain\Household\Contracts\HouseholdInvitationNotifier;
use App\Domain\Household\Contracts\HouseholdInvitationRepository;
use App\Domain\Household\Contracts\HouseholdRepository;
use App\Domain\Pdf\Contracts\PdfGenerator;
use App\Domain\Preference\Contracts\FoodPreferenceRepository;
use App\Domain\Profile\Contracts\BodySnapshotRepository;
use App\Domain\Profile\Contracts\PendingScaleReadingStore;
use App\Domain\Profile\Contracts\ProfileRepository;
use App\Domain\Profile\Contracts\ScaleReadingInterpretationQueue;
use App\Domain\Progress\Contracts\ProgressAnalysisQueue;
use App\Domain\Progress\Contracts\ProgressAnalysisRepository;
use App\Domain\Shared\Contracts\RegistrationCapNotifier;
use App\Domain\Shared\Contracts\RegistrationCapNotifyRecipient;
use App\Domain\Shared\Contracts\RegistrationLimit;
use App\Domain\Shared\Contracts\UserDirectory;
use App\Domain\Shared\Contracts\UserRemover;
use App\Infrastructure\Ai\NeuronAiAgent;
use App\Infrastructure\Cache\LaravelPendingScaleReadingStore;
use App\Infrastructure\Config\LaravelRegistrationCapNotifyRecipient;
use App\Infrastructure\Config\LaravelRegistrationLimit;
use App\Infrastructure\Mail\LaravelHouseholdInvitationNotifier;
use App\Infrastructure\Mail\LaravelRegistrationCapNotifier;
use App\Infrastructure\Pdf\DomPdfGenerator;
use App\Infrastructure\Pdf\LaravelDietPlanPdfStore;
use App\Infrastructure\Persistence\Eloquent\EloquentBodySnapshotRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentDietPlanRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentFoodPreferenceRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentHouseholdInvitationRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentHouseholdRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentProfileRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentProgressAnalysisRepository;
use App\Infrastructure\Persistence\Eloquent\EloquentUserDirectory;
use App\Infrastructure\Persistence\Eloquent\EloquentUserRemover;
use App\Infrastructure\Queue\LaravelDietPlanGenerationQueue;
use App\Infrastructure\Queue\LaravelProgressAnalysisQueue;
use App\Infrastructure\Queue\LaravelScaleReadingInterpretationQueue;
use Tests\TestCase;

class OnionBindingsTest extends TestCase
{
    public function test_domain_ports_are_bound_to_infrastructure_adapters(): void
    {
        $this->assertInstanceOf(NeuronAiAgent::class, $this->app->make(AiAgent::class));
        $this->assertInstanceOf(DomPdfGenerator::class, $this->app->make(PdfGenerator::class));
        $this->assertInstanceOf(LaravelDietPlanPdfStore::class, $this->app->make(DietPlanPdfStore::class));
        $this->assertInstanceOf(EloquentHouseholdRepository::class, $this->app->make(HouseholdRepository::class));
        $this->assertInstanceOf(
            EloquentHouseholdInvitationRepository::class,
            $this->app->make(HouseholdInvitationRepository::class),
        );
        $this->assertInstanceOf(EloquentUserDirectory::class, $this->app->make(UserDirectory::class));
        $this->assertInstanceOf(EloquentUserRemover::class, $this->app->make(UserRemover::class));
        $this->assertInstanceOf(LaravelRegistrationLimit::class, $this->app->make(RegistrationLimit::class));
        $this->assertInstanceOf(
            LaravelRegistrationCapNotifyRecipient::class,
            $this->app->make(RegistrationCapNotifyRecipient::class),
        );
        $this->assertInstanceOf(
            LaravelRegistrationCapNotifier::class,
            $this->app->make(RegistrationCapNotifier::class),
        );
        $this->assertInstanceOf(
            LaravelHouseholdInvitationNotifier::class,
            $this->app->make(HouseholdInvitationNotifier::class),
        );
        $this->assertInstanceOf(EloquentProfileRepository::class, $this->app->make(ProfileRepository::class));
        $this->assertInstanceOf(
            EloquentBodySnapshotRepository::class,
            $this->app->make(BodySnapshotRepository::class),
        );
        $this->assertInstanceOf(
            EloquentFoodPreferenceRepository::class,
            $this->app->make(FoodPreferenceRepository::class),
        );
        $this->assertInstanceOf(
            EloquentDietPlanRepository::class,
            $this->app->make(DietPlanRepository::class),
        );
        $this->assertInstanceOf(
            LaravelPendingScaleReadingStore::class,
            $this->app->make(PendingScaleReadingStore::class),
        );
        $this->assertInstanceOf(
            EloquentProgressAnalysisRepository::class,
            $this->app->make(ProgressAnalysisRepository::class),
        );
        $this->assertInstanceOf(
            LaravelDietPlanGenerationQueue::class,
            $this->app->make(DietPlanGenerationQueue::class),
        );
        $this->assertInstanceOf(
            LaravelProgressAnalysisQueue::class,
            $this->app->make(ProgressAnalysisQueue::class),
        );
        $this->assertInstanceOf(
            LaravelScaleReadingInterpretationQueue::class,
            $this->app->make(ScaleReadingInterpretationQueue::class),
        );
    }
}
