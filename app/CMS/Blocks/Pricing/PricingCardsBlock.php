<?php

namespace App\CMS\Blocks\Pricing;

use App\CMS\Actions\Filament\ActionPicker;
use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\Hero\HeroBlock;
use App\CMS\Blocks\Support\AbstractBlock;
use App\CMS\Blocks\Support\BlockTemplate;
use App\CMS\Blocks\Support\HeadingLevel;
use App\Filament\Resources\Concerns\UsesIconsaxIconPicker;
use Filament\Forms;
use Filament\Forms\Get;
use InvalidArgumentException;

final class PricingCardsBlock extends AbstractBlock implements BlockNormalizer
{
    use UsesIconsaxIconPicker;

    public function __construct(private readonly PricingCardsDataNormalizer $normalizer) {}

    public function key(): string
    {
        return 'pricing_cards';
    }

    public function label(): string
    {
        return 'کارت‌های قیمت‌گذاری و مقایسه';
    }

    public function icon(): ?string
    {
        return 'heroicon-o-banknotes';
    }

    public function version(): int
    {
        return PricingCardsDataNormalizer::SCHEMA_VERSION;
    }

    public function templates(): array
    {
        return [
            'editorial_industrial' => new BlockTemplate('editorial_industrial', 'Editorial Industrial', 'editorial.block'),
            'default' => new BlockTemplate('default', 'پیش‌فرض', 'partials.blocks.pricing_cards'),
            'pricing_models' => new BlockTemplate('pricing_models', 'مدل‌های قیمت‌گذاری', 'partials.blocks.pricing_cards'),
        ];
    }

    public function defaultTemplate(): string
    {
        return 'default';
    }

    public function capabilities(): array
    {
        return ['static_items', 'item_actions', 'comparison', 'section_layout'];
    }

    public static function designPresets(): array
    {
        return ['comparison_layout' => [
            'name_fa' => 'مقایسه دو ستونی', 'name_en' => 'Comparison Layout',
            'description' => 'عنوان و فهرست هر ستون با نشانگر اختیاری و اقدام؛ بدون نمایش قیمت.',
            'preview' => 'assets/design-presets/pricing-cards/comparison_layout.png',
        ]];
    }

    public function normalize(array $data): array
    {
        return $this->normalizer->normalize($data);
    }

    public function filamentSchema(string $context): array
    {
        if (! in_array($context, [HeroBlock::CONTEXT_PAGE, HeroBlock::CONTEXT_TEMPLATE], true)) {
            throw new InvalidArgumentException("Unsupported Pricing Cards editor context [{$context}].");
        }

        return [
            Forms\Components\Hidden::make('block_id'),
            Forms\Components\Hidden::make('schema_version')->default($this->version()),
            Forms\Components\Radio::make('settings.design_preset')->label('طرح آماده')
                ->view('filament.forms.components.design-preset-options')
                ->viewData(['designPresets' => self::designPresets(), 'pickerLabel' => 'طرح آماده Pricing Cards'])
                ->options(['' => 'حفظ ظاهر قبلی', ...array_map(fn (array $preset): string => $preset['name_fa'], self::designPresets())])
                ->afterStateHydrated(fn (Forms\Components\Radio $component, mixed $state) => $component->state($state ?? ''))
                ->nullable()->in(['', 'comparison_layout'])->live()->columnSpanFull(),
            Forms\Components\Select::make('template')->label('قالب نمایشی')
                ->options(['default' => 'پیش‌فرض', 'pricing_models' => 'مدل‌های قیمت‌گذاری'])
                ->default($this->defaultTemplate())->required()
                ->hidden(fn (Get $get): bool => $get('settings.design_preset') === 'comparison_layout')->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('content.eyebrow')->label('ابر‌تیتر')->maxLength(255),
            Forms\Components\TextInput::make('content.title')->label('عنوان بخش')->maxLength(255),
            HeadingLevel::field(),
            Forms\Components\RichEditor::make('content.description')->label('توضیحات بخش')->columnSpanFull(),
            Forms\Components\Repeater::make('content.cards')
                ->label(fn (Get $get): string => $get('settings.design_preset') === 'comparison_layout' ? 'ستون‌های مقایسه' : 'پکیج‌ها')
                ->schema($this->cardFields())
                ->itemLabel(fn (array $state): string => filled($state['title'] ?? null) ? (string) $state['title'] : 'پکیج جدید')
                ->defaultItems(0)
                ->minItems(1)
                ->required()
                ->addActionLabel(fn (Get $get): string => $get('settings.design_preset') === 'comparison_layout' ? 'افزودن ستون' : 'افزودن پکیج')
                ->cloneable()
                ->collapsible()
                ->reorderable()
                ->columns(2)
                ->columnSpanFull(),
        ];
    }

    private function cardFields(): array
    {
        $comparison = fn (Get $get): bool => $get('../../../settings.design_preset') === 'comparison_layout';
        $fields = [
            Forms\Components\TextInput::make('title')->label(fn (Get $get): string => $comparison($get) ? 'عنوان ستون' : 'عنوان پکیج')->required()->maxLength(255),
            Forms\Components\TextInput::make('subtitle')->label('زیرعنوان')->maxLength(255),
            self::iconsaxIconPicker('icon', 'آیکن کارت'),
            Forms\Components\TextInput::make('badge')->label('برچسب اختیاری')->maxLength(100),
            Forms\Components\Textarea::make('description')->label('توضیح کوتاه')->rows(3)->maxLength(1000)->columnSpanFull(),
            Forms\Components\Toggle::make('featured')->label('کارت برجسته')->default(false),
            Forms\Components\Select::make('price_display_mode')->label('نمایش قیمت')
                ->options(['amount' => 'نمایش مبلغ', 'inquiry' => 'استعلام قیمت', 'hidden' => 'بدون ناحیه قیمت'])
                ->default('amount')->required(fn (Get $get): bool => ! $comparison($get))->native(false)->live()
                ->helperText('تغییر این گزینه، مبلغ و اطلاعات قیمت ذخیره‌شده را پاک نمی‌کند.'),
            Forms\Components\TextInput::make('amount')
                ->label('مبلغ')->numeric()->minValue(0)->step('0.0001')->inputMode('decimal')
                ->rules(['regex:/^\d+(?:\.\d{1,4})?$/'])
                ->helperText('در نبود مبلغ، «استعلام قیمت» نمایش داده می‌شود.')
                ->visible(fn (Get $get): bool => $get('price_display_mode') === 'amount')
                ->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('currency')
                ->label('واحد پول')->default('تومان')->maxLength(50)
                ->required(fn (Get $get): bool => ! $comparison($get) && $get('price_display_mode') === 'amount')
                ->visible(fn (Get $get): bool => $get('price_display_mode') === 'amount')
                ->dehydratedWhenHidden(),
            Forms\Components\Select::make('period')
                ->label('دوره قیمت‌گذاری')
                ->options(['monthly' => 'ماهانه', 'one_time' => 'یک‌بار', 'custom' => 'سفارشی'])
                ->default('monthly')->required(fn (Get $get): bool => ! $comparison($get) && $get('price_display_mode') === 'amount')
                ->visible(fn (Get $get): bool => $get('price_display_mode') === 'amount')
                ->dehydratedWhenHidden()->native(false)->live(),
            Forms\Components\TextInput::make('period_label')
                ->label('عنوان دوره سفارشی')->maxLength(100)
                ->visible(fn (Get $get): bool => $get('price_display_mode') === 'amount' && $get('period') === 'custom')
                ->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('outputs')->label('تعداد یا خلاصه خروجی‌ها')->maxLength(500)->columnSpanFull(),
            Forms\Components\Repeater::make('features')
                ->label('ویژگی‌ها')
                ->schema([
                    Forms\Components\TextInput::make('text')->label('متن')->required()->maxLength(500),
                    Forms\Components\Select::make('marker')->label('نشانگر')
                        ->options(['positive' => 'مثبت (+)', 'negative' => 'منفی (−)', 'neutral' => 'خنثی (•)', 'none' => 'بدون نشانگر'])
                        ->placeholder('بدون نشانگر')->nullable()->in(['positive', 'negative', 'neutral', 'none'])
                        ->visible(fn (Get $get): bool => $get('../../../../../settings.design_preset') === 'comparison_layout')
                        ->dehydratedWhenHidden(),
                ])
                ->defaultItems(0)->addActionLabel('افزودن ویژگی')->reorderable()->columnSpanFull(),
            Forms\Components\TextInput::make('button_label')
                ->label('متن دکمه')->maxLength(255)
                ->required(fn (Get $get): bool => filled($get('action.type'))),
            ActionPicker::make('action')->label('مقصد دکمه')->columnSpanFull(),
        ];
        foreach ($fields as $field) {
            if (method_exists($field, 'getName') && in_array($field->getName(), ['featured', 'price_display_mode', 'amount', 'currency', 'period', 'period_label', 'outputs'], true)) {
                $field->hidden($comparison)->dehydratedWhenHidden();
            }
        }

        return $fields;
    }
}
