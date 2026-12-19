<?php

declare(strict_types=1);

namespace Codance\Tests\Integration\Audio;

use Codance\Audio\DemoAudio;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DemoAudioTest extends TestCase
{
    public function testGeneratedWaveformAndCacheReuse() : void
    {
        $dir = sys_get_temp_dir() . '/codance-' . bin2hex(random_bytes(8));
        try {
            $file = DemoAudio::path(0, $dir);
            $wav = file_get_contents($file);
            self::assertSame('RIFF', substr($wav, 0, 4));
            self::assertSame('WAVE', substr($wav, 8, 4));
            self::assertSame(16000, unpack('V', $wav, 24)[1]);
            self::assertSame(strlen($wav) - 44, unpack('V', $wav, 40)[1]);
            self::assertGreaterThan(44, strlen($wav));

            touch($file, 1234567890);
            self::assertSame($file, DemoAudio::path(0, $dir));
            clearstatcache();
            self::assertSame(1234567890, filemtime($file));
        } finally {
            if (is_file("$dir/0.wav")) {
                unlink("$dir/0.wav");
            }
            rmdir($dir);
        }
    }

    public function testFailedRenameCleansUpTemporaryFile() : void
    {
        $dir = sys_get_temp_dir() . '/codance-' . bin2hex(random_bytes(8));
        mkdir("$dir/1.wav", 0700, true);
        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Cannot write demo track');
            @DemoAudio::path(1, $dir);
        } finally {
            rmdir("$dir/1.wav");
            $leftovers = glob("$dir/clip*");
            array_map('unlink', $leftovers);
            rmdir($dir);
            self::assertSame([], $leftovers);
        }
    }
}
