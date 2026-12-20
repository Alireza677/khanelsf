<?php

namespace App\CMS\Blocks\CustomHtml;

use App\CMS\Blocks\Support\AbstractBlock;
use App\CMS\Blocks\Support\BlockTemplate;
use App\Models\Form;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;

/** Trusted-admin code keeps its existing flat payload and raw renderer. */
final class CustomHtmlBlock extends AbstractBlock
{
    public function key(): string
    {
        return 'custom_html';
    }

    public function label(): string
    {
        return __('Trusted: Custom HTML / CSS / JS');
    }

    public function icon(): ?string
    {
        return 'heroicon-o-code-bracket-square';
    }

    public function templates(): array
    {
        return ['default' => new BlockTemplate('default', 'Default', 'partials.blocks.custom_html')];
    }

    public function defaultTemplate(): string
    {
        return 'default';
    }

    public function filamentSchema(string $context): array
    {
        return [
            Hidden::make('block_id'),
            $this->metadataField('schema_version', $this->version()),
            $this->metadataField('template', $this->defaultTemplate()),
            Select::make('form_id')
                ->label('فرم متصل به کد سفارشی')
                ->options(fn (): array => Form::query()->published()->where('type', '!=', 'calculator')->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->nullable()
                ->helperText('اختیاری؛ برای Brief Builder فرم منتشرشده با فیلدهای name و message و contact (یا phone و email) انتخاب کنید. هیچ فرمی خودکار منتشر نمی‌شود.')
                ->columnSpanFull(),
            Textarea::make('code')
                ->label(__('Code'))
                ->rows(18)
                ->required()
                ->helperText(__('Trusted admins only. This code is rendered raw and can include HTML, CSS, and JavaScript.'))
                ->columnSpanFull(),
        ];
    }

    private function metadataField(string $name, int|string $default): Hidden
    {
        $fillMissing = static function (Hidden $component, mixed $state): void {
            if ($state === null) {
                $component->state($component->getDefaultState());
            }
        };

        // Filament fill hooks do not run when Livewire restores an existing
        // snapshot. Initialize absent/blank legacy metadata at both boundaries.
        // Non-empty unsupported values remain subject to publication validation.
        return Hidden::make($name)->default($default)
            ->afterStateHydrated($fillMissing)
            ->beforeStateDehydrated($fillMissing);
    }
}
