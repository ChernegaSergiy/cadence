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

function box(bool $vertical, int $spacing = 0, int $padding = 0): Gtk\Box
{
    $box = new Gtk\Box($vertical ? Gtk\Orientation::VERTICAL : Gtk\Orientation::HORIZONTAL, $spacing);
    $box->setMarginStart($padding);
    $box->setMarginEnd($padding);
    $box->setMarginTop($padding);
    $box->setMarginBottom($padding);
    return $box;
}

function label(string $text, string $style = ''): Gtk\Label
{
    $label = new Gtk\Label($text);
    $label->setXalign(0);
    $label->ellipsize = 3; // PANGO_ELLIPSIZE_END
    if ($style) $label->addCssClass($style);
    return $label;
}

function loadCoverStyles(): void
{
    // php-gtk4 0.2 does not yet expose GtkCssProvider.
    if (!class_exists(FFI::class)) return;
    try {
        $gtk = FFI::cdef(<<<'C'
            void *gdk_display_get_default(void);
            void *gtk_css_provider_new(void);
            void gtk_css_provider_load_from_path(void *, const char *);
            void gtk_style_context_add_provider_for_display(void *, void *, unsigned int);
            void g_object_unref(void *);
        C, 'libgtk-4.so.1');
    } catch (FFI\Exception $error) {
        return; // Keep the library browsable when FFI is disabled.
    }
    $provider = $gtk->gtk_css_provider_new();
    $gtk->gtk_css_provider_load_from_path($provider, __DIR__.'/style.css');
    $gtk->gtk_style_context_add_provider_for_display($gtk->gdk_display_get_default(), $provider, 600); // GTK_STYLE_PROVIDER_PRIORITY_APPLICATION
    $gtk->g_object_unref($provider);
}

function cover(int $index, int $size): Gtk\Image
{
    $image = new Gtk\Image();
    $image->file = __DIR__ . "/../art/$index.svg";
    $image->setPixelSize($size);
    $image->setHalign(Gtk\Align::CENTER);
    $image->setValign(Gtk\Align::CENTER);
    $image->addCssClass('album-cover');
    $image->overflow = 1; // GTK_OVERFLOW_HIDDEN
    return $image;
}

function button(Gtk\Widget $child, callable $action): Gtk\Button
{
    $button = new Gtk\Button();
    $button->setChild($child);
    $button->addCssClass('flat');
    $button->connect('clicked', $action);
    return $button;
}

function scroll(Gtk\Widget $child): Gtk\ScrolledWindow
{
    $scroll = new Gtk\ScrolledWindow();
    $scroll->setChild($child);
    $scroll->setPolicy(Gtk\PolicyType::NEVER, Gtk\PolicyType::AUTOMATIC);
    $scroll->setVexpand(true);
    return $scroll;
}
