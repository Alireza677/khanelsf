@php
    $packageGallery = $galleryPresentation ?? [];
    $packageSpecs = collect($specifications ?? [])->filter(fn ($spec) => filled($spec->value));
    $packageAttributes = $globalAttributes ?? [];
@endphp
<article class="package-product" dir="rtl" aria-labelledby="package-product-title" data-product-summary>
    <nav class="package-product__breadcrumbs" aria-label="مسیر صفحه">
        <ol>@foreach ($breadcrumbs ?? [] as $crumb)
            <li>@if ($crumb['url'])<a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>@else<span aria-current="page">{{ $crumb['label'] }}</span>@endif</li>
        @endforeach</ol>
    </nav>
    <div class="package-product__grid">
        <header class="package-product__intro">
            <div class="package-product__eyebrow"><span class="commerce-badge"><x-heroicon-o-squares-2x2 aria-hidden="true" />پکیج مصالح</span>@if ($product->sku)<bdi>{{ $product->sku }}</bdi>@endif</div>
            <h1 id="package-product-title">{{ $product->title }}</h1>
            @if (filled($product->excerpt))<p>{{ $product->excerpt }}</p>@endif
        </header>
        <aside class="package-product__visual" aria-label="تصاویر و مشخصات پکیج">
            <div class="package-product__gallery" data-product-gallery>
                @if ($packageGallery)
                    <a class="package-product__main-image" href="{{ $packageGallery[0]['url'] }}" data-product-main-image
                       data-gallery-lightbox-src="{{ $packageGallery[0]['url'] }}" data-gallery-lightbox-alt="{{ $packageGallery[0]['alt'] ?: $product->title }}"
                       data-gallery-lightbox-group="package-{{ $product->id }}" aria-label="بزرگ‌نمایی تصویر محصول">
                        <img src="{{ $packageGallery[0]['url'] }}" alt="{{ $packageGallery[0]['alt'] ?: $product->title }}" fetchpriority="high" decoding="async">
                        <span class="package-product__expand"><x-heroicon-o-arrows-pointing-out aria-hidden="true" /></span>
                    </a>
                    <p data-product-image-error hidden role="status">تصویر بارگیری نشد؛ تصویر دیگری را انتخاب کنید.</p>
                    @if (count($packageGallery) > 1)
                        <div class="package-product__thumbnails" aria-label="تصاویر محصول">
                            @foreach ($packageGallery as $image)
                                <a href="{{ $image['url'] }}" data-product-thumbnail data-image-alt="{{ $image['alt'] ?: $product->title }}" aria-label="نمایش تصویر {{ \App\Support\PersianDate::digits($loop->iteration) }}" @if ($loop->first) aria-current="true" @endif>
                                    <img src="{{ $image['url'] }}" alt="" loading="lazy" decoding="async">
                                </a>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="package-product__placeholder" role="img" aria-label="تصویر محصول موجود نیست">
                        <span class="package-product__placeholder-icon"><x-heroicon-o-cube-transparent aria-hidden="true" /></span>
                        <strong>تصویر پکیج هنوز ثبت نشده است</strong>
                        <span>مصالح این پکیج را در جدول زیر ببینید</span>
                    </div>
                @endif
                <div class="package-product__gallery-footer"><x-heroicon-o-squares-2x2 aria-hidden="true" /><span>{{ \App\Support\PersianDate::digits(count($packageQuote['items'])) }} قلم مصالح محاسبه‌شده</span><span>{{ $product->sales_unit }}</span></div>
            </div>
            <dl class="package-product__specs">
                <div><dt>واحد مبنای پکیج</dt><dd>{{ $product->sales_unit ?: 'مشخص نشده' }}</dd></div>
                <div><dt>وضعیت موجودی</dt><dd>{{ $product->has_stock && $product->stock_status === 'in_stock' ? 'موجود' : 'ناموجود' }}</dd></div>
                @if ($product->sku)<div><dt>شناسه محصول</dt><dd><bdi>{{ $product->sku }}</bdi></dd></div>@endif
                @if ($brand ?? null)<div><dt>برند</dt><dd>{{ $brand['name'] }}</dd></div>@endif
                @foreach ($packageSpecs as $spec)<div><dt>{{ $spec->label }}</dt><dd>{{ $spec->value }} {{ $spec->unit }}</dd></div>@endforeach
                @foreach ($packageAttributes as $attribute)<div><dt>{{ $attribute['name'] }}</dt><dd>{{ implode('، ', $attribute['values']) }} {{ $attribute['unit'] }}</dd></div>@endforeach
            </dl>
        </aside>
        @include('shop.partials.package-calculator')
    </div>
</article>
