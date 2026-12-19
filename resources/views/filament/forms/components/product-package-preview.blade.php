@php
    $pricing = app(\App\Services\ProductPricingService::class);
    $digits = fn ($value) => \App\Support\PersianDate::digits((string) $value);
    $quantityLabel = fn ($value) => $digits(str_contains((string) $value, '.') ? rtrim(rtrim((string) $value, '0'), '.') : $value);
@endphp
<div class="min-w-0 space-y-3" style="max-width:100%" data-admin-package-preview data-priceable="{{ $quote['priceable'] ? 'true' : 'false' }}" aria-live="polite">
    @if (! $quote['priceable'])
        <div class="space-y-2 text-sm text-danger-600 dark:text-danger-400" role="alert">
            <p class="font-semibold">امکان قیمت‌گذاری فراهم نیست</p>
            <ul class="list-inside list-disc">
                @foreach ($quote['errors'] as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @else
        <p class="text-sm text-gray-500 dark:text-gray-400">محاسبه برای {{ $quantityLabel($quote['quantity']) }} {{ $quote['unit'] }}</p>
        <div class="overflow-x-auto rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10" tabindex="0" role="region" aria-label="جدول پیش‌نمایش محاسبه پکیج" style="max-width:100%">
            <x-filament-tables::table style="min-width:44rem">
                <caption class="sr-only">اجزای محاسبه‌شده پکیج و مبلغ نهایی</caption>
                <x-slot name="header">
                    @foreach (['نام محصول', 'واحد فروش', 'مقدار مصرفی', 'مقدار قابل خرید', 'قیمت واحد (تومان)', 'مبلغ کل (تومان)'] as $label)
                        <x-filament-tables::header-cell scope="col">{{ $label }}</x-filament-tables::header-cell>
                    @endforeach
                </x-slot>
                @foreach ($quote['items'] as $item)
                    <x-filament-tables::row>
                        <x-filament-tables::cell tag="th" scope="row">
                            <div class="px-3 py-2 text-sm font-medium text-gray-950 dark:text-white" style="min-width:12rem;max-width:24rem;white-space:normal;overflow-wrap:anywhere">{{ $item['title'] }}</div>
                        </x-filament-tables::cell>
                        @foreach ([$item['unit'], $quantityLabel($item['consumed_quantity']), $quantityLabel($item['purchasable_quantity']), $digits($pricing->formatAmount($item['unit_price'])), $digits($pricing->formatAmount($item['total']))] as $value)
                            <x-filament-tables::cell><div class="px-3 py-2 text-sm text-gray-700 dark:text-gray-200"><bdi>{{ $value }}</bdi></div></x-filament-tables::cell>
                        @endforeach
                    </x-filament-tables::row>
                @endforeach
            </x-filament-tables::table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-gray-50 px-3 py-3 text-sm font-semibold text-gray-950 dark:bg-white/5 dark:text-white">
            <span>مبلغ نهایی پکیج</span>
            <strong class="whitespace-nowrap" data-admin-package-total="{{ $quote['total'] }}"><bdi>{{ $digits($pricing->formatAmount($quote['total'])) }}</bdi> تومان</strong>
        </div>
        <p class="text-sm text-gray-500 dark:text-gray-400">مقدار قابل خرید پس از تجمیع مصرف و گردکردن رو به بالا مطابق گام فروش محاسبه می‌شود.</p>
    @endif
</div>
