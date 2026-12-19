<?php

namespace App\Filament\Support;

use App\Models\Product;
use App\Services\PackageCompositionService;
use App\Services\PackagePricingService;
use Filament\Forms;
use Illuminate\Validation\ValidationException;

final class ProductPackageEditor
{
    public static function tab(): Forms\Components\Tabs\Tab
    {
        return Forms\Components\Tabs\Tab::make('ترکیب پکیج')
            ->visible(fn (Forms\Get $get) => $get('product_type') === 'package')
            ->schema([
                Forms\Components\Placeholder::make('package_help')->hiddenLabel()
                    ->content('ضریب، مقدار جزء در واحد فروش خودش برای یک واحد مبنای پکیج است. قیمت و تخفیف پکیج از اجزای خرد محاسبه می‌شوند.'),
                Forms\Components\Repeater::make('package_items')->label('اجزای پکیج')->dehydrated(false)
                    ->afterStateHydrated(fn (Forms\Set $set, ?Product $record) => $set('package_items', $record?->packageItems()->get()->toArray() ?? []))
                    ->schema([
                        Forms\Components\Select::make('component_product_id')->label('محصول یا پکیج فرعی')->required()->searchable()->live()
                            ->getSearchResultsUsing(fn (string $search, ?Product $record) => Product::query()
                                ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                                ->where(fn ($q) => $q->where('title', 'like', '%'.$search.'%')->orWhere('sku', 'like', '%'.$search.'%'))
                                ->orderBy('title')->limit(40)->get()->mapWithKeys(fn (Product $p) => [$p->id => self::label($p)])->all())
                            ->getOptionLabelUsing(fn ($value) => ($p = self::component($value)) ? self::label($p) : null)
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                        Forms\Components\Placeholder::make('component_unit')->label('واحد فروش جزء')
                            ->content(fn (Forms\Get $get) => self::component($get('component_product_id'))?->sales_unit ?: 'واحد فروش مشخص نشده است'),
                        Forms\Components\TextInput::make('consumption')->label('ضریب مصرف')->required()->numeric()->minValue(0.000001)->step('0.000001')->live(onBlur: true),
                    ])->columns(3)->defaultItems(0)->maxItems(100)->reorderable()->addActionLabel('افزودن جزء'),
                Forms\Components\TextInput::make('package_preview_quantity')->label('مقدار آزمایشی پیش‌نمایش')
                    ->default('1')->live(onBlur: true)->dehydrated(false),
                Forms\Components\Placeholder::make('package_preview')->label('پیش‌نمایش محاسبه')
                    ->columnSpanFull()
                    ->content(function (Forms\Get $get, ?Product $record) {
                        $product = $record ? clone $record : new Product;
                        $product->fill(['product_type' => 'package', 'title' => $get('title') ?: 'پکیج',
                            'sales_unit' => $get('sales_unit'), 'quantity_step' => $get('quantity_step') ?? '1']);

                        return view('filament.forms.components.product-package-preview', ['quote' => app(PackagePricingService::class)->quote(
                            $product, $get('package_preview_quantity') ?? '1', array_values($get('package_items') ?? []),
                        )]);
                    }),
            ]);
    }

    public static function sync(Product $product, array $state): void
    {
        if (! $product->isPackage() || ! array_key_exists('package_items', $state)) {
            return;
        }
        try {
            app(PackageCompositionService::class)->sync($product, array_values($state['package_items'] ?? []));
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['data.package_items' => collect($exception->errors())->flatten()->all()]);
        }
    }

    private static function label(Product $product): string
    {
        return $product->title.' — '.($product->sku ?: '#'.$product->id).($product->isPackage() ? ' (پکیج)' : '');
    }

    private static function component(mixed $id): ?Product
    {
        return is_scalar($id) && ctype_digit((string) $id) ? Product::find($id) : null;
    }
}
