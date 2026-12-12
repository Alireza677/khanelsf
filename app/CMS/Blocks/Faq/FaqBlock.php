<?php

namespace App\CMS\Blocks\Faq;

use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\Hero\HeroBlock;
use App\CMS\Blocks\Support\AbstractBlock;
use App\CMS\Blocks\Support\BlockTemplate;
use App\CMS\Blocks\Support\HeadingLevel;
use App\Filament\Resources\Concerns\UsesMediaLibraryImages;
use Filament\Forms;
use Filament\Forms\Get;
use InvalidArgumentException;

final class FaqBlock extends AbstractBlock implements BlockNormalizer
{
    use UsesMediaLibraryImages;

    public function __construct(private readonly FaqDataNormalizer $normalizer) {}

    public function key(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return 'پرسش‌های متداول';
    }

    public function icon(): ?string
    {
        return 'heroicon-o-question-mark-circle';
    }

    public function templates(): array
    {
        return [
            'default' => new BlockTemplate('default', 'پیش‌فرض', 'partials.blocks.faq'),
            'split' => new BlockTemplate('split', 'سوالات متداول دو ستونه', 'partials.blocks.faq'),
        ];
    }

    public function defaultTemplate(): string
    {
        return 'default';
    }

    public function capabilities(): array
    {
        return ['static_items', 'media_reference'];
    }

    public function normalize(array $data): array
    {
        return $this->normalizer->normalize($data);
    }

    public function filamentSchema(string $context): array
    {
        if (! in_array($context, [HeroBlock::CONTEXT_PAGE, HeroBlock::CONTEXT_TEMPLATE], true)) {
            throw new InvalidArgumentException("Unsupported FAQ editor context [{$context}].");
        }

        return [
            Forms\Components\Hidden::make('block_id'),
            Forms\Components\Hidden::make('schema_version')->default(FaqDataNormalizer::SCHEMA_VERSION),
            Forms\Components\Select::make('template')->label('قالب نمایشی')->required()->live()
                ->options(['default' => 'پیش‌فرض', 'split' => 'سوالات متداول دو ستونه'])->default('default'),
            Forms\Components\TextInput::make('content.eyebrow')->label('ابرتیتر')->maxLength(255),
            Forms\Components\TextInput::make('content.title')->label('عنوان بخش')->maxLength(255),
            Forms\Components\RichEditor::make('content.description')->label('توضیح کوتاه بخش (اختیاری)')->columnSpanFull(),
            Forms\Components\ViewField::make('content.media_id')->label('تصویر معرفی (اختیاری)')
                ->view('filament.forms.components.media-library-picker')
                ->viewData(fn (): array => ['images' => self::mediaLibraryImageItems()])
                ->visible(fn (Get $get): bool => $get('template') === 'split')->dehydratedWhenHidden()->columnSpanFull(),
            Forms\Components\Repeater::make('content.items')->label('پرسش‌ها')->cloneable()->reorderable()
                ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                ->schema([
                    Forms\Components\TextInput::make('question')->label('پرسش')->required()->maxLength(255),
                    Forms\Components\RichEditor::make('answer')->label('پاسخ')->required(),
                ])->columnSpanFull(),
            HeadingLevel::field(),
            Forms\Components\Select::make('settings.section_background')->label('پس‌زمینه بخش')
                ->options(['default' => 'پیش‌فرض', 'muted' => 'ملایم', 'dark' => 'تیره'])->default('default'),
            Forms\Components\Select::make('settings.alignment')->label('چیدمان')
                ->options(['left' => 'چپ', 'center' => 'وسط'])->default('center')
                ->visible(fn (Get $get): bool => $get('template') !== 'split')->dehydratedWhenHidden(),
            Forms\Components\Select::make('settings.intro_position')->label('موقعیت ستون معرفی')
                ->options(['start' => 'ابتدای بخش', 'end' => 'انتهای بخش'])->default('start')
                ->visible(fn (Get $get): bool => $get('template') === 'split')->dehydratedWhenHidden(),
            Forms\Components\Toggle::make('settings.first_open')->label('اولین سوال در شروع باز باشد')->default(false),
        ];
    }
}
