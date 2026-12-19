<?php

declare(strict_types=1);

namespace Codance\Ui;

use Gtk;

final class IconButton extends Gtk\Button
{
    public function __construct(string $name, string $tip, callable $action)
    {
        parent::__construct();

        $this->setIconName($name . '-symbolic');
        $this->setTooltipText($tip);
        $this->addCssClass('flat');
        $this->connect('clicked', $action);
    }
}
