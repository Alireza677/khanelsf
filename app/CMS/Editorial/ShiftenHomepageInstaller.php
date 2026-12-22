<?php

namespace App\CMS\Editorial;

use App\CMS\Blocks\BlockIdentityManager;
use App\Models\Category;
use App\Models\Form;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Template;
use App\Services\Revisions\PageRevisionSnapshot;
use App\Services\Revisions\RevisionService;
use App\Services\SettingsService;

/** Shiften-only provisioning, called explicitly by king:editorial --recipe=shiften-editorial-v2. */
final class ShiftenHomepageInstaller
{
    // Keep the v.249 ownership marker and slugs so retries never provision a second installation.
    public const MARKER = 'editorial_industrial_v2_install';

    public function install(SettingsService $settings): array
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
        $recipe = new ShiftenHomepageRecipe;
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
