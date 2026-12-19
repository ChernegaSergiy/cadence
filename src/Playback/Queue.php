<?php

declare(strict_types=1);

namespace Cadence\Playback;

/** The play order and the track that is current in it. */
final class Queue
{
    private int $current = 0;

    public function __construct(private array $ids) {}

    public function ids() : array
    {
        return $this->ids;
    }

    public function current() : int
    {
        return $this->current;
    }

    public function play(int $id, array $ids) : void
    {
        $this->current = $id;
        $this->ids = $ids;
    }

    /** Returns false when the track is already the current one. */
    public function playNext(int $id) : bool
    {
        if ($this->current === $id) {
            return false;
        }

        $this->ids = array_values(array_diff($this->ids, [$id]));
        $position = array_search($this->current, $this->ids, true);
        array_splice($this->ids, $position + 1, 0, [$id]);

        return true;
    }

    public function remove(int $id) : void
    {
        $this->ids = array_values(array_diff($this->ids, [$id]));
    }

    /** Returns false when either boundary is crossed and wrapping is off. */
    public function step(int $delta, bool $wrap = true) : bool
    {
        $index = array_search($this->current, $this->ids) + $delta;
        $count = count($this->ids);

        if (! $wrap && ($index < 0 || $index >= $count)) {
            return false;
        }

        $this->current = $this->ids[($index + $count) % $count];

        return true;
    }
}
