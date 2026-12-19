<?php

declare(strict_types=1);

namespace Cadence\Ui;

use Gtk;

final class Stylesheet
{
    public static function load() : void
    {
        $provider = new Gtk\CssProvider();
        $provider->loadFromPath(__DIR__ . '/../../resources/style.css');
        $provider->addToDisplay();
    }
}
