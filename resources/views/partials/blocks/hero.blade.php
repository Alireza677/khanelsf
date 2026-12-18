@php
    $hero = app(\App\CMS\Blocks\Hero\HeroDataNormalizer::class)->normalize($data);
    $hero = app(\App\CMS\Blocks\Hero\HeroActionPresenter::class)->prepare($hero, $context ?? [], ! empty($isPreview) || ! empty($context['preview']));
    $editorial = ($hero['settings']['design_preset'] ?? null) === 'editorial_split_hero';
    $template = $editorial ? 'default' : (in_array($hero['template'] ?? 'default', ['hero_1', 'hero_2', 'hero_3'], true) ? $hero['template'] : 'default');
@endphp

@include("partials.blocks.hero.{$template}", ['hero' => $hero])
