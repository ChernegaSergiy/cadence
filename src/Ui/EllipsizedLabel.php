<?php

declare(strict_types=1);

namespace Codance\Ui;

use Gtk;

final class EllipsizedLabel extends Gtk\Label
{
    public function __construct(string $text, string $style = '')
    {
        parent::__construct($text);

        $this->setXalign(0);
        $this->ellipsize = \Pango\EllipsizeMode::END;

        if ($style) {
            $this->addCssClass($style);
        }
    }
}
