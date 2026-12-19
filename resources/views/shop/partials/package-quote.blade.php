@php
    $pricing = app(\App\Services\ProductPricingService::class);
    $quantityLabel = fn ($value) => \App\Support\PersianDate::digits(str_contains((string) $value, '.') ? rtrim(rtrim((string) $value, '0'), '.') : (string) $value);
@endphp
<div class="package-quote" data-package-priceable="{{ $quote['priceable'] ? 'true' : 'false' }}">
    @if (! $quote['priceable'])
        <div class="package-calculator__error" role="alert">
            <p><strong>امکان قیمت‌گذاری فراهم نیست</strong></p>
            <ul>@foreach ($quote['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @else
        <p class="package-calculator__status">مقدار و قیمت مصالح بر اساس قیمت جاری فروشگاه محاسبه شد.</p>
        <p class="package-calculator__table-hint">برای دیدن همه ستون‌ها، جدول را افقی جابه‌جا کنید.</p>
        <div class="package-calculator__table" tabindex="0" role="region" aria-label="فهرست مصالح موردنیاز؛ قابل جابه‌جایی افقی">
            <table>
                <caption>مصالح موردنیاز برای {{ $quantityLabel($quote['quantity']) }} {{ $quote['unit'] }}</caption>
                <thead><tr><th scope="col">محصول</th><th scope="col">واحد</th><th scope="col">مصرف</th><th scope="col">مقدار قابل خرید</th><th scope="col">قیمت واحد (تومان)</th><th scope="col">مبلغ (تومان)</th></tr></thead>
                <tbody>@foreach ($quote['items'] as $item)
                    <tr><th scope="row">{{ $item['title'] }}</th><td>{{ $item['unit'] }}</td>
                        <td><bdi>{{ $quantityLabel($item['consumed_quantity']) }}</bdi></td><td><bdi>{{ $quantityLabel($item['purchasable_quantity']) }}</bdi></td>
                        <td><bdi>{{ $pricing->formatAmount($item['unit_price']) }}</bdi></td><td><bdi>{{ $pricing->formatAmount($item['total']) }}</bdi></td></tr>
                @endforeach</tbody>
            </table>
        </div>
        <p class="package-calculator__total">مبلغ کل پکیج <strong data-package-total="{{ $quote['total'] }}">{{ $pricing->formatAmount($quote['total']) }} تومان</strong></p>
        <p class="package-calculator__hint">مقدار قابل خرید هر محصول پس از تجمیع، بر اساس گام فروش آن رو به بالا گرد می‌شود.</p>
    @endif
</div>
