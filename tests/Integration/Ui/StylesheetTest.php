<?php

declare(strict_types=1);

namespace Codance\Tests\Integration\Ui;

use Codance\Ui\Stylesheet;
use PHPUnit\Framework\TestCase;

final class StylesheetTest extends TestCase
{
    public function testBundledStylesheetLoadsOnDefaultDisplay() : void
    {
        self::assertTrue(\Adw\init());
        Stylesheet::load();

        // php-gtk4 does not expose gtk_widget_contains().
        $gtk = \FFI::cdef(<<<'C'
            void *gtk_window_new(void);
            void gtk_window_set_child(void *, void *);
            void gtk_window_present(void *);
            void gtk_window_destroy(void *);
            void *gtk_image_new(void);
            void gtk_widget_add_css_class(void *, const char *);
            void gtk_widget_allocate(void *, int, int, int, void *);
            int gtk_widget_contains(void *, double, double);
            C, 'libgtk-4.so.1');

        $window = $gtk->gtk_window_new();
        $image = $gtk->gtk_image_new();
        $gtk->gtk_window_set_child($window, $image);
        try {
            $gtk->gtk_widget_add_css_class($image, 'album-cover');
            $gtk->gtk_window_present($window);
            $gtk->gtk_widget_allocate($image, 200, 200, -1, null);
            // A rounded cover contains its center but excludes the top-left corner.
            self::assertTrue((bool) $gtk->gtk_widget_contains($image, 100, 100));
            self::assertFalse((bool) $gtk->gtk_widget_contains($image, 1, 1));
        } finally {
            $gtk->gtk_window_destroy($window);
        }
    }
}
