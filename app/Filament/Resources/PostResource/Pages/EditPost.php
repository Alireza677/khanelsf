<?php

namespace App\Filament\Resources\PostResource\Pages;

use App\CMS\Application\Pages\PageMutationException;
use App\CMS\Application\Posts\PostPersistence;
use App\Filament\Resources\Concerns\LogsFilamentEditDebug;
use App\Filament\Resources\PostResource;
use App\Support\RichText;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditPost extends EditRecord
{
    use LogsFilamentEditDebug;

    protected static string $resource = PostResource::class;

    public ?string $postEditFingerprint = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->postEditFingerprint = app(PostPersistence::class)->fingerprint($this->record);
        $data['content'] = (string) RichText::renderArticle($data['content'] ?? '');

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless(auth()->user()?->isAdmin() && auth()->user()->isActive() && PostResource::canEdit($record), 403);

        try {
            return app(PostPersistence::class)->save($record,
                [...$data, 'featured_media_id' => data_get($this->form->getRawState(), 'featured_media_id')], (int) auth()->id(), $this->postEditFingerprint);
        } catch (PageMutationException $exception) {
            if ($exception->errorCode !== 'conflict') {
                throw $exception;
            }
            throw ValidationException::withMessages(['data.title' => 'مقاله پس از بازشدن فرم تغییر کرده است؛ پیش از ذخیره، صفحه را دوباره بارگذاری کنید.']);
        }
    }

    protected function afterSave(): void
    {
        $this->postEditFingerprint = app(PostPersistence::class)->fingerprint($this->record->fresh());
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('publishPost')
                ->label('بررسی و انتشار مقاله')
                ->icon('heroicon-o-check-circle')
                ->requiresConfirmation()
                ->modalDescription('با تأیید، محتوای فعلی فرم ذخیره و مقاله در وبلاگ عمومی منتشر می‌شود.')
                ->visible(fn (): bool => $this->record->status === 'draft')
                ->action(function (): void {
                    $this->data['status'] = 'published';
                    $this->data['published_at'] = null;
                    $this->save();
                }),
            Actions\Action::make('postHistory')
                ->label('تاریخچه مقاله')
                ->modalSubmitAction(false)
                ->modalContent(fn () => view('filament.posts.revision-history', ['revisions' => $this->record->revisions()->latest('revision_number')->limit(30)->get()])),
            Actions\Action::make('preview')
                ->label(__('Preview'))
                ->icon('heroicon-o-eye')
                ->url(fn (): string => route('admin.preview.posts.show', $this->record))
                ->openUrlInNewTab(),
            Actions\Action::make('viewPublic')
                ->label(__('View public post'))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn (): string => PostResource::publicUrl($this->record))
                ->openUrlInNewTab()
                ->visible(fn (): bool => PostResource::isPubliclyVisible($this->record)),
            Actions\DeleteAction::make(),
        ];
    }
}
