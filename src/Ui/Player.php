<?php
namespace Cadence\Ui;

use Adw;
use Cadence\Audio\Audio;
use Cadence\Audio\DemoAudio;
use Gtk;
use Throwable;
use WeakReference;

class Player
{
    private Adw\ToolbarView $view;
    private Adw\OverlaySplitView $split;
    private array $indicators = [];
    private array $tabs = [];
    private Adw\WindowTitle $heading;
    private Gtk\ListBox $sidebar;
    private Adw\Breakpoint $compact;
    private array $history = [];
    private Gtk\Button $back;
    private array $favorites = [0, 4, 6, 12, 19];
    private int $current = 0;
    private array $queue;

    public function __construct(private Adw\ApplicationWindow $window, private array $tracks)
    {
        $this->queue = array_keys($tracks);
        if ($tracks[0]['path'] !== null) $this->favorites = [];
        $this->split = new Adw\OverlaySplitView();
        $this->split->setMinSidebarWidth(210);
        $this->split->setMaxSidebarWidth(220);
        $side = new Adw\ToolbarView();
        $bar = new Adw\HeaderBar();
        $bar->setTitleWidget(label('Cadence', 'heading'));
        $bar->setShowEndTitleButtons(false);
        $side->addTopBar($bar);
        $list = $this->sidebar = new Gtk\ListBox();
        $list->addCssClass('navigation-sidebar');
        $list->connect('row-activated', function ($list, $selected) {
            $name = array_search($selected, $this->tabs, true);
            if ($name !== false) $this->open($name);
        });
        $groups = [
            'Library' => ['Albums' => 'media-optical', 'Songs' => 'audio-x-generic', 'Artists' => 'avatar-default'],
            'Collection' => ['Now playing' => 'media-playback-start', 'Favorites' => 'starred', 'Play queue' => 'view-list'],
            'Playlists' => ['Slow mornings' => 'weather-clear', 'Late nights' => 'weather-clear-night']
        ];
        foreach ($groups as $title => $items) {
            $heading = label($title, 'dim-label');
            $heading->addCssClass('caption-heading');
            $heading->setMarginStart(12);
            $heading->setMarginTop(18);
            $heading->setMarginBottom(5);
            $section = new Gtk\ListBoxRow();
            $section->selectable = false;
            $section->setActivatable(false);
            $section->setChild($heading);
            $list->append($section);
            foreach ($items as $name => $symbol) {
                $row = box(false, 12, 5);
                $row->append(new Gtk\Image($symbol . '-symbolic'));
                $row->append(label($name));
                $tab = new Gtk\ListBoxRow();
                $tab->setChild($row);
                $list->append($this->tabs[$name] = $tab);
            }
        }
        $side->setContent(scroll($list));
        $this->split->setSidebar($side);
        $this->view = new Adw\ToolbarView();
        $header = new Adw\HeaderBar();
        $this->heading = new Adw\WindowTitle();
        $header->setTitleWidget($this->heading);
        $header->packStart(icon('sidebar-show', 'Toggle sidebar', fn() =>
            $this->split->setShowSidebar(!$this->split->getShowSidebar())));
        $header->packStart($this->back = icon('go-previous', 'Back', function () {
            if ($this->history) $this->open(...array_pop($this->history), remember: false);
        }));
        $header->packEnd(icon('help-about', 'About Cadence', fn() => about($this->window)));
        $header->packEnd(icon('system-search', 'Search', fn() => $this->open('Search')));
        $this->view->addTopBar($header);
        $this->split->setContent($this->view);
        $window->setSizeRequest(380, 440);
        $this->compact = new Adw\Breakpoint('max-width: 800px');
        $this->compact->addSetter($this->split, 'collapsed', true);
        $this->setupAudio();
        $window->addBreakpoint($this->compact);
        $this->open('Albums');
    }

    private array $location = [];

    private function open(string $name, ?array $ids = null, bool $remember = true): void
    {
        if ($remember && $this->location && $this->location !== [$name, $ids]) {
            $this->history[] = $this->location;
            if (count($this->history) > 20) array_shift($this->history);
        }
        $this->location = [$name, $ids];
        $this->back->setSensitive((bool)$this->history);
        $this->sidebar->selectRow($this->tabs[$name] ?? null);
        if ($this->split->getCollapsed()) $this->split->setShowSidebar(false);
        $this->heading->setTitle($name);
        $this->heading->setSubtitle('');
        if ($parent = $this->full->getParent()) $parent->remove($this->full);
        $this->indicators = [];
        $body = box(true, 12, 24);
        $body->setMarginTop(12);
        $clamp = new Adw\Clamp();
        $clamp->setMaximumSize(1040);
        $clamp->tightening_threshold = 960;
        $clamp->setChild($body);
        $this->view->setContent(scroll($clamp));
        $this->footer->setVisible($name !== 'Now playing' || $ids !== null);
        if ($name === 'Now playing' && $ids === null) {
            $clamp->setMaximumSize(510);
            $clamp->tightening_threshold = 460;
            $body->append($this->full);
        } elseif ($ids !== null) {
            $t = $this->tracks[$ids[0]];
            $summary = box(true, 12, 8);
            $summary->append(cover($t['cover'], 184));
            $meta = box(true, 12);
            $meta->setHalign(Gtk\Align::CENTER);
            $this->heading->setSubtitle(($name === $t['artist'] ? 'Artist collection' : $t['artist']).' · '.$this->countLabel($ids, 'song'));
            $actions = box(false, 8);
            $play = new Gtk\Button('Play all');
            $play->addCssClass('suggested-action');
            $play->addCssClass('pill');
            $play->connect('clicked', fn() => $this->select($ids[0], $ids));
            $actions->append($play);
            $shuffle = new Gtk\Button('Shuffle');
            $shuffle->addCssClass('pill');
            $shuffle->connect('clicked', function () use ($ids) {
                shuffle($ids);
                $this->select($ids[0], $ids);
            });
            $actions->append($shuffle);
            $meta->append($actions);
            $summary->append($meta);
            $body->append($summary);
            $this->songs($body, $ids);
        } elseif ($name === 'Search') {
            $entry = new Gtk\SearchEntry();
            $entry->placeholder_text = 'Songs, artists or albums';
            $body->append($entry);
            $results = box(true);
            $body->append($results);
            $entry->connect('search-changed', function ($entry) use ($results) {
                while ($child = $results->getFirstChild()) $results->remove($child);
                $q = trim($entry->getText());
                $find = function_exists('mb_stripos') ? 'mb_stripos' : 'stripos';
                $matches = array_filter($this->tracks, fn($t) =>
                    $find($t['title'].' '.$t['artist'].' '.$t['album'], $q) !== false);
                $this->songs($results, array_keys($matches));
            });
            $this->songs($results, array_keys($this->tracks));
            $entry->grabFocus();
        } elseif ($name === 'Albums' || $name === 'Artists') {
            $groups = [];
            foreach ($this->tracks as $id => $t) {
                $key = $name === 'Albums' ? $t['artist']."\n".$t['album'] : $t['artist'];
                $groups[$key][] = $id;
            }
            $this->heading->setSubtitle($this->countLabel($groups, $name === 'Albums' ? 'album' : 'artist')
                .' · '.$this->countLabel($this->tracks, 'song'));
            $flow = new Gtk\FlowBox();
            $flow->setSelectionMode(Gtk\SelectionMode::NONE);
            $flow->setHomogeneous(true);
            $flow->setMinChildrenPerLine(1);
            $flow->setMaxChildrenPerLine(5);
            $flow->setRowSpacing(16);
            $flow->setColumnSpacing(8);
            $body->append($flow);
            foreach ($groups as $group) {
                $t = $this->tracks[$group[0]];
                $title = $name === 'Albums' ? $t['album'] : $t['artist'];
                $card = box(true, 4);
                $card->append(cover($t['cover'], 156));
                $caption = label($title, 'heading');
                $caption->setMarginTop(5);
                $caption->setXalign(0.5);
                $card->append($caption);
                $subtitle = label($name === 'Albums' ? $t['artist'] : $this->countLabel($group, 'song'), 'dim-label');
                $subtitle->setXalign(0.5);
                $card->append($subtitle);
                $flow->append(button($card, fn() => $this->open($title, $group)));
            }
        } else {
            $ids = match ($name) {
                'Play queue' => $this->queue,
                'Favorites' => array_values(array_intersect($this->favorites, array_keys($this->tracks))),
                'Slow mornings' => array_keys(array_filter($this->tracks, fn($id) => $id % 2 === 0, ARRAY_FILTER_USE_KEY)),
                'Late nights' => array_keys(array_filter($this->tracks, fn($id) => $id % 2 === 1, ARRAY_FILTER_USE_KEY)),
                default => array_keys($this->tracks)
            };
            $this->songs($body, $ids);
        }
    }

    private function countLabel(array $items, string $noun): string
    {
        $count = count($items);
        return $count.' '.$noun.($count === 1 ? '' : 's');
    }

    private function songs(Gtk\Box $body, array $ids): void
    {
        $this->indicators = [];
        if (!$ids) {
            $body->append(new Adw\StatusPage(['title' => 'No songs here yet', 'icon-name' => 'audio-x-generic-symbolic']));
            return;
        }
        $list = new Gtk\ListBox();
        $list->addCssClass('boxed-list');
        $list->setSelectionMode(Gtk\SelectionMode::NONE);
        $list->connect('row-activated', fn($list, $row) => $this->select($ids[$row->getIndex()], $ids));
        foreach ($ids as $id) {
            $track = $this->tracks[$id];
            $row = new Adw\ActionRow();
            $row->use_markup = false;
            $row->setTitle($track['title']);
            $row->setSubtitle($track['artist'].'  ·  '.$track['album']);
            $row->title_lines = $row->subtitle_lines = 1;
            $row->setActivatable(true);
            $row->addPrefix(cover($track['cover'], 40));

            $indicator = new Gtk\Image('audio-volume-high-symbolic');
            $indicator->addCssClass('accent');
            $indicator->setVisible($id === $this->current && $this->audio?->loaded());
            $this->indicators[$id] = $indicator;
            $row->addSuffix($indicator);

            $star = new Gtk\ToggleButton();
            $star->setValign(Gtk\Align::CENTER);
            $star->addCssClass('flat');
            $star->addCssClass('circular');
            $star->setTooltipText('Favorite');
            $star->setActive(in_array($id, $this->favorites, true));
            $star->setIconName($star->getActive() ? 'starred-symbolic' : 'non-starred-symbolic');
            $star->connect('toggled', function ($star) use ($id) {
                $this->favorites = array_values(array_diff($this->favorites, [$id]));
                if ($star->getActive()) $this->favorites[] = $id;
                $star->setIconName($star->getActive() ? 'starred-symbolic' : 'non-starred-symbolic');
                if ($this->location[0] === 'Favorites') $this->open('Favorites', null, false);
            });
            $row->addSuffix($star);
            $row->addSuffix($this->songMenu($id));
            $list->append($row);
        }
        $body->append($list);
    }

    private function songMenu(int $id): Gtk\MenuButton
    {
        $menu = new Gtk\MenuButton();
        $menu->setValign(Gtk\Align::CENTER);
        $menu->setIconName('view-more-symbolic');
        $menu->setTooltipText('Song options');
        $menu->addCssClass('flat');
        $popup = new Gtk\Popover();
        $options = box(true, 2);
        $popup->setChild($options);
        $menu->setPopover($popup);
        $actions = [
            'Play next' => function () use ($id) {
                if ($this->current === $id) {
                    $this->notice('This song is already selected');
                    return;
                }
                $this->queue = array_values(array_diff($this->queue, [$id]));
                $position = array_search($this->current, $this->queue, true);
                array_splice($this->queue, $position + 1, 0, [$id]);
                $this->notice('Playing next: '.$this->tracks[$id]['title']);
                if ($this->location[0] === 'Play queue') $this->open('Play queue', null, false);
            },
            'Show album' => function () use ($id) {
                $t = $this->tracks[$id];
                $album = array_filter($this->tracks, fn($song) =>
                    $song['album'] === $t['album'] && $song['artist'] === $t['artist']);
                $this->open($t['album'], array_keys($album));
            },
        ];
        if ($this->location[0] === 'Play queue' && $id !== $this->current) {
            $actions['Remove from queue'] = function () use ($id) {
                $this->queue = array_values(array_diff($this->queue, [$id]));
                $this->open('Play queue', null, false);
            };
        }
        $weak = WeakReference::create($popup);
        foreach ($actions as $title => $action) {
            $options->append(button(label($title), function () use ($weak, $action) {
                $weak->get()?->popdown();
                $action();
            }));
        }
        return $menu;
    }

    private ?Audio $audio = null;
    private Transport $dock;
    private Transport $full;
    private Gtk\Box $footer;
    private Gtk\Adjustment $volume;
    private Adw\ToastOverlay $notices;
    private bool $repeat = false;

    private function setupAudio(): void
    {
        $this->notices = new Adw\ToastOverlay();
        $root = new Adw\ToolbarView();
        $root->setContent($this->split);
        $this->notices->setChild($root);
        $this->window->setContent($this->notices);

        $this->volume = new Gtk\Adjustment(['upper' => 1, 'value' => 0.65,
            'step-increment' => 0.05, 'page-increment' => 0.1]);
        $this->volume->connect('value-changed', function ($range) {
            $this->audio?->volume($range->getValue());
            $this->update();
        });
        $this->dock = new Transport(false, $this->command(...), $this->volume, $this->compact);
        $this->full = new Transport(true, $this->command(...), $this->volume, $this->compact);
        $this->footer = box(true);
        $this->footer->append(new Gtk\Separator());
        $this->footer->append($this->dock);
        $root->addBottomBar($this->footer);
        try {
            $this->audio = new Audio();
            $this->audio->watch(function ($ended, $error) {
                if ($error) {
                    $this->notice($error);
                    $this->refresh();
                    return;
                }
                if ($ended) {
                    if ($this->repeat) $this->start();
                    else $this->move(1, false);
                }
                $this->update();
            });
        } catch (Throwable $error) {
            $this->audio = null;
            $this->notice('Install PHP FFI and GStreamer to enable playback.');
        }
        $this->window->connect('close-request', function () {
            $this->audio?->shutdown();
            return false;
        });
        $this->refresh();
    }

    private function notice(string $message): void
    {
        $this->notices->addToast(new Adw\Toast($message));
    }

    private function start(): void
    {
        if (!$this->audio) {
            $this->notice('Playback requires PHP FFI and GStreamer.');
            return;
        }
        try {
            $this->audio->start($this->tracks[$this->current]['path'] ?? DemoAudio::path($this->current));
        } catch (Throwable $e) {
            $this->notice($e->getMessage());
        }
        $this->refresh();
    }

    private function toggle(): void
    {
        if (!$this->audio?->loaded()) {
            $this->start();
            return;
        }
        try {
            $this->audio->toggle();
        } catch (Throwable $e) {
            $this->notice($e->getMessage());
        }
        $this->update();
    }

    private function move(int $delta, bool $wrap = true): void
    {
        $index = array_search($this->current, $this->queue) + $delta;
        $count = count($this->queue);
        if (!$wrap && $index >= $count) {
            $this->refresh();
            return;
        }
        $this->current = $this->queue[($index + $count) % $count];
        $this->start();
    }

    private function select(int $id, array $ids): void
    {
        $this->current = $id;
        $this->queue = $ids;
        $this->start();
    }

    private function command(string $action, float|bool $value = false): void
    {
        match ($action) {
            'previous' => $this->move(-1),
            'next' => $this->move(1),
            'toggle' => $this->toggle(),
            'rewind' => $this->audio?->seek(-10),
            'forward' => $this->audio?->seek(10),
            'seek' => $this->audio?->seek($this->audio->length * $value - $this->audio->elapsed),
            'repeat' => $this->repeat = $value,
            'queue' => $this->open('Play queue'),
            'details' => $this->open('Now playing'),
        };
        $this->update();
    }

    private function refresh(): void
    {
        $this->dock->track($this->tracks[$this->current]);
        $this->full->track($this->tracks[$this->current]);
        foreach ($this->indicators as $id => $image) {
            $image->setVisible($this->current === $id && $this->audio?->loaded());
        }
        if (($this->location[0] ?? '') === 'Play queue') $this->open('Play queue', null, false);
        $this->update();
    }

    private function update(): void
    {
        $this->dock->sync($this->audio, $this->repeat, $this->volume->getValue());
        $this->full->sync($this->audio, $this->repeat, $this->volume->getValue());
    }
}
