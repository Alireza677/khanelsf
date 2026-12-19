@php
    $calculatorId = 'package-calculator-'.$product->id;
    $inputValue = is_scalar($packageQuantityInput ?? null) ? $packageQuantityInput : '';
@endphp
<section class="package-calculator" aria-labelledby="{{ $calculatorId }}-title" data-package-calculator
    @if (empty($isPreview)) data-quote-url="{{ route('shop.package-quote', $product->slug) }}" @endif>
    <h2 id="{{ $calculatorId }}-title">محاسبه مصالح و قیمت پکیج</h2>
    <p>واحد مبنا: <strong>{{ $product->sales_unit ?: 'مشخص نشده' }}</strong></p>
    <form method="get" action="{{ url()->current() }}" data-package-form>
        <label for="{{ $calculatorId }}-quantity">مقدار یا متراژ ({{ $product->sales_unit ?: 'واحد مبنا' }})</label>
        <div class="package-calculator__input-row">
            <input id="{{ $calculatorId }}-quantity" name="package_quantity" type="number" min="0.000001" step="0.000001"
                inputmode="decimal" value="{{ $inputValue }}" required aria-describedby="{{ $calculatorId }}-hint" data-package-quantity>
            <button type="submit" class="button">محاسبه قیمت</button>
        </div>
        <p id="{{ $calculatorId }}-hint" class="package-calculator__hint">با تغییر مقدار، قیمت مصالح دوباره محاسبه می‌شود.</p>
    </form>
    <p role="status" aria-live="polite" data-package-status></p>
    <div data-package-result aria-live="polite" aria-atomic="true">@include('shop.partials.package-quote', ['quote' => $packageQuote])</div>
    <p class="package-calculator__hint">این پکیج فعلاً فقط برای محاسبه مصالح و قیمت است؛ خرید مستقیم فعال نیست.</p>
</section>
