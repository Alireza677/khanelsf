<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class RichText
{
    /** Article profile: semantic HTML, without CSS, event handlers or executable embeds. */
    public static function sanitizeArticle(string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->blockElement('html')->blockElement('body')
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->withMaxInputLength(max(1048576, strlen($html)));
        foreach (explode(' ', 'article section header footer p div span h1 h2 h3 h4 h5 h6 strong b em i u s del sub sup br hr pre code kbd blockquote ul ol li dl dt dd figure figcaption table caption thead tbody tfoot tr') as $tag) {
            $config = $config->allowElement($tag, ['id', 'dir', 'lang', 'title']);
        }
        $config = $config->allowElement('a', ['href', 'title', 'id', 'dir', 'lang', 'target', 'rel'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height', 'loading'])
            ->allowElement('th', ['colspan', 'rowspan', 'scope', 'headers', 'dir', 'lang'])
            ->allowElement('td', ['colspan', 'rowspan', 'headers', 'dir', 'lang']);
        foreach (['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base'] as $tag) {
            $config = $config->dropElement($tag);
        }

        return (new HtmlSanitizer($config))->sanitize($html);
    }

    public static function renderArticle(mixed $value): HtmlString
    {
        if (! is_string($value) || trim($value) === '') {
            return new HtmlString('');
        }
        $html = $value === strip_tags($value) ? self::legacyPlainTextToHtml(trim($value)) : $value;

        return new HtmlString(self::sanitizeArticle($html));
    }

    public static function render(mixed $value): HtmlString
    {
        if (! is_string($value) || trim($value) === '') {
            return new HtmlString('');
        }

        $value = trim($value);
        $html = $value === strip_tags($value)
            ? self::legacyPlainTextToHtml($value)
            : $value;

        return new HtmlString(Str::sanitizeHtml($html));
    }

    private static function legacyPlainTextToHtml(string $value): string
    {
        $paragraphs = preg_split('/(?:\r\n|\r|\n){2,}/', $value) ?: [];

        return collect($paragraphs)
            ->map(fn (string $paragraph): string => '<p>'.nl2br(e(trim($paragraph)), false).'</p>')
            ->implode('');
    }
}
