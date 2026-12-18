<?php
require __DIR__ . '/src/ui.php';

if (!class_exists(Adw\AboutDialog::class)) {
    exit("Cadence requires php-gtk4 built with libadwaita 1.5 or later.\n");
}
$app = new Adw\Application('io.github.ChernegaSergiy.Cadence');
$app->connect('activate', function ($app) {
    $window = new Adw\ApplicationWindow($app);
    $window->setTitle('Cadence');
    $window->setDefaultSize(1120, 780);
    $toolbar = new Adw\ToolbarView();
    $header = new Adw\HeaderBar();
    $header->packEnd(icon('help-about', 'About Cadence', fn() => about($window)));
    $toolbar->addTopBar($header);
    $toolbar->setContent(new Adw\StatusPage(['title' => 'Cadence', 'icon-name' => 'audio-x-generic-symbolic']));
    $window->setContent($toolbar);
    $window->present();
});
exit($app->run());
