<?php

namespace Tests\Unit;

use App\CMS\Blocks\CTA\CTABlock;
use App\CMS\Blocks\CTA\CTADataNormalizer;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CTABlueprintNormalizerTest extends TestCase
{
    public function test_blueprint_is_an_additive_v2_template_with_query_free_idempotent_normalization(): void
    {
        $normalizer = app(CTADataNormalizer::class);
        $definition = app(CTABlock::class);
        $this->assertSame(2, $definition->version());
        $this->assertSame('classic', $definition->defaultTemplate());
        $this->assertSame(['classic', 'image', 'blueprint'], array_keys($definition->templates()));
        $legacy = ['block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'cta_template' => 'classic', 'title' => 'Title', 'eyebrow' => 'Intro',
            'description' => '<p>Copy</p>', 'button_label' => 'Go', 'button_url' => '/go', 'secondary_button_label' => 'More', 'secondary_button_url' => '#more',
            'background_image' => '/retained.jpg', 'content_width' => 700, 'background_image_width_value' => 85, 'background_image_width_unit' => '%',
            'background_image_mobile_height_value' => 240, 'background_image_mobile_height_unit' => 'px', 'background_image_mobile_fit' => 'cover'];
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        foreach (['default', 'muted', 'dark'] as $background) {
            foreach (['left', 'center'] as $alignment) {
                $canonical = $normalizer->normalize([...$legacy, 'section_background' => $background, 'alignment' => $alignment]);
                foreach (['classic', 'image', 'blueprint', 'classic'] as $template) {
                    $canonical['template'] = $template;
                    $normalized = $normalizer->normalize($canonical);
                    $this->assertSame($canonical, $normalized);
                    $this->assertSame($normalized, $normalizer->normalize($normalized));
                    $this->assertSame($legacy['block_id'], $normalized['block_id']);
                    $this->assertSame(2, $normalized['schema_version']);
                    $this->assertSame('/retained.jpg', $normalized['content']['media']['url']);
                    $this->assertSame(240, $normalized['settings']['media']['mobile']['height']['value']);
                }
            }
        }
        $this->assertSame([], $queries);
        $this->assertSame('classic', $normalizer->normalize([])['template']);
        $this->assertSame('classic', $normalizer->normalize(['schema_version' => 2, 'template' => 'invalid'])['template']);
    }
}
