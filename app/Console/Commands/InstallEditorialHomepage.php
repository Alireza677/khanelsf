<?php

namespace App\Console\Commands;

use App\CMS\Editorial\EditorialLayouts;
use App\CMS\Editorial\ShiftenHomepageInstaller;
use App\CMS\Editorial\ShiftenHomepageRecipe;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Template;
use App\Services\DatabaseBackupProducer;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** Server-run provisioning; never touches local DBs or unrelated template selections. */
final class InstallEditorialHomepage extends Command
{
    protected $signature = 'king:editorial {--expected-origin= : Exact configured HTTPS origin}
        {--backup : Back up DB and current CMS state before migrations}
        {--backup-manifest= : Verified private backup manifest}
        {--skip-backup : Explicitly waive backup verification for this install or publish invocation only}
        {--recipe= : Explicit site recipe for installation (shiften-editorial-v2)}
        {--install : Install additive draft configuration}
        {--publish : Activate the reviewed draft as homepage}
        {--preview-reviewed : Operator has verified the authenticated preview}
        {--rollback : Restore the previous homepage selection}
        {--dry-run : Read-only plan (also the default)}';

    protected $description = 'Install or roll back the Editorial Industrial homepage with explicit site and backup guards';

    private const MARKER = ShiftenHomepageInstaller::MARKER;

    public function handle(SettingsService $settings): int
    {
        $origin = rtrim((string) config('app.url'), '/');
        if (! $this->option('expected-origin') || $origin !== rtrim((string) $this->option('expected-origin'), '/') || parse_url($origin, PHP_URL_SCHEME) !== 'https') {
            $this->error('Origin mismatch. Pass the exact HTTPS APP_URL with --expected-origin.');

            return self::FAILURE;
        }
        $mutating = $this->option('backup') || $this->option('install') || $this->option('publish') || $this->option('rollback');
        if ($mutating && ! $this->option('dry-run') && ! app()->isProduction()) {
            $this->error('Mutations are server-production-only. No local DB changes are allowed.');

            return self::FAILURE;
        }
        $modes = array_filter(['backup', 'install', 'publish', 'rollback'], fn ($mode) => $this->option($mode));
        if (count($modes) > 1) {
            $this->error('Choose one operation per invocation.');

            return self::FAILURE;
        }
        if ($this->option('skip-backup') && ! ($this->option('install') || $this->option('publish'))) {
            $this->error('--skip-backup is supported only with --install or --publish. Rollback requires a valid backup manifest.');

            return self::FAILURE;
        }
        if ($this->option('skip-backup') && $this->option('backup-manifest')) {
            $this->error('Choose either --backup-manifest or --skip-backup for this invocation.');

            return self::FAILURE;
        }
        if (($this->option('recipe') && $this->option('recipe') !== ShiftenHomepageRecipe::KEY)
            || ($this->option('install') && $this->option('recipe') !== ShiftenHomepageRecipe::KEY)) {
            $this->error('Installation requires the explicit site recipe: --recipe='.ShiftenHomepageRecipe::KEY.'.');

            return self::FAILURE;
        }
        if (! $mutating || $this->option('dry-run')) {
            $this->table(['Item', 'Plan'], [
                ['Site', $origin], ['Homepage', 'New draft; current homepage retained'],
                ['Recipe', ShiftenHomepageRecipe::KEY.' (requires explicit --recipe for installation)'],
                ['Backup', $this->option('skip-backup') ? 'Waived for this invocation only; rollback still requires a valid manifest' : 'Verified private manifest required for install, publish and rollback'],
                ['Templates', 'Two scoped header/footer templates; no global selection change'],
                ['Categories', '3 parents, 20 children and buying guides; reuse matching title/slug'],
                ['Menus', 'New editorial header/footer; existing menus retained'],
                ['Content', 'No articles or external demo media created'],
                ['Activation', 'Separate --publish after preview; --rollback restores previous homepage'],
            ]);

            return self::SUCCESS;
        }
        if ($this->option('backup')) {
            return $this->backup($origin);
        }
        if ($this->option('publish') && ! $this->option('preview-reviewed')) {
            $this->error('Review the authenticated draft preview first, then use --preview-reviewed.');

            return self::FAILURE;
        }
        if ($this->option('skip-backup')) {
            $this->warn('WARNING: Backup verification explicitly skipped for this invocation. No backup is created or verified. Rollback still requires a valid backup manifest.');
        } else {
            $this->verifyBackup($origin);
        }

        return DB::transaction(function () use ($settings): int {
            $marker = Setting::query()->where('key', self::MARKER)->lockForUpdate()->first();
            $state = $marker ? json_decode($marker->value, true, flags: JSON_THROW_ON_ERROR) : null;
            if ($this->option('rollback')) {
                if (! $state || (int) $settings->homepagePageId() !== (int) $state['page_id']) {
                    $this->error('This installation is not the active homepage; no change made.');

                    return self::FAILURE;
                }
                if ($state['previous_home_setting'] === null) {
                    Setting::query()->where('key', 'homepage_page_id')->delete();
                } else {
                    $settings->set('homepage_page_id', $state['previous_home_setting'], 'general');
                }
                Page::query()->whereKey($state['page_id'])->update(['status' => 'draft']);
                $this->info('Previous homepage restored. New records and additive schema retained.');

                return self::SUCCESS;
            }
            if (! $state) {
                if (! $this->option('install')) {
                    throw new \RuntimeException('Run --install and review its draft before activation.');
                }
                $state = app(ShiftenHomepageInstaller::class)->install($settings);
            }
            $page = Page::query()->findOrFail($state['page_id']);
            if ($this->option('publish')) {
                if (! $this->option('preview-reviewed')) {
                    $this->error('Review /admin/preview/pages/'.$page->id.' first, then use --preview-reviewed.');

                    return self::FAILURE;
                }
                if ($page->template !== EditorialLayouts::PAGE) {
                    throw new \RuntimeException('Page template changed; activation refused.');
                }
                $current = $settings->get('homepage_page_id');
                if ((string) $current !== (string) $state['previous_home_setting'] && (int) $current !== $page->id) {
                    throw new \RuntimeException('Homepage changed since installation; activation refused.');
                }
                Template::query()->whereIn('id', $state['template_ids'])->update(['status' => 'published']);
                $page->update(['status' => 'published', 'published_at' => now()]);
                $settings->set('homepage_page_id', (string) $page->id, 'general');
                $this->info('Homepage activated: '.config('app.url').'/');
            } else {
                $this->info('Draft ready. No existing records overwritten.');
            }
            $this->line('Page ID: '.$page->id);
            $this->line('Editor: /admin/pages/'.$page->id.'/edit');
            $this->line('Preview: /admin/preview/pages/'.$page->id);
            $this->line('Full design fixture (admin-only, no persistence): /admin/preview/pages/'.$page->id.'?editorial_fixture=1');

            return self::SUCCESS;
        });
    }

    private function backup(string $origin): int
    {
        $directory = storage_path('app/private/editorial-backups/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3)));
        File::makeDirectory($directory, 0700, true);
        app(DatabaseBackupProducer::class)->dump($directory.'/database.sql');
        if (! is_readable($directory.'/database.sql') || filesize($directory.'/database.sql') < 100) {
            throw new \RuntimeException('Backup is empty or unreadable.');
        }
        $snapshot = [
            'origin' => $origin, 'created_at' => now()->toIso8601String(),
            'pages' => Page::query()->get()->toArray(), 'templates' => Template::query()->get()->toArray(),
            'menus' => Menu::query()->with('items')->get()->toArray(),
            'categories' => Category::query()->get()->toArray(),
            'settings' => Setting::query()->whereIn('key', ['homepage_page_id', 'header_template_id', 'footer_template_id', 'header_menu_id', 'footer_menu_id', 'site_name', 'site_title', 'site_description', 'default_meta_description', 'site_logo', 'font_family'])->get()->toArray(),
        ];
        File::put($directory.'/cms-state.json', json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $manifest = ['origin' => $origin, 'created_at' => $snapshot['created_at'], 'files' => [
            'database.sql' => hash_file('sha256', $directory.'/database.sql'),
            'cms-state.json' => hash_file('sha256', $directory.'/cms-state.json'),
        ]];
        File::put($directory.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        foreach (glob($directory.'/*') as $path) {
            chmod($path, 0600);
        }
        json_decode(File::get($directory.'/cms-state.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->info('Backup created and checksums verified: '.$directory.'/manifest.json');

        return self::SUCCESS;
    }

    private function verifyBackup(string $origin): void
    {
        $path = realpath((string) $this->option('backup-manifest'));
        $root = realpath(storage_path('app/private/editorial-backups'));
        if (! $path || ! $root || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
            throw new \RuntimeException('Use a verified private backup manifest from --backup.');
        }
        $manifest = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        if (($manifest['origin'] ?? null) !== $origin) {
            throw new \RuntimeException('Backup origin mismatch.');
        }
        foreach (['database.sql', 'cms-state.json'] as $name) {
            $file = dirname($path).DIRECTORY_SEPARATOR.$name;
            if (! is_readable($file) || ! hash_equals($manifest['files'][$name] ?? '', hash_file('sha256', $file))) {
                throw new \RuntimeException('Backup checksum mismatch.');
            }
        }
    }
}
