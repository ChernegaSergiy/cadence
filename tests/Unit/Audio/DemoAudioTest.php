<?php

declare(strict_types=1);

namespace Codance\Tests\Unit\Audio;

use Codance\Audio\DemoAudio;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DemoAudioTest extends TestCase
{
    public function testCacheCannotReplaceAnExistingFile() : void
    {
        $file = tempnam(sys_get_temp_dir(), 'codance-');
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Cannot create audio cache');
            DemoAudio::path(0, $file);
        } finally {
            unlink($file);
        }
    }
}
