<?php

declare(strict_types=1);

namespace App\Livewire\Profile;

use App\Application\Profile\ClearPendingScaleReading;
use App\Application\Profile\QueueScaleReadingInterpretation;
use App\Application\Profile\ShowPendingScaleReading;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Profile\PendingScaleReadingStatus;
use App\Domain\Shared\Exceptions\DomainException;
use App\Domain\Shared\ValueObjects\UserId;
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

    public function interpret(
        ClearPendingScaleReading $clear,
        QueueScaleReadingInterpretation $queue,
        ShowPendingScaleReading $show,
    ): void {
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
        Storage::disk('local')->deleteDirectory('scale-readings/'.$userId->value);

        $images = [];

        foreach ($this->photos as $photo) {
            $relative = $photo->store('scale-readings/'.$userId->value, 'local');
            $images[] = new AiImage(
                Storage::disk('local')->path($relative),
                $photo->getMimeType() ?: 'image/jpeg',
            );
        }

        $this->status = '';
        $this->ready = false;
        $this->interpreting = true;

        try {
            $queue->handle($userId, $images);
        } catch (DomainException) {
            // Sync queue rethrows; Redis workers still fail in Horizon.
        }

        $this->pullReading($show);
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
            $this->status = 'No se pudieron leer las fotos. Puedes registrar el peso a mano.';

            return;
        }

        $this->weightKg = $pending->weightKg;
        $this->bodyFat = $pending->bodyFat;
        $this->muscle = $pending->muscle;
        $this->water = $pending->water;
        $this->ready = true;
        $this->status = '';
    }

    public function accept(): void
    {
        if (! $this->ready) {
            return;
        }

        $this->dispatch(
            'scale-reading-accepted',
            weightKg: $this->weightKg,
            bodyFat: $this->bodyFat,
            muscle: $this->muscle,
            water: $this->water,
        );

        $this->status = 'Valores copiados. Revisa el formulario y registra el peso.';
        $this->resetCapture();
    }

    public function reject(ClearPendingScaleReading $clear): void
    {
        if (! $this->ready) {
            return;
        }

        $userId = $this->userId();
        $clear->handle($userId);
        Storage::disk('local')->deleteDirectory('scale-readings/'.$userId->value);
        $this->status = '';
        $this->resetCapture();
    }

    private function resetCapture(): void
    {
        $this->photos = [];
        $this->weightKg = null;
        $this->bodyFat = null;
        $this->muscle = null;
        $this->water = null;
        $this->interpreting = false;
        $this->ready = false;
    }

    private function userId(): UserId
    {
        return new UserId((int) Auth::id());
    }
}
