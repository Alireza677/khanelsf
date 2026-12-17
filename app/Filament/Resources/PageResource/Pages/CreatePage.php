<?php

namespace App\Filament\Resources\PageResource\Pages;

use App\CMS\Application\Pages\PagePersistence;
use App\Filament\Resources\Concerns\InteractsWithBlockInspectors;
use App\Filament\Resources\Concerns\LogsHeroV2SaveFailures;
use App\Filament\Resources\Concerns\ManagesBlockEditorIdentity;
use App\Filament\Resources\Concerns\WarnsAboutMultiplePageHeadings;
use App\Filament\Resources\PageResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePage extends CreateRecord
{
    use InteractsWithBlockInspectors;
    use LogsHeroV2SaveFailures;
    use ManagesBlockEditorIdentity;
    use WarnsAboutMultiplePageHeadings;

    protected static string $resource = PageResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return app(PagePersistence::class)->create($data, auth()->id());
    }

    public function getExtraBodyAttributes(): array
    {
        return [
            'class' => 'fi-page-editor-locked-scroll',
        ];
    }

    protected function afterCreate(): void
    {
        PageResource::syncFeaturedImage(
            $this->record,
            data_get($this->form->getRawState(), 'featured_media_id'),
        );
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('ایجاد برگه');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->label('انصراف');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'برگه ایجاد شد';
    }
}
