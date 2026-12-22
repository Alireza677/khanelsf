<?php

namespace App\CMS\Editorial;

use App\Models\Category;
use App\Models\Form;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Collection;

/** Synthetic models only. This class never saves anything or queries the database. */
final class EditorialPreviewFixture
{
    private function source(): array
    {
        return json_decode(file_get_contents(resource_path('editorial/preview-fixture.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function cards(): array
    {
        $cards = [];
        $categories = array_values(array_unique(array_column($this->source()['articles'], 'category')));
        foreach ($this->source()['articles'] as $i => $article) {
            $cards[] = ['id' => $i + 1, 'title' => $article['title'], 'excerpt' => $article['summary'], 'url' => route('blog.index'),
                'category' => $article['category'], 'category_id' => array_search($article['category'], $categories, true) + 1,
                'image' => null, 'minutes' => (int) preg_replace('/[^0-9]/', '', strtr($article['readTime'], array_combine(preg_split('//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY), range(0, 9)))) ?: 8,
                'sponsored' => (bool) $article['sponsored'], 'fixture_key' => $article['id']];
        }

        return $cards;
    }

    public function blocks(Page $page, ?int $count = null): array
    {
        $source = $this->source();
        $cards = collect($this->cards())->take($count ?? 24);
        $byKey = $cards->keyBy('fixture_key');
        $blocks = (new EditorialHomepageRecipe)->pageBlocks();
        $layoutSections = ['lead' => '01', 'editors' => '03', 'building' => '05', 'energy' => '06', 'industry' => '07', 'field' => '09', 'sponsored' => '10'];
        $categories = new Collection;
        foreach ($cards->unique('category_id') as $article) {
            $categories->push(new Category(['title' => $article['category'], 'slug' => 'preview-category-'.$article['category_id']]));
            $categories->last()->id = $article['category_id'];
        }
        $menu = new Menu(['title' => 'منوی پیش‌نمایش']);
        $items = new Collection;
        foreach ([['خانه', '#top'], ['ساختمان و سازه', '#building-section'], ['انرژی و تأسیسات', '#energy-section'], ['صنعت و تجهیزات', '#industry-section'], ['راهنمای خرید', '#buying-guides'], ['ابزارها و محاسبه‌گرها', '#calculators'], ['همکاری تبلیغاتی', '#advertising']] as $i => [$title,$url]) {
            $item = new MenuItem(['title' => $title, 'url' => $url, 'type' => 'custom_url']);
            $item->id = $i + 1;
            $children = new Collection;
            if ($i > 0 && $i < 4) {
                foreach (array_slice(['راهنمای تخصصی', 'تحلیل هزینه', 'انتخاب تجهیزات'], 0, 3) as $j => $childTitle) {
                    $child = new MenuItem(['title' => $childTitle, 'url' => $url, 'type' => 'custom_url']);
                    $child->setRelation('children', new Collection);
                    $children->push($child);
                }
            }
            $item->setRelation('children', $children);
            $items->push($item);
        }
        $menu->setRelation('rootItems', $items);
        foreach ($blocks as $i => &$block) {
            $layout = data_get($block, 'data.settings.editorial_layout');
            $data = &$block['data'];
            $data['block_id'] = 'fixture-'.$i;
            $data['categories'] = $categories;
            $data['articles'] = collect();
            if (isset($layoutSections[$layout])) {
                $data['articles'] = collect($source['sections'][$layoutSections[$layout]])->map(fn ($key) => $byKey->get($key))->filter()->values();
            }
            if ($layout === 'lead' && $data['articles']->isNotEmpty()) {
                $first = $data['articles']->first();
                $first['excerpt'] = 'برآورد اولیه صرفاً بر اساس وزن آهن‌آلات یا قیمت هر مترمربع اسکلت فلزی، یکی از پرهزینه‌ترین خطاهای سرمایه‌گذاران صنعتی است. در این پرونده، تمام سرفصل‌های پنهان از فونداسیون تا انشعابات برق و پوشش سقف را تفکیک کرده‌ایم.';
                $data['articles'][0] = $first;
            }
            if ($layout === 'header' || $layout === 'footer') {
                $data['menu'] = $menu;
            }
            if ($layout === 'header') {
                $data['content']['issue'] = 'ADMIN DESIGN PREVIEW';
            }
            if ($layout === 'latest') {
                $data['articles'] = $cards->take(5);
                $data['has_more'] = $cards->count() > 5;
            }
            if ($layout === 'decision') {
                foreach (array_values($source['decisions']) as $n => $decision) {
                    $data['content']['items'][$n]['related'] = collect($decision['articleIds'])->map(fn ($key) => $byKey->get($key))->filter()->values()->all();
                }
            }
            if ($layout === 'comparison') {
                $data['settings']['enabled'] = true;
                foreach (array_values($source['comparisons']) as $n => $comparison) {
                    $data['content']['items'][$n] = ['title' => $comparison['title'], 'left_title' => $comparison['colA'], 'right_title' => $comparison['colB'],
                        'description' => 'نمونه نمایشی؛ نیازمند تأیید تحریریه و مسئول فنی.',
                        'rows' => array_map(fn ($row) => ['label' => $row[0], 'left' => $row[1], 'right' => $row[2]], $comparison['rows'])];
                }
            }
            if ($layout === 'advertising') {
                $data['form'] = new Form(['slug' => 'editorial-media-kit']);
            }
            unset($data);
        }
        unset($block);

        return $blocks;
    }
}
