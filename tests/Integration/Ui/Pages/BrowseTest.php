<?php

declare(strict_types=1);

namespace Cadence\Tests\Integration\Ui\Pages;

use Cadence\Ui\Pages\Browse;
use Gtk;
use PHPUnit\Framework\TestCase;

final class BrowseTest extends TestCase
{
    public function testAlbumKeysAndArtistNavigation(): void
    {
        self::assertTrue(\Adw\init());
        $tracks = [
            ['artist' => "A\nB", 'album' => 'C', 'cover' => 0],
            ['artist' => 'A', 'album' => "B\nC", 'cover' => 1],
            ['artist' => "A\nB", 'album' => 'D', 'cover' => 2],
        ];
        $heading = new \Adw\WindowTitle();
        $selection = [];
        $browse = new Browse($tracks, $heading, static function ($title, $ids, $isArtist) use (&$selection) {
            $selection = [$title, $ids, $isArtist];
        });

        $body = new Gtk\Box();
        $browse->build($body, 'Albums');
        self::assertSame('3 albums · 3 songs', $heading->getSubtitle());
        $body->getFirstChild()->getFirstChild()->getFirstChild()->emit('clicked');
        self::assertSame(['C', [0], false], $selection);

        $body = new Gtk\Box();
        $browse->build($body, 'Artists');
        self::assertSame('2 artists · 3 songs', $heading->getSubtitle());
        $body->getFirstChild()->getFirstChild()->getFirstChild()->emit('clicked');
        self::assertSame(["A\nB", [0, 2], true], $selection);
    }
}
