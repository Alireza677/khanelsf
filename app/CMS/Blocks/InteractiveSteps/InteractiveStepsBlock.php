<?php

namespace App\CMS\Blocks\InteractiveSteps;

use App\CMS\Actions\Filament\ActionPicker;
use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\Hero\HeroBlock;
use App\CMS\Blocks\Support\AbstractBlock;
use App\CMS\Blocks\Support\BlockTemplate;
use App\CMS\Blocks\Support\HeadingLevel;
use App\Filament\Resources\Concerns\UsesIconsaxIconPicker;
use App\Filament\Resources\Concerns\UsesMediaLibraryImages;
use App\Models\Template;
use Filament\Forms;
use Filament\Forms\Get;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class InteractiveStepsBlock extends AbstractBlock implements BlockNormalizer
{
    use UsesIconsaxIconPicker;
    use UsesMediaLibraryImages;

    public function __construct(private readonly InteractiveStepsDataNormalizer $normalizer) {}

    public function key(): string
    {
        return 'interactive_steps';
    }

    public function label(): string
    {
        return 'مراحل تعاملی';
    }

    public function icon(): ?string
    {
        return 'heroicon-o-queue-list';
    }

    public function templateTargets(): ?array
    {
        return array_values(array_diff(array_keys(Template::TYPES), ['site_header', 'site_footer']));
    }

    public function templates(): array
    {
        return ['default' => new BlockTemplate('default', 'مراحل دو ستونی', 'partials.blocks.interactive_steps', 'assets/blocks/interactive-steps/preview.png')];
    }

    public function defaultTemplate(): string
    {
        return 'default';
    }

    public function capabilities(): array
    {
        return ['static_items', 'item_actions', 'media_reference', 'interactive_tabs', 'section_layout'];
    }

    public function normalize(array $data): array
    {
        return $this->normalizer->normalize($data);
    }

    public function filamentSchema(string $context): array
    {
        if (! in_array($context, [HeroBlock::CONTEXT_PAGE, HeroBlock::CONTEXT_TEMPLATE], true)) {
            throw new InvalidArgumentException("Unsupported Interactive Steps editor context [{$context}].");
        }

        return [
            Forms\Components\Hidden::make('block_id'),
            Forms\Components\Hidden::make('schema_version')->default(1),
            Forms\Components\Hidden::make('template')->default('default'),
            Forms\Components\View::make('filament.forms.components.interactive-steps-preview')->columnSpanFull(),
            Forms\Components\TextInput::make('content.eyebrow')->label('ابرتیتر')->maxLength(255),
            Forms\Components\TextInput::make('content.title')->label('عنوان بخش')->required()->maxLength(255),
            Forms\Components\RichEditor::make('content.description')->label('توضیحات بخش')->columnSpanFull(),
            Forms\Components\Repeater::make('content.items')->label('مراحل')
                ->schema([
                    Forms\Components\Hidden::make('id')->default(fn (): string => (string) Str::ulid()),
                    Forms\Components\TextInput::make('title')->label('عنوان مرحله')->required()->maxLength(255)->live(onBlur: true),
                    self::iconsaxIconPicker('icon', 'آیکن اختیاری'),
                    Forms\Components\RichEditor::make('description')->label('توضیح مرحله')->columnSpanFull(),
                    Forms\Components\ViewField::make('media_id')->label('تصویر یا SVG از کتابخانه رسانه')
                        ->view('filament.forms.components.media-library-picker')
                        ->viewData(fn (): array => ['images' => self::mediaLibraryImageItems()])->columnSpanFull(),
                    Forms\Components\TextInput::make('panel_title')->label('عنوان تکمیلی')->maxLength(255)->columnSpanFull(),
                    Forms\Components\RichEditor::make('panel_description')->label('توضیح تکمیلی')->columnSpanFull(),
                    Forms\Components\TextInput::make('button.label')->label('عنوان اقدام')->maxLength(255)
                        ->required(fn (Get $get): bool => filled($get('button.action.type'))),
                    ActionPicker::make('button.action')->label('مقصد اقدام')->columnSpanFull(),
                ])->itemLabel(fn (array $state): string => $state['title'] ?? 'مرحله جدید')
                ->defaultItems(0)->reorderable()->collapsible()->columns(2)->columnSpanFull(),
            HeadingLevel::field(),
        ];
    }
}
