<details class="king-cart__components" @if ($initiallyOpen) open @endif>
    <summary><span>جزئیات اقلام پکیج <small>({{ \App\Support\PersianDate::digits(count($snapshot['items'])) }} قلم)</small></span><x-heroicon-o-chevron-down aria-hidden="true" /></summary>
    <div class="king-cart__component-list">
        @foreach ($snapshot['items'] as $component)
            <div class="king-cart__component">
                <div class="king-cart__component-heading">@include('shop.partials.package-component-thumbnail', ['thumbnailUrl' => $componentThumbnails[$component['product_id']] ?? null])<strong>{{ $component['title'] }}</strong></div>
                <div><span>قابل خرید: <b>{{ $cartQuantityLabel($component['purchasable_quantity']) }} {{ $component['unit'] }}</b></span><strong>{{ \App\Support\PersianDate::digits($pricing->formatAmount($component['total'])) }} <small>تومان</small></strong></div>
                <p>مصرف: {{ $cartQuantityLabel($component['consumed_quantity']) }} {{ $component['unit'] }} · گام فروش: {{ $cartQuantityLabel($component['quantity_step']) }} {{ $component['unit'] }}</p>
                <p>قیمت واحد: {{ \App\Support\PersianDate::digits($pricing->formatAmount($component['unit_price'])) }} تومان / {{ $component['unit'] }}@if ($component['sku']) · <bdi>{{ $component['sku'] }}</bdi>@endif</p>
            </div>
        @endforeach
        <details class="king-cart__composition"><summary>ترکیب پکیج و ضرایب مصرف</summary><ul>@foreach ($snapshot['composition'] as $edge)<li>{{ $edge['package_title'] }} ← {{ $edge['component_title'] }}: <bdi>{{ $cartQuantityLabel($edge['consumption']) }}</bdi> {{ $edge['unit'] }}</li>@endforeach</ul></details>
    </div>
</details>
