<?php

namespace App\Console\Commands;

use App\CMS\Blocks\BlockIdentityManager;
use App\CMS\Editorial\EditorialHomepageRecipe;
use App\CMS\Editorial\EditorialLayouts;
use App\Models\Category;
use App\Models\Form;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Template;
use App\Services\DatabaseBackupProducer;
use App\Services\Revisions\PageRevisionSnapshot;
use App\Services\Revisions\RevisionService;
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
        {--install : Install additive draft configuration}
        {--publish : Activate the reviewed draft as homepage}
        {--preview-reviewed : Operator has verified the authenticated preview}
        {--rollback : Restore the previous homepage selection}
        {--dry-run : Read-only plan (also the default)}';

    protected $description = 'Install or roll back the Editorial Industrial homepage with explicit site and backup guards';

    private const MARKER = 'editorial_industrial_v2_install';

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
        if (! $mutating || $this->option('dry-run')) {
            $this->table(['Item', 'Plan'], [
                ['Site', $origin], ['Homepage', 'New draft; current homepage retained'],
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
        $this->verifyBackup($origin);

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
                $state = $this->install($settings);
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

    private function install(SettingsService $settings): array
    {
        if (Page::query()->where('slug', 'shiften-editorial-v2')->exists()
            || Template::query()->whereIn('slug', ['editorial-industrial-v2-site_header', 'editorial-industrial-v2-site_footer'])->exists()
            || Menu::query()->whereIn('slug', ['editorial-industrial-main-v2', 'editorial-industrial-footer-v2'])->exists()) {
            throw new \RuntimeException('A reserved installation slug already exists without the ownership marker; nothing overwritten.');
        }
        $previous = $settings->get('homepage_page_id');
        $previousPage = Page::query()->published()->when($settings->homepagePageId(), fn ($q, $id) => $q->whereKey($id), fn ($q) => $q->where('slug', 'home'))->first();
        $categories = $this->categories();
        $menu = Menu::firstOrCreate(['slug' => 'editorial-industrial-main-v2'], ['title' => 'منوی رسانه‌ای شیفتن V2', 'location' => 'editorial_v2', 'status' => 'active']);
        if ($menu->wasRecentlyCreated) {
            $links = [['خانه', route('home', absolute: false)],
                ...array_map(fn ($key) => [$categories[$key]->title, route('blog.category', $categories[$key]->slug, absolute: false)], ['construction', 'energy', 'industry']),
                ['راهنمای خرید', route('blog.category', $categories['buying-guides']->slug, absolute: false)],
                ['ابزارها و محاسبه‌گرها', '/#calculators'], ['همکاری تبلیغاتی', route('forms.show', 'editorial-media-kit', absolute: false)]];
            foreach ($links as $order => [$title,$url]) {
                $item = $menu->items()->create(['title' => $title, 'url' => $url, 'type' => 'custom_url', 'target' => '_self', 'sort_order' => $order, 'status' => 'active']);
                if (isset(['construction', 'energy', 'industry'][$order - 1])) {
                    $parent = $categories[['construction', 'energy', 'industry'][$order - 1]];
                    foreach ($parent->children()->get() as $index => $child) {
                        $menu->items()->create(['parent_id' => $item->id, 'title' => $child->title, 'url' => route('blog.category', $child->slug, absolute: false), 'type' => 'custom_url', 'sort_order' => $index, 'status' => 'active']);
                    }
                }
            }
        }
        $footerMenu = Menu::firstOrCreate(['slug' => 'editorial-industrial-footer-v2'], ['title' => 'پیوندهای فوتر رسانه‌ای V2', 'location' => 'editorial_footer_v2', 'status' => 'active']);
        if ($footerMenu->wasRecentlyCreated) {
            foreach (Page::query()->published()->whereIn('slug', ['about', 'contact'])->get() as $i => $target) {
                $footerMenu->items()->create(['title' => $target->title, 'url' => $target->resolveNavigationUrl(), 'type' => 'custom_url', 'status' => 'active', 'sort_order' => $i]);
            }
        }
        $form = Form::firstOrCreate(['slug' => 'editorial-media-kit'], [
            'name' => 'درخواست مدیاکیت و همکاری', 'status' => 'published', 'display_mode' => 'page', 'type' => 'normal', 'lead_generation_enabled' => false,
            'schema_version' => 2, 'schema' => ['fields' => EditorialHomepageRecipe::mediaKitFields()],
            'settings' => ['submit_label' => 'ارسال درخواست', 'success_message' => 'درخواست شما ثبت شد.'],
        ]);
        $recipe = new EditorialHomepageRecipe;
        if ($form->status !== 'published') {
            throw new \RuntimeException('The existing media-kit form is not public; publish it explicitly before provisioning.');
        }
        $blocks = $recipe->pageBlocks();
        $headerData = $blocks[0]['data'];
        $headerData['content']['menu_id'] = $menu->id;
        $footerData = end($blocks)['data'];
        $footerData['content']['menu_id'] = $footerMenu->id;
        $templates = [];
        foreach (['site_header' => $headerData, 'site_footer' => $footerData] as $type => $data) {
            $templates[] = Template::firstOrCreate(['slug' => 'editorial-industrial-v2-'.$type], [
                'title' => ($type === 'site_header' ? 'هدر' : 'فوتر').' Editorial Industrial V2', 'type' => $type, 'status' => 'draft', 'is_default' => false, 'priority' => 0, 'conditions' => ['type' => 'all'],
                'blocks' => app(BlockIdentityManager::class)->ensureUniqueBlockIds([['type' => $type, 'data' => $data]]),
            ]);
        }
        $blocks[0]['data']['content']['template_id'] = $templates[0]->id;
        $blocks[array_key_last($blocks)]['data']['content']['template_id'] = $templates[1]->id;
        foreach ($blocks as &$block) {
            $layout = data_get($block, 'data.settings.editorial_layout');
            if (isset($categories[$layout])) {
                $block['data']['content']['category_id'] = $categories[$layout]->id;
            }
            if ($layout === 'building') {
                $block['data']['content']['category_id'] = $categories['construction']->id;
            }
            if ($layout === 'field') {
                $block['data']['settings']['automatic'] = false;
            }
            if ($layout === 'advertising') {
                $block['data']['content']['form_id'] = $form->id;
            }
        }
        unset($block);
        $page = Page::firstOrCreate(['slug' => 'shiften-editorial-v2'], [
            'title' => $recipe->label(), 'template' => EditorialLayouts::PAGE, 'status' => 'draft', 'content' => '',
            'seo_title' => $previousPage?->seo_title ?: $settings->siteTitle(), 'seo_description' => $previousPage?->seo_description ?: $settings->defaultMetaDescription(),
            'seo_image' => $previousPage?->seo_image, 'seo_keywords' => $previousPage?->seo_keywords,
            'robots_index' => $previousPage?->robots_index ?? true, 'robots_follow' => $previousPage?->robots_follow ?? true,
            'blocks' => app(BlockIdentityManager::class)->ensureUniqueBlockIds($blocks),
        ]);
        if ($page->wasRecentlyCreated) {
            $snapshot = app(PageRevisionSnapshot::class)->fromPage($page);
            app(RevisionService::class)->recordPageSave($page, $snapshot, $snapshot, null);
        }
        $state = ['version' => 1, 'page_id' => $page->id, 'template_ids' => array_map(fn ($t) => $t->id, $templates), 'menu_ids' => [$menu->id, $footerMenu->id],
            'form_id' => $form->id, 'category_ids' => array_map(fn ($c) => $c->id, $categories), 'previous_home_setting' => $previous];
        $settings->set(self::MARKER, json_encode($state, JSON_THROW_ON_ERROR), 'design', 'json');

        return $state;
    }

    private function categories(): array
    {
        $taxonomy = [
            'construction' => ['ساختمان و سازه', ['shed-factory' => 'سوله و کارخانه', 'iron-steel' => 'آهن و فولاد', 'building-materials' => 'مصالح ساختمانی', 'roof-wall' => 'پوشش سقف و دیوار', 'light-structures' => 'سازه‌های سبک', 'construction-methods' => 'روش‌های ساخت', 'construction-cost' => 'هزینه ساخت']],
            'energy' => ['انرژی و تأسیسات', ['industrial-heating' => 'گرمایش صنعتی', 'industrial-cooling' => 'سرمایش صنعتی', 'ventilation' => 'تهویه مطبوع', 'industrial-electricity' => 'برق صنعتی', 'solar-energy' => 'انرژی خورشیدی', 'energy-management' => 'مدیریت مصرف انرژی', 'mechanical-installations' => 'تأسیسات مکانیکی']],
            'industry' => ['صنعت و تجهیزات', ['industrial-machinery' => 'ماشین‌آلات صنعتی', 'factory-equipment' => 'تجهیزات کارخانه', 'industrial-tools' => 'ابزارآلات صنعتی', 'automation' => 'اتوماسیون صنعتی', 'maintenance' => 'تعمیر و نگهداری', 'production-line' => 'تجهیزات خطوط تولید']],
            'buying-guides' => ['راهنمای خرید', []],
        ];
        $result = [];
        foreach ($taxonomy as $slug => [$title,$children]) {
            $parent = $this->category($slug, $title, null);
            $result[$slug] = $parent;
            foreach ($children as $childSlug => $childTitle) {
                $result[$childSlug] = $this->category($childSlug, $childTitle, $parent->id);
            }
        }

        return $result;
    }

    private function category(string $slug, string $title, ?int $parent): Category
    {
        $normalize = fn ($s) => preg_replace('/[\s\x{200c}]+/u', '', str_replace(['ي', 'ك'], ['ی', 'ک'], $s));
        $existing = Category::query()->get()->first(fn ($c) => $c->slug === $slug || $normalize($c->title) === $normalize($title));
        if ($existing) {
            if ($existing->status !== 'published' || (int) $existing->parent_id !== (int) $parent) {
                throw new \RuntimeException('Existing category '.$existing->id.' has a different status or parent; resolve explicitly in Filament. No manual setting overwritten.');
            }

            return $existing;
        }

        return Category::create(['title' => $title, 'slug' => $slug, 'parent_id' => $parent, 'status' => 'published']);
    }
}
