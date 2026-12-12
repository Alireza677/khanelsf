<?php

namespace Tests\Unit;

use App\CMS\Blocks\Faq\FaqDataNormalizer;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaqDataNormalizerTest extends TestCase
{
    public function test_legacy_and_canonical_data_are_query_free_idempotent_and_preserve_identity(): void
    {
        $normalizer = new FaqDataNormalizer;
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });
        $legacy = ['block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'eyebrow' => 'Intro', 'section_title' => 'FAQ',
            'section_description' => '<p>Details</p>', 'heading_tag' => 'h3', 'alignment' => 'left', 'section_background' => 'muted',
            'items' => [['question' => 'First', 'answer' => '<p>Answer</p>'], ['question' => 'Second', 'answer' => 'Text']]];
        $canonical = $normalizer->normalize($legacy);
        $this->assertSame($legacy['block_id'], $canonical['block_id']);
        $this->assertSame(1, $canonical['schema_version']);
        $this->assertSame('default', $canonical['template']);
        $this->assertSame(['eyebrow' => 'Intro', 'title' => 'FAQ', 'description' => '<p>Details</p>', 'media_id' => null, 'items' => $legacy['items']], $canonical['content']);
        $this->assertFalse($canonical['settings']['first_open']);
        $this->assertSame('h3', $canonical['settings']['heading_tag']);
        $this->assertSame('muted', $canonical['settings']['section_background']);
        $this->assertSame('left', $canonical['settings']['alignment']);
        foreach ([$legacy, $canonical, [], ['content' => 'malformed', 'settings' => false]] as $input) {
            $first = $normalizer->normalize($input);
            $this->assertSame($first, $normalizer->normalize($first));
        }
        $this->assertSame([], $queries);
    }

    public function test_canonical_nulls_clear_legacy_values_and_bad_options_are_safe(): void
    {
        $normalizer = new FaqDataNormalizer;
        $data = $normalizer->normalize(['section_title' => 'Stale', 'items' => [['question' => 'Stale']],
            'template' => 'unknown', 'content' => ['title' => null, 'items' => [null, false, [], ['question' => '<Q>', 'answer' => '<script>x()</script>']], 'media_id' => -2],
            'settings' => ['heading_tag' => 'script', 'intro_position' => 'left', 'section_background' => 'red', 'first_open' => 'false']]);
        $this->assertNull($data['content']['title']);
        $this->assertNull($data['content']['media_id']);
        $this->assertCount(1, $data['content']['items']);
        $this->assertSame('<Q>', $data['content']['items'][0]['question']);
        $this->assertSame('default', $data['template']);
        $this->assertSame('h2', $data['settings']['heading_tag']);
        $this->assertSame('start', $data['settings']['intro_position']);
        $this->assertSame('default', $data['settings']['section_background']);
        $this->assertFalse($data['settings']['first_open']);
        $this->assertSame($data, $normalizer->normalize($data));
        $split = $normalizer->normalize(['template' => 'split', 'content' => ['media_id' => '42'], 'settings' => ['intro_position' => 'end', 'first_open' => true]]);
        $this->assertSame(42, $split['content']['media_id']);
        $this->assertTrue($split['settings']['first_open']);
        $this->assertSame('end', $split['settings']['intro_position']);
        $split['template'] = 'default';
        $this->assertSame($split, $normalizer->normalize($split));
    }
}
