<?php

namespace App\Providers;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\BusinessNetwork\BusinessNetworkMapBlock;
use App\CMS\Blocks\BusinessNetwork\BusinessNetworkRuntime;
use App\CMS\Blocks\ContentTabs\ContentTabsBlock;
use App\CMS\Blocks\ContentTabs\ContentTabsRuntime;
use App\CMS\Blocks\CTA\CTABlock;
use App\CMS\Blocks\CustomHtml\CustomHtmlBlock;
use App\CMS\Blocks\Faq\FaqBlock;
use App\CMS\Blocks\Faq\FaqRuntime;
use App\CMS\Blocks\FeatureGrid\FeatureGridBlock;
use App\CMS\Blocks\FeatureGrid\FeatureGridRuntime;
use App\CMS\Blocks\Form\FormBlock;
use App\CMS\Blocks\Form\FormBlockRuntime;
use App\CMS\Blocks\Hero\HeroBlock;
use App\CMS\Blocks\Hero\HeroMediaResolver;
use App\CMS\Blocks\InteractiveSteps\InteractiveStepsBlock;
use App\CMS\Blocks\InteractiveSteps\InteractiveStepsRuntime;
use App\CMS\Blocks\Pricing\PricingCardsBlock;
use App\CMS\Blocks\Pricing\PricingCardsRuntime;
use App\CMS\Blocks\Product\ProductDetailsBlock;
use App\CMS\Blocks\Product\ProductDocumentsBlock;
use App\CMS\Blocks\Product\ProductGalleryBlock;
use App\CMS\Blocks\Product\ProductHeaderBlock;
use App\CMS\Blocks\Product\ProductOverviewBlock;
use App\CMS\Blocks\Product\ProductRelatedBlock;
use App\CMS\Blocks\Product\ProductSpecificationsBlock;
use App\CMS\Blocks\Product\ProductSummaryBlock;
use App\CMS\Blocks\Project\ProjectGalleryBlock;
use App\CMS\Blocks\Project\ProjectHeaderBlock;
use App\CMS\Blocks\Project\ProjectMetricsBlock;
use App\CMS\Blocks\Project\ProjectOverviewBlock;
use App\CMS\Blocks\Project\ProjectServicesBlock;
use App\CMS\Blocks\Project\ProjectStoryBlock;
use App\CMS\Blocks\Project\RelatedProjectsBlock;
use App\CMS\Blocks\ProjectDiscovery\ProjectDiscoveryGridBlock;
use App\CMS\Blocks\Service\RelatedServicesBlock;
use App\CMS\Blocks\Service\ServiceBenefitsBlock;
use App\CMS\Blocks\Service\ServiceDeliverablesBlock;
use App\CMS\Blocks\Service\ServiceGalleryBlock;
use App\CMS\Blocks\Service\ServiceHeaderBlock;
use App\CMS\Blocks\Service\ServiceOverviewBlock;
use App\CMS\Blocks\Service\ServiceProcessBlock;
use App\CMS\Blocks\Service\ServiceProjectsBlock;
use App\CMS\Blocks\SiteFooter\SiteFooterBlock;
use App\CMS\Blocks\SiteFooter\SiteFooterRuntime;
use App\CMS\Blocks\SiteHeader\SiteHeaderBlock;
use App\CMS\Blocks\SiteHeader\SiteHeaderRuntime;
use App\CMS\Blocks\TextImage\TextImageBlock;
use App\CMS\Blocks\TextImage\TextImageRuntime;
use App\CMS\Editorial\CalculatorsBlock;
use App\CMS\Editorial\EditorialLayouts;
use App\CMS\Templates\SiteFooterTemplateResolver;
use App\CMS\Templates\SiteHeaderTemplateResolver;
use App\Models\Page;
use App\Models\Template;
use App\Services\PublicAccountNavigation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as IlluminateView;

class BlockServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(HeroMediaResolver::class);
        $this->app->scoped(FormBlockRuntime::class);

        $this->app->singleton(BlockRegistry::class, fn ($app): BlockRegistry => new BlockRegistry(
            $app,
            [
                'hero' => HeroBlock::class,
                'editorial_calculators' => CalculatorsBlock::class,
                'cta' => CTABlock::class,
                'text_image' => TextImageBlock::class,
                'content_tabs' => ContentTabsBlock::class,
                'interactive_steps' => InteractiveStepsBlock::class,
                'form' => FormBlock::class,
                'feature_grid' => FeatureGridBlock::class,
                'pricing_cards' => PricingCardsBlock::class,
                'faq' => FaqBlock::class,
                'business_network_map' => BusinessNetworkMapBlock::class,
                'site_header' => SiteHeaderBlock::class,
                'site_footer' => SiteFooterBlock::class,
                'project_header' => ProjectHeaderBlock::class,
                'project_overview' => ProjectOverviewBlock::class,
                'project_metrics' => ProjectMetricsBlock::class,
                'project_services' => ProjectServicesBlock::class,
                'project_gallery' => ProjectGalleryBlock::class,
                'project_story' => ProjectStoryBlock::class,
                'related_projects' => RelatedProjectsBlock::class,
                'project_discovery_grid' => ProjectDiscoveryGridBlock::class,
                'product_header' => ProductHeaderBlock::class,
                'product_overview' => ProductOverviewBlock::class,
                'product_specifications' => ProductSpecificationsBlock::class,
                'product_gallery' => ProductGalleryBlock::class,
                'product_documents' => ProductDocumentsBlock::class,
                'product_related' => ProductRelatedBlock::class,
                'product_summary' => ProductSummaryBlock::class,
                'product_details' => ProductDetailsBlock::class,
                'service_header' => ServiceHeaderBlock::class,
                'service_overview' => ServiceOverviewBlock::class,
                'service_benefits' => ServiceBenefitsBlock::class,
                'service_process' => ServiceProcessBlock::class,
                'service_deliverables' => ServiceDeliverablesBlock::class,
                'service_projects' => ServiceProjectsBlock::class,
                'service_gallery' => ServiceGalleryBlock::class,
                'related_services' => RelatedServicesBlock::class,
                'custom_html' => CustomHtmlBlock::class,
            ],
        ));
    }

    public function boot(
        FeatureGridRuntime $featureGrids,
        PricingCardsRuntime $pricingCards,
        FormBlockRuntime $forms,
        SiteHeaderRuntime $siteHeaders,
        SiteFooterRuntime $siteFooters,
        SiteHeaderTemplateResolver $headerTemplates,
        SiteFooterTemplateResolver $footerTemplates,
        PublicAccountNavigation $accounts,
        BusinessNetworkRuntime $businessNetwork,
        TextImageRuntime $textImages,
        ContentTabsRuntime $contentTabs,
        InteractiveStepsRuntime $interactiveSteps,
        FaqRuntime $faqs,
    ): void {
        View::composer('partials.blocks.interactive_steps', function (IlluminateView $view) use ($interactiveSteps): void {
            $viewData = $view->getData();
            $context = is_array($viewData['context'] ?? null) ? $viewData['context'] : [];
            $view->with('steps', $interactiveSteps->prepare(
                is_array($viewData['data'] ?? null) ? $viewData['data'] : [], $context,
                ! empty($viewData['isPreview']) || ! empty($context['preview']) || ! empty($context['isPreview']),
            ));
        });

        View::composer('partials.blocks.faq', function (IlluminateView $view) use ($faqs): void {
            $data = $view->getData()['data'] ?? [];
            $view->with('faq', $faqs->prepare(is_array($data) ? $data : []));
        });

        View::composer('partials.blocks.content_tabs', function (IlluminateView $view) use ($contentTabs): void {
            $viewData = $view->getData();
            $context = is_array($viewData['context'] ?? null) ? $viewData['context'] : [];
            $view->with('tabs', $contentTabs->prepare(
                is_array($viewData['data'] ?? null) ? $viewData['data'] : [],
                $context,
                ! empty($viewData['isPreview']) || ! empty($context['preview']) || ! empty($context['isPreview']),
            ));
        });

        View::composer('partials.blocks.text_image', function (IlluminateView $view) use ($textImages): void {
            $viewData = $view->getData();
            $context = is_array($viewData['context'] ?? null) ? $viewData['context'] : [];

            $view->with('textImage', $textImages->prepare(
                is_array($viewData['data'] ?? null) ? $viewData['data'] : [],
                $context,
                ! empty($viewData['isPreview']) || ! empty($context['preview']) || ! empty($context['isPreview']),
            ));
        });

        View::composer('partials.blocks.pricing_cards', function (IlluminateView $view) use ($pricingCards): void {
            $viewData = $view->getData();
            $context = is_array($viewData['context'] ?? null) ? $viewData['context'] : [];

            $view->with('pricing', $pricingCards->prepare(
                is_array($viewData['data'] ?? null) ? $viewData['data'] : [],
                $context,
                ! empty($viewData['isPreview']) || ! empty($context['preview']) || ! empty($context['isPreview']),
            ));
        });

        View::composer('partials.blocks.business_network_map', function (IlluminateView $view) use ($businessNetwork): void {
            $viewData = $view->getData();
            $view->with('network', $businessNetwork->prepare(
                is_array($viewData['data'] ?? null) ? $viewData['data'] : [],
                is_array($viewData['context'] ?? null) ? $viewData['context'] : [],
            ));
        });
        View::composer(
            'partials.blocks.form',
            function (IlluminateView $view) use ($forms): void {
                $viewData = $view->getData();
                $data = is_array($viewData['data'] ?? null) ? $viewData['data'] : [];
                $context = is_array($viewData['context'] ?? null) ? $viewData['context'] : [];

                $view->with('formBlock', $forms->prepare(
                    $data,
                    $context,
                    ! empty($viewData['isPreview']) || ! empty($context['preview']),
                ));
            },
        );

        View::composer(
            'partials.blocks.feature_grid',
            function (IlluminateView $view) use ($featureGrids): void {
                $viewData = $view->getData();
                $data = is_array($viewData['data'] ?? null)
                    ? $viewData['data']
                    : [];
                $context = is_array($viewData['context'] ?? null)
                    ? $viewData['context']
                    : [];
                $context['page_url'] ??= request()->getRequestUri();

                $view->with('grid', $featureGrids->prepare(
                    $data,
                    $context,
                    ! empty($viewData['isPreview']) || ! empty($context['preview']) || ! empty($context['isPreview']),
                ));
            },
        );

        View::composer(
            'partials.blocks.site-header-industrial',
            function (IlluminateView $view) use ($siteHeaders): void {
                $viewData = $view->getData();
                $data = is_array($viewData['data'] ?? null)
                    ? $viewData['data']
                    : [];
                $context = is_array($viewData['context'] ?? null)
                    ? $viewData['context']
                    : [];
                $context['page_url'] ??= request()->getRequestUri();

                $view->with('header', $siteHeaders->prepare(
                    $data,
                    $context,
                    ! empty($viewData['isPreview']) || ! empty($context['preview']),
                ));
            },
        );

        View::composer(
            'partials.blocks.site-footer-corporate-dark',
            function (IlluminateView $view) use ($siteFooters): void {
                $viewData = $view->getData();
                $data = is_array($viewData['data'] ?? null)
                    ? $viewData['data']
                    : [];
                $context = is_array($viewData['context'] ?? null)
                    ? $viewData['context']
                    : [];
                $context['page_url'] ??= request()->getRequestUri();

                $view->with('footer', $siteFooters->prepare(
                    $data,
                    $context,
                    ! empty($viewData['isPreview']) || ! empty($context['preview']),
                ));
            },
        );

        View::composer(
            'partials.header',
            fn (IlluminateView $view) => $view->with('account', $accounts->present()),
        );

        View::composer(
            'layouts.account',
            fn (IlluminateView $view) => $view->with('accountNavigation', $accounts->present()),
        );

        View::composer(
            'layouts.app',
            function (IlluminateView $view) use ($headerTemplates, $footerTemplates): void {
                $viewData = $view->getData();
                $previewTemplate = $viewData['template'] ?? null;
                if (($viewData['page'] ?? null) instanceof Page && $viewData['page']->template === EditorialLayouts::PAGE) {
                    $view->with(['siteHeaderTemplate' => null, 'siteFooterTemplate' => null]);

                    return;
                }
                $previewingHeader = ! empty($viewData['isPreview'])
                    && $previewTemplate instanceof Template
                    && $previewTemplate->type === 'site_header';
                $previewingFooter = ! empty($viewData['isPreview'])
                    && $previewTemplate instanceof Template
                    && $previewTemplate->type === 'site_footer';

                $view->with([
                    'siteHeaderTemplate' => $previewingHeader
                        ? $previewTemplate
                        : $headerTemplates->selected(),
                    'siteFooterTemplate' => $previewingFooter
                        ? $previewTemplate
                        : $footerTemplates->selected(),
                ]);
            },
        );
    }
}
