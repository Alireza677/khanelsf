<div class="pac-row">
    <div class="pac-product">
        <h4>{{ $item['title'] }}</h4>
        <p class="pac-sku">کد کالا: <bdi>{{ $item['sku'] ?: 'ثبت نشده' }}</bdi></p>
        <ul class="pac-reasons">
            @foreach ($item['reasons'] as $reason)<li>{{ $reason }}</li>@endforeach
        </ul>
    </div>
    <dl class="pac-price">
        @if ($item['price'] !== null)
            <div><dt>قیمت فعلی</dt><dd><bdi>{{ $item['price'] }}</bdi></dd></div>
            <div><dt>آخرین تغییر قیمت</dt><dd>{{ $item['changed_at'] ?? 'ثبت نشده' }}</dd></div>
            <div><dt>آخرین تأیید قیمت</dt><dd>{{ $item['verified_at'] ?? 'تأیید نشده' }}</dd></div>
        @endif
    </dl>
    <div class="pac-item-actions">
        @if ($item['can_price'])
            <x-filament::button size="xs" icon="heroicon-o-currency-dollar"
                wire:click="mountAction('quickPrice', { product: {{ $item['id'] }} })" wire:loading.attr="disabled">ثبت / به‌روزرسانی قیمت</x-filament::button>
        @endif
        @if ($item['edit_url'])
            <x-filament::button size="xs" color="gray" icon="heroicon-o-pencil-square" tag="a" :href="$item['edit_url']">ویرایش محصول</x-filament::button>
        @endif
    </div>
</div>
