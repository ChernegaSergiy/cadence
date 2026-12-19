<?php

declare(strict_types=1);

namespace Codance\Tests\Integration\Ui;

use Codance\Ui\AboutDialog;
use PHPUnit\Framework\TestCase;

final class AboutDialogTest extends TestCase
{
    public function testApplicationMetadata() : void
    {
        self::assertTrue(\Adw\init());
        $dialog = new AboutDialog();
        self::assertSame('Codance', $dialog->getApplicationName());
        self::assertSame('audio-x-generic', $dialog->getApplicationIcon());
        self::assertSame('0.1.0', $dialog->getVersion());
        self::assertSame('A local music player built with PHP, GTK 4 and libadwaita.', $dialog->getComments());
        self::assertSame('Codance contributors', $dialog->getDeveloperName());
    }
}
