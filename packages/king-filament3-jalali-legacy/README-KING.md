# King Filament 3 Jalali Legacy

Internal release candidate 1.0.1 (not published). Composer package: `king-cms/filament3-jalali-legacy`.

## Compatibility and ownership

King maintains this fork. Upstream PHP namespace `Mokhosh\FilamentJalali` and macros are retained. Only the tested Laravel 13 / Filament 3 line is supported here; do not infer Laravel 11/12 support from upstream.

PHP source and calendar UI source originate from mokhosh/filament-jalali 3.5.0, commit `ab965d91f3f75d6786cac6c0d2a4e420b5cd2b3a`. The verified upstream archive SHA-256 is `cf6762a754e7b266fd5149bebc46e231c4a224b54c4a6e6615524288fe1503d3`. PHP source remains unchanged. Composer metadata adapts the dependency constraints. The compiled JS is rebuilt with Dayjs 1.11.23, Jalaliday 3.1.1 and esbuild 0.28.2; Calidy is absent. Original LICENSE and THIRD-PARTY-NOTICES.md must ship with every artifact.

Persist Gregorian date/datetime values. Convert for Jalali display and selection; do not reinterpret stored Gregorian strings as Jalali. King Blade override stays in the consuming application's resources/views/vendor/filament-jalali directory, including read-only handling. Ship and test that override alongside a CMS release.

## Reproducible build

Use the committed package-lock.json and a pinned Node/npm build image. Run `npm ci`, `npm run build`, and compare SHA-256 of resources/js/dist/components/filament-jalali.js against RELEASE-MANIFEST.json. Repeat the build in a clean directory and require byte equality. Audit both npm and Composer. Include source, build script, compiled asset, locks, notices and provenance in release archives; exclude node_modules. Composer consumers do not need Node at runtime. Refresh the compiled Filament asset through `php artisan filament:assets` during deployment.

## Distribution contract

The current monorepo arrangement uses a relative Composer path repository `packages/king-filament3-jalali-legacy`, with `options.symlink=false`. Keep this package directory in the CMS release artifact. The application composer.lock pins its version and source reference; package-lock.json pins the JS build tree. No absolute sandbox path is part of this contract.

For reuse across King sites, the preferred future arrangement is a private independent Git repository, immutable signed SemVer tags, and a private Composer registry or authenticated VCS repository. Ship immutable archives with SHA-256 manifests and retain all historical releases. Version tags must never be moved. Each site must commit its own Composer lock. Never put credentials in repository URLs or locks. Do not add replace/provide aliases for the original upstream identity.

No repository or registry was published during this assessment. 1.0.1 is still a candidate, not an already immutable public release. Freeze and sign it only after the CMS acceptance gates pass. Subsequent source/asset fixes receive patch releases; breaking PHP, macro, data or Blade contracts require a major release. Track advisories under BOTH the original mokhosh name and the King fork because advisory feeds may not recognize the renamed package.
