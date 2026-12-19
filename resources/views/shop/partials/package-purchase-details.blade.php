@php
    $snapshotPricing = app(\App\Services\ProductPricingService::class);
    $decimalLabel = fn ($value) => str_contains((string) $value, '.') ? rtrim(rtrim((string) $value, '0'), '.') : (string) $value;
@endphp
<details class="package-purchase-details" open>
    <summary>جزئیات پکیج: <bdi>{{ $decimalLabel($snapshot['quantity']) }}</bdi> {{ $snapshot['unit'] }}</summary>
    <ul>
        @foreach ($snapshot['items'] as $component)
            <li>
                <strong>{{ $component['title'] }}</strong>
                @if ($component['sku']) <small><bdi>{{ $component['sku'] }}</bdi></small> @endif
                <span>مصرف: <bdi>{{ $decimalLabel($component['consumed_quantity']) }}</bdi> {{ $component['unit'] }}</span>
                <span>خرید: <bdi>{{ $decimalLabel($component['purchasable_quantity']) }}</bdi> {{ $component['unit'] }} (گام {{ $decimalLabel($component['quantity_step']) }})</span>
                <span>قیمت واحد: {{ $snapshotPricing->formatAmount($component['unit_price']) }} تومان</span>
                <span>مبلغ: {{ $snapshotPricing->formatAmount($component['total']) }} تومان</span>
            </li>
        @endforeach
    </ul>
    <details>
        <summary>ضرایب ترکیب برای یک واحد هر پکیج</summary>
        <ul>@foreach ($snapshot['composition'] as $edge)
            <li>{{ $edge['package_title'] }} ← {{ $edge['component_title'] }}: <bdi>{{ $decimalLabel($edge['consumption']) }}</bdi> {{ $edge['unit'] }}</li>
        @endforeach</ul>
    </details>
</details>
