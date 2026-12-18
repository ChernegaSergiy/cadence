<?php
function icon(string $name, string $tip, callable $action): Gtk\Button
{
    $button = new Gtk\Button();
    $button->setIconName($name . '-symbolic');
    $button->setTooltipText($tip);
    $button->addCssClass('flat');
    $button->connect('clicked', $action);
    return $button;
}

function about(Adw\ApplicationWindow $window): void
{
    $dialog = new Adw\AboutDialog();
    $dialog->setApplicationName('Cadence');
    $dialog->setApplicationIcon('audio-x-generic');
    $dialog->setVersion('0.1.0');
    $dialog->setComments('A local music player built with PHP, GTK 4 and libadwaita.');
    $dialog->setDeveloperName('Cadence contributors');
    $dialog->present($window);
}
