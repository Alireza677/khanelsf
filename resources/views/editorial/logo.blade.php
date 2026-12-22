@php($logo = app(\App\Services\SettingsService::class)->logoUrl())
@if ($logo)<img class="ei-logo" src="{{ $logo }}" alt="" width="42" height="42">@else
<svg class="ei-logo" width="42" height="42" viewBox="0 0 42 42" fill="none" aria-hidden="true"><rect x="1" y="1" width="40" height="40" fill="var(--ink-primary)"/><path d="M13 9H33V13.5H25.2V19H20.8V13.5H13V9Z" fill="var(--bg-paper)"/><path d="M9 28.5H16.8V23H21.2V28.5H29V33H9V28.5Z" fill="var(--accent-amber)"/><path d="M16.8 19H25.2V23H16.8Z" fill="var(--bg-paper)"/></svg>
@endif
