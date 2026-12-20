<style>
    .king-product-actions{--pac-surface:#fff;--pac-subtle:#f9fafb;--pac-border:#e5e7eb;--pac-text:#111827;--pac-muted:#4b5563;--pac-critical:#b91c1c;--pac-critical-bg:#fef2f2;--pac-warning:#92400e;--pac-warning-bg:#fffbeb;color:var(--pac-text);font-size:.875rem}
    .dark .king-product-actions{--pac-surface:#111827;--pac-subtle:#1f2937;--pac-border:#374151;--pac-text:#f9fafb;--pac-muted:#d1d5db;--pac-critical:#fca5a5;--pac-critical-bg:#451a1a;--pac-warning:#fcd34d;--pac-warning-bg:#422006}
    .king-product-actions *{min-width:0}
    .king-product-actions .pac-summary{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:1rem}
    .king-product-actions .pac-summary>span,.king-product-actions .pac-footnote{font-size:.75rem;color:var(--pac-muted)}
    .king-product-actions .pac-toolbar{display:flex;align-items:center;flex-wrap:wrap;gap:.75rem;padding:1rem;background:var(--pac-subtle);border:1px solid var(--pac-border);border-radius:.75rem;margin-bottom:1rem}
    .king-product-actions .pac-filters{display:flex;flex-wrap:wrap;gap:.4rem}
    .king-product-actions .pac-filter{border:1px solid var(--pac-border);border-radius:.5rem;padding:.5rem .65rem;background:var(--pac-surface);font-size:.75rem;font-weight:600;min-height:40px}
    .king-product-actions .pac-filter[aria-pressed=true]{background:var(--pac-text);color:var(--pac-surface);border-color:var(--pac-text)}
    .king-product-actions .pac-filter[data-severity=critical]:not([aria-pressed=true]){color:var(--pac-critical)}
    .king-product-actions .pac-filter[data-severity=warning]:not([aria-pressed=true]){color:var(--pac-warning)}
    .king-product-actions .pac-search{flex:1 1 220px}
    .king-product-actions button:focus-visible{outline:2px solid #3b82f6;outline-offset:3px}
    .king-product-actions button:disabled{opacity:.6;cursor:wait}
    .king-product-actions .pac-group{border:1px solid var(--pac-border);border-radius:.75rem;overflow:hidden;margin-bottom:.75rem;--pac-accent:var(--pac-muted);--pac-accent-bg:var(--pac-subtle)}
    .king-product-actions .pac-group[data-severity=critical]{--pac-accent:var(--pac-critical);--pac-accent-bg:var(--pac-critical-bg)}
    .king-product-actions .pac-group[data-severity=warning]{--pac-accent:var(--pac-warning);--pac-accent-bg:var(--pac-warning-bg)}
    .king-product-actions .pac-group-toggle{width:100%;display:flex;align-items:center;gap:.75rem;text-align:start;padding:1rem;background:var(--pac-surface);min-height:64px}
    .king-product-actions .pac-group-toggle:hover{background:var(--pac-subtle)}
    .king-product-actions .pac-group-title{flex:1;font-weight:600;overflow-wrap:anywhere;line-height:1.9}
    .king-product-actions .pac-group-icon{color:var(--pac-accent);background:var(--pac-accent-bg);padding:.5rem;border-radius:.5rem;flex-shrink:0}
    .king-product-actions .pac-level,.king-product-actions .pac-count{font-size:.75rem;color:var(--pac-accent);background:var(--pac-accent-bg);padding:.25rem .5rem;border-radius:.375rem;white-space:nowrap}
    .king-product-actions .pac-count{font-weight:700;font-variant-numeric:tabular-nums}
    .king-product-actions .pac-group-tools{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;padding:.75rem 1rem;border-top:1px solid var(--pac-border);background:var(--pac-subtle);font-size:.75rem;color:var(--pac-muted)}
    .king-product-actions .pac-item{padding:1rem;border-top:1px solid var(--pac-border);background:var(--pac-surface)}
    .king-product-actions .pac-row{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr) auto;gap:1.25rem;align-items:start}
    .king-product-actions h4{font-weight:600;overflow-wrap:anywhere;line-height:1.8}
    .king-product-actions .pac-sku{font-size:.75rem;color:var(--pac-muted);margin-top:.25rem;overflow-wrap:anywhere}
    .king-product-actions .pac-reasons{font-size:.8125rem;color:var(--pac-accent);line-height:1.9;margin-top:.5rem;list-style:disc;padding-inline-start:1rem}
    .king-product-actions .pac-price{font-size:.75rem;line-height:1.9;color:var(--pac-muted)}
    .king-product-actions .pac-price>div{margin-bottom:.4rem}
    .king-product-actions .pac-price dd{color:var(--pac-text);font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
    .king-product-actions .pac-item-actions{display:flex;flex-direction:column;gap:.5rem;align-items:stretch}
    .king-product-actions .pac-item-actions .fi-btn{min-height:36px;white-space:normal}
    .king-product-actions .pac-components{margin-top:1rem;padding:1rem;border:1px solid var(--pac-border);border-inline-start:3px solid var(--pac-accent);border-radius:.5rem;background:var(--pac-subtle)}
    .king-product-actions .pac-components-title{font-size:.75rem;font-weight:600;margin-bottom:.75rem}
    .king-product-actions .pac-component+.pac-component{margin-top:.75rem;padding-top:.75rem;border-top:1px dashed var(--pac-border)}
    .king-product-actions .pac-empty{padding:3rem 1rem;text-align:center;color:var(--pac-muted)}
    .king-product-actions .pac-empty svg{margin:0 auto 1rem;color:var(--pac-muted)}
    .king-product-actions .pac-empty h3{color:var(--pac-text);font-weight:600;margin-bottom:.5rem}
    .king-product-actions .pac-more{text-align:center;padding:1rem;background:var(--pac-subtle)}
    .king-product-actions .pac-footnote{line-height:1.9;margin-top:1rem}
    .king-product-actions .pac-loading{font-size:.75rem;color:var(--pac-muted);margin-bottom:.75rem}
    .king-product-actions .pac-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    @media(max-width:1024px){.king-product-actions .pac-row{grid-template-columns:minmax(0,1.5fr) minmax(0,1fr)}.king-product-actions .pac-item-actions{grid-column:1/-1;flex-direction:row;flex-wrap:wrap}}
    @media(max-width:600px){.king-product-actions .pac-toolbar{padding:.75rem}.king-product-actions .pac-search{flex-basis:100%}.king-product-actions .pac-group-toggle{gap:.5rem;padding:.75rem;flex-wrap:wrap}.king-product-actions .pac-group-title{flex-basis:calc(100% - 60px)}.king-product-actions .pac-level{margin-inline-start:44px}.king-product-actions .pac-row{grid-template-columns:1fr;gap:.75rem}.king-product-actions .pac-price{display:flex;flex-wrap:wrap;gap:.75rem}.king-product-actions .pac-item,.king-product-actions .pac-components{padding:.75rem}.king-product-actions .pac-item-actions{grid-column:auto}.king-product-actions .pac-item-actions .fi-btn{min-height:44px}.king-product-actions .pac-filter{min-height:44px}}
</style>
