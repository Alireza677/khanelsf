<?php

namespace Tests\Unit;

use App\CMS\Blocks\BlockEditorHydrator;
use App\CMS\Blocks\BlockEditorSaveManager;
use App\CMS\Blocks\ContentTabs\ContentTabsDataNormalizer;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContentTabsDataNormalizerTest extends TestCase
{
    public function test_normalization_repairs_partial_data_without_queries_and_is_idempotent(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $normalizer = app(ContentTabsDataNormalizer::class);
        $data = $normalizer->normalize([
            'template' => [],
            'content' => ['title' => ' Title ', 'items' => [null, 'invalid', [], ['id' => 'bad', 'media_id' => -5],
                ['id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'media_id' => '12', 'button' => ['action' => ['type' => 'custom_url', 'value' => '/details']]],
                ['id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'description' => str_repeat('<p>Text</p>', 1000)],
            ]],
            'settings' => ['default_item_id' => 'missing', 'heading_tag' => '<script>', 'image_position' => [], 'section_background' => false],
        ]);
        $this->assertSame([], $queries);
        $this->assertSame($data, $normalizer->normalize($data));
        $this->assertCount(4, $data['content']['items']);
        $this->assertCount(4, array_unique(array_column($data['content']['items'], 'id')));
        $this->assertSame('01ARZ3NDEKTSV4RRFFQ69G5FAV', $data['content']['items'][2]['id']);
        $this->assertSame(12, $data['content']['items'][2]['media_id']);
        $this->assertNull($data['content']['items'][1]['media_id']);
        $this->assertSame('Title', $data['content']['title']);
        $this->assertSame('h2', $data['settings']['heading_tag']);
        $this->assertSame('end', $data['settings']['image_position']);
        $this->assertSame('default', $data['template']);
        $this->assertSame($data['content']['items'][0]['id'], $data['settings']['default_item_id']);
        $this->assertSame($normalizer->normalize([]), $normalizer->normalize(['content' => false, 'settings' => 'invalid']));
    }

    public function test_selection_survives_reorder_and_falls_back_after_removal_for_zero_one_and_many_items(): void
    {
        $normalizer = app(ContentTabsDataNormalizer::class);
        $data = $normalizer->normalize(['template' => 'steps', 'content' => ['items' => array_fill(0, 7, ['title' => 'Tab'])]]);
        $ids = array_column($data['content']['items'], 'id');
        $data['settings']['default_item_id'] = $ids[4];
        $data['content']['items'] = array_reverse($data['content']['items']);
        $data = $normalizer->normalize($data);
        $this->assertSame($ids[4], $data['settings']['default_item_id']);
        $this->assertSame(array_reverse($ids), array_column($data['content']['items'], 'id'));
        $data['content']['items'] = array_filter($data['content']['items'], fn ($item) => $item['id'] !== $ids[4]);
        $data = $normalizer->normalize($data);
        $this->assertSame($ids[6], $data['settings']['default_item_id']);
        $data['content']['items'] = [$data['content']['items'][0]];
        $this->assertSame($data, $normalizer->normalize($data));
        $data['content']['items'] = [];
        $this->assertNull($normalizer->normalize($data)['settings']['default_item_id']);
    }

    public function test_shared_hydration_save_and_clone_preserve_item_identity_without_altering_feature_grid(): void
    {
        $hydrator = app(BlockEditorHydrator::class);
        $grid = ['type' => 'feature_grid', 'data' => ['items' => [['title' => 'Existing']]]];
        $grid = $hydrator->hydrate([$grid])[0];
        $blocks = $hydrator->hydrate([$grid, ['type' => 'content_tabs', 'data' => ['content' => ['items' => [['title' => 'Tab']]]]]]);
        $this->assertSame($grid, $blocks[0]);
        $this->assertNotEmpty($blocks[1]['data']['block_id']);
        $saved = app(BlockEditorSaveManager::class)->prepare($blocks, false);
        $this->assertSame($blocks, $saved);
        $cloned = $hydrator->hydrate([$blocks[1], $blocks[1]]);
        $this->assertNotSame($cloned[0]['data']['block_id'], $cloned[1]['data']['block_id']);
        $this->assertSame($cloned[0]['data']['content']['items'], $cloned[1]['data']['content']['items']);
    }
}
