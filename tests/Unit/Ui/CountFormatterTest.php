<?php

declare(strict_types=1);

namespace Codance\Tests\Unit\Ui;

use Codance\Ui\CountFormatter;
use PHPUnit\Framework\TestCase;

final class CountFormatterTest extends TestCase
{
    public function testOnlyOneUsesTheSingular() : void
    {
        self::assertSame('0 songs', CountFormatter::format(0, 'song'));
        self::assertSame('1 album', CountFormatter::format(1, 'album'));
        self::assertSame('2 artists', CountFormatter::format(2, 'artist'));
    }
}
