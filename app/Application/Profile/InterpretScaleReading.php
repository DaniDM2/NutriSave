<?php

declare(strict_types=1);

namespace App\Application\Profile;

use App\Domain\Ai\AiModelPreference;
use App\Domain\Ai\Contracts\AiAgent;
use App\Domain\Ai\Exceptions\AiStructuredOutputFailed;
use App\Domain\Ai\ValueObjects\AiImage;

final readonly class InterpretScaleReading
{
    public function __construct(
        private AiAgent $agent,
    ) {}

    /**
     * @param  list<AiImage>  $images
     */
    public function handle(
        array $images,
        AiModelPreference $model = AiModelPreference::Primary,
    ): ScaleReading {
        $reading = $this->agent->interpretImages(
            'Lee los valores visibles de la báscula. Copia los dígitos tal cual; no redondees ni inventes porcentajes.',
            $images,
            ScaleReading::class,
            $model,
        );

        if (! $reading instanceof ScaleReading) {
            throw new AiStructuredOutputFailed;
        }

        return $reading;
    }
}
