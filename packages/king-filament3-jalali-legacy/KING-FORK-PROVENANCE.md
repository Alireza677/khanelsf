# Provenance — King internal 1.0.1 release candidate

Upstream: mokhosh/filament-jalali 3.5.0, commit `ab965d91f3f75d6786cac6c0d2a4e420b5cd2b3a`.
Verified source archive SHA-256: `cf6762a754e7b266fd5149bebc46e231c4a224b54c4a6e6615524288fe1503d3`.
Upstream repository: https://github.com/mokhosh/filament-jalali

Original PHP and JS component source remain unchanged, including Mokhosh namespace and public macros. Original LICENSE and THIRD-PARTY-NOTICES.md remain mandatory. Composer identity and tested constraints differ from upstream; no replace/provide alias is used.

JS asset is built from committed source using Dayjs **1.11.23**, Jalaliday **3.1.1**, esbuild **0.28.2**. The previous assessment prose named Dayjs 1.11.21, but the actual old lock and compiled asset use 1.11.23. Stabilization pins the actual version rather than downgrading it. All three dependencies have MIT license notices retained. Calidy is absent.

Build inputs are package.json, package-lock.json, bin/build.js and resources/js/components. RELEASE-MANIFEST.json records distributable hashes. Node 24.24.0 / npm 11.21.3 is the isolated LTS build toolchain tested during stabilization. No global Node configuration is changed.

The consuming CMS owns its existing Blade override. Gregorian storage, Jalali display, nullable/range/timezone semantics and all existing macros require regression tests for every release. See README-KING.md for versioning/distribution and audit policy. This internal version has not been published or signed as an immutable release.
