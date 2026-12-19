<?php

declare(strict_types=1);

namespace Cadence\Ui\Pages;

use Adw;
use Cadence\Ui\SongList;
use Closure;
use Gtk;
use function Cadence\Ui\{box, countLabel, cover};

/** One album, one artist or one mix: its summary, the play buttons and the songs. */
final class Collection
{
    public function __construct(
        private array $tracks,
        private Adw\WindowTitle $heading,
        private SongList $songs,
        private Closure $select
    ) {}

    public function build(Gtk\Box $body, array $ids, bool $isArtist) : void
    {
        $t = $this->tracks[$ids[0]];

        $summary = box(true, 12, 8);
        $summary->append(cover($t['cover'], 184));

        $meta = box(true, 12);
        $meta->setHalign(Gtk\Align::CENTER);
        $this->heading->setSubtitle(
            ($isArtist ? 'Artist collection' : $t['artist']) . ' · ' . countLabel($ids, 'song')
        );

        $actions = box(false, 8);
        $play = new Gtk\Button('Play all');
        $play->addCssClass('suggested-action');
        $play->addCssClass('pill');
        $play->connect('clicked', fn () => ($this->select)($ids[0], $ids));
        $actions->append($play);

        $shuffle = new Gtk\Button('Shuffle');
        $shuffle->addCssClass('pill');
        $shuffle->connect('clicked', function () use ($ids) {
            shuffle($ids);
            ($this->select)($ids[0], $ids);
        });
        $actions->append($shuffle);

        $meta->append($actions);
        $summary->append($meta);
        $body->append($summary);

        $this->songs->append($body, $ids);
    }
}
