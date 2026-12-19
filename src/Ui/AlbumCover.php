<?php

declare(strict_types=1);

namespace Cadence\Ui;

use Gtk;

final class AlbumCover extends Gtk\Image
{
    private ?int $index = null;

    public function __construct(int $index, int $size)
    {
        parent::__construct();

        $this->setCover($index);
        $this->setPixelSize($size);
        $this->setHalign(Gtk\Align::CENTER);
        $this->setValign(Gtk\Align::CENTER);
        $this->addCssClass('album-cover');
        $this->overflow = Gtk\Overflow::HIDDEN;
    }

    public function setCover(int $index) : void
    {
        if ($this->index === $index) {
            return;
        }

        $this->file = __DIR__ . "/../../resources/art/$index.svg";
        $this->index = $index;
    }
}
