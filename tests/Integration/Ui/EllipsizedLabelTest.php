<?php

declare(strict_types=1);

namespace Cadence\Tests\Integration\Ui;

use Cadence\Ui\EllipsizedLabel;
use PHPUnit\Framework\TestCase;

final class EllipsizedLabelTest extends TestCase
{
    public function testOptionalStyleAndEndEllipsis(): void
    {
        self::assertTrue(\Adw\init());
        $label = new EllipsizedLabel('Long title', 'heading');
        self::assertSame('Long title', $label->getText());
        self::assertTrue($label->hasCssClass('heading'));
        self::assertSame(\Pango\EllipsizeMode::END, $label->ellipsize);
        self::assertFalse((new EllipsizedLabel('Plain'))->hasCssClass('heading'));
    }
}
