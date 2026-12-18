<?php
function library(?string $folder): array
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
    if ($folder === null) {
        foreach ($albums as $cover => [$album, $artist, $songs]) {
            foreach ($songs as $title) {
                $tracks[] = compact('title', 'artist', 'album', 'cover') + ['path' => null];
            }
        }
    } else {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);
        foreach ($files as $file) {
            if (!$file->isFile() || !preg_match('/\.(mp3|flac|m4a|ogg|opus|wav)$/i', $file->getFilename())) continue;
            $path = $file->getRealPath();
            if (!$path) continue;
            $title = pathinfo($path, PATHINFO_FILENAME);
            $album = basename(dirname($path));
            $artist = dirname($path) === $folder ? 'Local music' : basename(dirname($path, 2));
            $cover = crc32($album . $artist) % 8;
            $tracks[] = compact('title', 'artist', 'album', 'cover', 'path');
        }
        usort($tracks, fn($a, $b) => strnatcasecmp($a['path'], $b['path']));
    }
    return $tracks;
}
