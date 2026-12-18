<?php
class Player
{
    private Adw\ToolbarView $view;
    private Adw\OverlaySplitView $split;
    private array $tabs = [];
    private array $history = [];
    private Gtk\Button $back;
    private array $favorites = [0, 4, 6, 12, 19];
    private int $current = 0;
    private array $queue;

    public function __construct(private Adw\ApplicationWindow $window, private array $tracks)
    {
        $this->queue = array_keys($tracks);
        $this->split = new Adw\OverlaySplitView();
        $this->split->setMinSidebarWidth(210);
        $this->split->setMaxSidebarWidth(220);
        $side = new Adw\ToolbarView();
        $bar = new Adw\HeaderBar();
        $bar->setTitleWidget(label('Cadence', 'heading'));
        $bar->setShowEndTitleButtons(false);
        $side->addTopBar($bar);
        $list = box(true, 4, 12);
        $groups = [
            'Library' => ['Albums' => 'media-optical', 'Songs' => 'audio-x-generic', 'Artists' => 'avatar-default'],
            'Collection' => ['Favorites' => 'starred', 'Play queue' => 'view-list'],
            'Playlists' => ['Slow mornings' => 'weather-clear', 'Late nights' => 'weather-clear-night']
        ];
        foreach ($groups as $title => $items) {
            $heading = label($title, 'dim-label');
            $heading->addCssClass('caption-heading');
            $heading->setMarginStart(12);
            $heading->setMarginTop(18);
            $heading->setMarginBottom(5);
            $list->append($heading);
            foreach ($items as $name => $symbol) {
                $row = box(false, 13, 6);
                $row->append(new Gtk\Image($symbol . '-symbolic'));
                $row->append(label($name));
                $tab = button($row, fn() => $this->open($name));
                $list->append($this->tabs[$name] = $tab);
            }
        }
        $side->setContent(scroll($list));
        $this->split->setSidebar($side);
        $this->view = new Adw\ToolbarView();
        $header = new Adw\HeaderBar();
        $header->setTitleWidget(new Gtk\Label(''));
        $header->packStart(icon('sidebar-show', 'Toggle sidebar', fn() =>
            $this->split->setShowSidebar(!$this->split->getShowSidebar())));
        $header->packStart($this->back = icon('go-previous', 'Back', function () {
            if ($this->history) $this->open(...array_pop($this->history), remember: false);
        }));
        $header->packEnd(icon('help-about', 'About Cadence', fn() => about($this->window)));
        $header->packEnd(icon('system-search', 'Search', fn() => $this->open('Search')));
        $this->view->addTopBar($header);
        $this->split->setContent($this->view);
        $window->setContent($this->split);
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
        foreach ($this->tabs as $title => $tab) {
            $tab->removeCssClass('suggested-action');
            $tab->addCssClass('flat');
            if ($title === $name) {
                $tab->removeCssClass('flat');
                $tab->addCssClass('suggested-action');
            }
        }
        $body = box(true, 12, 24);
        $body->setMarginTop(4);
        $body->append(label($name, 'title-1'));
        $this->view->setContent(scroll($body));
        if ($ids !== null) {
            $body->append(cover($this->tracks[$ids[0]]['cover'], 172));
            $this->songs($body, $ids);
        } elseif ($name === 'Search') {
            $entry = new Gtk\Entry();
            $entry->setPlaceholderText('Songs, artists or albums');
            $body->append($entry);
            $results = box(true);
            $body->append($results);
            $entry->connect('changed', function ($entry) use ($results) {
                while ($child = $results->getFirstChild()) $results->remove($child);
                $q = trim($entry->getText());
                $matches = array_filter($this->tracks, fn($t) =>
                    stripos($t['title'].' '.$t['artist'].' '.$t['album'], $q) !== false);
                $this->songs($results, array_keys($matches));
            });
            $this->songs($results, $this->queue);
            $entry->grabFocus();
        } elseif ($name === 'Albums' || $name === 'Artists') {
            $groups = [];
            foreach ($this->tracks as $id => $t) {
                $key = $name === 'Albums' ? $t['artist']."\n".$t['album'] : $t['artist'];
                $groups[$key][] = $id;
            }
            $body->append(label(count($groups).' '.strtolower($name).'   ·   '.count($this->tracks).' songs', 'dim-label'));
            foreach (array_chunk($groups, 4) as $chunk) {
                $line = box(false, 4);
                $line->setHomogeneous(true);
                foreach ($chunk as $group) {
                    $t = $this->tracks[$group[0]];
                    $title = $name === 'Albums' ? $t['album'] : $t['artist'];
                    $card = box(true, 4);
                    $card->append(cover($t['cover'], 164));
                    $caption = label($title, 'heading');
                    $caption->setXalign(0.5);
                    $caption->setMarginTop(5);
                    $card->append($caption);
                    $subtitle = label($name === 'Albums' ? $t['artist'] : count($group).' songs', 'dim-label');
                    $subtitle->setXalign(0.5);
                    $card->append($subtitle);
                    $line->append(button($card, fn() => $this->open($title, $group)));
                }
                for ($i = count($chunk); $i < 4; $i++) $line->append(box(true));
                $body->append($line);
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

    private function songs(Gtk\Box $body, array $ids): void
    {
        if (!$ids) $body->append(label('No songs here yet', 'dim-label'));
        foreach ($ids as $id) {
            $t = $this->tracks[$id];
            $row = box(false, 14);
            $line = box(false, 14, 3);
            $line->append(cover($t['cover'], 42));
            $text = box(true, 2);
            $text->setHexpand(true);
            $text->append(label($t['title'], 'heading'));
            $text->append(label($t['artist'], 'dim-label'));
            $line->append($text);
            $line->append(label($t['album'], 'dim-label'));
            $line->append(new Gtk\Image('go-next-symbolic'));
            $play = button($line, fn() => $this->select($id, $ids));
            $play->setHexpand(true);
            $row->append($play);
            $row->append(icon(in_array($id, $this->favorites) ? 'starred' : 'non-starred', 'Toggle favorite',
                function ($button) use ($id) {
                    $index = array_search($id, $this->favorites);
                    if ($index === false) $this->favorites[] = $id;
                    else unset($this->favorites[$index]);
                    $button->setIconName($index === false ? 'starred-symbolic' : 'non-starred-symbolic');
                }));
            $body->append($row);
        }
    }

    private function select(int $id, array $ids): void
    {
        $this->current = $id;
        $this->queue = $ids;
        $this->open($this->tracks[$id]['title'], [$id]);
    }
}
