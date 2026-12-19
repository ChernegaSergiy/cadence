<?php

declare(strict_types=1);

namespace Cadence\Playback;

/** Starred tracks for the current session, in the order they were starred. */
final class Favorites
{
    public function __construct(private array $ids = [])
    {
    }

    public function has(int $id): bool
    {
        return in_array($id, $this->ids, true);
    }

    public function set(int $id, bool $starred): void
    {
        $this->ids = array_values(array_diff($this->ids, [$id]));
        if ($starred) {
            $this->ids[] = $id;
        }
    }

    /** The starred tracks that exist in $trackIds. */
    public function among(array $trackIds): array
    {
        return array_values(array_intersect($this->ids, $trackIds));
    }
}
