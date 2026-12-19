<?php
if (!class_exists(Gtk\CssProvider::class) ||
    !interface_exists(Gtk\Overflow::class) ||
    !class_exists(Adw\AboutDialog::class) ||
    !class_exists(Adw\Breakpoint::class) ||
    !method_exists(Gtk\ListBox::class, 'selectRow')) {
    fwrite(STDERR, "Cadence requires php-gtk4 with Gtk\\CssProvider and Gtk\\Overflow support built with libadwaita 1.5 or later.\n");
    exit(1);
}

require __DIR__ . '/src/Transport.php';
require __DIR__ . '/src/autoload.php';
require __DIR__ . '/src/Player.php';
require __DIR__ . '/src/ui.php';

use Cadence\Library\Library;

$folder = isset($argv[1]) ? realpath($argv[1]) : null;
if ($folder !== null && (!$folder || !is_dir($folder))) exit("Choose a music directory.\n");
$tracks = Library::load($folder);
if (!$tracks) exit("No audio files found.\n");
$app = new Adw\Application('io.github.ChernegaSergiy.Cadence');
$app->connect('startup', 'loadCoverStyles');
$app->connect('activate', function ($app) use ($tracks) {
    $window = new Adw\ApplicationWindow($app);
    $window->setTitle('Cadence');
    $window->setDefaultSize(1120, 780);
    new Player($window, $tracks);
    $window->present();
});
exit($app->run());
