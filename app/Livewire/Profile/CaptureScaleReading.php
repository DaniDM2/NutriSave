<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Application\Profile\ClearPendingScaleReading;
use App\Application\Profile\RecordBodySnapshot;
use App\Application\Profile\ShowPendingScaleReading;
use App\Domain\Profile\Exceptions\InvalidCompositionPercent;
use App\Domain\Profile\Exceptions\InvalidPhotoPath;
use App\Domain\Profile\Exceptions\InvalidWeight;
use App\Domain\Profile\Exceptions\ProfileNotFound;
use App\Domain\Profile\PendingScaleReadingStatus;
use App\Domain\Profile\SnapshotOrigin;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UserId;
use App\Infrastructure\Queue\InterpretScaleReadingJob;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class CaptureScaleReading extends Component
{
    use WithFileUploads;

    /** @var list<TemporaryUploadedFile> */
    public array $photos = [];

    public ?float $weightKg = null;

    public ?float $bodyFat = null;

    public ?float $muscle = null;

    public ?float $water = null;

    public bool $interpreting = false;

    public bool $ready = false;

    public string $status = '';

    /** @var list<string> */
    public array $storedPhotoPaths = [];

    /**
     * @var list<array{path: string, mimeType: string}>
     */
    public array $jobImages = [];

    public bool $allowFallbackRetry = false;

    public bool $usedFallback = false;

    public function interpret(ClearPendingScaleReading $clear, ShowPendingScaleReading $show): void
    {
        $this->validate(
            [
                'photos' => ['required', 'array', 'min:1', 'max:5'],
                'photos.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            ],
            [
                'photos.required' => 'Selecciona al menos una foto de la báscula.',
                'photos.min' => 'Selecciona al menos una foto de la báscula.',
                'photos.max' => 'Puedes subir como máximo 5 fotos.',
                'photos.*.image' => 'Cada archivo debe ser una imagen.',
                'photos.*.mimes' => 'Las fotos deben ser JPEG, PNG o WebP.',
                'photos.*.max' => 'Cada foto no puede superar 5 MB.',
            ],
        );

        $userId = $this->userId();
        $clear->handle($userId);

        $payload = [];
        $stored = [];

        foreach ($this->photos as $photo) {
            $relative = $photo->store('scale-readings/'.$userId->value, 'local');
            $stored[] = $relative;
            $payload[] = [
                'path' => Storage::disk('local')->path($relative),
                'mimeType' => $photo->getMimeType() ?: 'image/jpeg',
            ];
        }

        $this->storedPhotoPaths = $stored;
        $this->jobImages = $payload;
        $this->usedFallback = false;
        $this->dispatchInterpretation($show, false);
    }

    public function retryWithFallback(ClearPendingScaleReading $clear, ShowPendingScaleReading $show): void
    {
        if ($this->jobImages === [] || $this->usedFallback) {
            return;
        }

        $clear->handle($this->userId());
        $this->usedFallback = true;
        $this->dispatchInterpretation($show, true);
    }

    public function pullReading(ShowPendingScaleReading $show): void
    {
        if (! $this->interpreting) {
            return;
        }

        $pending = $show->handle($this->userId());

        if ($pending === null) {
            return;
        }

        $this->interpreting = false;

        if ($pending->status === PendingScaleReadingStatus::Failed) {
            $this->ready = false;
            $this->allowFallbackRetry = ! $this->usedFallback && $this->jobImages !== [];
            $this->status = $this->allowFallbackRetry
                ? 'No se pudieron leer las fotos. Puedes registrar el peso a mano o reintentar con el modelo alternativo.'
                : 'No se pudieron leer las fotos. Puedes registrar el peso a mano.';

            return;
        }

        $this->weightKg = $pending->weightKg;
        $this->bodyFat = $pending->bodyFat;
        $this->muscle = $pending->muscle;
        $this->water = $pending->water;
        $this->ready = true;
        $this->allowFallbackRetry = false;
        $this->status = '';
    }

    public function confirm(RecordBodySnapshot $record): void
    {
        $this->validate([
            'weightKg' => ['required', 'numeric', 'min:20', 'max:400'],
            'bodyFat' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'muscle' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'water' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $record->handle(
                $this->userId(),
                (float) $this->weightKg,
                $this->bodyFat,
                $this->muscle,
                $this->water,
                SnapshotOrigin::ScaleAi,
                $this->storedPhotoPaths,
            );
            $this->status = 'Peso registrado.';
            $this->photos = [];
            $this->weightKg = null;
            $this->bodyFat = null;
            $this->muscle = null;
            $this->water = null;
            $this->interpreting = false;
            $this->ready = false;
            $this->storedPhotoPaths = [];
            $this->jobImages = [];
            $this->allowFallbackRetry = false;
            $this->usedFallback = false;
            $this->dispatch('snapshot-recorded');
        } catch (ProfileNotFound) {
            $this->status = 'Completa tu perfil para registrar el peso.';
        } catch (InvalidWeight) {
            $this->addError('weightKg', 'El peso no es válido.');
        } catch (InvalidCompositionPercent) {
            $this->addError('bodyFat', 'El porcentaje no es válido.');
        } catch (InvalidPhotoPath) {
            $this->addError('photos', 'Las fotos no son válidas.');
        }
    }

    private function dispatchInterpretation(ShowPendingScaleReading $show, bool $useFallback): void
    {
        $this->status = '';
        $this->ready = false;
        $this->interpreting = true;
        $this->allowFallbackRetry = false;

        try {
            InterpretScaleReadingJob::dispatch($this->userId()->value, $this->jobImages, $useFallback);
        } catch (DomainException) {
            // Sync queue rethrows; Redis workers still fail in Horizon.
        }

        $this->pullReading($show);
    }

    private function userId(): UserId
    {
        return new UserId((int) Auth::id());
    }
}
