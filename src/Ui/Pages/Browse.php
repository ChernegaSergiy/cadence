<?php

declare(strict_types=1);

namespace Cadence\Ui\Pages;

use Adw;
use Closure;
use Gtk;

use function Cadence\Ui\{box, button, countLabel, cover, label};

/** The album and artist grids. */
final class Browse
{
    public function __construct(private array $tracks, private Adw\WindowTitle $heading, private Closure $open)
    {
    }

    public function build(Gtk\Box $body, string $name): void
    {
        $groups = [];
        foreach ($this->tracks as $id => $t) {
            $key = $name === 'Albums' ? serialize([$t['artist'], $t['album']]) : $t['artist'];
            $groups[$key][] = $id;
        }
        $this->heading->setSubtitle(countLabel($groups, $name === 'Albums' ? 'album' : 'artist')
            . ' · ' . countLabel($this->tracks, 'song'));
        $flow = new Gtk\FlowBox();
        $flow->setSelectionMode(Gtk\SelectionMode::NONE);
        $flow->setHomogeneous(true);
        $flow->setMinChildrenPerLine(1);
        $flow->setMaxChildrenPerLine(5);
        $flow->setRowSpacing(16);
        $flow->setColumnSpacing(8);
        $body->append($flow);
        foreach ($groups as $group) {
            $t = $this->tracks[$group[0]];
            $title = $name === 'Albums' ? $t['album'] : $t['artist'];
            $card = box(true, 4);
            $card->append(cover($t['cover'], 156));
            $caption = label($title, 'heading');
            $caption->setMarginTop(5);
            $caption->setXalign(0.5);
            $card->append($caption);
            $subtitle = label($name === 'Albums' ? $t['artist'] : countLabel($group, 'song'), 'dim-label');
            $subtitle->setXalign(0.5);
            $card->append($subtitle);
            $flow->append(button($card, fn () => ($this->open)($title, $group, isArtist: $name === 'Artists')));
        }
    }
}
