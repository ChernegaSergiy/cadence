<?php

declare(strict_types=1);

namespace Codance\Library;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class Library
{
    public static function load(?string $folder) : array
    {
        return null === $folder ? self::demo() : self::scan($folder);
    }

    public static function demo() : array
    {
        $albums = [
            ['Amber Coast', 'Sunroom', ['Daybreak', 'Tidal Glass', 'Last Ferry']],
            ['Orbital', 'Mono Lake', ['Arc Light', 'Relay', 'Gravity']],
            ['Soft Focus', 'Mira Lane', ['Petals', 'Rosewater', 'Afterglow']],
            ['Pine Lines', 'Northbound', ['Understory', 'Green Hours', 'Still Air']],
            ['Heatwave', 'Sunroom', ['Solstice', 'Low Sun', 'Golden Hour']],
            ['After Hours', 'Elin Park', ['Night Bus', 'Violet', 'Quiet Streets']],
            ['Blue Static', 'Mono Lake', ['Saltwater', 'Ripples', 'Deep End']],
            ['In Sequence', 'Studio Nine', ['Offset', 'Interlude', 'Fine Lines']],
        ];

        $tracks = [];

        foreach ($albums as $cover => [$album, $artist, $songs]) {
            foreach ($songs as $title) {
                $tracks[] = compact('title', 'artist', 'album', 'cover') + ['path' => null];
            }
        }

        return $tracks;
    }

    public static function scan(string $folder) : array
    {
        $tracks = [];

        if ('' !== $folder) {
            $folder = realpath($folder) ?: $folder;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY,
            RecursiveIteratorIterator::CATCH_GET_CHILD
        );

        foreach ($files as $file) {
            if (! preg_match('/\.(mp3|flac|m4a|ogg|opus|wav)$/i', $file->getFilename())) {
                continue;
            }

            $path = $file->getRealPath();

            if (! $path || ! $file->isFile()) {
                continue;
            }

            $title = pathinfo($path, PATHINFO_FILENAME);
            $album = basename(dirname($path));
            $artist = dirname($path) === $folder ? 'Local music' : basename(dirname($path, 2));
            $cover = crc32($album . $artist) & 7;

            $tracks[] = compact('title', 'artist', 'album', 'cover', 'path');
        }

        usort($tracks, fn ($a, $b) => strnatcasecmp($a['path'], $b['path']));

        return $tracks;
    }
}
