<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Ai;

use App\Domain\Ai\Exceptions\InvalidAiImage;
use App\Domain\Ai\ValueObjects\AiImage;
use PHPUnit\Framework\TestCase;

class AiImageTest extends TestCase
{
    public function test_it_accepts_a_jpeg_path(): void
    {
        $image = new AiImage('/tmp/scale.jpg', 'image/jpeg');

        $this->assertSame('/tmp/scale.jpg', $image->path);
        $this->assertSame('image/jpeg', $image->mimeType);
    }

    public function test_it_accepts_a_png_path(): void
    {
        $image = new AiImage('/tmp/scale.png', 'image/png');

        $this->assertSame('/tmp/scale.png', $image->path);
        $this->assertSame('image/png', $image->mimeType);
    }

    public function test_it_rejects_an_empty_path(): void
    {
        $this->expectException(InvalidAiImage::class);

        new AiImage('', 'image/jpeg');
    }

    public function test_it_rejects_a_whitespace_only_path(): void
    {
        $this->expectException(InvalidAiImage::class);

        new AiImage('   ', 'image/jpeg');
    }

    public function test_it_rejects_a_non_image_mime(): void
    {
        $this->expectException(InvalidAiImage::class);

        new AiImage('/tmp/scale.jpg', 'application/pdf');
    }
}
