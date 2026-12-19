@php
    $pricing = app(\App\Services\ProductPricingService::class);
    $componentThumbnails = $quote['priceable']
        ? app(\App\Services\ProductMediaService::class)->featuredThumbnails(collect($quote['items'])->pluck('product_id'))
        : [];
    $quantityLabel = fn ($value) => \App\Support\PersianDate::digits(str_contains((string) $value, '.') ? rtrim(rtrim((string) $value, '0'), '.') : (string) $value);
@endphp
<div class="package-quote" data-package-priceable="{{ $quote['priceable'] ? 'true' : 'false' }}" data-package-quoted-quantity="{{ $quote['quantity'] }}">
    <div class="package-quote__heading"><h2><span class="commerce-step">۲</span>ریز مصالح محاسبه‌شده پکیج</h2>@if ($quote['priceable'])<span class="commerce-muted">{{ \App\Support\PersianDate::digits(count($quote['items'])) }} قلم کالا</span>@endif</div>
    @if (! $quote['priceable'])
        <div class="package-calculator__error" role="alert">
            <p><strong>امکان قیمت‌گذاری فراهم نیست</strong></p>
            <ul>@foreach ($quote['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @else
        <details class="package-quote__explanation">
            <summary><x-heroicon-o-information-circle aria-hidden="true" /><span>تفاوت مقدار مصرفی و مقدار قابل خرید چیست؟</span><x-heroicon-o-chevron-down aria-hidden="true" /></summary>
            <p>مقدار مصرفی از ترکیب پکیج به دست می‌آید. مقدار قابل خرید هر محصول پس از تجمیع، بر اساس گام فروش آن رو به بالا گرد می‌شود. مبلغ هر ردیف بر اساس مقدار قابل خرید است.</p>
        </details>
        <div class="package-calculator__table" tabindex="0" role="region" aria-label="فهرست مصالح موردنیاز">
            <table>
                <caption class="commerce-sr-only">مصالح موردنیاز برای {{ $quantityLabel($quote['quantity']) }} {{ $quote['unit'] }}</caption>
                <thead><tr><th scope="col">شرح قلم کالا</th><th scope="col">مقدار مصرفی</th><th scope="col">مقدار قابل خرید</th><th scope="col">مبلغ کل (تومان)</th></tr></thead>
                <tbody>@foreach ($quote['items'] as $item)
                    <tr>
                        <th scope="row"><div class="package-quote__product">@include('shop.partials.package-component-thumbnail', ['thumbnailUrl' => $componentThumbnails[$item['product_id']] ?? null])<div><strong>{{ $item['title'] }}</strong>@if ($item['sku'])<small><bdi>{{ $item['sku'] }}</bdi></small>@endif<small>قیمت واحد: {{ \App\Support\PersianDate::digits($pricing->formatAmount($item['unit_price'])) }} تومان / {{ $item['unit'] }}</small></div></div></th>
                        <td data-label="مقدار مصرفی"><span class="package-quote__consumed"><bdi>{{ $quantityLabel($item['consumed_quantity']) }}</bdi> {{ $item['unit'] }}</span></td>
                        <td data-label="مقدار قابل خرید"><div class="package-quote__buy-quantity"><strong><bdi>{{ $quantityLabel($item['purchasable_quantity']) }}</bdi> {{ $item['unit'] }}</strong><small>گام فروش: {{ $quantityLabel($item['quantity_step']) }} {{ $item['unit'] }}</small></div></td>
                        <td class="package-quote__line-total" data-label="مبلغ"><bdi>{{ \App\Support\PersianDate::digits($pricing->formatAmount($item['total'])) }}</bdi><small>تومان</small></td>
                    </tr>
                @endforeach</tbody>
            </table>
        </div>
        <p class="package-calculator__total">مبلغ کل پکیج <strong data-package-total="{{ $quote['total'] }}">{{ \App\Support\PersianDate::digits($pricing->formatAmount($quote['total'])) }} تومان</strong></p>
    @endif
</div>
