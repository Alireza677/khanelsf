<?php

namespace App\CMS\Blocks\Faq;

use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\Support\HeadingLevel;
use App\CMS\Blocks\Support\SectionLayout;

final class FaqDataNormalizer implements BlockNormalizer
{
    public const SCHEMA_VERSION = 1;

    public function normalize(array $data): array
    {
        // Flat FAQ is the unversioned legacy shape. Canonical values, including
        // explicit nulls, take precedence over any leftover flat fields.
        $content = is_array($data['content'] ?? null) ? $data['content'] : [];
        $settings = is_array($data['settings'] ?? null) ? $data['settings'] : [];
        $read = fn (array $source, string $key, ?string $legacy = null): mixed => array_key_exists($key, $source)
            ? $source[$key] : ($data[$legacy ?? $key] ?? null);
        $items = $read($content, 'items');
        $normalized = [];
        foreach (is_array($items) ? $items : [] as $item) {
            if (! is_array($item) || $item === []) {
                continue;
            }
            $normalized[] = ['question' => $this->text($item['question'] ?? null), 'answer' => $this->text($item['answer'] ?? null)];
        }
        $mediaId = filter_var($content['media_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return [
            'block_id' => $this->text($data['block_id'] ?? null),
            'schema_version' => self::SCHEMA_VERSION,
            'template' => ($data['template'] ?? null) === 'split' ? 'split' : 'default',
            'content' => [
                'eyebrow' => $this->text($read($content, 'eyebrow')),
                'title' => $this->text($read($content, 'title', 'section_title')),
                'description' => $this->text($read($content, 'description', 'section_description')),
                'media_id' => $mediaId === false ? null : $mediaId,
                'items' => $normalized,
            ],
            'settings' => [
                ...SectionLayout::settings($settings),
                'heading_tag' => HeadingLevel::normalize($read($settings, 'heading_tag')),
                'section_background' => in_array($read($settings, 'section_background'), ['muted', 'dark'], true) ? $read($settings, 'section_background') : 'default',
                'alignment' => $read($settings, 'alignment') === 'left' ? 'left' : 'center',
                'intro_position' => ($settings['intro_position'] ?? null) === 'end' ? 'end' : 'start',
                'first_open' => filter_var($settings['first_open'] ?? false, FILTER_VALIDATE_BOOL),
            ],
        ];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
