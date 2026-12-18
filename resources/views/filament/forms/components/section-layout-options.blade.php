@php
    $statePath = $getStatePath();
    $id = $getId();
@endphp
@once
    <style>
        .section-layout-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
        .section-layout-option{display:flex;flex-direction:column;gap:8px;padding:10px;border:1px solid #d1d5db;border-radius:10px;background:#fff;color:#111827;cursor:pointer;min-width:0;font-size:12px}
        .section-layout-option:first-child{grid-column:1/-1}
        .section-layout-option:has(input:checked){border-color:#2563eb;outline:2px solid #2563eb;outline-offset:1px;background:#eff6ff}
        .section-layout-option:has(input:focus-visible){outline:3px solid #2563eb;outline-offset:3px}
        .section-layout-option__label{display:flex;gap:6px;align-items:center;line-height:1.8}
        .section-layout-swatch{position:relative;isolation:isolate;display:block;min-height:48px;border:1px solid #d1d5db;border-radius:5px;background:var(--color-surface,#fff);overflow:hidden}
        .section-layout-swatch--surface-default{background:transparent;border-style:dashed}
        .section-layout-swatch--surface-muted{background:var(--theme-background,#f8fafc)}
        .section-layout-swatch--surface-dark{background:var(--theme-secondary,#111827)}
        .section-layout-swatch--pattern-blueprint,.section-layout-swatch--pattern-fading_blueprint{background-image:linear-gradient(to right,#94a3b855 1px,transparent 1px),linear-gradient(to bottom,#94a3b855 1px,transparent 1px);background-size:12px 12px}
        .section-layout-swatch--pattern-fading_blueprint{mask-image:radial-gradient(ellipse at center,#000 10%,transparent 75%)}
        .section-layout-swatch--pattern-dots{background-image:radial-gradient(circle,#64748b99 1px,transparent 1px);background-size:10px 10px}
        .dark .section-layout-option{background:#111827;color:#f9fafb;border-color:#4b5563}
        .dark .section-layout-option:has(input:checked){background:#172554;outline-color:#60a5fa}
        @media(max-width:380px){.section-layout-options{grid-template-columns:minmax(0,1fr)}}
    </style>
@endonce
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="section-layout-options" data-section-layout-picker="{{ $kind }}" role="radiogroup" aria-label="{{ $getLabel() }}">
        @foreach ($getOptions() as $value => $label)
            <label class="section-layout-option">
                @if ($value !== '')
                    <span class="section-layout-swatch section-layout-swatch--{{ $kind }}-{{ $value }}" aria-hidden="true"></span>
                @endif
                <span class="section-layout-option__label">
                    <x-filament::input.radio :attributes="\Filament\Support\prepare_inherited_attributes($getExtraInputAttributeBag())->merge([
                        'id' => $id.'-'.$value, 'name' => $id, 'value' => $value,
                        'disabled' => $isDisabled(), 'checked' => (string) $getState() === (string) $value,
                        $applyStateBindingModifiers('wire:model') => $statePath,
                    ], escape: false)" />
                    <span>{{ $label }}</span>
                </span>
            </label>
        @endforeach
    </div>
</x-dynamic-component>
