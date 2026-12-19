# Cadence

[![Latest Stable Version](https://img.shields.io/packagist/v/chernegasergiy/cadence.svg?label=Packagist&logo=packagist)](https://packagist.org/packages/chernegasergiy/cadence)
[![Total Downloads](https://img.shields.io/packagist/dt/chernegasergiy/cadence.svg?label=Downloads&logo=packagist)](https://packagist.org/packages/chernegasergiy/cadence)
[![License](https://img.shields.io/packagist/l/chernegasergiy/cadence.svg?label=Licence&logo=open-source-initiative)](https://packagist.org/packages/chernegasergiy/cadence)
[![PHP Unit Tests](https://github.com/ChernegaSergiy/cadence/actions/workflows/phpunit.yml/badge.svg)](https://github.com/ChernegaSergiy/cadence/actions/workflows/phpunit.yml)
[![Test Coverage](https://img.shields.io/codecov/c/github/ChernegaSergiy/cadence?label=Test%20Coverage&logo=codecov)](https://app.codecov.io/gh/ChernegaSergiy/cadence)

A small desktop music player built with PHP, GTK 4 and libadwaita. Browse a local collection or try eight illustrated demo albums with 24 short, synthesized tracks.

![The album library with the player dock](docs/screenshots/albums.png)

## Features

- **Local Library**: Browse albums, artists and songs from a folder and its subfolders.
- **Search**: Find tracks by title, artist or album as you type.
- **Playback**: Shuffle an album, repeat a track or skip ten seconds in either direction.
- **Queue and Favorites**: Pick what plays next, remove upcoming tracks and star songs for the current session.
- **Adaptive Layout**: Keep playback controls within reach as the sidebar folds into an overlay on narrow windows.

## Run

On Linux, use PHP CLI 8.1 or later and [php-gtk4](https://github.com/ChernegaSergiy/php-gtk4) built with libadwaita 1.5 or later. The interface requires the native `Gtk\CssProvider` and `Gtk\Overflow` bindings introduced in [php-gtk4#3](https://github.com/ChernegaSergiy/php-gtk4/pull/3). For audio, enable PHP FFI for the CLI and install GStreamer 1.0 with playbin, an audio sink and the codecs for your files. PHP mbstring improves case-insensitive search for non-ASCII names.

Install [Composer](https://getcomposer.org/) and run `composer install` from the Cadence directory. If you load `gtk4.so` through the launcher instead of `php.ini`, run `composer dump-autoload` to generate the PSR-4 autoloader without installing development tools.

Run the demo or pass a music directory.

```sh
./cadence
./cadence "$HOME/Music"
```

The launcher checks the PHP installation, a sibling checkout at `../php-gtk4/modules/gtk4.so` and a local build in `.local/gtk4.so`. To use a different build with the same PHP ABI, set `GTK4_SO`.

```sh
GTK4_SO=/path/to/modules/gtk4.so ./cadence
```

If you need to build the bindings, install PHP development tools, a C compiler, pkg-config, GTK 4.10+ and libadwaita 1.5+ development headers. From an existing sibling checkout at a compatible revision, run the following commands.

```sh
(cd ../php-gtk4 && phpize && ./configure --with-gtk4 && make -j4)
composer dump-autoload
./cadence
```

## Listening

- Open an album or artist to play all tracks, shuffle the selection or start with a particular song.
- Click the cover in the bottom bar to open **Now playing**. Drag the position slider to seek or use the ten-second skip buttons. Open the speaker menu for volume and toggle repeat to loop the current track.
- Open the three-dot menu on a song to play it next or view its album. In **Play queue**, the same menu also removes queued tracks.
- Star songs to add them to **Favorites**. The two sample playlists split the collection into alternating tracks.
- Use the magnifying glass to search titles, albums and artists. The information button opens the native **About Cadence** dialog.

| Album | Now Playing |
| :---: | :---: |
| ![Album detail with Play all and Shuffle](docs/screenshots/album.png) | ![Playback progress and controls](docs/screenshots/playing.png) |
| **Play Queue** | **Search** |
| ![Queue with track removal controls](docs/screenshots/queue.png) | ![Artist search results](docs/screenshots/search.png) |

### Compact windows

At 800 pixels wide or less the sidebar becomes an overlay. The transport stays centered, with the cover acting as a shortcut to the full player. A loading indicator occupies the same space as the seek slider until the track duration is known.

<img src="docs/screenshots/compact.png" width="340" alt="Compact album browser with the playback controls centered">

## Local files and scope

Cadence scans MP3, FLAC, M4A, Ogg, Opus and WAV files recursively. Organize files as `Artist/Album/Track.ext` for the best labels. This prototype derives titles from file names and assigns artwork from its bundled illustrations. It does not read embedded metadata. Favorites and the queue last for the current session. Demo audio is generated on first play and cached in `.cache/`. Music files stay untouched.

The `.album-cover` rule in [style.css](resources/style.css) sets the corner radius to 5.5% of the cover size.

The library remains browsable without the audio backend.

![About Cadence](docs/screenshots/about.png)

## Testing

Cadence uses PHPUnit 10.5. Tests mirror the source directories under `tests/Unit/` and `tests/Integration/`. For example, `src/Playback/Queue.php` is covered by `tests/Unit/Playback/QueueTest.php`.

Install development dependencies with `composer install`. If GTK is only available as a local module, use `composer install --ignore-platform-req=ext-gtk4` instead. The test launcher uses the same module lookup as Cadence, including `GTK4_SO`.

### Unit Tests

Run the unit tests without GTK, GStreamer or a display:

```sh
composer test:unit
```

### Integration Tests

The integration suite requires PHP CLI with PCNTL and FFI, php-gtk4, GStreamer with playbin and WAV support, and a display. The audio tests use temporary files and silent PCM samples.

```sh
composer test:integration
```

### Full Suite and Coverage

Run both suites with `composer test`. With Xdebug installed, `composer test:coverage` prints line coverage for `src/` and writes a Clover report to `clover.xml`. On a headless system, run either command under Xvfb:

```sh
xvfb-run -a composer test
xvfb-run -a composer test:coverage
```

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). See the [LICENSE](LICENSE) file for details.
