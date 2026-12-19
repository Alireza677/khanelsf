@php
    $commerce = app(\App\Services\CompositeCommerceLayout::class);
    extract($commerce->build($context));
    $labels = ['' => 'همه محصولات', 'package' => 'پکیج‌ها', 'simple' => 'محصولات تکی'];
    $pricing = app(\App\Services\ProductPricingService::class);
    $digits = fn ($value) => \App\Support\PersianDate::digits((string) $value);
@endphp
<section class="composite-commerce" data-composite-commerce aria-label="فروشگاه">
    <div class="cc-top">
        <form class="cc-search" action="{{ $action }}" method="get" role="search">
            @foreach ($hidden(['q']) as $input)<input type="hidden" name="{{ $input['name'] }}" value="{{ $input['value'] }}">@endforeach
            <label class="sr-only" for="cc-search">جستجوی محصولات</label>
            <x-heroicon-o-magnifying-glass aria-hidden="true" />
            <input id="cc-search" name="q" type="search" placeholder="جستجوی محصولات و پکیج‌ها…" value="{{ $state->data['q'] }}">
            <button type="submit">جستجو</button>
        </form>
        <div class="cc-paths">
            @foreach (['package' => ['خرید پکیجی مصالح', 'محاسبه و خرید مصالح بر اساس متراژ پروژه', 'heroicon-o-shopping-bag'], 'simple' => ['خرید تکی مصالح', 'انتخاب و خرید جداگانه مصالح مورد نیاز', 'heroicon-o-cube']] as $type => [$title, $copy, $icon])
                <a href="{{ $url(['product_type' => $type, 'category' => '', 'min_price' => null, 'max_price' => null, 'sort' => 'default', 'on_sale' => false]) }}" @class(['cc-path', 'is-selected' => $mode === $type]) @if ($mode === $type) aria-current="true" @endif>
                    <x-dynamic-component :component="$icon" aria-hidden="true" /><strong>{{ $title }}</strong><span>{{ $copy }}</span>
                </a>
            @endforeach
        </div>
        <div class="cc-toolbar">
            <nav class="cc-modes" aria-label="نوع محصول">
                @foreach ($labels as $type => $label)<a href="{{ $url(['product_type' => $type, 'category' => '', 'min_price' => null, 'max_price' => null, 'sort' => 'default', 'on_sale' => false]) }}" @if ($mode === $type) aria-current="page" @endif>{{ $label }}</a>@endforeach
            </nav>
            <button class="cc-filter-toggle" type="button" data-cc-open aria-expanded="false" aria-controls="cc-filters"><x-heroicon-o-adjustments-horizontal aria-hidden="true" /> فیلتر</button>
        </div>
        <nav class="cc-categories" aria-label="دسته‌بندی محصولات">
            <a href="{{ $url(['category' => '']) }}" @if ($state->data['category'] === '') aria-current="page" @endif><span class="cc-category-image"><x-heroicon-o-squares-2x2 aria-hidden="true" /></span><span>همه دسته‌ها</span></a>
            @foreach ($categories as $category)
                <a href="{{ $url(['category' => $category->slug]) }}" @if ($state->data['category'] === $category->slug) aria-current="page" @endif>
                    <span class="cc-category-image">@if ($category->seo_image)<img src="{{ $category->seo_image }}" alt="" loading="lazy">@else<x-heroicon-o-cube aria-hidden="true" />@endif</span>
                    <span>{{ $category->name }}</span>
                </a>
            @endforeach
        </nav>
    </div>
    <div class="cc-layout">
        <aside class="cc-filters" id="cc-filters" aria-label="فیلترهای فروشگاه" tabindex="-1">
            <div class="cc-filter-heading"><strong>فیلترهای فروشگاه</strong><button type="button" data-cc-close aria-label="بستن فیلترها"><x-heroicon-o-x-mark aria-hidden="true" /></button></div>
            <a class="cc-reset" href="{{ $url(['category' => '', 'q' => '', 'brands' => [], 'tags' => [], 'attributes' => [], 'min_price' => null, 'max_price' => null, 'stock' => '', 'featured' => false, 'favorites' => false, 'on_sale' => false, 'sort' => 'default']) }}">حذف فیلترها</a>
            <details open><summary>نوع خرید</summary><nav class="cc-filter-links">@foreach ($labels as $type => $label)<a href="{{ $url(['product_type' => $type, 'category' => '', 'min_price' => null, 'max_price' => null, 'sort' => 'default', 'on_sale' => false]) }}" @if ($mode === $type) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav></details>
            <details open><summary>دسته‌بندی محصولات</summary><nav class="cc-filter-links"><a href="{{ $url(['category' => '']) }}">همه دسته‌ها</a>@foreach ($categories as $category)<a href="{{ $url(['category' => $category->slug]) }}" @if ($state->data['category'] === $category->slug) aria-current="page" @endif>{{ $category->name }}</a>@endforeach</nav></details>
            <form action="{{ $action }}" method="get">
                @foreach ($hidden(['min_price', 'max_price', 'stock']) as $input)<input type="hidden" name="{{ $input['name'] }}" value="{{ $input['value'] }}">@endforeach
                @if ($mode !== 'package')
                    <details open><summary>قیمت محصولات تکی · تومان</summary><label>از<input name="min_price" inputmode="decimal" value="{{ $state->data['min_price'] }}"></label><label>تا<input name="max_price" inputmode="decimal" value="{{ $state->data['max_price'] }}"></label><small>بازه قیمت ثابت شامل پکیج‌ها نمی‌شود.</small></details>
                @endif
                <details open><summary>موجودی</summary><label><span class="sr-only">وضعیت موجودی</span><select name="stock"><option value="">همه وضعیت‌ها</option><option value="in_stock" @selected($state->data['stock'] === 'in_stock')>موجود</option><option value="out_of_stock" @selected($state->data['stock'] === 'out_of_stock')>ناموجود</option></select></label></details>
                <button class="cc-button" type="submit">اعمال فیلترها</button>
            </form>
        </aside>
        <button type="button" class="cc-scrim" data-cc-close aria-label="بستن فیلترها" tabindex="-1"></button>
        <div class="cc-results">
            @if ($mode !== 'simple')
                <section class="cc-estimator" aria-labelledby="cc-estimator-title">
                    <div><h2 id="cc-estimator-title">برآورد سریع هزینه مصالح</h2><p>متراژ و واحد پروژه را وارد کنید؛ هزینه پکیج‌های هم‌واحد را ببینید.</p></div>
                    <form action="{{ $action }}" method="get">
                        @foreach ($hidden(['area', 'area_unit']) as $input)<input type="hidden" name="{{ $input['name'] }}" value="{{ $input['value'] }}">@endforeach
                        <label for="cc-area">متراژ / مقدار پروژه</label>
                        <div class="cc-area-fields"><input id="cc-area" name="area" inputmode="decimal" placeholder="مقدار پروژه" value="{{ $area }}" @if ($areaError) aria-invalid="true" aria-describedby="cc-area-error" @endif>
                        <label class="sr-only" for="cc-unit">واحد مبنا</label><select id="cc-unit" name="area_unit"><option value="">انتخاب واحد</option>@foreach ($units as $option)<option @selected($unit === $option)>{{ $option }}</option>@endforeach</select></div>
                        <div class="cc-quick">@foreach ([25, 50, 100] as $amount)<button type="button" data-cc-area="{{ $amount }}">{{ $digits($amount) }}</button>@endforeach<button type="submit">محاسبه برآورد</button></div>
                        @if ($areaError)<p class="cc-error" id="cc-area-error" role="alert">{{ $areaError }}</p>@endif
                        @if ($units->isEmpty())<p>هنوز پکیج منتشرشده با واحد مبنای مشخص وجود ندارد.</p>@endif
                    </form>
                </section>
            @endif
            <header class="cc-results-heading"><div><h1>{{ filled($data['title'] ?? null) ? $data['title'] : ($context['heading'] ?? 'فروشگاه') }}</h1><p>{{ $mode === 'package' ? 'انتخاب پکیج و محاسبه دقیق در صفحه محصول' : ($context['description'] ?? '') }}</p></div><span class="cc-count">{{ $digits($items->total()) }} محصول</span></header>
            <form action="{{ $action }}" method="get" class="cc-sort">@foreach ($hidden(['sort']) as $input)<input type="hidden" name="{{ $input['name'] }}" value="{{ $input['value'] }}">@endforeach<label for="cc-sort">مرتب‌سازی</label><select id="cc-sort" name="sort">@foreach (\App\Shop\ShopFilters::SORTS as $value => $label)@if ($mode !== 'package' || ! in_array($value, ['price_asc', 'price_desc']))<option value="{{ $value }}" @selected($state->data['sort'] === $value)>{{ $label }}</option>@endif @endforeach</select><button type="submit">اعمال</button></form>
            @foreach (['package', 'simple'] as $sectionType)
                @php($sectionItems = $items->getCollection()->filter(fn ($product) => $product->product_type === $sectionType))
                @if ($sectionItems->isNotEmpty())
                    <section class="cc-product-section" aria-label="{{ $labels[$sectionType] }}"><h2>{{ $labels[$sectionType] }}</h2>
                        <div class="cc-grid cc-grid--{{ $sectionType }}">
                            @foreach ($sectionItems as $product)
                                @include('shop.partials.composite-card')
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
            @if ($items->isEmpty())<p class="cc-empty">{{ $context['emptyMessage'] ?? 'محصولی پیدا نشد.' }}</p>@endif
            <div class="cc-pagination">{{ $items->links() }}</div>
        </div>
    </div>
    <nav class="cc-bottom" aria-label="ناوبری فروشگاه" data-cc-bottom>
        @foreach (['' => ['ویترین', 'heroicon-o-home'], 'package' => ['پکیج‌ها', 'heroicon-o-shopping-bag'], 'simple' => ['محصولات تکی', 'heroicon-o-cube']] as $type => [$label, $icon])<a href="{{ $url(['product_type' => $type, 'category' => '', 'min_price' => null, 'max_price' => null, 'sort' => 'default', 'on_sale' => false]) }}" @if ($mode === $type) aria-current="page" @endif><x-dynamic-component :component="$icon" aria-hidden="true" /><span>{{ $label }}</span></a>@endforeach
        <a href="{{ route('cart.index') }}"><span class="cc-cart-icon"><x-heroicon-o-shopping-cart aria-hidden="true" /><b aria-label="{{ $cartCount }} قلم در سبد">{{ $digits($cartCount) }}</b></span><span>سبد خرید</span></a>
    </nav>
</section>
