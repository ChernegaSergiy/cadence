<?php

declare(strict_types=1);

namespace Cadence\Audio {
    // Deterministic playback state without an audio device or FFI.
    final class Audio
    {
        public bool $playing = true;
        public float $length = 0;
        public float $elapsed = 0;

        public function loaded(): bool
        {
            return true;
        }
    }
}

namespace {
    use Cadence\Audio\Audio;
    use Cadence\Ui\AlbumCover;
    use Cadence\Ui\Stylesheet;
    use Cadence\Ui\Transport;

    require __DIR__ . '/../vendor/autoload.php';

    function check(bool $ok, string $message): void
    {
        if (!$ok) {
            throw new RuntimeException($message);
        }
    }

    function controls(Gtk\Widget $parent): array
    {
        $result = [];

        for ($child = $parent->getFirstChild(); $child; $child = $child->getNextSibling()) {
            $result[] = $child;
            array_push($result, ...controls($child));
        }

        return $result;
    }

    function checkCompactLayout(
        Transport $transport,
        Adw\Breakpoint $compact,
        Gtk\Image $art,
        Gtk\ToggleButton $repeat
    ): void {
        $metadata = $art->getNextSibling();
        check($metadata instanceof Gtk\Box, 'Missing track metadata');

        $app = new Adw\Application(null, Gio\ApplicationFlags::NON_UNIQUE);
        $wide = new Adw\Breakpoint('min-width: 801px');
        $expected = [$wide, $compact, $wide];

        $app->connect('activate', function ($app) use ($transport, $compact, $metadata, $repeat, $wide, &$expected) {
            $window = new Adw\ApplicationWindow($app);
            $window->setSizeRequest(960, 200);
            $window->setContent($transport);

            // Observe the first wide allocation before requesting a narrower window.
            $window->addBreakpoint($wide);
            $window->addBreakpoint($compact);

            $window->connect('notify::current-breakpoint', function ($window) use (
                &$expected,
                $wide,
                $metadata,
                $repeat,
                $app
            ) {
                $active = array_shift($expected);
                check($window->current_breakpoint === $active, 'Unexpected breakpoint transition');

                $visible = $active === $wide;
                check($metadata->getVisible() === $visible, 'Incorrect metadata visibility');
                check($repeat->getVisible() === $visible, 'Incorrect repeat button visibility');

                if (!$expected) {
                    $app->quit();
                    return;
                }

                $window->setSizeRequest($visible ? 380 : 960, 200);
                $window->setDefaultSize($visible ? 600 : 960, 300);
            });

            $window->setDefaultSize(960, 300);
            $window->present();
        });

        // GLib may be idle in native code with no PHP callbacks to check a deadline.
        // Keep SIGALRM's default action so a missing notification fails the test.
        check(function_exists('pcntl_alarm'), 'The layout test requires PHP CLI with PCNTL');
        pcntl_alarm(10);

        try {
            $app->run();
        } finally {
            pcntl_alarm(0);
        }

        check(!$expected, 'Incomplete breakpoint transitions');
    }

    if (!Adw\init()) {
        fwrite(STDERR, "Run with a display or Xvfb\n");
        exit(1);
    }

    Stylesheet::load();

    foreach ([false, true] as $large) {
        $actions = [];
        $audio = new Audio();
        $volume = new Gtk\Adjustment(['upper' => 1]);
        $bp = new Adw\Breakpoint('max-width: 800px');

        $transport = new Transport($large, function (...$args) use (&$actions) {
            $actions[] = $args;
        }, $volume, $bp);

        $transport->track(['title' => 'Short', 'artist' => 'Trio', 'album' => 'Test', 'cover' => 0]);
        $transport->sync($audio, false, 0.5);

        $children = controls($transport);
        $find = fn ($type) => current(array_filter($children, fn ($widget) => $widget instanceof $type));

        $art = $find(AlbumCover::class);
        $size = $large ? 290 : 46;
        check($art instanceof Gtk\Image && $art->pixel_size === $size, 'Unexpected cover size');
        check(
            $art->hasCssClass('album-cover') && $art->overflow === Gtk\Overflow::HIDDEN,
            'Cover must clip to its CSS corners'
        );

        $loader = $find(Gtk\ProgressBar::class);
        $slider = current(array_filter(
            $children,
            fn ($w) => $w instanceof Gtk\Scale && $w->getAdjustment() !== $volume
        ));
        check($loader->getVisible() && !$slider->getVisible(), 'Expected loading state');

        $play = current(array_filter(
            $children,
            fn ($w) => $w instanceof Gtk\Button && $w->icon_name === 'media-playback-pause-symbolic'
        ));
        check($play instanceof Gtk\Button, 'Missing pause button');

        $transport->track([
            'title' => str_repeat('Long title ', 12),
            'artist' => 'Trio',
            'album' => 'Test',
            'cover' => 1
        ]);
        check($art->pixel_size === $size, 'Changing tracks resized the cover');

        $audio->length = 7200;
        $audio->elapsed = 1800;
        $transport->sync($audio, false, 0.5);

        check(!$loader->getVisible() && $slider->getVisible(), 'Expected seek control');
        check($slider->getValue() === 0.25 && !$actions, 'Timer must not seek');
        check(in_array($play, controls($transport), true), 'Play button was rebuilt');

        $slider->setValue(0.5);
        check($actions === [['seek', 0.5]], 'Expected one user seek');

        if (!$large) {
            checkCompactLayout($transport, $bp, $art, $find(Gtk\ToggleButton::class));
        }
    }

    echo "Transport checks passed\n";
}
