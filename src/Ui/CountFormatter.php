<?php

declare(strict_types=1);

namespace Codance\Ui;

final class CountFormatter
{
    public static function format(int $count, string $noun) : string
    {
        return $count . ' ' . $noun . (1 === $count ? '' : 's');
    }
}
