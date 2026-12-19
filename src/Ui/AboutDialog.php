<?php

declare(strict_types=1);

namespace Cadence\Ui;

use Adw;

final class AboutDialog extends Adw\AboutDialog
{
    public function __construct()
    {
        parent::__construct();

        $this->setApplicationName('Cadence');
        $this->setApplicationIcon('audio-x-generic');
        $this->setVersion('0.1.0');
        $this->setComments('A local music player built with PHP, GTK 4 and libadwaita.');
        $this->setDeveloperName('Cadence contributors');
    }
}
