<?php

namespace App\Services\Demo;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Product;
use App\Services\Maintenance\DatabaseBackup;
use App\Services\Navigation\MenuRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * One removal or import of the demo data, done a step at a time (Settings → Demo data, and
 * `php artisan store:demo-data`). Where it has got to is kept in
 * storage/app/private/demo-data.json, so the page can show it and carry on after a reload.
 *
 * A removal always starts with a full backup; if the backup fails, nothing is removed.
 */
class DemoDataRun
{
    private const FILE = 'demo-data.json';

    /** A run that has not moved for this long is treated as stopped, and a new one may start. */
    private const STALE_MINUTES = 15;

    /** A step still working after this long is taken to have died (its request was killed). */
    private const STEP_MINUTES = 10;

    /** The order groups are removed in: pictures last, once it is known what still shows them. */
    private const REMOVE_ORDER = ['orders', 'customers', 'marketing', 'journal', 'statistics', 'products', 'content', 'pictures'];

    public function __construct(private DemoDataRemoval $removal, private DatabaseBackup $backups) {}

    /** The current theme's demo shop, or null when the theme has none. */
    public static function source(): ?DemoSource
    {
        $class = config('store.themes.'.config('store.theme').'.demo');

        return is_string($class) && class_exists($class) ? app($class) : null;
    }

    /** Start removing these groups. @param  list<string>  $groups */
    public function startRemoval(array $groups, ?Admin $admin = null): array
    {
        $groups = array_values(array_filter(self::REMOVE_ORDER, fn ($g) => in_array($g, $groups, true)));
        throw_if($groups === [], RuntimeException::class, __('admin_demo.nothing_ticked'));

        return $this->begin('remove', $groups, ['backup', ...$groups, 'finish'], $admin);
    }

    /** Start importing these items. @param  list<string>  $items */
    public function startImport(array $items, ?Admin $admin = null): array
    {
        $source = self::source();
        throw_if($source === null, RuntimeException::class, __('admin_demo.no_source'));
        $items = array_values(array_intersect($source->items(), $items));
        throw_if($items === [], RuntimeException::class, __('admin_demo.nothing_ticked'));
        $hasProducts = Product::withTrashed()->exists();
        throw_if($hasProducts && in_array('catalogue', $items, true), RuntimeException::class, __('admin_demo.has_products'));
        throw_if(! $hasProducts && $items === ['history'], RuntimeException::class, __('admin_demo.history_needs_products'));
        // Made-up orders never go in beside real ones.
        throw_if(in_array('history', $items, true) && \App\Models\Order::query()->exists(), RuntimeException::class, __('admin_demo.history_has_orders'));

        return $this->begin('import', $items, [...$source->steps($items), 'finish'], $admin);
    }

    /** Do the next step. @return array the status after it */
    public function step(): array
    {
        $state = $this->read();
        if ($state === null || $state['finished']) {
            return $this->status();
        }

        // A long step (a year of sample orders) can outlast the web server's patience: the page
        // then asks again while it is still working. Never start the same step twice.
        if (($state['in_step'] ?? 0) && now()->getTimestamp() - $state['in_step'] < self::STEP_MINUTES * 60) {
            return $this->status();
        }
        $state['in_step'] = $state['updated_at'] = now()->getTimestamp();
        $this->write($state);

        $step = $state['steps'][$state['done']];

        try {
            $note = $this->perform($state, $step, $again);
            $state['note'] = $note;
            if (! $again) {
                $state['done']++;
            }
            $state['finished'] = $state['done'] >= count($state['steps']);
        } catch (Throwable $e) {
            report($e);
            $state['error'] = $e->getMessage();
            $state['finished'] = true;
        }

        $state['in_step'] = 0;
        $state['updated_at'] = now()->getTimestamp();
        $this->write($state);

        return $this->status();
    }

    /** Run every step now (the console command). @param  callable(array): void  $progress */
    public function runAll(callable $progress): array
    {
        while (! ($status = $this->step())['finished']) {
            $progress($status);
        }

        return $status;
    }

    /** @return array{action: ?string, items: list<string>, done: int, total: int, percent: int, note: string, running: bool, finished: bool, error: ?string, backup: ?string} */
    public function status(): array
    {
        $s = $this->read();
        $total = $s ? count($s['steps']) : 0;

        return [
            'action' => $s['action'] ?? null,
            'items' => $s['items'] ?? [],
            'done' => $s['done'] ?? 0,
            'total' => $total,
            'percent' => $total ? (int) floor(100 * ($s['done'] / $total)) : 0,
            'note' => $s['note'] ?? '',
            'running' => $s !== null && ! $s['finished'] && ! $this->stale($s),
            'working' => (bool) ($s['in_step'] ?? 0),
            'finished' => $s === null || $s['finished'],
            'error' => $s['error'] ?? null,
            'backup' => $s['backup'] ?? null,
        ];
    }

    private function begin(string $action, array $items, array $steps, ?Admin $admin): array
    {
        $current = $this->read();
        throw_if($current && ! $current['finished'] && ! $this->stale($current), RuntimeException::class, __('admin_demo.busy'));

        $this->write([
            'action' => $action, 'items' => $items, 'steps' => $steps, 'done' => 0, 'note' => '',
            'finished' => false, 'error' => null, 'backup' => null, 'admin_id' => $admin?->id,
            'started_at' => now()->getTimestamp(), 'updated_at' => now()->getTimestamp(),
        ]);

        return $this->status();
    }

    /** @param  bool  $again  set to true when the same step must run once more (pictures, a batch at a time) */
    private function perform(array &$state, string $step, ?bool &$again): string
    {
        $again = false;

        if ($step === 'backup') {
            $state['backup'] = $this->backups->create($state['admin_id'] ? Admin::query()->find($state['admin_id']) : null)->name;

            return __('admin_demo.step.backup', ['file' => $state['backup']]);
        }

        if ($step === 'finish') {
            app(MenuRepository::class)->flush();
            foreach (['catalogue-words', 'home.category_counts', 'seo.sitemap'] as $key) {
                Cache::forget($key);
            }
            AuditLog::record($state['action'] === 'remove' ? 'deleted' : 'created', 'demo_data', null, implode(', ', $state['items']));

            return __('admin_demo.step.finish_'.$state['action']);
        }

        if ($state['action'] === 'import') {
            return self::source()?->run($step) ?? '';
        }

        if ($step === 'pictures') {
            $limit = 40;
            $removed = $this->removal->removePictures($state['items'], $limit, self::source()?->pictureNames() ?? []);
            $state['pictures_removed'] = ($state['pictures_removed'] ?? 0) + $removed;
            $again = $removed === $limit;

            return __('admin_demo.step.pictures_removed', ['count' => $state['pictures_removed']]);
        }

        $this->removal->remove($step);

        return __('admin_demo.step.removed_'.$step);
    }

    private function stale(array $state): bool
    {
        return now()->getTimestamp() - (int) $state['updated_at'] > self::STALE_MINUTES * 60;
    }

    private function read(): ?array
    {
        $disk = Storage::disk('local');

        return $disk->exists(self::FILE) ? (json_decode((string) $disk->get(self::FILE), true) ?: null) : null;
    }

    private function write(array $state): void
    {
        Storage::disk('local')->put(self::FILE, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
