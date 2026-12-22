<?php

namespace App\CMS\Blocks\ContentTabs;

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
use Filament\Forms\Set;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class ContentTabsBlock extends AbstractBlock implements BlockNormalizer
{
    use UsesIconsaxIconPicker;
    use UsesMediaLibraryImages;

    public function __construct(private readonly ContentTabsDataNormalizer $normalizer) {}

    public function key(): string
    {
        return 'content_tabs';
    }

    public function label(): string
    {
        return 'محتوای تب‌بندی‌شده';
    }

    public function icon(): ?string
    {
        return 'heroicon-o-rectangle-stack';
    }

    public function version(): int
    {
        return ContentTabsDataNormalizer::SCHEMA_VERSION;
    }

    public function templateTargets(): ?array
    {
        return array_values(array_diff(array_keys(Template::TYPES), ['site_header', 'site_footer']));
    }

    public function templates(): array
    {
        return [
            'editorial_industrial' => new BlockTemplate('editorial_industrial', 'Editorial Industrial', 'editorial.block'),
            'default' => new BlockTemplate('default', 'پیش‌فرض', 'partials.blocks.content_tabs'),
            'steps' => new BlockTemplate('steps', 'مراحل', 'partials.blocks.content_tabs'),
        ];
    }

    public function defaultTemplate(): string
    {
        return 'default';
    }

    public function capabilities(): array
    {
        return ['static_items', 'item_actions', 'media_reference', 'interactive_tabs', 'section_layout'];
    }

    public static function designPresets(): array
    {
        return ['interactive_split_tabs' => [
            'name_fa' => 'تب‌های تعاملی دو ستونی', 'name_en' => 'Interactive Split Tabs',
            'description' => 'فهرست شماره‌دار در ستون آغازین و پنل محتوای فعال در سمت مقابل.',
            'preview' => 'assets/design-presets/content-tabs/interactive_split_tabs.png',
        ]];
    }

    public function normalize(array $data): array
    {
        return $this->normalizer->normalize($data);
    }

    public function filamentSchema(string $context): array
    {
        if (! in_array($context, [HeroBlock::CONTEXT_PAGE, HeroBlock::CONTEXT_TEMPLATE], true)) {
            throw new InvalidArgumentException("Unsupported Content Tabs editor context [{$context}].");
        }

        return [
            Forms\Components\Hidden::make('block_id'),
            Forms\Components\Hidden::make('schema_version')->default($this->version()),
            Forms\Components\Radio::make('settings.design_preset')->label('طرح آماده')
                ->view('filament.forms.components.design-preset-options')
                ->viewData(['designPresets' => self::designPresets(), 'pickerLabel' => 'طرح آماده Content Tabs'])
                ->options(['' => 'حفظ ظاهر قبلی', ...array_map(fn (array $preset): string => $preset['name_fa'], self::designPresets())])
                ->afterStateHydrated(fn (Forms\Components\Radio $component, mixed $state) => $component->state($state ?? ''))
                ->nullable()->in(['', 'interactive_split_tabs'])->live()->columnSpanFull(),
            Forms\Components\Select::make('template')->label('قالب نمایشی')
                ->options(['default' => 'پیش‌فرض', 'steps' => 'مراحل'])->default('default')->required()
                ->hidden(fn (Get $get): bool => $get('settings.design_preset') === 'interactive_split_tabs')->dehydratedWhenHidden(),
            Forms\Components\TextInput::make('content.eyebrow')->label('ابر‌تیتر')->maxLength(255),
            Forms\Components\TextInput::make('content.title')->label('عنوان بخش')->required()->maxLength(255),
            Forms\Components\RichEditor::make('content.description')->label('توضیحات بخش')->columnSpanFull(),
            Forms\Components\Repeater::make('content.items')->label('تب‌ها')
                ->schema([
                    Forms\Components\Hidden::make('id')->default(fn (): string => (string) Str::ulid()),
                    Forms\Components\TextInput::make('title')->label('عنوان تب')->required()->maxLength(255)->live(onBlur: true),
                    Forms\Components\TextInput::make('badge')->label('برچسب کوتاه')->maxLength(255),
                    self::iconsaxIconPicker('icon', 'آیکن'),
                    Forms\Components\TextInput::make('panel_title')->label('عنوان پنل')->maxLength(255),
                    Forms\Components\RichEditor::make('description')->label('توضیحات پنل')->columnSpanFull(),
                    Forms\Components\Textarea::make('highlight')->label('متن برجسته')->rows(2)->columnSpanFull(),
                    Forms\Components\ViewField::make('media_id')->label('تصویر یا دیاگرام')
                        ->view('filament.forms.components.media-library-picker')
                        ->viewData(fn (): array => ['images' => self::mediaLibraryImageItems()])->columnSpanFull(),
                    Forms\Components\TextInput::make('button.label')->label('عنوان دکمه اصلی')->maxLength(255)
                        ->required(fn (Get $get): bool => filled($get('button.action.type'))),
                    ActionPicker::make('button.action')->label('مقصد دکمه اصلی')->columnSpanFull(),
                    Forms\Components\TextInput::make('secondary_button.label')->label('عنوان دکمه ثانویه')->maxLength(255)
                        ->required(fn (Get $get): bool => filled($get('secondary_button.action.type'))),
                    ActionPicker::make('secondary_button.action')->label('مقصد دکمه ثانویه')->columnSpanFull(),
                ])
                ->itemLabel(fn (array $state): string => $state['title'] ?? 'تب جدید')
                ->defaultItems(0)->reorderable()->collapsible()->columns(2)->columnSpanFull()
                ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                    $items = is_array($state) ? array_filter($state, 'is_array') : [];
                    $ids = array_column($items, 'id');
                    if (! in_array($get('settings.default_item_id'), $ids, true)) {
                        $set('settings.default_item_id', $ids[0] ?? null);
                    }
                }),
            HeadingLevel::field(),
            Forms\Components\Select::make('settings.default_item_id')->label('تب فعال پیش‌فرض')
                ->options(function (Get $get): array {
                    $items = $get('content.items');
                    $options = [];
                    foreach (is_array($items) ? $items : [] as $item) {
                        if (is_array($item) && filled($item['id'] ?? null)) {
                            $options[$item['id']] = $item['title'] ?? 'تب بدون عنوان';
                        }
                    }

                    return $options;
                })->placeholder('اولین تب')->helperText('پس از حذف تب انتخاب‌شده، اولین تب فعال می‌شود.'),
            Forms\Components\Select::make('settings.image_position')->label('موقعیت تصویر')
                ->options(['start' => 'ابتدای محتوا', 'end' => 'انتهای محتوا'])->default('end')
                ->hidden(fn (Get $get): bool => $get('settings.design_preset') === 'interactive_split_tabs')->dehydratedWhenHidden(),
            Forms\Components\Select::make('settings.section_background')->label('پس‌زمینه بخش')
                ->options(['default' => 'پیش‌فرض', 'muted' => 'ملایم', 'dark' => 'تیره'])->default('default'),
        ];
    }
}
