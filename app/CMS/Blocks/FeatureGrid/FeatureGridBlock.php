<?php

namespace App\CMS\Blocks\FeatureGrid;

use App\CMS\Actions\Filament\ActionPicker;
use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\Hero\HeroBlock;
use App\CMS\Blocks\Support\AbstractBlock;
use App\CMS\Blocks\Support\BlockTemplate;
use App\CMS\Blocks\Support\HeadingLevel;
use App\Filament\Resources\Concerns\UsesIconsaxIconPicker;
use App\Filament\Resources\Concerns\UsesMediaLibraryImages;
use App\Models\Post;
use App\Models\Project;
use App\Models\VideoCategory;
use Filament\Forms;
use Filament\Forms\Components\Component;
use Filament\Forms\Get;
use Filament\Forms\Set;
use InvalidArgumentException;

final class FeatureGridBlock extends AbstractBlock implements BlockNormalizer
{
    use UsesIconsaxIconPicker;
    use UsesMediaLibraryImages;

    public function __construct(
        private readonly FeatureGridDataNormalizer $normalizer,
    ) {}

    public function key(): string
    {
        return 'feature_grid';
    }

    public function label(): string
    {
        return 'شبکه ویژگی‌ها';
    }

    public function icon(): ?string
    {
        return 'heroicon-o-squares-2x2';
    }

    public function version(): int
    {
        return FeatureGridDataNormalizer::SCHEMA_VERSION;
    }

    public function templates(): array
    {
        return [
            'editorial_industrial' => new BlockTemplate('editorial_industrial', 'Editorial Industrial', 'editorial.block'),
            'default' => new BlockTemplate(
                'default',
                'پیش‌فرض',
                'partials.blocks.feature_grid',
            ),
        ];
    }

    public function defaultTemplate(): string
    {
        return 'default';
    }

    public function capabilities(): array
    {
        return ['static_items', 'dynamic_items', 'item_actions'];
    }

    public function filamentSchema(string $context): array
    {
        $this->guardContext($context);
        $page = $context === HeroBlock::CONTEXT_PAGE;

        $fields = [
            Forms\Components\Hidden::make('block_id'),
            Forms\Components\Hidden::make('schema_version')->default($this->version()),
            Forms\Components\Hidden::make('template')->default($this->defaultTemplate()),
            Forms\Components\Radio::make('settings.design_preset')
                ->label('طرح آماده')
                ->view('filament.forms.components.feature-grid-design-presets')
                ->options(FeatureGridDesignPresets::options())
                ->afterStateHydrated(fn (Forms\Components\Radio $component, mixed $state) => $component->state($state ?? ''))
                ->live()
                ->nullable()
                ->in(array_keys(FeatureGridDesignPresets::options()))
                ->helperText('با انتخاب طرح، فقط نمایش تغییر می‌کند؛ محتوا و تنظیمات دستی حفظ می‌شوند.')
                ->columnSpanFull(),
            Forms\Components\Select::make('settings.variant')
                ->label($page ? 'قالب' : __('Variant'))
                ->options($page
                    ? ['default' => 'پیش‌فرض', 'icon_list' => 'لیست آیکن', 'horizontal_cards' => 'کارت‌های افقی', 'bento_grid' => 'شبکه کارت‌های نامتقارن']
                    : ['default' => __('Default'), 'icon_list' => __('Icon list'), 'horizontal_cards' => 'کارت‌های افقی', 'bento_grid' => 'شبکه کارت‌های نامتقارن'])
                ->default('default')
                ->live()
                ->required(),
            Forms\Components\Select::make('settings.connected_grid_columns')->label('ستون‌های شبکه یکپارچه در دسکتاپ')
                ->options([2 => '۲ ستون', 3 => '۳ ستون', 4 => '۴ ستون'])->placeholder('۳ ستون (پیش‌فرض)')
                ->nullable()->in([2, 3, 4])
                ->visible(fn (Get $get): bool => $get('settings.design_preset') === 'connected_grid')
                ->dehydratedWhenHidden(),
            Forms\Components\Toggle::make('settings.show_numbers')->label('شماره‌گذاری کارت‌ها')->default(false)
                ->live()
                ->visible(fn (Get $get): bool => $get('settings.variant') === 'horizontal_cards')
                ->dehydratedWhenHidden(),
            Forms\Components\Select::make('settings.icon_number_layout')->label('چیدمان آیکن و شماره')
                ->options(['stacked' => 'روی هم (پیش‌فرض فعلی)', 'row' => 'یک ردیف؛ آیکن در ابتدا و شماره در انتها'])
                ->default('stacked')
                ->helperText('در کارت‌های دارای آیکن، در حالت راست‌به‌چپ آیکن سمت راست و شماره سمت چپ قرار می‌گیرد. تصویر و ویدئو تغییر نمی‌کنند.')
                ->visible(fn (Get $get): bool => $get('settings.variant') === 'horizontal_cards' && (bool) $get('settings.show_numbers'))
                ->dehydratedWhenHidden(),
            Forms\Components\Placeholder::make('bento_layout_note')->label('الگوی چیدمان')
                ->content('در دسکتاپ کارت‌ها به‌ترتیب عریض/معمولی و معمولی/عریض نمایش داده می‌شوند. Bento حداکثر دو کارت در هر ردیف دارد؛ تبلت ساده و موبایل تک‌ستونی است. ترتیب محتوا حفظ می‌شود.')
                ->visible(fn (Get $get): bool => $get('settings.variant') === 'bento_grid'),
            Forms\Components\Select::make('settings.section_background')
                ->label($page ? 'پس‌زمینه بخش' : __('Section background'))
                ->options($page
                    ? ['default' => 'پیش‌فرض', 'muted' => 'ملایم', 'dark' => 'تیره']
                    : ['default' => __('Default'), 'muted' => __('Muted'), 'dark' => __('Dark')])
                ->default('default'),
            // Retain legacy state on save; alignment is no longer an editable presentation setting.
            Forms\Components\Hidden::make('settings.alignment')->default('center'),
            Forms\Components\Select::make('settings.heading_alignment')->label('تراز عنوان و توضیحات بخش')
                ->options(['right' => 'راست', 'center' => 'وسط', 'left' => 'چپ'])
                ->placeholder('پیش‌فرض فعلی (وسط)')
                ->helperText('با خالی‌ماندن، نمایش فعلی بخش حفظ می‌شود.'),
            self::iconsaxIconSizeInput('settings.icon_size', 'اندازه یکسان آیکن‌ها')
                ->integer()->placeholder('اندازه هر آیتم')
                ->helperText('اختیاری؛ اندازه همه آیکن‌های این بخش را یکسان می‌کند. خالی بماند تا اندازه هر آیتم حفظ شود.'),
            Forms\Components\ColorPicker::make('settings.card_background_color')->label('رنگ پس‌زمینه کارت‌ها')
                ->regex('/^#[0-9a-fA-F]{6}$/')->helperText('اختیاری؛ مستقل از پس‌زمینه بخش. خالی بماند تا ظاهر فعلی حفظ شود.'),
            Forms\Components\TextInput::make('settings.number_size')->label('اندازه شماره کارت')
                ->integer()->minValue(12)->maxValue(120)->suffix('px')->placeholder('پیش‌فرض فعلی'),
            Forms\Components\ColorPicker::make('settings.number_color')->label('رنگ شماره کارت')
                ->regex('/^#[0-9a-fA-F]{6}$/'),
            Forms\Components\ColorPicker::make('settings.number_background_color')->label('پس‌زمینه شماره کارت')
                ->regex('/^(#[0-9a-fA-F]{6}|transparent)$/')->helperText('برای حذف پس‌زمینه، transparent وارد کنید.'),
            Forms\Components\Select::make('settings.cta_style')->label('نمایش اقدام کارت')
                ->options(['button' => 'دکمه', 'text_link' => 'لینک متنی همراه فلش'])->placeholder('پیش‌فرض فعلی'),
            Forms\Components\Toggle::make('settings.cta_separator')->label('خط جداکننده بالای اقدام')->default(false),
            Forms\Components\Select::make('settings.cta_position')->label('جایگاه اقدام کارت')
                ->options(['bottom' => 'پایین کارت؛ هم‌تراز در هر ردیف'])->placeholder('پیش‌فرض فعلی'),
            ...$this->layoutFields(),
            Forms\Components\TextInput::make('settings.eyebrow')
                ->label($page ? 'برچسب بالای عنوان' : __('Eyebrow'))
                ->maxLength(255),
            Forms\Components\TextInput::make('content.section_title')
                ->label($page ? 'عنوان بخش' : __('Section title'))
                ->required()
                ->maxLength(255),
            HeadingLevel::field('settings.heading_tag', $page ? 'تگ عنوان' : __('Heading tag')),
            Forms\Components\RichEditor::make('content.section_description')
                ->label($page ? 'توضیحات بخش' : __('Section description'))
                ->columnSpanFull(),
            Forms\Components\Select::make('content.items_mode')
                ->label($page ? 'نوع آیتم‌ها' : __('Items mode'))
                ->options($page
                    ? ['static' => 'ثابت', 'dynamic' => 'داینامیک']
                    : ['static' => __('Static'), 'dynamic' => __('Dynamic')])
                ->default('static')
                ->live()
                ->required(),
            ...$this->dynamicFields($page),
            Forms\Components\Repeater::make('content.items')
                ->label($page ? 'آیتم‌ها' : __('Items'))
                ->cloneable()
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? ($page ? 'آیتم' : __('Item')))
                ->schema($this->itemFields($page))
                ->columns(3)
                ->columnSpanFull()
                ->collapsible()
                ->collapsed()
                ->reorderable()
                ->dehydratedWhenHidden()
                ->visible(fn (Get $get): bool => ($get('content.items_mode') ?? 'static') === 'static'),
        ];

        $designFields = array_map(fn (string $key): string => 'settings.'.$key, array_keys(FeatureGridDesignPresets::PRESENTATION_DEFAULTS));
        foreach ($fields as $field) {
            $name = method_exists($field, 'getName') ? $field->getName() : null;
            $layout = $field instanceof Forms\Components\Section && $field->getHeading() === 'چیدمان واکنش‌گرا';
            if ($layout || $name === 'bento_layout_note' || in_array($name, $designFields, true)) {
                $field->hidden(fn (Get $get): bool => FeatureGridDesignPresets::find($get('settings.design_preset')) !== null)
                    ->dehydratedWhenHidden();
            }
        }

        return $fields;
    }

    public function normalize(array $data): array
    {
        return $this->normalizer->normalize($data);
    }

    /** @return array<Component> */
    private function layoutFields(): array
    {
        return [
            Forms\Components\Section::make('چیدمان واکنش‌گرا')
                ->description('با خالی‌ماندن همه گزینه‌ها، پیش‌فرض قالب حفظ می‌شود. قالب‌های جدید در موبایل تک‌ستونی‌اند؛ Bento حداکثر دو کارت در هر ردیف دارد. انتخاب ستون‌های بیشتر در داده حفظ می‌شود.')
                ->schema([
                    Forms\Components\Select::make('settings.columns_desktop')->label('ستون‌های دسکتاپ')
                        ->options(array_combine(range(1, 6), range(1, 6)))->placeholder('پیش‌فرض قالب')->helperText('عرض نمایش بیش از ۹۰۰ پیکسل'),
                    Forms\Components\Select::make('settings.columns_tablet')->label('ستون‌های تبلت')
                        ->options(array_combine(range(1, 4), range(1, 4)))->placeholder('پیش‌فرض قالب')->helperText('عرض نمایش ۵۶۱ تا ۹۰۰ پیکسل'),
                    Forms\Components\Select::make('settings.columns_mobile')->label('ستون‌های موبایل')
                        ->options([1 => '1', 2 => '2'])->placeholder('پیش‌فرض قالب')->helperText('عرض نمایش تا ۵۶۰ پیکسل'),
                    Forms\Components\Select::make('settings.card_height')->label('ارتفاع کارت‌ها')
                        ->options(['equal_height' => 'برابر با بلندترین کارت همان ردیف', 'auto' => 'خودکار بر اساس محتوا'])
                        ->placeholder('پیش‌فرض فعلی'),
                    Forms\Components\Select::make('settings.incomplete_row_alignment')->label('تراز ردیف ناقص')
                        ->options(['start' => 'ابتدا', 'center' => 'وسط', 'end' => 'انتها'])
                        ->placeholder('پیش‌فرض فعلی'),
                    Forms\Components\TextInput::make('settings.gap')->label('فاصله بین کارت‌ها')
                        ->integer()->minValue(0)->maxValue(96)->suffix('px')->placeholder('پیش‌فرض فعلی'),
                    Forms\Components\TextInput::make('settings.card_padding')->label('فاصله داخلی کارت‌ها')
                        ->integer()->minValue(0)->maxValue(96)->suffix('px')->placeholder('پیش‌فرض فعلی'),
                ])
                ->columns(3)
                ->columnSpanFull(),
        ];
    }

    /** @return array<Component> */
    private function dynamicFields(bool $page): array
    {
        $visible = fn (Get $get): bool => $get('content.items_mode') === 'dynamic';
        $videoVisible = fn (Get $get): bool => $visible($get) && $get('content.dynamic_source') === 'videos';
        $otherVisible = fn (Get $get): bool => $visible($get) && $get('content.dynamic_source') !== 'videos';

        return [
            Forms\Components\Select::make('content.dynamic_source')
                ->label($page ? 'منبع داینامیک' : __('Dynamic source'))
                ->options($page
                    ? ['posts' => 'آخرین نوشته‌ها', 'projects' => 'آخرین پروژه‌ها', 'videos' => 'کتابخانه ویدئویی']
                    : ['posts' => __('Latest posts'), 'projects' => __('Latest projects'), 'videos' => __('Video library')])
                ->default('posts')
                ->live()
                ->dehydratedWhenHidden()
                ->afterStateUpdated(
                    fn (Set $set) => $set('dynamic_button_overrides', []),
                )
                ->required()
                ->visible($visible),
            Forms\Components\Select::make('content.video_category_id')->label('دسته‌بندی ویدئوها')
                ->options(fn (): array => VideoCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                ->placeholder('همه دسته‌بندی‌ها')->searchable()->exists('video_categories', 'id')->visible($videoVisible)->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('settings.video_limit')->label('تعداد ویدئوها')
                ->integer()->minValue(1)->maxValue(72)->default(6)->required()->visible($videoVisible)->dehydratedWhenHidden(),
            Forms\Components\Select::make('content.video_sort')->label('ترتیب ویدئوها')
                ->options(['newest' => 'جدیدترین', 'oldest' => 'قدیمی‌ترین', 'manual' => 'ترتیب دستی کتابخانه'])
                ->default('newest')->required()->visible($videoVisible)->dehydratedWhenHidden(),
            Forms\Components\Placeholder::make('video_publication_note')->label('انتشار عمومی')
                ->content('فقط ویدئوهای منتشرشده با زمان انتشار رسیده در کتابخانه فعال نمایش داده می‌شوند.')
                ->visible($videoVisible),
            Forms\Components\TextInput::make('settings.dynamic_rows')
                ->label($page ? 'تعداد ردیف' : __('Rows'))
                ->numeric()->minValue(1)->maxValue(6)->default(1)
                ->required()->visible($otherVisible)->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('settings.dynamic_columns')
                ->label($page ? 'ستون‌های درخواستی برای دریافت آیتم‌ها' : __('Requested columns for fetching items'))
                ->helperText('در نوشته‌ها و پروژه‌ها، همراه تعداد ردیف، تعداد آیتم‌های دریافتی را تعیین می‌کند. ستون‌های نمایشی را در چیدمان واکنش‌گرا تنظیم کنید.')
                ->numeric()->minValue(1)->maxValue(12)->default(3)
                ->required()->visible($visible)->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('settings.dynamic_grid_width')
                ->label($page ? 'عرض شبکه' : __('Grid width'))
                ->numeric()->minValue(240)->maxValue(2400)->default(1180)
                ->suffix('px')->required()->visible($visible)->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('settings.dynamic_item_width')
                ->label($page ? 'حداقل عرض هر آیتم' : __('Minimum item width'))
                ->helperText('حداقل عرض ترجیحی در حالت داینامیک؛ تعداد ستون‌های نمایشی در صورت نیاز کاهش می‌یابد.')
                ->numeric()->minValue(120)->maxValue(800)->default(280)
                ->suffix('px')->required()->visible($visible)->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('content.dynamic_button_label')
                ->label($page ? 'متن پیش‌فرض دکمه' : __('Default button label'))
                ->default('مشاهده بیشتر')
                ->maxLength(255)
                ->visible($otherVisible)->dehydratedWhenHidden(),
            Forms\Components\Repeater::make('content.dynamic_button_overrides')
                ->label($page ? 'متن دکمه اختصاصی' : __('Button label overrides'))
                ->cloneable()
                ->schema([
                    Forms\Components\Select::make('record_id')
                        ->label($page ? 'نوشته / پروژه' : __('Post / Project'))
                        ->options(fn (Get $get): array => $get('../../dynamic_source') === 'projects'
                            ? Project::query()->published()->latest('published_at')->pluck('title', 'id')->all()
                            : Post::query()->published()->latest('published_at')->pluck('title', 'id')->all())
                        ->searchable()
                        ->required(),
                    Forms\Components\TextInput::make('button_label')
                        ->label($page ? 'متن دکمه' : __('Button label'))
                        ->required()
                        ->maxLength(255),
                ])
                ->defaultItems(0)
                ->columns(2)
                ->columnSpanFull()
                ->collapsible()
                ->visible($otherVisible)->dehydratedWhenHidden(),
        ];
    }

    /** @return array<Component> */
    private function itemFields(bool $page): array
    {
        return [
            Forms\Components\Select::make('card_background')->label('پس‌زمینه کارت')
                ->options(['default' => 'پیش‌فرض', 'muted' => 'ملایم', 'dark' => 'تیره'])->default('default')
                ->visible(fn (Get $get): bool => $get('../../../settings.variant') === 'bento_grid' && FeatureGridDesignPresets::find($get('../../../settings.design_preset')) === null)
                ->dehydratedWhenHidden(),
            Forms\Components\Hidden::make('media_id'),
            Forms\Components\Select::make('media_type')->label($page ? 'نوع رسانه' : __('Media type'))
                ->options(['image' => 'تصویر', 'video' => 'ویدئو'])->default('image')->live()->required(),
            FeatureGridVideoPicker::make('video_id')
                ->visible(fn (Get $get): bool => $get('media_type') === 'video')->columnSpan(2),
            Forms\Components\Select::make('video_text_mode')->label('عنوان و توضیحات کارت')
                ->options(['dynamic' => 'داینامیک از ویدئو', 'custom' => 'سفارشی'])->default('dynamic')->live()
                ->visible(fn (Get $get): bool => $get('media_type') === 'video'),
            Forms\Components\TextInput::make('title')
                ->label($page ? 'عنوان' : __('Title'))
                ->required(fn (Get $get): bool => $get('media_type') !== 'video' || $get('video_text_mode') === 'custom')
                ->visible(fn (Get $get): bool => $get('media_type') !== 'video' || $get('video_text_mode') === 'custom')
                ->dehydratedWhenHidden()
                ->maxLength(255),
            self::iconsaxIconPicker('icon', $page ? 'آیکن' : __('Icon'))
                ->visible(fn (Get $get): bool => $get('media_type') !== 'video'),
            self::iconsaxIconSizeInput(label: $page ? 'اندازه آیکن' : __('Icon size'))
                ->hidden(fn (Get $get): bool => FeatureGridDesignPresets::find($get('../../../settings.design_preset')) !== null)
                ->dehydratedWhenHidden()
                ->visible(fn (Get $get): bool => $get('media_type') !== 'video'),
            Forms\Components\ViewField::make('image')
                ->label($page ? 'تصویر' : __('Image'))
                ->view('filament.forms.components.media-library-url-picker')
                ->viewData(fn (): array => ['images' => self::mediaLibraryImageItems(), 'sourceIdField' => 'media_id'])
                ->visible(fn (Get $get): bool => $get('media_type') !== 'video')
                ->dehydratedWhenHidden()
                ->helperText($page
                    ? 'تصویر اختیاری برای این ویژگی.'
                    : __('Optional image for this feature.'))
                ->columnSpanFull(),
            ...$this->imageSettingsFields($page),
            Forms\Components\RichEditor::make('description')
                ->label($page ? 'توضیحات' : __('Description'))
                ->visible(fn (Get $get): bool => $get('media_type') !== 'video' || $get('video_text_mode') === 'custom')
                ->dehydratedWhenHidden()
                ->columnSpanFull(),
            Forms\Components\TextInput::make('button_label')
                ->label($page ? 'متن دکمه' : __('Button label'))
                ->maxLength(255)
                ->required(fn (Get $get): bool => filled($get('action.type')))
                ->validationMessages([
                    'required' => 'برای مقصد دکمه، متن دکمه را وارد کنید.',
                ]),
            ActionPicker::make('action')
                ->label($page ? 'مقصد دکمه' : __('Button destination'))
                ->allowedTypes([
                    'custom_url',
                    'page',
                    'project',
                    'product',
                    'service',
                    'form',
                    'anchor',
                    'email',
                    'phone',
                ])
                ->columnSpanFull(),
        ];
    }

    /** @return array<Component> */
    private function imageSettingsFields(bool $page): array
    {
        return [
            Forms\Components\Section::make($page ? 'تنظیمات تصویر' : __('Image settings'))
                ->visible(fn (Get $get): bool => $get('media_type') !== 'video')
                ->dehydratedWhenHidden()
                ->schema([
                    Forms\Components\Grid::make(['default' => 1, 'xl' => 2])
                        ->schema([
                            Forms\Components\Section::make($page ? 'دسکتاپ' : __('Desktop'))
                                ->schema($this->imageDeviceFields('image', $page))
                                ->columns(6),
                            Forms\Components\Section::make($page ? 'موبایل' : __('Mobile'))
                                ->schema($this->imageDeviceFields('image_mobile', $page))
                                ->columns(6),
                        ]),
                ])
                ->collapsible()
                ->collapsed()
                ->columnSpanFull(),
        ];
    }

    /** @return array<Component> */
    private function imageDeviceFields(string $prefix, bool $page): array
    {
        return [
            Forms\Components\TextInput::make("{$prefix}_width_value")
                ->label($page ? 'عرض' : __('Width'))->numeric()->minValue(0)->columnSpan(2),
            Forms\Components\Select::make("{$prefix}_width_unit")
                ->label($page ? 'واحد عرض' : __('Width unit'))
                ->options(['%' => '%', 'px' => 'px'])->default('%'),
            Forms\Components\TextInput::make("{$prefix}_height_value")
                ->label($page ? 'ارتفاع' : __('Height'))->numeric()->minValue(0)->columnSpan(2),
            Forms\Components\Select::make("{$prefix}_height_unit")
                ->label($page ? 'واحد ارتفاع' : __('Height unit'))
                ->options(['%' => '%', 'px' => 'px'])->default('px'),
            Forms\Components\Select::make("{$prefix}_fit")
                ->label($page ? 'واکنش تصویر' : __('Image fit'))
                ->options($page
                    ? ['normal' => 'عادی', 'cover' => 'پوشش', 'contain' => 'کامل دیده شود']
                    : ['normal' => __('Normal'), 'cover' => __('Cover'), 'contain' => __('Contain')])
                ->default('normal')
                ->columnSpanFull(),
        ];
    }

    private function guardContext(string $context): void
    {
        if (! in_array($context, [HeroBlock::CONTEXT_PAGE, HeroBlock::CONTEXT_TEMPLATE], true)) {
            throw new InvalidArgumentException("Unsupported Feature Grid editor context [{$context}].");
        }
    }
}
