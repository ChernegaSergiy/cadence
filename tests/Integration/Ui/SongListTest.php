<?php

declare(strict_types=1);

namespace Cadence\Tests\Integration\Ui;

use Cadence\Library\Library;
use Cadence\Playback\Favorites;
use Cadence\Playback\Queue;
use Cadence\Ui\SongList;
use Gtk;
use PHPUnit\Framework\TestCase;

final class SongListTest extends TestCase
{
    public function testRowsMenusAndStaleQueueActions(): void
    {
        self::assertTrue(\Adw\init());
        $tracks = Library::demo();
        $queue = new Queue([0, 1, 2]);
        $favorites = new Favorites();
        $page = 'Play queue';
        $events = [];
        $record = static function (...$args) use (&$events) {
            $events[] = $args;
        };

        $songs = new SongList(
            $tracks,
            $favorites,
            $queue,
            static fn () => true,
            static function () use (&$page) {
                return $page;
            },
            $record,
            $record,
            $record
        );
        $body = new Gtk\Box();
        $songs->append($body, [2, 1, 0]);
        $list = $body->getFirstChild();
        $row = $list->getFirstChild();
        $list->emit('row-activated', $row);
        self::assertSame([2, [2, 1, 0]], array_pop($events));

        $star = $this->find($row, Gtk\ToggleButton::class);
        $page = 'Favorites';
        $star->setActive(true);
        self::assertTrue($favorites->has(2));
        self::assertSame(['Favorites', null, false], array_pop($events));

        $page = 'Play queue';
        $next = $this->find($row, Gtk\MenuButton::class)->getPopover()->getChild()->getFirstChild();
        $next->emit('clicked');
        self::assertSame([0, 2, 1], $queue->ids());
        self::assertSame(['Play queue', null, false], array_pop($events));

        $album = $next->getNextSibling();
        $album->emit('clicked');
        self::assertSame(['Amber Coast', [0, 1, 2]], array_pop($events));

        $remove = $album->getNextSibling();
        $queue->step(1);
        $songs->refresh();
        foreach ([$remove, $next] as $button) {
            $button->emit('clicked');
            self::assertSame(['This song is already selected'], array_pop($events));
            self::assertSame([0, 2, 1], $queue->ids());
        }

        $queue->step(-1);
        $remove->emit('clicked');
        self::assertSame([0, 1], $queue->ids());
        $songs->reset();
        $songs->append($body, []);
        self::assertInstanceOf(\Adw\StatusPage::class, $list->getNextSibling());
    }

    private function find(Gtk\Widget $parent, string $type): ?Gtk\Widget
    {
        for ($child = $parent->getFirstChild(); $child; $child = $child->getNextSibling()) {
            if ($child instanceof $type) {
                return $child;
            }

            if ($match = $this->find($child, $type)) {
                return $match;
            }
        }

        return null;
    }
}
