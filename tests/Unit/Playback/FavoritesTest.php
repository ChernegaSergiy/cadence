<?php

declare(strict_types=1);

namespace Codance\Tests\Unit\Playback;

use Codance\Playback\Favorites;
use PHPUnit\Framework\TestCase;

final class FavoritesTest extends TestCase
{
    public function testFavoritesKeepStarOrderAndExcludeUnknownTracks() : void
    {
        $favorites = new Favorites([4, 0]);
        self::assertTrue($favorites->has(4));
        self::assertFalse($favorites->has(1));

        $favorites->set(1, true);
        self::assertSame([4, 0, 1], $favorites->among(range(0, 4)));
        self::assertSame([1], $favorites->among([1, 9]));

        $favorites->set(4, false);
        self::assertFalse($favorites->has(4));
        $favorites->set(1, true);
        self::assertSame([0, 1], $favorites->among(range(0, 4)));
    }
}
