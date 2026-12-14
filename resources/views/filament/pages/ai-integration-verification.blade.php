@php
    $connectionService = app(\App\AI\OAuth\OAuthConnectionService::class);
    $connection = $connectionService->latest(auth()->user());
    $connectionState = $connectionService->state($connection);
@endphp
<div class="space-y-3 text-sm leading-7" role="status" aria-live="polite" wire:poll.visible.5s>
    <x-filament::badge :color="$connectionState === 'connected' ? 'success' : 'warning'">
        {{ \App\Filament\Pages\AiIntegrations::stateLabels()[$connectionState] }}
    </x-filament::badge>
    <p>وضعیت فقط پس از احراز هویت و پاسخ موفق MCP تأیید می‌شود. باز کردن ویزارد، صدور کد یا صدور توکن به‌تنهایی اتصال را تأیید نمی‌کند.</p>
    @if ($connection?->last_activity_at)
        <p>آخرین ارتباط موفق: <time dir="ltr">{{ $connection->last_activity_at->timezone(config('app.timezone'))->format('Y/m/d H:i:s') }}</time></p>
    @endif
    @error('verification') <p class="text-danger-600 dark:text-danger-400">{{ $message }}</p> @enderror
</div>
