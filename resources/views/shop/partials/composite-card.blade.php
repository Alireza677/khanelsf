@php
    $isPackage = $product->isPackage();
    $quote = $quotes[$product->id] ?? null;
    $image = $product->featuredImageUrl('thumb');
    $quantity = $isPackage ? null : $commerce->directQuantity($product);
    $productUrl = route('shop.show', $product->slug);
    if ($isPackage && $quote && $quote['priceable']) $productUrl .= '?'.http_build_query(['package_quantity' => $quote['quantity']]);
@endphp
<article @class(['cc-card', 'cc-card--package' => $isPackage])>
    <a class="cc-card-image" href="{{ $productUrl }}">
        @if ($image)<img src="{{ $image }}" alt="{{ $product->title }}" loading="lazy" width="360" height="240">
        @else<x-heroicon-o-cube class="cc-placeholder" aria-hidden="true" /><span class="sr-only">تصویر محصول موجود نیست</span>@endif
        @unless ($isPackage)<span class="cc-stock">{{ $product->has_stock && $product->stock_status === 'in_stock' ? 'موجود' : 'ناموجود' }}</span>@endunless
    </a>
    <div class="cc-card-body">
        <small>{{ $product->category?->name }}</small><h3><a href="{{ $productUrl }}">{{ $product->title }}</a></h3>
        @if ($isPackage)
            @if ($product->excerpt)<p class="cc-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($product->excerpt), 160) }}</p>@endif
            <div class="cc-package-meta"><span>{{ $digits($product->package_items_count) }} قلم در ترکیب</span><span>{{ $product->sales_unit ?: 'واحد مبنا نامشخص' }}</span></div>
            <div class="cc-card-price" data-cc-estimate aria-live="polite">
                @if ($quote && $quote['priceable'])<small>برآورد {{ $digits($area) }} {{ $unit }}</small><strong>{{ $pricing->formatAmount($quote['total']) }} تومان</strong>
                @elseif ($quote)<span class="cc-error">برآورد در دسترس نیست: {{ $quote['errors'][0] ?? 'ترکیب نیازمند بررسی است.' }}</span>
                @elseif ($area !== '' && ! $areaError)<span>این پکیج با واحد انتخاب‌شده سازگار نیست.</span>
                @else<span>برای برآورد، مقدار و واحد پروژه را وارد کنید.</span>@endif
            </div>
            <a class="cc-button" href="{{ $productUrl }}">محاسبه قیمت و خرید <x-heroicon-o-arrow-long-left aria-hidden="true" /></a>
        @else
            <div class="cc-card-price"><small>واحد فروش: {{ $product->sales_unit ?: 'ثبت نشده' }}</small><strong>@include('shop.partials.price', ['product' => $product])</strong></div>
            @if ($quantity !== null && empty($context['isPreview']))
                <form action="{{ route('cart.add', $product) }}" method="post" class="cc-add">@csrf<input type="hidden" name="quantity" value="{{ $quantity }}"><button type="submit" class="cc-button">+ افزودن به سبد @if ($quantity > 1)({{ $digits($quantity) }})@endif</button></form>
            @else<a class="cc-button" href="{{ $productUrl }}">مشاهده و انتخاب محصول</a>@endif
        @endif
    </div>
</article>
