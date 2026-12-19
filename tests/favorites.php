<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Cadence\Playback\Favorites;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$favorites = new Favorites([4, 0]);
check($favorites->has(4) && !$favorites->has(1), 'Initial membership is wrong');

$favorites->set(1, true);
check($favorites->among([0, 1, 2, 3, 4]) === [4, 0, 1], 'Favorites must keep the order they were starred in');
check($favorites->among([1, 9]) === [1], 'Unknown tracks must be left out');

$favorites->set(4, false);
check(!$favorites->has(4), 'Unstarring failed');

$favorites->set(1, true);
check($favorites->among([0, 1, 2, 3, 4]) === [0, 1], 'Starring twice must keep one entry');

echo "Favorites checks passed\n";
