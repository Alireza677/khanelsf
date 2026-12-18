# Engineering Services draft — UI refinement

Applied to the existing local [Template 11 preview](http://localhost:8000/admin/preview/templates/11) using component CSS only. The saved draft fingerprint is unchanged: content, actions, block types, presets, section settings and revision history were not modified. No Blade, JavaScript, schema or CMS feature changes were needed. Nothing was deployed or published.

## Visual changes

- **Pricing:** softened the muted Blueprint pattern from nominal 11% ink to about 2.6% effective ink, added a soft radial fade behind the intro, and increased the heading using existing theme typography tokens. Connected cells now have solid theme surface backgrounds, retaining zero gaps, single shared separators, square corners and no shadows.
- **Pricing CTA:** aligned its edges with the grid using the existing section geometry, reduced the gap to 24px, and matched the flat white panel treatment. The long mobile button label wraps fully. These rules apply only to the existing adjacent muted CTA following the Standard/Spacious connected Blueprint section; its content and destination remain unchanged.
- **Mobile Steps:** reduced control padding, width, title size and number size; tightened heading spacing, controls-to-media spacing and media-to-details spacing. The media aspect ratio remains stable.
- **Mobile Split Tabs:** smaller controls and numbers, a lighter panel, and tighter panel padding, title spacing and action spacing. Horizontal scrolling, full label text and all content remain available.

| Measured on the real 390px draft | Before | After |
| --- | --- | --- |
| Steps control height | 80px | 57px |
| Split Tabs control height | 77px | 56px |
| Controls-to-panel gap | 16px | 12px |
| Pricing grid-to-CTA gap | 64px | 24px |

The desktop pricing CTA gap was reduced from 112px to 24px. Mobile controls retain a 44px minimum touch height and visible focus inside the scrollable row. Compact interactive styles apply below 768px; measured desktop Steps and Split Tabs geometry is unchanged. Legacy Content Tabs and other Feature Grid presets are outside the new selectors.

## Verification

- Four targeted browser regression tests passed, **2,862 assertions**, covering Steps, Split Tabs, legacy tabs, connected/editorial grids, keyboard behavior, independent instances, no-JavaScript fallback and reduced motion.
- Actual authenticated draft preview checked at **320, 390, 768, 1023 and 1440px**, in RTL and LTR. No horizontal overflow; pricing grid/CTA edges align; the CTA label fits; all four options in both interactive sections select their panels independently. One tab stop and visible keyboard focus remain intact.
- Build and `git diff --check` passed. Existing Browserslist and large-chunk warnings remain. Main JavaScript build hash is unchanged.
- The calculator and other placeholder destinations documented in the previous draft report remain unresolved; this pass changes presentation only.

Changed source files: `resources/css/components/feature-grid-presets.css`, `interactive-steps.css`, and `editorial-content-presets.css`. Two existing browser assertions were updated to expect the intended 12px mobile gap; the compiled CSS and manifest were rebuilt.

## Updated screenshots

- Pricing: [desktop 1440](../output/engineering-page-redesign/ui-refinement-v1/after-pricing-1440.png) · [mobile 390](../output/engineering-page-redesign/ui-refinement-v1/after-pricing-390.png)
- [Interactive Steps — mobile 390](../output/engineering-page-redesign/ui-refinement-v1/after-steps-390.png)
- [Interactive Split Tabs — mobile 390](../output/engineering-page-redesign/ui-refinement-v1/after-split-390.png)

These are captures of the real local preview using compiled production CSS and the existing controller. Before/after screenshots, measurements, the repeatable capture helper and [verification summary](../output/engineering-page-redesign/ui-refinement-v1/verification-summary.json) are under `output/engineering-page-redesign/ui-refinement-v1/`; they create no runtime dependency.
