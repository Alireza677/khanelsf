<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\CMS\Application\Posts\PostPersistence;
use App\Filament\Resources\Concerns\LogsFilamentCreateDebug;
use App\Filament\Resources\PostResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePost extends CreateRecord
{
    use LogsFilamentCreateDebug;

    protected static string $resource = PostResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(auth()->user()?->isAdmin() && auth()->user()->isActive(), 403);

        return app(PostPersistence::class)->save(null, [...$data, 'featured_media_id' => data_get($this->form->getRawState(), 'featured_media_id')], (int) auth()->id());
    }
}
