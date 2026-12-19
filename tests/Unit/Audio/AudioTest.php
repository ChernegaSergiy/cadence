<?php

declare(strict_types=1);

namespace Codance\Tests\Unit\Audio;

use Codance\Audio\Audio;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class AudioTest extends TestCase
{
    public function testIdleControlsDoNotRequireANativePipeline() : void
    {
        $audio = (new ReflectionClass(Audio::class))->newInstanceWithoutConstructor();
        $audio->toggle();
        $audio->seek(10);
        $audio->volume(0);
        $audio->shutdown();

        self::assertFalse($audio->loaded());
        self::assertFalse($audio->playing);
        self::assertSame(0.0, $audio->elapsed);
        self::assertSame(0.0, $audio->length);
    }
}
