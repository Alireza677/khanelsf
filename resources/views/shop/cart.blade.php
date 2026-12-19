@extends('layouts.app')

@section('content')
    @php
        $pricing = app(\App\Services\ProductPricingService::class);
        $cartQuantityLabel = fn ($value) => \App\Support\PersianDate::digits(str_contains((string) $value, '.') ? rtrim(rtrim((string) $value, '0'), '.') : (string) $value);
        $packageCount = $cartItems->filter(fn ($item) => isset($item['package_snapshot']))->count();
        $simpleCount = $cartItems->count() - $packageCount;
        $componentThumbnails = app(\App\Services\ProductMediaService::class)->featuredThumbnails(
            $cartItems->flatMap(fn ($item) => collect($item['package_snapshot']['items'] ?? [])->pluck('product_id'))
        );
    @endphp
    <section class="king-cart" dir="rtl" aria-labelledby="cart-page-title" data-commerce-cart>
        <header class="king-cart__heading"><div><h1 id="cart-page-title">سبد خرید شما</h1><p class="commerce-muted">{{ \App\Support\PersianDate::digits($packageCount) }} پکیج و {{ \App\Support\PersianDate::digits($simpleCount) }} قلم کالای تکی</p></div><a href="{{ route('shop.index') }}"><x-heroicon-o-plus aria-hidden="true" />افزودن محصول</a></header>
        @if (session('success'))<p class="form-status" role="status">{{ session('success') }}</p>@endif
        @if ($cartError || $errors->has('cart'))<p class="form-error" role="alert">{{ $cartError ?? $errors->first('cart') }}</p>@endif
        @foreach ($errors->get('quantities.*') as $messages)
            @foreach ($messages as $message)<p class="form-error" role="alert">{{ $message }}</p>@endforeach
        @endforeach
        @if ($cartItems->isEmpty())
            <div class="king-cart__empty"><x-heroicon-o-shopping-cart aria-hidden="true" /><h2>سبد خرید شما خالی است</h2><a class="button" href="{{ route('shop.index') }}">مشاهده محصولات</a></div>
        @else
            <form method="post" action="{{ route('cart.update') }}" class="king-cart__layout" data-cart-update>
                @csrf
                @method('PATCH')
                <div class="king-cart__items">
                    @foreach ($cartItems as $item)
                        @php($isPackageItem = isset($item['package_snapshot']))
                        <article class="king-cart__card" aria-labelledby="cart-title-{{ $item['product_id'] }}" data-cart-item>
                            <header class="king-cart__card-heading">
                                <a class="commerce-item-icon" href="{{ route('shop.show', $item['slug']) }}" tabindex="-1" aria-hidden="true">
                                    @if ($item['image'])<img src="{{ $item['image'] }}" alt="" loading="lazy">@elseif ($isPackageItem)<x-heroicon-o-squares-2x2 />@else<x-heroicon-o-cube />@endif
                                </a>
                                <div><span class="commerce-badge">{{ $isPackageItem ? 'پکیج مصالح' : 'کالای تکی' }}</span><h2 id="cart-title-{{ $item['product_id'] }}"><a href="{{ route('shop.show', $item['slug']) }}">{{ $item['title'] }}</a></h2>@if ($item['sku'])<small class="commerce-muted"><bdi>{{ $item['sku'] }}</bdi></small>@endif</div>
                                <button class="king-cart__remove" type="submit" form="remove-{{ $item['product_id'] }}" aria-label="حذف {{ $item['title'] }}"><x-heroicon-o-trash aria-hidden="true" /></button>
                            </header>
                            <div class="king-cart__card-purchase">
                                <div><label class="commerce-sr-only" for="quantity-{{ $item['product_id'] }}">{{ $isPackageItem ? 'مقدار پکیج ('.$item['package_snapshot']['unit'].')' : 'تعداد '.$item['title'] }}</label>
                                    <div class="commerce-stepper" data-quantity-stepper>
                                        <button type="button" data-quantity-change="-1" aria-label="کاهش مقدار {{ $item['title'] }}">−</button>
                                        <input id="quantity-{{ $item['product_id'] }}" name="quantities[{{ $item['product_id'] }}]" type="number" @if ($isPackageItem) min="0.000001" step="0.000001" @else min="1" max="99" @endif value="{{ str_contains((string) $item['quantity'], '.') ? rtrim(rtrim((string) $item['quantity'], '0'), '.') : $item['quantity'] }}" inputmode="{{ $isPackageItem ? 'decimal' : 'numeric' }}" required>
                                        <span>{{ $isPackageItem ? $item['package_snapshot']['unit'] : 'عدد' }}</span>
                                        <button type="button" data-quantity-change="1" aria-label="افزایش مقدار {{ $item['title'] }}">+</button>
                                    </div>
                                    @unless ($isPackageItem || $item['error'])<small class="commerce-muted">هر عدد {{ \App\Support\PersianDate::digits($pricing->formatAmount($item['unit_price'])) }} تومان</small>@endunless
                                </div>
                                <div class="king-cart__item-total"><span class="commerce-muted">{{ $isPackageItem ? 'جمع پکیج' : 'جمع کالا' }}</span><strong data-cart-line-total>{{ $item['error'] ? '—' : \App\Support\PersianDate::digits($pricing->formatAmount($item['total'])) }} <small>تومان</small></strong></div>
                            </div>
                            @if ($item['error'])<p class="form-error">{{ $item['error'] }}</p>@endif
                            @if (! empty($item['inquiry_url']))<a href="{{ $item['inquiry_url'] }}">استعلام قیمت</a>@endif
                            @if ($isPackageItem && ! $cartError && ! $item['error'])
                                @include('shop.partials.cart-package-items', ['snapshot' => $item['package_snapshot'], 'initiallyOpen' => $loop->first])
                            @endif
                        </article>
                    @endforeach
                    <div class="king-cart__update"><p class="commerce-muted" data-cart-update-status role="status">برای اعمال تغییر مقدار، سبد خرید را به‌روزرسانی کنید.</p><button class="commerce-recalculate" type="submit">به‌روزرسانی سبد <x-heroicon-o-arrow-path aria-hidden="true" /></button></div>
                </div>
                <aside class="king-cart__summary" aria-labelledby="cart-summary-title">
                    <h2 id="cart-summary-title">خلاصه سبد خرید</h2>
                    <dl><div><dt>پکیج‌ها</dt><dd>{{ \App\Support\PersianDate::digits($packageCount) }}</dd></div><div><dt>اقلام تکی</dt><dd>{{ \App\Support\PersianDate::digits($simpleCount) }}</dd></div>@unless ($cartError)<div class="king-cart__subtotal"><dt>جمع سبد خرید</dt><dd data-cart-summary-total>{{ \App\Support\PersianDate::digits($pricing->formatAmount($subtotal)) }} تومان</dd></div>@endunless</dl>
                    <p class="commerce-muted">قیمت و موجودی کالاها هنگام ثبت سفارش دوباره بررسی می‌شوند.</p>
                    <div class="king-cart__checkout" data-commerce-dock>
                        <div><span class="commerce-muted">مبلغ نهایی سبد خرید</span><strong data-cart-grand-total>@if ($cartError)قیمت نامعتبر@else{{ \App\Support\PersianDate::digits($pricing->formatAmount($subtotal)) }} <small>تومان</small>@endif</strong></div>
                        @unless ($cartError)<a class="commerce-primary" href="{{ route('checkout.create') }}" data-cart-checkout>ادامه و تکمیل خرید <x-heroicon-o-arrow-left aria-hidden="true" /></a>@endunless
                        <button class="commerce-primary" type="submit" data-cart-update-checkout hidden>به‌روزرسانی سبد <x-heroicon-o-arrow-path aria-hidden="true" /></button>
                    </div>
                </aside>
            </form>
            @foreach ($cartItems as $item)
                <form id="remove-{{ $item['product_id'] }}" method="post" action="{{ route('cart.remove') }}">@csrf @method('DELETE')<input type="hidden" name="product_id" value="{{ $item['product_id'] }}"></form>
            @endforeach
        @endif
    </section>
@endsection
