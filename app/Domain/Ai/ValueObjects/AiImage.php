<?php

declare(strict_types=1);

namespace App\Domain\Ai\ValueObjects;

use App\Domain\Ai\Exceptions\InvalidAiImage;

final readonly class AiImage
{
    public string $path;

    public string $mimeType;

    public function __construct(string $path, string $mimeType)
    {
        $path = trim($path);

        if ($path === '' || ! str_starts_with($mimeType, 'image/') || $mimeType === 'image/') {
            throw new InvalidAiImage;
        }

        $this->path = $path;
        $this->mimeType = $mimeType;
    }
}
