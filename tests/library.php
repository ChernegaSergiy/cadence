<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Cadence\Library\Library;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$demo = Library::load(null);
check(count($demo) === 24, 'Expected 24 demo tracks');

foreach ($demo as $song) {
    check(is_file(__DIR__ . '/../resources/art/' . $song['cover'] . '.svg'), 'Missing cover');
}

$root = sys_get_temp_dir() . '/cadence-' . bin2hex(random_bytes(8));
$album = $root . '/Тріо/First Light';
mkdir($album, 0700, true);
$files = ['10 Song.flac', '2 Song.WAV', 'notes.txt'];

try {
    foreach ($files as $file) {
        touch("$album/$file");
    }

    $music = Library::load($root);
    check(array_column($music, 'title') === ['2 Song', '10 Song'], 'File type filtering or ordering failed');
    check($music[0]['artist'] === 'Тріо' && $music[0]['album'] === 'First Light', 'Wrong folder metadata');

    $flat = Library::load($album);
    check($flat[0]['artist'] === 'Local music', 'Flat folder fallback failed');
    check(Library::scan($album . '/') === $flat, 'Trailing slash changed track metadata');

    $cwd = getcwd();
    check(chdir($root), 'Cannot enter test directory');

    try {
        check(Library::scan('Тріо/First Light') === $flat, 'Relative path changed track metadata');

        check(symlink($album, $root . '/alias'), 'Cannot create test symlink');
        check(Library::scan($root . '/alias') === $flat, 'Symlink changed track metadata');
    } finally {
        if (is_link($root . '/alias')) {
            unlink($root . '/alias');
        }

        chdir($cwd);
    }

    echo "Library checks passed\n";
} finally {
    foreach ($files as $file) {
        unlink("$album/$file");
    }

    rmdir($album);
    rmdir(dirname($album));
    rmdir($root);
}
