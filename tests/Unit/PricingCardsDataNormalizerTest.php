<?php

namespace Tests\Unit;

use App\CMS\Blocks\BlockEditorHydrator;
use App\CMS\Blocks\Pricing\PricingCardsDataNormalizer;
use App\CMS\Blocks\Pricing\PricingCardsRuntime;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PricingCardsDataNormalizerTest extends TestCase
{
    public function test_v1_modes_keep_the_existing_amount_and_inquiry_fallbacks(): void
    {
        $cases = [
            [[], 'amount', true],
            [['show_price' => true], 'amount', true],
            [['show_price' => '1'], 'amount', true],
            [['show_price' => false], 'inquiry', false],
            [['show_price' => 'false'], 'inquiry', false],
            [['show_price' => 0], 'inquiry', false],
            [['show_price' => 'invalid'], 'amount', true],
            [['amount' => null], 'amount', false],
            [['amount' => 'bad'], 'amount', false],
            [['amount' => '0'], 'amount', true],
            [['price_display_mode' => 'invalid', 'show_price' => false], 'inquiry', false],
            [['price_display_mode' => false], 'amount', true],
            [['price_display_mode' => ['hidden']], 'amount', true],
            [['price_display_mode' => 'amount', 'show_price' => false], 'amount', true],
            [['price_display_mode' => 'inquiry', 'show_price' => true], 'inquiry', false],
            [['price_display_mode' => 'hidden', 'show_price' => true], 'hidden', false],
        ];
        $runtime = app(PricingCardsRuntime::class);
        foreach ($cases as [$values, $mode, $hasAmount]) {
            $pricing = $runtime->prepare(['schema_version' => 1, 'content' => ['cards' => [[
                'title' => 'Legacy', 'amount' => '1500000', 'currency' => 'تومان', ...$values,
            ]]]]);
            $card = $pricing['cards'][0];
            $this->assertSame(2, $pricing['schema_version']);
            $this->assertSame('default', $pricing['template']);
            $this->assertSame($mode, $card['price_display_mode']);
            $this->assertSame($hasAmount, $card['formatted_amount'] !== null);
            $this->assertArrayNotHasKey('show_price', $card);
            $this->assertNull($card['icon']);
            $this->assertNull($card['subtitle']);
        }
    }

    public function test_explicit_mode_is_the_single_source_and_price_values_survive_all_modes(): void
    {
        $normalizer = app(PricingCardsDataNormalizer::class);
        $data = ['content' => ['cards' => [[
            'title' => 'Card', 'amount' => '001230.4500', 'currency' => 'USD',
            'period' => 'custom', 'period_label' => 'Per project', 'show_price' => false,
        ]]]];
        foreach (['hidden', 'inquiry', 'amount'] as $mode) {
            $data['content']['cards'][0]['price_display_mode'] = $mode;
            $data = $normalizer->normalize($data);
            $card = $data['content']['cards'][0];
            $this->assertSame($mode, $card['price_display_mode']);
            $this->assertSame('1230.45', $card['amount']);
            $this->assertSame('USD', $card['currency']);
            $this->assertSame('custom', $card['period']);
            $this->assertSame('Per project', $card['period_label']);
            $this->assertSame($data, $normalizer->normalize($data));
        }
    }

    public function test_normalization_is_query_free_idempotent_and_tolerates_partial_data(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $normalizer = app(PricingCardsDataNormalizer::class);
        $data = $normalizer->normalize([
            'template' => 'pricing_models',
            'content' => ['eyebrow' => ' Intro ', 'cards' => [null, 'bad', [], ['title' => ' Valid ', 'subtitle' => 'Short',
                'icon' => 'icon-ruler', 'amount' => '۱۲۳۴.۵۰', 'currency' => [], 'period' => [],
                'period_label' => 'Retained label', 'features' => [null, [], ['text' => ' One ']],
                'action' => ['type' => 'custom_url', 'value' => '/details'],
            ]]], 'settings' => ['heading_tag' => '<script>'],
        ]);
        $this->assertSame([], $queries);
        $this->assertSame($data, $normalizer->normalize($data));
        $this->assertSame('pricing_models', $data['template']);
        $this->assertSame('Intro', $data['content']['eyebrow']);
        $this->assertCount(1, $data['content']['cards']);
        $this->assertSame('1234.5', $data['content']['cards'][0]['amount']);
        $this->assertSame('تومان', $data['content']['cards'][0]['currency']);
        $this->assertSame('monthly', $data['content']['cards'][0]['period']);
        $this->assertSame('Retained label', $data['content']['cards'][0]['period_label']);
        $this->assertSame([['text' => 'One']], $data['content']['cards'][0]['features']);
        $this->assertSame('h2', $data['settings']['heading_tag']);
        $this->assertSame($normalizer->normalize([]), $normalizer->normalize(['content' => false, 'settings' => 'bad', 'template' => []]));
        $blocks = app(BlockEditorHydrator::class)->hydrate([['type' => 'pricing_cards', 'data' => $data]]);
        $this->assertNotEmpty($blocks[0]['data']['block_id']);
        $this->assertSame($blocks, app(BlockEditorHydrator::class)->hydrate($blocks));
    }
}
