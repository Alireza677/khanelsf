<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Services\PackagePricingService;
use App\Services\ProductActionCenter as Checker;
use App\Services\ProductAvailabilityService;
use App\Services\ProductPriceFreshness;
use App\Services\ProductPricingService;
use App\Support\PersianDate;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class ProductActionCenter extends Widget implements HasActions, HasForms
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected static string $view = 'filament.widgets.product-action-center';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public string $search = '';

    public string $severity = 'all';

    #[Locked]
    public array $expanded = [];

    #[Locked]
    public array $limits = [];

    #[Locked]
    public ?array $priceVersion = null;

    public static function canView(): bool
    {
        return Checker::canView();
    }

    #[Computed]
    public function snapshot(): array
    {
        abort_unless(static::canView(), 403);

        return app(Checker::class)->snapshot(ProductResource::getEloquentQuery(), $this->search);
    }

    public function toggleGroup(string $group): void
    {
        abort_unless(static::canView() && isset(Checker::GROUPS[$group]), 403);
        if (in_array($group, $this->expanded, true)) {
            $this->expanded = array_values(array_diff($this->expanded, [$group]));
        } else {
            $this->expanded[] = $group;
        }
    }

    public function toggleAll(): void
    {
        $keys = array_keys($this->visibleGroups());
        $this->expanded = array_diff($keys, $this->expanded) === [] ? [] : $keys;
    }

    public function loadMore(string $group): void
    {
        abort_unless(static::canView() && isset(Checker::GROUPS[$group]), 403);
        $this->limits[$group] = min(count($this->snapshot['groups'][$group]), ($this->limits[$group] ?? 20) + 20);
    }

    public function updatedSearch(): void
    {
        $this->limits = [];
    }

    public function visibleGroups(): array
    {
        return array_filter(Checker::GROUPS, fn ($group, $key) => $this->snapshot['groups'][$key] !== []
            && ($this->severity === 'all' || $group['severity'] === $this->severity), ARRAY_FILTER_USE_BOTH);
    }

    private function editableProduct(int $id): Product
    {
        abort_unless(static::canView(), 403);
        $product = ProductResource::getEloquentQuery()->findOrFail($id);
        abort_unless(ProductResource::canView($product) && ProductResource::canEdit($product) && ! $product->isPackage(), 403);

        return $product;
    }

    public function quickPriceAction(): Action
    {
        return Action::make('quickPrice')->label('ثبت / به‌روزرسانی قیمت')
            ->modalHeading('ثبت و تأیید سریع قیمت')->modalSubmitActionLabel('ذخیره قیمت')
            ->modalDescription('قیمت و سابقه واقعی محصول ذخیره می‌شود. برای رفع مشکل پکیج، همه اجزای مشکل‌دار باید اصلاح شوند.')
            ->fillForm(function (array $arguments): array {
                $product = $this->editableProduct((int) ($arguments['product'] ?? 0));
                $this->priceVersion = ['id' => $product->id, 'price' => $product->price, 'sale_price' => $product->sale_price];

                return ['price' => $product->price, 'sale_price' => $product->sale_price, 'verify' => true];
            })
            ->form([
                TextInput::make('price')->label('قیمت اصلی')->required()->numeric()->minValue(0.01)
                    ->maxValue(ProductPricingService::MAX_AMOUNT)->step('0.01')->suffix('تومان'),
                TextInput::make('sale_price')->label('قیمت فروش ویژه')->numeric()->minValue(0.01)
                    ->lt('price')->maxValue(ProductPricingService::MAX_AMOUNT)->step('0.01')->suffix('تومان'),
                Toggle::make('verify')->label('به‌روز بودن قیمت را پس از ذخیره تأیید می‌کنم')->default(true),
            ])
            ->action(function (array $arguments, array $data): void {
                $product = $this->editableProduct((int) ($arguments['product'] ?? 0));
                try {
                    DB::transaction(function () use ($product, $data): void {
                        $current = Product::query()->lockForUpdate()->findOrFail($product->id);
                        abort_unless(ProductResource::canView($current) && ProductResource::canEdit($current) && ! $current->isPackage(), 403);
                        if ($this->priceVersion !== ['id' => $current->id, 'price' => $current->price, 'sale_price' => $current->sale_price]) {
                            throw ValidationException::withMessages(['price' => 'قیمت هم‌زمان تغییر کرده است؛ فرم را ببندید و دوباره باز کنید.']);
                        }
                        $pricing = app(ProductPricingService::class);
                        try {
                            $current->price = $pricing->amount($data['price']);
                            $current->sale_price = filled($data['sale_price'] ?? null) ? $pricing->amount($data['sale_price']) : null;
                        } catch (\InvalidArgumentException $exception) {
                            throw ValidationException::withMessages(['price' => $exception->getMessage()]);
                        }
                        $current->priceChangeSource = 'manual';
                        $current->priceChangeActorId = auth()->id();
                        if (! $current->save()) {
                            throw ValidationException::withMessages(['price' => 'قیمت ذخیره نشد؛ دوباره تلاش کنید.']);
                        }
                        if ($data['verify'] ?? false) {
                            app(ProductPriceFreshness::class)->verify($current, auth()->user());
                        }
                    });
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(
                        fn ($messages, $field) => [$this->getMountedActionForm()->getStatePath().'.'.$field => $messages],
                    )->all());
                }
                $this->priceVersion = null;
                unset($this->snapshot);
            });
    }

    private function present(Product $product): array
    {
        $price = null;
        if (! $product->isPackage()) {
            try {
                $pricing = app(ProductPricingService::class);
                $price = $pricing->formatAmount($pricing->exactPrice($product)).' تومان';
            } catch (\InvalidArgumentException) {
                $price = 'قیمت نامعتبر';
            }
        }

        return [
            'id' => $product->id, 'title' => $product->title, 'sku' => $product->sku,
            'price' => $price, 'changed_at' => PersianDate::dateTime($product->price_changed_at),
            'verified_at' => PersianDate::dateTime($product->price_verified_at),
            'can_price' => ! $product->isPackage() && ProductResource::canEdit($product),
            'edit_url' => ProductResource::canEdit($product) ? ProductResource::getUrl('edit', ['record' => $product]) : null,
        ];
    }

    protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);
        $groups = $this->visibleGroups();
        $ids = [];
        foreach ($groups as $key => $group) {
            if (in_array($key, $this->expanded, true)) {
                $ids = array_merge($ids, array_slice($this->snapshot['groups'][$key], 0, $this->limits[$key] ?? 20));
            }
        }
        $products = $ids === [] ? collect() : ProductResource::getEloquentQuery()->select(Checker::COLUMNS)
            ->with('category:id,price_validity_days')->whereIntegerInRaw('id', array_unique($ids))->get()->keyBy('id');
        $inspections = app(PackagePricingService::class)->inspectMany($products->filter->isPackage());
        $rows = [];
        foreach ($groups as $key => &$group) {
            $group['count'] = count($this->snapshot['groups'][$key]);
            $group['url'] = ProductResource::getUrl('index', [
                'tableFilters' => ['action_center' => ['value' => $key]],
                'tableSearch' => mb_substr($this->search, 0, 100),
            ]);
            if (! in_array($key, $this->expanded, true)) {
                continue;
            }
            foreach (array_slice($this->snapshot['groups'][$key], 0, $this->limits[$key] ?? 20) as $id) {
                $product = $products->get($id);
                if (! $product || ! ProductResource::canView($product)) {
                    continue;
                }
                $row = $this->present($product);
                $row['components'] = [];
                $row['reasons'] = match ($key) {
                    'invalid_price' => [app(ProductPricingService::class)->hasValidPrice($product)
                        ? 'قیمت ثبت‌شده تأیید نشده است؛ طبق تنظیمات فروشگاه امکان خرید ندارد.'
                        : 'قیمت مثبت و معتبر ثبت نشده است.'],
                    'stale_price' => ['دوره اعتبار قیمت به پایان رسیده یا تاریخ معتبر قیمت ثبت نشده است.'],
                    'unpublished_product' => array_values(array_intersect_key(app(ProductAvailabilityService::class)->publicationAndStockIssues($product), ['unpublished' => true, 'scheduled' => true])),
                    default => array_values($inspections[$id]['issues'] ?? []),
                };
                if ($product->isPackage()) {
                    $inspection = $inspections[$id];
                    $hiddenComponent = collect($inspection['components'])->contains(fn ($component) => ! ProductResource::canView($component['product']));
                    foreach ($inspection['components'] as $component) {
                        if (! ProductResource::canView($component['product'])) {
                            continue;
                        }
                        if ($hiddenComponent && $component['product']->isPackage() && isset($component['issues']['composition'])) {
                            $component['issues']['composition'] = 'ترکیب این جزء قابل خرید نیست.';
                        }
                        $row['components'][] = [...$this->present($component['product']), 'reasons' => array_values($component['issues'])];
                    }
                    $row['reasons'] = array_merge($row['reasons'], $hiddenComponent ? ['بخشی از اجزای مشکل‌دار خارج از دسترسی شما هستند.'] : $inspection['quote']['errors']);
                }
                $rows[$key][] = $row;
            }
        }

        return ['groups' => $groups, 'rows' => $rows, 'counts' => $this->snapshot['counts']];
    }
}
