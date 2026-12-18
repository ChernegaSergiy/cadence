<?php
class Player
{
    private Adw\ToolbarView $view;
    private Adw\OverlaySplitView $split;
    private array $indicators = [];
    private ?Gtk\Label $timeline = null;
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
        $this->timeline = null;
        $this->indicators = [];
        $body = box(true, 12, 24);
        $body->setMarginTop(12);
        $clamp = new Adw\Clamp();
        $clamp->setMaximumSize(1040);
        $clamp->tightening_threshold = 960;
        $clamp->setChild($body);
        $this->view->setContent(scroll($clamp));
        $this->bigClock = $this->bigPlay = null;
        $this->footer->setVisible($name !== 'Now playing' || $ids !== null);
        if ($name === 'Now playing' && $ids === null) {
            $this->now($body);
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
    private Gtk\Box $footer;
    private Gtk\Label $clock;
    private Gtk\Button $play;
    private ?Gtk\Label $bigClock = null;
    private ?Gtk\Button $bigPlay = null;
    private Adw\ToastOverlay $notices;
    private bool $repeat = false;
    private int $volume = 65;

    private function setupAudio(): void
    {
        $this->notices = new Adw\ToastOverlay();
        $this->notices->setChild($this->split);
        $this->window->setContent($this->notices);
        $this->footer = box(false, 14, 12);
        $this->footer->setMarginStart(22);
        $this->footer->setMarginEnd(22);
        $this->view->addBottomBar($this->footer);
        try {
            $this->audio = new Audio();
            $this->audio->watch(function ($ended, $error) {
                if ($error) $this->notice($error);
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
            $this->audio->start($this->tracks[$this->current]['path'] ?? demoAudio($this->current));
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
            $this->update();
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

    private function transport(bool $large): Gtk\Box
    {
        $row = box(false, $large ? 14 : 4);
        $row->setValign(Gtk\Align::CENTER);
        if ($large) $row->append(icon('media-seek-backward', 'Back 10 seconds', fn() => $this->audio?->seek(-10)));
        $row->append(icon('media-skip-backward', 'Previous song', fn() => $this->move(-1)));
        $play = icon('media-playback-start', 'Play or pause', fn() => $this->toggle());
        $play->removeCssClass('flat');
        $play->addCssClass('suggested-action');
        $play->addCssClass('circular');
        $play->setSizeRequest($large ? 60 : 44, $large ? 60 : 44);
        if ($large) $this->bigPlay = $play;
        else $this->play = $play;
        $row->append($play);
        $row->append(icon('media-skip-forward', 'Next song', fn() => $this->move(1)));
        if ($large) $row->append(icon('media-seek-forward', 'Forward 10 seconds', fn() => $this->audio?->seek(10)));
        return $row;
    }

    private function refresh(): void
    {
        foreach ($this->indicators as $id => $image) {
            $image->setVisible($this->current === $id && $this->audio?->loaded());
        }
        while ($child = $this->footer->getFirstChild()) $this->footer->remove($child);
        $t = $this->tracks[$this->current];
        $info = box(false, 12);
        $info->append(cover($t['cover'], 52));
        $titles = box(true, 2);
        $titles->setValign(Gtk\Align::CENTER);
        $titles->append(label($t['title'], 'heading'));
        $titles->append(label($t['artist'], 'dim-label'));
        $info->append($titles);
        $details = button($info, fn() => $this->open('Now playing'));
        $details->setHexpand(true);
        $details->setTooltipText('Now playing');
        $this->footer->append($details);
        $this->footer->append($this->transport(false));
        $this->clock = label('', 'dim-label');
        $this->clock->addCssClass('numeric');
        $this->clock->setHexpand(true);
        $this->clock->setXalign(1);
        $this->footer->append($this->clock);
        $this->footer->append(icon('view-list', 'Play queue', fn() => $this->open('Play queue')));
        if (in_array($this->location[0] ?? '', ['Now playing', 'Play queue'], true)) {
            $this->open($this->location[0], null, false);
        }
        $this->update();
    }

    private function update(): void
    {
        $format = fn($v) => sprintf('%d:%02d', intdiv((int) $v, 60), (int) $v % 60);
        $time = $format($this->audio?->elapsed ?? 0).'  /  '.($this->audio?->length ? $format($this->audio->length) : '–:––');
        if ($this->clock->getText() !== $time) $this->clock->setText($time);
        $this->bigClock?->setText($time);
        if ($this->timeline) {
            $progress = $this->audio?->length ? $this->audio->elapsed / $this->audio->length : 0;
            $n = max(0, min(36, (int) round(36 * $progress)));
            $this->timeline->setMarkup('<span foreground="#3984e6">'.str_repeat('━', $n).'●</span>'
                .'<span alpha="24%">'.str_repeat('━', 36 - $n).'</span>');
        }
        $symbol = $this->audio?->playing ? 'media-playback-pause-symbolic' : 'media-playback-start-symbolic';
        if ($this->play->icon_name !== $symbol) $this->play->setIconName($symbol);
        if ($this->bigPlay && $this->bigPlay->icon_name !== $symbol) $this->bigPlay->setIconName($symbol);
    }

    private function now(Gtk\Box $body): void
    {
        $center = box(true, 10);
        $center->setHalign(Gtk\Align::CENTER);
        $t = $this->tracks[$this->current];
        $center->append(cover($t['cover'], 298));
        $title = label($t['title'], 'title-2');
        $title->setXalign(0.5);
        $center->append($title);
        $artist = label($t['artist'].'   ·   '.$t['album'], 'dim-label');
        $artist->setXalign(0.5);
        $center->append($artist);
        $this->timeline = label('');
        $this->timeline->setXalign(0.5);
        $center->append($this->timeline);
        $this->bigClock = label('', 'caption');
        $this->bigClock->setXalign(0.5);
        $center->append($this->bigClock);
        $controls = $this->transport(true);
        $controls->setHalign(Gtk\Align::CENTER);
        $center->append($controls);
        $options = box(false, 8);
        $options->setHalign(Gtk\Align::CENTER);
        $options->append(icon('audio-volume-low', 'Quieter', fn() => $this->changeVolume(-5)));
        $options->append(label($this->volume.'%'));
        $options->append(icon('audio-volume-high', 'Louder', fn() => $this->changeVolume(5)));
        $repeat = icon('media-playlist-repeat', 'Repeat track', function () {
            $this->repeat = !$this->repeat;
            $this->open('Now playing', null, false);
        });
        if ($this->repeat) $repeat->addCssClass('accent');
        $options->append($repeat);
        $center->append($options);
        $body->append($center);
        $this->update();
    }

    private function changeVolume(int $delta): void
    {
        $this->volume = max(0, min(100, $this->volume + $delta));
        $this->audio?->volume($this->volume / 100);
        $this->open('Now playing', null, false);
    }
}
