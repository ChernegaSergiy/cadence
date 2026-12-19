<?php

declare(strict_types=1);

namespace Cadence\Tests\Integration\Ui;

use Cadence\Ui\IconButton;
use PHPUnit\Framework\TestCase;

final class IconButtonTest extends TestCase
{
    public function testClickInvokesActionOnce(): void
    {
        self::assertTrue(\Adw\init());
        $clicks = 0;
        $button = new IconButton('media-playback-start', 'Play', static function () use (&$clicks) {
            ++$clicks;
        });

        self::assertTrue($button->hasCssClass('flat'));
        self::assertSame('Play', $button->getTooltipText());
        self::assertSame('media-playback-start-symbolic', $button->icon_name);
        $button->emit('clicked');
        self::assertSame(1, $clicks);
    }
}
