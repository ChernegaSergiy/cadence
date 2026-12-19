<?php

declare(strict_types=1);

if (!class_exists(Gtk\CssProvider::class) ||
    !interface_exists(Gtk\Overflow::class) ||
    !class_exists(Adw\AboutDialog::class) ||
    !class_exists(Adw\Breakpoint::class) ||
    !method_exists(Gtk\ListBox::class, 'selectRow')) {
    fwrite(
        STDERR,
        "Cadence requires php-gtk4 with Gtk\\CssProvider and Gtk\\Overflow support built with libadwaita 1.5 or later.\n"
    );
    exit(1);
}

if (!is_file(__DIR__ . '/vendor/autoload.php')) {
    fwrite(STDERR, "Run composer install in the Cadence directory before starting the player.\n");
    exit(1);
}

require __DIR__ . '/vendor/autoload.php';

use Cadence\Library\Library;
use Cadence\Ui\Player;
use Cadence\Ui\Stylesheet;

$folder = isset($argv[1]) ? realpath($argv[1]) : null;

if ($folder !== null && (!$folder || !is_dir($folder))) {
    exit("Choose a music directory.\n");
}

$tracks = Library::load($folder);

if (!$tracks) {
    exit("No audio files found.\n");
}

$app = new Adw\Application('io.github.ChernegaSergiy.Codance');
$app->connect('startup', Stylesheet::load(...));
$app->connect('activate', function ($app) use ($tracks) {
    $window = new Adw\ApplicationWindow($app);
    $window->setTitle('Cadence');
    $window->setDefaultSize(1120, 780);

    new Player($window, $tracks);
    $window->present();
});

exit($app->run());
