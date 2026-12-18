<?php

namespace Tests\Fixtures;

use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

final class EditorialHeroExample
{
    public static function data(?Media $media = null): array
    {
        $data = json_decode(file_get_contents(__DIR__.'/editorial-hero/example.json'), true, flags: JSON_THROW_ON_ERROR);
        if ($media) {
            $data['content']['media'] = ['source_id' => $media->id, 'url' => $media->getUrl(), 'alt' => null];
        }

        return $data;
    }

    public static function media(User $user): Media
    {
        $png = file_get_contents(__DIR__.'/editorial-hero/structural-plate.png');
        $media = Media::create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library',
            'name' => 'Structural plate example', 'file_name' => 'structural-plate.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => strlen($png),
            'manipulations' => [], 'custom_properties' => ['alt_text' => 'نمودار نمونه سازه سبک فولادی'], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), $png);

        return $media;
    }

    public static function embed(string $html, Media $media): string
    {
        return str_replace($media->getUrl(), 'data:image/png;base64,'.base64_encode(file_get_contents(__DIR__.'/editorial-hero/structural-plate.png')), $html);
    }
}
