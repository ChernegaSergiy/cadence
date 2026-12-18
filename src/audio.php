<?php
// Synthesize an original eight-bar loop for each demo track, once per cache.
function demoAudio(int $id): string
{
    $dir = __DIR__ . '/../.cache';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Cannot create audio cache');
    $file = "$dir/$id.wav";
    if (is_file($file)) return $file;
    $rate = 16000;
    $beat = (int) round(60 * $rate / (68 + $id % 9 * 5));
    $notes = [0, 3, 5, 7, 10, 12, 15, 17];
    $pcm = '';
    for ($bar = 0; $bar < 8; $bar++) {
        $base = 110 * 2 ** (($id % 7 + [0, -5, 3, -2][$bar % 4]) / 12);
        for ($step = 0; $step < 4; $step++) {
            $freq = $base * 2 ** (1 + $notes[($id * 3 + $bar + $step * (2 + $id % 3)) % 8] / 12);
            for ($i = 0; $i < $beat; $i++) {
                $t = $i / $rate;
                $phase = 2 * M_PI * $t;
                $env = min(1, $t * 50, ($beat - $i) / 900);
                $tone = sin($phase * $freq) + 0.24 * sin($phase * $freq * 2.003);
                $bass = sin($phase * $base) + 0.45 * sin($phase * $base * 1.5);
                $pcm .= pack('v', (int) ($env * (6600 * $tone * exp(-4 * $t) + 3600 * $bass * exp(-2 * $t))));
            }
        }
    }
    $header = pack('a4Va4a4VvvVVvva4V', 'RIFF', 36 + strlen($pcm), 'WAVE', 'fmt ', 16,
        1, 1, $rate, 2 * $rate, 2, 16, 'data', strlen($pcm));
    $tmp = tempnam($dir, 'clip');
    if (file_put_contents($tmp, $header . $pcm) === false || !rename($tmp, $file)) {
        throw new RuntimeException('Cannot write demo track');
    }
    return $file;
}

final class Audio
{
    private FFI $gst;
    private $pipeline = null;
    private $bus;
    private $callback;
    private int $timer = 0;
    public bool $playing = false;
    public float $elapsed = 0;
    public float $length = 0;
    private float $volume = 0.65;

    public function __construct()
    {
        $this->gst = FFI::cdef(<<<'C'
            void gst_init(int *, char ***);
            void *gst_element_factory_make(const char *, const char *);
            void g_object_set(void *, const char *, ...);
            int gst_element_set_state(void *, int);
            int gst_element_query_position(void *, int, int64_t *);
            int gst_element_query_duration(void *, int, int64_t *);
            int gst_element_seek_simple(void *, int, int, int64_t);
            void *gst_element_get_bus(void *);
            void *gst_bus_pop_filtered(void *, unsigned int);
            void *gst_message_get_structure(void *);
            void gst_message_unref(void *);
            void gst_object_unref(void *);
            unsigned int g_timeout_add(unsigned int, int (*)(void *), void *);
            int g_source_remove(unsigned int);
        C, 'libgstreamer-1.0.so.0');
        $this->gst->gst_init(null, null);
    }

    public function watch(callable $tick): void
    {
        $this->callback = function () use ($tick) {
            try {
                $ended = false;
                if ($this->pipeline && ($this->playing || !$this->length)) {
                    $out = FFI::new('int64_t');
                    // GST_FORMAT_TIME uses nanoseconds. Poll on the GTK main thread.
                    if ($this->gst->gst_element_query_position($this->pipeline, 3, FFI::addr($out))) {
                        $this->elapsed = $out->cdata / 1e9;
                    }
                    if ($this->gst->gst_element_query_duration($this->pipeline, 3, FFI::addr($out)) && $out->cdata > 0) {
                        $this->length = $out->cdata / 1e9;
                    }
                    $msg = $this->gst->gst_bus_pop_filtered($this->bus, 3); // EOS | ERROR
                    if ($msg) {
                        $error = $this->gst->gst_message_get_structure($msg) !== null;
                        $this->gst->gst_message_unref($msg);
                        $this->stop();
                        if ($error) throw new RuntimeException('Cannot play this file. Check the GStreamer codecs and audio output.');
                        $ended = true;
                    }
                }
                $tick($ended, null);
            } catch (Throwable $e) {
                $this->stop();
                $tick(false, $e->getMessage());
            }
            return 1;
        };
        $this->timer = $this->gst->g_timeout_add(350, $this->callback, null);
    }

    public function start(string $file): void
    {
        $this->stop();
        $this->pipeline = $this->gst->gst_element_factory_make('playbin', null);
        if (!$this->pipeline) throw new RuntimeException('GStreamer playbin is missing');
        $this->bus = $this->gst->gst_element_get_bus($this->pipeline);
        $uri = 'file://' . str_replace('%2F', '/', rawurlencode(realpath($file)));
        $this->gst->g_object_set($this->pipeline, 'uri', $uri, null);
        $this->volume($this->volume);
        $this->toggle();
    }

    public function toggle(): void
    {
        if (!$this->pipeline) return;
        if (!$this->gst->gst_element_set_state($this->pipeline, $this->playing ? 3 : 4)) {
            $this->stop();
            throw new RuntimeException('Could not open audio output');
        }
        $this->playing = !$this->playing;
    }

    public function loaded(): bool { return $this->pipeline !== null; }

    public function seek(float $seconds): void
    {
        if (!$this->loaded() || !$this->length) return;
        $target = max(0, min($this->length, $this->elapsed + $seconds));
        if ($this->gst->gst_element_seek_simple($this->pipeline, 3, 1, (int) ($target * 1e9))) {
            $this->elapsed = $target;
        }
    }

    public function volume(float $level): void
    {
        $this->volume = max(0, min(1, $level));
        if ($this->pipeline) $this->gst->g_object_set($this->pipeline, 'volume', $this->volume, null);
    }

    public function stop(): void
    {
        if ($this->pipeline) {
            $this->gst->gst_element_set_state($this->pipeline, 1);
            $this->gst->gst_object_unref($this->bus);
            $this->gst->gst_object_unref($this->pipeline);
            $this->pipeline = null;
        }
        $this->playing = false;
        $this->elapsed = $this->length = 0;
    }

    public function shutdown(): void
    {
        if ($this->timer) $this->gst->g_source_remove($this->timer);
        $this->timer = 0;
        $this->stop();
    }
}
