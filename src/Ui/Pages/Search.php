<?php

declare(strict_types=1);

namespace Cadence\Ui\Pages;

use Cadence\Ui\SongList;
use Gtk;

use function Cadence\Ui\box;

/** Live search over titles, artists and albums. */
final class Search
{
    public function __construct(private array $tracks, private SongList $songs)
    {
    }

    public function build(Gtk\Box $body): void
    {
        $entry = new Gtk\SearchEntry();
        $entry->placeholder_text = 'Songs, artists or albums';
        $body->append($entry);
        $results = box(true);
        $body->append($results);
        $entry->connect('search-changed', function ($entry) use ($results) {
            while ($child = $results->getFirstChild()) {
                $results->remove($child);
            }
            $q = trim($entry->getText());
            $find = function_exists('mb_stripos') ? 'mb_stripos' : 'stripos';
            $matches = array_filter($this->tracks, fn ($t) =>
                $find($t['title'] . ' ' . $t['artist'] . ' ' . $t['album'], $q) !== false);
            $this->songs->append($results, array_keys($matches));
        });
        $this->songs->append($results, array_keys($this->tracks));
        $entry->grabFocus();
    }
}
