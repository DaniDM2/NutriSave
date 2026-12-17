<?php

declare(strict_types=1);

namespace App\Application\Profile;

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
    public function handle(array $images): ScaleReading
    {
        $reading = $this->agent->interpretImages(
            'Lee solo los valores visibles en las fotos. Copia dígitos tal cual (sin redondear). bodyFat y muscle van en null si no hay un % etiquetado de grasa o músculo. El número de perfil junto al icono de persona no es un porcentaje.',
            $images,
            ScaleReading::class,
        );

        if (! $reading instanceof ScaleReading) {
            throw new AiStructuredOutputFailed;
        }

        return $reading;
    }
}
