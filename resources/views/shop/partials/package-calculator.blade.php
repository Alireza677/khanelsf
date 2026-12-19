@php
    $calculatorId = 'package-calculator-'.$product->id;
    $inputValue = is_scalar($packageQuantityInput ?? null) ? $packageQuantityInput : '';
    $calculatorPricing = app(\App\Services\ProductPricingService::class);
@endphp
<section class="package-calculator" aria-labelledby="{{ $calculatorId }}-title" data-package-calculator
    @if (empty($isPreview)) data-quote-url="{{ route('shop.package-quote', $product->slug) }}" @endif>
    @if (isset($errors))
        @error('cart') <p class="form-error" role="alert">{{ $message }}</p> @enderror
        @error('quantity') <p class="form-error" role="alert">{{ $message }}</p> @enderror
    @endif
    <form class="package-calculator__controls" method="get" action="{{ url()->current() }}" data-package-form>
        <h2 id="{{ $calculatorId }}-title"><span class="commerce-step">۱</span><label for="{{ $calculatorId }}-quantity">مقدار مورد نیاز را وارد کنید</label></h2>
        <p id="{{ $calculatorId }}-hint" class="commerce-muted">با تغییر مقدار، مصالح مورد نیاز و قیمت جاری آن‌ها محاسبه می‌شود.</p>
        <div class="package-calculator__presets" aria-label="مقادیر پیشنهادی">
            @foreach (['5', '12', '25', '50'] as $preset)
                <button type="button" data-package-preset="{{ $preset }}" aria-pressed="{{ (string) $inputValue === $preset ? 'true' : 'false' }}">{{ \App\Support\PersianDate::digits($preset) }}</button>
            @endforeach
        </div>
        <div class="package-calculator__entry">
            <div class="commerce-stepper commerce-stepper--large" data-quantity-stepper>
                <button type="button" data-quantity-change="-1" aria-label="کاهش مقدار">−</button>
                <input id="{{ $calculatorId }}-quantity" name="package_quantity" type="number" min="0.000001" step="0.000001" inputmode="decimal" value="{{ $inputValue }}" required aria-describedby="{{ $calculatorId }}-hint" data-package-quantity>
                <span>{{ $product->sales_unit ?: 'واحد مبنا' }}</span>
                <button type="button" data-quantity-change="1" aria-label="افزایش مقدار">+</button>
            </div>
            <button type="submit" class="commerce-recalculate">محاسبه قیمت <x-heroicon-o-arrow-path aria-hidden="true" /></button>
        </div>
    </form>
    <p class="package-calculator__live-status" role="status" aria-live="polite" data-package-status></p>
    <div data-package-result aria-live="polite" aria-atomic="true">@include('shop.partials.package-quote', ['quote' => $packageQuote])</div>
    @if (empty($isPreview) && $product->has_stock && $product->stock_status === 'in_stock')
        <form class="commerce-purchase" method="post" action="{{ route('cart.add', $product) }}" data-package-purchase data-commerce-dock>
            @csrf
            <input type="hidden" name="quantity" value="{{ $packageQuote['quantity'] }}" data-package-purchase-quantity>
            <div class="commerce-purchase__amount"><span>قیمت نهایی پکیج <span data-package-display-quantity>{{ \App\Support\PersianDate::digits($inputValue) }}</span> {{ $product->sales_unit }}</span>
                <strong data-package-display-total>@if ($packageQuote['priceable']){{ \App\Support\PersianDate::digits($calculatorPricing->formatAmount($packageQuote['total'])) }} <small>تومان</small>@else<span class="commerce-purchase__pending">قیمت در دسترس نیست</span>@endif</strong>
            </div>
            <div class="commerce-purchase__action"><button type="submit" data-package-add @disabled(! $packageQuote['priceable'])><x-heroicon-o-plus aria-hidden="true" />افزودن پکیج به سبد خرید</button><small>امکان تغییر مقدار در سبد خرید</small></div>
        </form>
    @elseif (! empty($isPreview))
        <p class="commerce-muted">افزودن به سبد خرید در پیش‌نمایش غیرفعال است.</p>
    @else
        <p class="commerce-muted">این پکیج در حال حاضر موجود نیست.</p>
    @endif
</section>
