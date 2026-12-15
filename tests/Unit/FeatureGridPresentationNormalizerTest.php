<?php

namespace Tests\Unit;

use App\CMS\Blocks\FeatureGrid\FeatureGridDataNormalizer;
use App\CMS\Blocks\FeatureGrid\FeatureGridRuntime;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FeatureGridPresentationNormalizerTest extends TestCase
{
    public function test_additive_presentation_and_media_contract_is_query_free_and_idempotent(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $normalizer = app(FeatureGridDataNormalizer::class);
        foreach (FeatureGridDataNormalizer::VARIANTS as $variant) {
            $data = $normalizer->normalize(['block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
                'settings' => ['variant' => $variant, 'show_numbers' => 'true'],
                'content' => ['items' => [
                    ['title' => 'Library', 'media_id' => '12', 'image' => '/cached.png', 'card_background' => 'dark', 'action' => ['type' => 'page', 'reference_id' => 42]],
                    ['title' => 'Legacy', 'image' => '/legacy.png', 'card_background' => 'bad'],
                    ['media_type' => 'video', 'video_id' => '13', 'card_background' => 'muted'],
                    ['media_id' => 14], null,
                ]],
            ]);
            $this->assertSame($data, $normalizer->normalize($data));
            $this->assertSame(1, $data['schema_version']);
            $this->assertSame('default', $data['template']);
            $this->assertSame($variant, $data['settings']['variant']);
            $this->assertTrue($data['settings']['show_numbers']);
            $this->assertCount(4, $data['content']['items']);
            $this->assertSame(12, $data['content']['items'][0]['media_id']);
            $this->assertSame('dark', $data['content']['items'][0]['card_background']);
            $this->assertSame(42, $data['content']['items'][0]['action']['reference_id']);
            $this->assertArrayNotHasKey('media_id', $data['content']['items'][1]);
            $this->assertSame('default', $data['content']['items'][1]['card_background']);
            $this->assertSame(13, $data['content']['items'][2]['video_id']);
        }
        $this->assertSame([], $queries);
        $legacy = $normalizer->normalize(['items' => [['title' => 'Legacy', 'image' => '/old.png']]]);
        $this->assertFalse($legacy['settings']['show_numbers']);
        $this->assertSame('stacked', $legacy['settings']['icon_number_layout']);
        $this->assertNull($legacy['settings']['icon_size']);
        $this->assertNull($legacy['settings']['heading_alignment']);
        $this->assertSame('default', $legacy['settings']['variant']);
        $this->assertArrayNotHasKey('media_id', $legacy['content']['items'][0]);
        $this->assertSame($legacy, $normalizer->normalize($legacy));
        $this->assertFalse(app(FeatureGridRuntime::class)->prepare($legacy)['custom_layout']);
    }

    public function test_optional_heading_and_icon_settings_preserve_item_sizes_and_legacy_alignment(): void
    {
        $normalizer = app(FeatureGridDataNormalizer::class);
        foreach (['right', 'center', 'left'] as $alignment) {
            $data = $normalizer->normalize(['settings' => [
                'alignment' => 'left', 'heading_alignment' => $alignment,
                'icon_number_layout' => 'row', 'icon_size' => '40',
            ], 'content' => ['items' => [['title' => 'One', 'icon_size' => 16], ['title' => 'Two', 'icon_size' => 28]]]]);
            $this->assertSame($alignment, $data['settings']['heading_alignment']);
            $this->assertSame('left', $data['settings']['alignment']);
            $this->assertSame('row', $data['settings']['icon_number_layout']);
            $this->assertSame(40, $data['settings']['icon_size']);
            $this->assertSame([16, 28], array_column($data['content']['items'], 'icon_size'));
            $this->assertSame($data, $normalizer->normalize($data));
        }
        $invalid = $normalizer->normalize(['settings' => [
            'heading_alignment' => 'right; color:red', 'icon_number_layout' => [], 'icon_size' => '40px',
        ]]);
        $this->assertNull($invalid['settings']['heading_alignment']);
        $this->assertNull($invalid['settings']['icon_size']);
        $this->assertSame('stacked', $invalid['settings']['icon_number_layout']);
        $this->assertSame(240, $normalizer->normalize(['settings' => ['icon_size' => 999]])['settings']['icon_size']);
        $this->assertSame(1, $normalizer->normalize(['settings' => ['icon_size' => 0]])['settings']['icon_size']);
    }
}
