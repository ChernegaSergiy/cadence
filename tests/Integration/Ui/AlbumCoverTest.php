<?php

declare(strict_types=1);

namespace Codance\Tests\Integration\Ui;

use Codance\Ui\AlbumCover;
use PHPUnit\Framework\TestCase;

final class AlbumCoverTest extends TestCase
{
    public function testChangingArtworkPreservesSizeAndClipping() : void
    {
        self::assertTrue(\Adw\init());
        $cover = new AlbumCover(0, 156);
        $cover->setCover(0);
        $cover->setCover(2);
        self::assertStringEndsWith('/art/2.svg', $cover->file);
        self::assertSame(156, $cover->pixel_size);
        self::assertTrue($cover->hasCssClass('album-cover'));
        self::assertSame(\Gtk\Overflow::HIDDEN, $cover->overflow);
    }
}
