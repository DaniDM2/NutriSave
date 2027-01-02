<?php

declare(strict_types=1);

namespace App\Providers;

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
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiAgent::class, NeuronAiAgent::class);
        $this->app->singleton(PdfGenerator::class, DomPdfGenerator::class);
        $this->app->singleton(DietPlanPdfStore::class, LaravelDietPlanPdfStore::class);
        $this->app->singleton(HouseholdRepository::class, EloquentHouseholdRepository::class);
        $this->app->singleton(HouseholdInvitationRepository::class, EloquentHouseholdInvitationRepository::class);
        $this->app->singleton(UserDirectory::class, EloquentUserDirectory::class);
        $this->app->singleton(UserRemover::class, EloquentUserRemover::class);
        $this->app->singleton(RegistrationLimit::class, LaravelRegistrationLimit::class);
        $this->app->singleton(RegistrationCapNotifyRecipient::class, LaravelRegistrationCapNotifyRecipient::class);
        $this->app->singleton(RegistrationCapNotifier::class, LaravelRegistrationCapNotifier::class);
        $this->app->singleton(HouseholdInvitationNotifier::class, LaravelHouseholdInvitationNotifier::class);
        $this->app->singleton(ProfileRepository::class, EloquentProfileRepository::class);
        $this->app->singleton(BodySnapshotRepository::class, EloquentBodySnapshotRepository::class);
        $this->app->singleton(FoodPreferenceRepository::class, EloquentFoodPreferenceRepository::class);
        $this->app->singleton(DietPlanRepository::class, EloquentDietPlanRepository::class);
        $this->app->singleton(PendingScaleReadingStore::class, LaravelPendingScaleReadingStore::class);
        $this->app->singleton(ProgressAnalysisRepository::class, EloquentProgressAnalysisRepository::class);
        $this->app->singleton(DietPlanGenerationQueue::class, LaravelDietPlanGenerationQueue::class);
        $this->app->singleton(ProgressAnalysisQueue::class, LaravelProgressAnalysisQueue::class);
        $this->app->singleton(ScaleReadingInterpretationQueue::class, LaravelScaleReadingInterpretationQueue::class);
    }
}
