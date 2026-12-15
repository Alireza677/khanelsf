<x-filament-panels::page>
    <style>
        .king-ai-provider-content { display: grid; gap: 1.25rem; }
        .king-ai-details { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; }
        .king-ai-details dt { margin-block-end: .35rem; }
        .king-ai-details dd { overflow-wrap: anywhere; }
        .king-ai-buttons { display: flex; flex-wrap: wrap; gap: .75rem; }
        .king-ai-buttons .fi-btn { min-height: 44px; }
        @media (min-width: 768px) { .king-ai-details { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    </style>
    <div class="space-y-6" wire:poll.visible.15s>
        <p class="text-sm leading-7 text-gray-600 dark:text-gray-300">دسترسی دستیار هوش مصنوعی به اطلاعات وب‌سایت را از اینجا مدیریت کنید. اتصال با تأیید حساب مدیر کینگ انجام می‌شود.</p>
        @unless ($available)
            <x-filament::section icon="heroicon-o-information-circle" heading="زیرساخت اتصال آماده نیست یا دسترسی غیرفعال شده است">
                <p class="text-sm leading-7">برای آماده‌سازی اولیه یا بررسی توقف اضطراری با مسئول استقرار تماس بگیرید. تنظیمات حساس استقرار از پنل تغییر نمی‌کنند.</p>
            </x-filament::section>
        @endunless
        @foreach ($providers as $item)
            @php($provider = $item['provider'])
            @php($connection = $item['connection'])
            <x-filament::section :icon="$provider->icon()" :heading="$provider->label()" description="اتصال امن OAuth · دسترسی مطابق مجوزها">
                <div class="king-ai-provider-content">
                    <x-filament::badge :color="$item['state'] === 'connected' ? 'success' : 'gray'">
                        {{ \App\Filament\Pages\AiIntegrations::stateLabels()[$item['state']] }}
                    </x-filament::badge>
                    <dl class="king-ai-details text-sm">
                        <div><dt class="text-gray-500 dark:text-gray-400">حساب مدیر کینگ</dt><dd><bdi>{{ auth()->user()->name }}</bdi> · <bdi dir="ltr">{{ auth()->user()->email }}</bdi></dd></div>
                        <div><dt class="text-gray-500 dark:text-gray-400">سطح دسترسی</dt><dd class="mt-1">مطابق مجوزها و محدودیت‌های این نصب؛ بدون انتشار خودکار</dd></div>
                        <div><dt class="text-gray-500 dark:text-gray-400">آخرین فعالیت موفق MCP</dt><dd class="mt-1" dir="auto">{{ $connection?->last_activity_at?->timezone(config('app.timezone'))->format('Y/m/d H:i:s') ?? 'هنوز فعالیتی ثبت نشده است' }}</dd></div>
                        <div><dt class="text-gray-500 dark:text-gray-400">پایان اعتبار اتصال</dt><dd class="mt-1" dir="auto">{{ $connection?->expires_at?->timezone(config('app.timezone'))->format('Y/m/d H:i') ?? ($connection && ! $connection->revoked_at ? 'تا لغو دسترسی یا تغییر مجوزها' : '—') }}</dd></div>
                        <div><dt class="text-gray-500 dark:text-gray-400">اعتبارنامه تازه‌سازی</dt><dd class="mt-1">{{ $item['refresh'] ? 'فعال؛ با هر استفاده تعویض می‌شود' : 'اعتبارنامه فعالی وجود ندارد' }}</dd></div>
                    </dl>
                    @if ($connection && ! $connection->revoked_at)
                        <div class="flex flex-wrap gap-2" aria-label="مجوزهای انتخاب‌شده">
                            @foreach ($connection->scopes as $scope)<x-filament::badge color="gray">{{ \App\Filament\Pages\AiIntegrations::scopeLabels()[$scope] ?? $scope }}</x-filament::badge>@endforeach
                        </div>
                    @endif
                    <p class="text-xs leading-6 text-gray-500 dark:text-gray-400">هویت حساب OpenAI در این جریان در اختیار کینگ قرار نمی‌گیرد. وضعیت اتصال بر اساس اعتبارنامه و ارتباط واقعی همین حساب کینگ است.</p>
                    <div class="king-ai-buttons">
                        <x-filament::button wire:click="mountAction('connect', { provider: '{{ $provider->id() }}' })" :disabled="! $available" icon="heroicon-o-link">{{ $item['state'] === 'connected' ? 'اتصال مجدد' : 'اتصال' }}</x-filament::button>
                        <x-filament::button wire:click="mountAction('manageAccess', { provider: '{{ $provider->id() }}' })" :disabled="! $available || ! $connection" color="gray" icon="heroicon-o-adjustments-horizontal">مدیریت دسترسی</x-filament::button>
                        <x-filament::button wire:click="mountAction('disconnect', { provider: '{{ $provider->id() }}' })" :disabled="! $connection || $connection->revoked_at !== null" color="danger" outlined>قطع اتصال</x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endforeach
        <x-filament::section heading="اعتبارنامه‌های فعال این حساب" description="مقدار توکن نمایش داده یا در پنل ذخیره نمی‌شود.">
            <div class="space-y-4">
                @forelse ($credentials as $credential)
                    <div class="flex flex-col gap-3 border-b border-gray-200 pb-4 last:border-0 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 space-y-1 text-sm">
                            <p class="break-words font-medium">{{ $credential->name }}</p>
                            <p class="text-gray-500 dark:text-gray-400">{{ $credential->oauth_connection_id ? 'OAuth' : 'Bearer Token' }} · انقضا: <span dir="ltr">{{ $credential->expires_at->timezone(config('app.timezone'))->format('Y/m/d H:i') }}</span></p>
                        </div>
                        <x-filament::button color="danger" size="sm" outlined wire:click="mountAction('revokeCredential', { credential: {{ $credential->id }} })">ابطال</x-filament::button>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">اعتبارنامه فعالی وجود ندارد.</p>
                @endforelse
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
