<?php
namespace Tests\Support;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait CreatesCanonicalMedia
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function canonicalImage(string $name = 'canonical.jpg'): Media
    {
        $key = (string) Str::ulid();
        return User::factory()->create()
            ->addMedia(UploadedFile::fake()->image($name))
            ->usingFileName($key.'.jpg')
            ->withProperties(['asset_key' => $key, 'original_filename' => $name])
            ->toMediaCollection('media_library', 'public');
    }
}
