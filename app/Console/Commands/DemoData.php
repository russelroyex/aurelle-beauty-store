<?php

namespace App\Console\Commands;

use App\Services\Demo\DemoDataRemoval;
use App\Services\Demo\DemoDataRun;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * The same as Settings → Demo data, from the command line:
 *
 *   php artisan store:demo-data remove                       everything but pages, banners and menus
 *   php artisan store:demo-data remove --only=products,pictures
 *   php artisan store:demo-data remove --all                 pages, banners and menus too
 *   php artisan store:demo-data import                       products, pictures and content
 *   php artisan store:demo-data import --with-history        and a year of sample orders
 */
class DemoData extends Command
{
    protected $signature = 'store:demo-data
        {action : remove or import}
        {--only= : Comma-separated groups (remove) or items (import)}
        {--all : remove: also pages, banners and menus}
        {--with-history : import: also a year of sample orders and customers}
        {--force : Skip the confirmation}';

    protected $description = 'Remove the demo data (after a backup), or import it again';

    public function handle(DemoDataRun $run): int
    {
        if (config('store.demo')) {
            $this->error('Refusing to run on a public demo (DEMO_MODE=true): use store:demo-reset.');

            return self::FAILURE;
        }

        $only = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('only')))));

        try {
            if ($this->argument('action') === 'remove') {
                $groups = $only ?: ($this->option('all') ? DemoDataRemoval::available() : DemoDataRemoval::defaults());
                if (! $this->option('force') && ! $this->confirm('Back up the database, then remove: '.implode(', ', $groups).'?')) {
                    return self::SUCCESS;
                }
                $run->startRemoval($groups);
            } elseif ($this->argument('action') === 'import') {
                $items = $only ?: array_values(array_filter(['catalogue', 'content', $this->option('with-history') ? 'history' : null]));
                $run->startImport($items);
            } else {
                $this->error('The action is "remove" or "import".');

                return self::INVALID;
            }
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $status = $run->runAll(fn (array $s) => $this->line(sprintf('  %3d%%  %s', $s['percent'], $s['note'])));

        if ($status['error']) {
            $this->error('Stopped: '.$status['error']);

            return self::FAILURE;
        }

        if ($status['backup']) {
            $this->line('  Backup: storage/app/private/backups/'.$status['backup']);
        }
        $this->info($status['action'] === 'remove' ? 'The demo data is removed.' : 'The demo data is imported.');

        return self::SUCCESS;
    }
}
