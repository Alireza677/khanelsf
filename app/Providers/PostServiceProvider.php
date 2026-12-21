<?php

namespace App\Providers;

use App\CMS\Navigation\NavigationSource;
use App\CMS\Navigation\NavigationSourceRegistry;
use App\CMS\InternalLinks\Registry\InternalLinkSearchRegistry;
use App\CMS\InternalLinks\Sources\PostInternalLinkSource;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class PostServiceProvider extends ServiceProvider
{
    public function boot(NavigationSourceRegistry $sources, InternalLinkSearchRegistry $links, PostInternalLinkSource $posts): void
    {
        $links->register($posts);
        $sources->register(new NavigationSource(
            sourceKey: 'blog.archive',
            label: 'وبلاگ',
            module: null,
            resolver: fn (): ?string => Route::has('blog.index')
                ? route('blog.index', absolute: false)
                : null,
            availability: fn (): bool => Route::has('blog.index'),
        ));
    }
}
