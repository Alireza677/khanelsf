<?php

namespace App\CMS\Application\Posts;

use App\CMS\Application\DTOs\McpActor;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Services\Revisions\PostRevisionSnapshot;
use App\Support\RichText;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PostInputValidator
{
    public const FIELDS = [...PostRevisionSnapshot::FIELDS, 'featured_media_id'];

    public static function contentLimit(): int
    {
        return max(32768, min(262144, (int) config('king-mcp.blog_writing.max_content_bytes', 262144)));
    }

    public function prepare(array $fields, ?Post $post, McpActor $actor, array $changed): array
    {
        if (array_diff(array_keys($fields), self::FIELDS)) {
            throw ValidationException::withMessages(['fields' => 'فیلد ناشناخته یا غیرمجاز است.']);
        }
        Validator::make($fields, [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[\pL\pN][\pL\pN_-]*$/uD', Rule::notIn(['search', 'category']), Rule::unique('posts', 'slug')->ignore($post?->id)],
            'content' => ['required', 'string'], 'excerpt' => ['nullable', 'string', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'min:1'], 'featured_media_id' => ['nullable', 'integer', 'min:1'],
            'seo_title' => ['nullable', 'string', 'max:70'], 'seo_description' => ['nullable', 'string', 'max:160'],
            'seo_keywords' => ['nullable', 'string', 'max:255'], 'seo_image' => ['nullable', 'string', 'max:2048'],
            'robots_index' => ['boolean'], 'robots_follow' => ['boolean'],
        ])->validate();
        if (strlen($fields['content']) > self::contentLimit()) {
            throw ValidationException::withMessages(['fields.content' => 'حجم HTML از سقف مجاز مقاله بیشتر است.']);
        }
        if (in_array('category_id', $changed, true) && isset($fields['category_id'])
            && (! $actor->has('posts:categories:read') || ! $actor->mayRead('post_categories', $fields['category_id']) || ! Category::query()->published()->whereKey($fields['category_id'])->exists())) {
            throw ValidationException::withMessages(['fields.category_id' => 'دسته‌بندی موجود و مجاز انتخاب کنید.']);
        }
        if (in_array('featured_media_id', $changed, true) && isset($fields['featured_media_id'])) {
            $media = Media::find($fields['featured_media_id']);
            $legacy = $post && $media && $media->model_type === $post->getMorphClass() && (int) $media->model_id === (int) $post->id
                && in_array($media->collection_name, ['featured_image', 'retired_featured_image'], true);
            if (! $actor->has('media:read') || ! $media || ! $actor->mayRead('media', (int) $media->id)
                || ! in_array($media->disk, config('king-mcp.public_media_disks'), true)
                || ! $media->isReusableImage() && ! $legacy) {
                throw ValidationException::withMessages(['fields.featured_media_id' => 'تصویر موجود و مجاز کتابخانه را انتخاب کنید.']);
            }
        }
        if (in_array('seo_image', $changed, true) && filled($fields['seo_image'] ?? null)) {
            $url = $fields['seo_image'];
            if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['https', 'http'], true)) {
                throw ValidationException::withMessages(['fields.seo_image' => 'نشانی HTTP یا HTTPS معتبر لازم است.']);
            }
        }
        $safe = RichText::sanitizeArticle($fields['content']);
        if (trim(strip_tags($safe)) === '' && ! str_contains($safe, '<img')) {
            throw ValidationException::withMessages(['fields.content' => 'محتوای مقاله پس از ایمن‌سازی خالی است.']);
        }

        return ['fields' => [...$fields, 'content' => $safe], 'warnings' => $safe === $fields['content'] ? [] : [['code' => 'html_sanitized', 'path' => 'fields.content']]];
    }
}
