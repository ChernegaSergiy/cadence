<?php

declare(strict_types=1);

namespace Cadence\Tests\Integration\Ui;

use Cadence\Ui\Stylesheet;
use PHPUnit\Framework\TestCase;

final class StylesheetTest extends TestCase
{
    public function testBundledStylesheetLoadsOnDefaultDisplay(): void
    {
        self::assertTrue(\Adw\init());
        $path = dirname(__DIR__, 3) . '/resources/style.css';
        self::assertStringContainsString('.album-cover', file_get_contents($path));
        Stylesheet::load();
    }
}
