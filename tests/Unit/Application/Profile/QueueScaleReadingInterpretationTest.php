<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Profile;

use App\Application\Profile\QueueScaleReadingInterpretation;
use App\Domain\Ai\ValueObjects\AiImage;
use App\Domain\Shared\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\RecordingScaleReadingInterpretationQueue;

class QueueScaleReadingInterpretationTest extends TestCase
{
    public function test_it_enqueues_interpretation_for_the_user_photos(): void
    {
        $queue = new RecordingScaleReadingInterpretationQueue;
        $userId = new UserId(4);
        $images = [new AiImage('/tmp/scale.jpg', 'image/jpeg')];

        (new QueueScaleReadingInterpretation($queue))->handle($userId, $images);

        $this->assertSame([['userId' => $userId, 'images' => $images]], $queue->enqueued);
    }
}
