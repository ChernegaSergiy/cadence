<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Cadence\Playback\Queue;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$queue = new Queue([0, 1, 2, 3]);
check($queue->current() === 0, 'The first track must be current');
check(
    !$queue->step(-1, false) && $queue->current() === 0,
    'Stepping back from the first track must stop without wrapping'
);

check($queue->step(1) && $queue->current() === 1, 'Step forward failed');
check($queue->step(-1) && $queue->step(-1) && $queue->current() === 3, 'Backward step must wrap');

check(!$queue->step(1, false) && $queue->current() === 3, 'The end must stop without wrapping');
check($queue->step(1) && $queue->current() === 0, 'Forward step must wrap');

check($queue->playNext(2) && $queue->ids() === [0, 2, 1, 3], 'Play next must follow the current track');
check(!$queue->playNext(0) && $queue->ids() === [0, 2, 1, 3], 'The current track cannot be queued next');

$queue->remove(1);
check($queue->ids() === [0, 2, 3], 'Removal failed');

$queue->play(3, [3, 1]);
check($queue->current() === 3 && $queue->ids() === [3, 1], 'Selecting a track must replace the queue');

echo "Queue checks passed\n";
