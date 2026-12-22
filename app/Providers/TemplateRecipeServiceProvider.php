<?php

namespace App\Providers;

use App\CMS\Editorial\EditorialHomepageRecipe;
use App\CMS\Editorial\ShiftenHomepageRecipe;
use App\CMS\Templates\Recipes\Contracts\TemplateDraftStore;
use App\CMS\Templates\Recipes\EloquentTemplateDraftStore;
use App\CMS\Templates\Recipes\ProductIndustrialV1Recipe;
use App\CMS\Templates\Recipes\ProductStandardV1Recipe;
use App\CMS\Templates\Recipes\ProjectCaseStudyRecipe;
use App\CMS\Templates\Recipes\ServiceProfessionalV1Recipe;
use App\CMS\Templates\Recipes\TemplateRecipeRegistry;
use Illuminate\Support\ServiceProvider;

final class TemplateRecipeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TemplateRecipeRegistry::class, fn ($app): TemplateRecipeRegistry => new TemplateRecipeRegistry(
            $app,
            [
                'project_case_study' => ProjectCaseStudyRecipe::class,
                'product-industrial-v1' => ProductIndustrialV1Recipe::class,
                'product-standard-v1' => ProductStandardV1Recipe::class,
                'service-professional-v1' => ServiceProfessionalV1Recipe::class,
                'editorial-industrial-v2' => EditorialHomepageRecipe::class,
                ShiftenHomepageRecipe::KEY => ShiftenHomepageRecipe::class,
            ],
        ));

        $this->app->bind(TemplateDraftStore::class, EloquentTemplateDraftStore::class);
    }
}
