<?php

declare(strict_types=1);

namespace Codance\Tests\Integration\Ui;

use Codance\Ui\Sidebar;
use Gtk;
use PHPUnit\Framework\TestCase;

final class SidebarTest extends TestCase
{
    public function testSelectionAndActivationAreIndependent() : void
    {
        self::assertTrue(\Adw\init());
        $opened = [];
        $sidebar = new Sidebar(static function ($page) use (&$opened) {
            $opened[] = $page;
        });

        $list = $sidebar->view()->content->child;
        if (! ($list instanceof Gtk\ListBox)) {
            $list = $list->getFirstChild();
        }
        self::assertInstanceOf(Gtk\ListBox::class, $list);
        $sidebar->select('Albums');
        self::assertSame([], $opened);

        $list->emit('row-activated', $list->getSelectedRow());
        self::assertSame(['Albums'], $opened);
        $sidebar->select('Unknown');
        self::assertNull($list->getSelectedRow());
    }
}
