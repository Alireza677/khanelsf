@php
    $statePath = $getStatePath();
    $id = $getId();
@endphp
@once
    <style>
        .feature-grid-preset-picker { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;direction:rtl }
        .feature-grid-preset-option { position:relative;display:flex;flex-direction:column;gap:8px;min-width:0;padding:10px;border:1px solid #d1d5db;border-radius:12px;background:#fff;color:#111827;cursor:pointer }
        .feature-grid-preset-option:has(input:checked) { border-color:#2563eb;outline:2px solid #2563eb;outline-offset:1px;background:#eff6ff }
        .feature-grid-preset-option:has(input:focus-visible) { outline:3px solid #2563eb;outline-offset:3px }
        .feature-grid-preset-option img { width:100%;aspect-ratio:16/10;object-fit:contain;display:block;background:#f8fafc;border-radius:6px }
        .feature-grid-preset-option__title { display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700 }
        .feature-grid-preset-option__description { font-size:12px;line-height:1.8;color:#4b5563 }
        .feature-grid-preset-option__selected { display:none;font-size:11px;color:#1d4ed8;font-weight:700 }
        .feature-grid-preset-option:has(input:checked) .feature-grid-preset-option__selected { display:block }
        .feature-grid-preset-option--manual { grid-column:1/-1 }
        .dark .feature-grid-preset-option { background:#111827;color:#f9fafb;border-color:#4b5563 }
        .dark .feature-grid-preset-option__description { color:#d1d5db }
        .dark .feature-grid-preset-option:has(input:checked) { background:#172554;border-color:#60a5fa;outline-color:#60a5fa }
        .dark .feature-grid-preset-option__selected { color:#93c5fd }
        @media(max-width:480px) { .feature-grid-preset-picker { grid-template-columns:minmax(0,1fr) } }
    </style>
@endonce
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="feature-grid-preset-picker" data-design-preset-picker @if ($featureGridPicker ?? false) data-feature-grid-preset-picker @endif role="radiogroup" aria-label="{{ $pickerLabel }}">
        @foreach ($getOptions() as $value => $label)
            @php($preset = $designPresets[$value] ?? null)
            <label @class(['feature-grid-preset-option', 'feature-grid-preset-option--manual' => ! $preset])>
                @if ($preset)
                    <img src="{{ asset($preset['preview']) }}" alt="پیش‌نمایش {{ $label }}" loading="lazy" width="320" height="200">
                @endif
                <span class="feature-grid-preset-option__title">
                    <x-filament::input.radio :attributes="\Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())->merge([
                        'id' => $id.'-'.$value, 'name' => $id, 'value' => $value,
                        'disabled' => $isDisabled(),
                        'checked' => (string) $getState() === (string) $value,
                        $applyStateBindingModifiers('wire:model') => $statePath,
                    ], escape: false)" />
                    <span>{{ $label }}</span>
                </span>
                @if ($preset)
                    <span class="feature-grid-preset-option__description">{{ $preset['description'] }}</span>
                    <span class="feature-grid-preset-option__description" lang="en" dir="ltr">{{ $preset['name_en'] }}</span>
                @else
                    <span class="feature-grid-preset-option__description">بازگشت به تنظیمات ظاهری ذخیره‌شده؛ محتوا و رسانه حفظ می‌شوند.</span>
                @endif
                <span class="feature-grid-preset-option__selected">انتخاب‌شده</span>
            </label>
        @endforeach
    </div>
</x-dynamic-component>
