<?php

declare(strict_types=1);

namespace Cadence\Ui;

use Adw;
use Gtk;

function icon(string $name, string $tip, callable $action) : Gtk\Button
{
    $button = new Gtk\Button();
    $button->setIconName($name . '-symbolic');
    $button->setTooltipText($tip);
    $button->addCssClass('flat');
    $button->connect('clicked', $action);

    return $button;
}

function about(Adw\ApplicationWindow $window) : void
{
    $dialog = new Adw\AboutDialog();
    $dialog->setApplicationName('Cadence');
    $dialog->setApplicationIcon('audio-x-generic');
    $dialog->setVersion('0.1.0');
    $dialog->setComments('A local music player built with PHP, GTK 4 and libadwaita.');
    $dialog->setDeveloperName('Cadence contributors');

    $dialog->present($window);
}

function box(bool $vertical, int $spacing = 0, int $padding = 0) : Gtk\Box
{
    $box = new Gtk\Box($vertical ? Gtk\Orientation::VERTICAL : Gtk\Orientation::HORIZONTAL, $spacing);
    $box->setMarginStart($padding);
    $box->setMarginEnd($padding);
    $box->setMarginTop($padding);
    $box->setMarginBottom($padding);

    return $box;
}

function label(string $text, string $style = '') : Gtk\Label
{
    $label = new Gtk\Label($text);
    $label->setXalign(0);
    $label->ellipsize = 3; // PANGO_ELLIPSIZE_END

    if ($style) {
        $label->addCssClass($style);
    }

    return $label;
}

function loadCoverStyles() : void
{
    $provider = new Gtk\CssProvider();
    $provider->loadFromPath(__DIR__ . '/../../resources/style.css');
    $provider->addToDisplay();
}

function cover(int $index, int $size) : Gtk\Image
{
    $image = new Gtk\Image();
    $image->file = __DIR__ . "/../../resources/art/$index.svg";
    $image->setPixelSize($size);
    $image->setHalign(Gtk\Align::CENTER);
    $image->setValign(Gtk\Align::CENTER);
    $image->addCssClass('album-cover');
    $image->overflow = Gtk\Overflow::HIDDEN;

    return $image;
}

function button(Gtk\Widget $child, callable $action) : Gtk\Button
{
    $button = new Gtk\Button();
    $button->setChild($child);
    $button->addCssClass('flat');
    $button->connect('clicked', $action);

    return $button;
}

function scroll(Gtk\Widget $child) : Gtk\ScrolledWindow
{
    $scroll = new Gtk\ScrolledWindow();
    $scroll->setChild($child);
    $scroll->setPolicy(Gtk\PolicyType::NEVER, Gtk\PolicyType::AUTOMATIC);
    $scroll->setVexpand(true);

    return $scroll;
}

function countLabel(array $items, string $noun) : string
{
    $count = count($items);

    return $count . ' ' . $noun . (1 === $count ? '' : 's');
}
