<?php
// Deterministic playback state without an audio device or FFI.
final class Audio
{
    public bool $playing = true;
    public float $length = 0;
    public float $elapsed = 0;
    public function loaded(): bool { return true; }
}

require __DIR__.'/../src/ui.php';
require __DIR__.'/../src/Transport.php';

function check(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

function controls(Gtk\Widget $parent): array
{
    $result = [];
    for ($child = $parent->getFirstChild(); $child; $child = $child->getNextSibling()) {
        $result[] = $child;
        array_push($result, ...controls($child));
    }
    return $result;
}

if (!Adw\init()) exit("Run with a display or Xvfb\n");
foreach ([false, true] as $large) {
    $actions = [];
    $audio = new Audio();
    $volume = new Gtk\Adjustment(['upper' => 1]);
    $bp = new Adw\Breakpoint('max-width: 800px');
    $transport = new Transport($large, function (...$args) use (&$actions) {
        $actions[] = $args;
    }, $volume, $bp);
    $transport->track(['title' => 'Short', 'artist' => 'Trio', 'album' => 'Test', 'cover' => 0]);
    $transport->sync($audio, false, 0.5);
    $children = controls($transport);
    $find = fn($type) => current(array_filter($children, fn($widget) => $widget instanceof $type));
    $art = $find(Gtk\Image::class);
    $size = $large ? 290 : 46;
    check($art instanceof Gtk\Image && $art->pixel_size === $size, 'Unexpected cover size');
    $loader = $find(Gtk\ProgressBar::class);
    $slider = current(array_filter($children, fn($w) => $w instanceof Gtk\Scale && $w->getAdjustment() !== $volume));
    check($loader->getVisible() && !$slider->getVisible(), 'Expected loading state');
    $play = current(array_filter($children, fn($w) => $w instanceof Gtk\Button && $w->icon_name === 'media-playback-pause-symbolic'));
    check($play instanceof Gtk\Button, 'Missing pause button');
    $transport->track(['title' => str_repeat('Long title ', 12), 'artist' => 'Trio', 'album' => 'Test', 'cover' => 1]);
    check($art->pixel_size === $size, 'Changing tracks resized the cover');
    $audio->length = 7200;
    $audio->elapsed = 1800;
    $transport->sync($audio, false, 0.5);
    check(!$loader->getVisible() && $slider->getVisible(), 'Expected seek control');
    check($slider->getValue() === 0.25 && !$actions, 'Timer must not seek');
    check(in_array($play, controls($transport), true), 'Play button was rebuilt');
    $slider->setValue(0.5);
    check($actions === [['seek', 0.5]], 'Expected one user seek');
}
echo "Transport checks passed\n";
