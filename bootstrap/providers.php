<?php

use App\Providers\ActionServiceProvider;
use App\Providers\AdminLoginServiceProvider;
use App\Providers\BackupServiceProvider;
use App\Providers\BlockServiceProvider;
use App\Providers\ChromePdfDiagnosticsServiceProvider;
use App\Providers\EditorHistoryServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\FormServiceProvider;
use App\Providers\InternalLinkServiceProvider;
use App\Providers\MediaAssetServiceProvider;
use App\Providers\NavigationServiceProvider;
use App\Providers\PageServiceProvider;
use App\Providers\PostServiceProvider;
use App\Providers\ProjectServiceProvider;
use App\Providers\ServiceServiceProvider;
use App\Providers\ShopServiceProvider;
use App\Providers\TemplateRecipeServiceProvider;
use App\Providers\TestingDatabaseSafetyServiceProvider;
use App\Providers\VideoLibraryServiceProvider;

return [
    App\Providers\KingMcpServiceProvider::class,
    MediaAssetServiceProvider::class,
    AdminLoginServiceProvider::class,
    ActionServiceProvider::class,
    InternalLinkServiceProvider::class,
    PageServiceProvider::class,
    PostServiceProvider::class,
    ProjectServiceProvider::class,
    BlockServiceProvider::class,
    BackupServiceProvider::class,
    EditorHistoryServiceProvider::class,
    NavigationServiceProvider::class,
    ShopServiceProvider::class,
    ServiceServiceProvider::class,
    VideoLibraryServiceProvider::class,
    FormServiceProvider::class,
    ChromePdfDiagnosticsServiceProvider::class,
    TemplateRecipeServiceProvider::class,
    TestingDatabaseSafetyServiceProvider::class,
    AdminPanelProvider::class,
];
