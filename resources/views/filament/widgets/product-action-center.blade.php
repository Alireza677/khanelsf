<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">اقدامات موردنیاز محصولات</x-slot>
        <x-slot name="description">بررسی وضعیت واقعی محصولات و پکیج‌ها؛ موارد تا رفع کامل علت باقی می‌مانند.</x-slot>
        <div class="king-product-actions" dir="rtl" wire:poll.60s.visible="$refresh">
            @include('filament.widgets.partials.product-action-styles')
            <div class="pac-summary" aria-live="polite">
                <x-filament::badge :color="$counts['all'] ? 'danger' : 'success'">{{ $counts['all'] }} محصول یا پکیج نیازمند رسیدگی</x-filament::badge>
                <span>آمار کلی بدون تکرار است؛ یک محصول ممکن است در چند گروه قرار بگیرد.</span>
                <x-filament::button size="xs" color="gray" icon="heroicon-o-arrow-path" wire:click="$refresh" wire:loading.attr="disabled">تازه‌سازی</x-filament::button>
            </div>
            <div class="pac-toolbar">
                <div class="pac-filters" role="group" aria-label="سطح اهمیت">
                    @foreach (['all' => 'همه موارد', 'critical' => 'بحرانی', 'warning' => 'هشدار', 'review' => 'نیازمند بررسی'] as $value => $label)
                        <button type="button" class="pac-filter" data-severity="{{ $value }}" aria-pressed="{{ $severity === $value ? 'true' : 'false' }}"
                            wire:click="$set('severity', '{{ $value }}')" wire:loading.attr="disabled">
                            {{ $label }} <span>({{ $counts[$value] }})</span>
                        </button>
                    @endforeach
                </div>
                <div class="pac-search">
                    <label class="pac-sr-only" for="pac-search-{{ $this->getId() }}">جستجو بر اساس نام محصول یا کد کالا</label>
                    <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                        <x-filament::input type="search" id="pac-search-{{ $this->getId() }}" wire:model.live.debounce.400ms="search"
                            maxlength="100" placeholder="نام محصول یا کد کالا…" />
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button size="sm" color="gray" wire:click="toggleAll" wire:loading.attr="disabled" :disabled="empty($groups)">
                    {{ $groups && array_diff(array_keys($groups), $expanded) === [] ? 'بستن همه' : 'باز کردن همه' }}
                </x-filament::button>
            </div>
            <p class="pac-loading" wire:loading.delay role="status">در حال دریافت اطلاعات…</p>
            <div class="pac-groups">
                @forelse ($groups as $key => $group)
                    @php($open = in_array($key, $expanded, true))
                    <section class="pac-group" data-severity="{{ $group['severity'] }}" wire:key="product-action-{{ $key }}">
                        <h3>
                            <button type="button" class="pac-group-toggle" wire:click="toggleGroup('{{ $key }}')" wire:loading.attr="disabled"
                                aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="pac-{{ $this->getId() }}-{{ $key }}">
                                <span class="pac-group-icon"><x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" /></span>
                                <span class="pac-group-title">{{ $group['title'] }}</span>
                                <span class="pac-level">{{ ['critical' => 'بحرانی', 'warning' => 'هشدار', 'review' => 'نیازمند بررسی'][$group['severity']] }}</span>
                                <span class="pac-count">{{ $group['count'] }}</span>
                                <x-filament::icon :icon="$open ? 'heroicon-o-chevron-up' : 'heroicon-o-chevron-down'" class="h-4 w-4" />
                            </button>
                        </h3>
                        <div id="pac-{{ $this->getId() }}-{{ $key }}" @if (! $open) hidden @endif>
                            @if ($open)
                                <div class="pac-group-tools">
                                    <span>{{ $group['count'] }} مورد شناسایی‌شده</span>
                                    <x-filament::link :href="$group['url']" size="sm" icon="heroicon-o-arrow-top-right-on-square">مشاهده در لیست فیلترشده</x-filament::link>
                                </div>
                                @foreach ($rows[$key] ?? [] as $row)
                                    <article class="pac-item" wire:key="{{ $key }}-product-{{ $row['id'] }}">
                                        @include('filament.widgets.partials.product-action-row', ['item' => $row])
                                        @if ($row['components'])
                                            <div class="pac-components">
                                                <p class="pac-components-title">اجزای مشکل‌دار پکیج</p>
                                                @foreach ($row['components'] as $component)
                                                    <div class="pac-component" wire:key="{{ $key }}-{{ $row['id'] }}-component-{{ $component['id'] }}">
                                                        @include('filament.widgets.partials.product-action-row', ['item' => $component])
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </article>
                                @endforeach
                                @if (count($rows[$key] ?? []) < $group['count'])
                                    <div class="pac-more"><x-filament::button color="gray" size="sm" wire:click="loadMore('{{ $key }}')" wire:loading.attr="disabled">نمایش ۲۰ مورد بعدی</x-filament::button></div>
                                @endif
                            @endif
                        </div>
                    </section>
                @empty
                    <div class="pac-empty" role="status">
                        @if ($search === '' && $severity === 'all' && $counts['all'] === 0)
                            <x-filament::icon icon="heroicon-o-check-circle" class="h-10 w-10" />
                            <h3>هیچ اقدام موردنیازی برای محصولات وجود ندارد</h3>
                            <p>در بررسی فعلی، مسئله‌ای در محصولات و پکیج‌ها شناسایی نشد.</p>
                        @else
                            <x-filament::icon icon="heroicon-o-magnifying-glass" class="h-10 w-10" />
                            <h3>نتیجه‌ای با این جستجو و فیلتر پیدا نشد</h3>
                            <p>نام محصول، کد کالا یا سطح اهمیت را تغییر دهید.</p>
                        @endif
                    </div>
                @endforelse
            </div>
            <p class="pac-footnote">قدیمی بودن قیمت صرفاً هشدار این مرکز است و وضعیت محصول را تغییر نمی‌دهد. محدودیت‌های خرید تابع تنظیمات فعلی فروشگاه است.</p>
        </div>
        <x-filament-actions::modals />
    </x-filament::section>
</x-filament-widgets::widget>
