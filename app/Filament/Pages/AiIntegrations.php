<?php

namespace App\Filament\Pages;

use App\AI\OAuth\OAuthConnectionService;
use App\AI\OAuth\OAuthPolicy;
use App\AI\Providers\AiProviderRegistry;
use App\Models\KingMcpToken;
use App\Models\KingOAuthArtifact;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\ViewField;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class AiIntegrations extends Page
{
    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationLabel = 'اتصال به هوش مصنوعی';

    protected static ?string $title = 'اتصال به هوش مصنوعی';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.ai-integrations';

    public static function canAccess(): bool
    {
        $user = auth()->user()?->fresh();

        return $user?->isAdmin() && $user->isActive();
    }

    public static function scopeLabels(): array
    {
        return ['site:read' => 'اطلاعات عمومی وب‌سایت', 'catalog:read' => 'کاتالوگ بلوک‌ها و قالب‌های چیدمان',
            'pages:read' => 'صفحه‌های منتشرشده', 'pages:drafts:read' => 'پیش‌نویس صفحه‌ها',
            'templates:read' => 'قالب‌های منتشرشده', 'templates:drafts:read' => 'پیش‌نویس قالب‌ها',
            'media:read' => 'رسانه‌های عمومی', 'actions:read' => 'مقصدهای دکمه‌ها و فرم‌ها', 'links:read' => 'مقصدهای لینک داخلی',
            'pages:create' => 'ساخت صفحه پیش‌نویس', 'pages:write' => 'ویرایش Draft صفحه‌ها (بدون انتشار)',
            'pages:validate' => 'اعتبارسنجی صفحه', 'pages:preview' => 'دریافت پیش‌نمایش مدیریتی', 'references:read' => 'مرجع‌های تخصصی Page',
            'templates:write' => 'ویرایش پیش‌نویس آرشیو خدمات (بدون انتشار)', 'templates:validate' => 'اعتبارسنجی قالب آرشیو خدمات', 'templates:preview' => 'پیش‌نمایش مدیریتی قالب',
            'posts:read' => 'خواندن مقاله‌ها', 'posts:drafts:read' => 'خواندن پیش‌نویس مقاله‌ها', 'posts:create' => 'ساخت پیش‌نویس مقاله',
            'posts:write' => 'ویرایش پیش‌نویس مقاله (بدون انتشار)', 'posts:validate' => 'اعتبارسنجی مقاله', 'posts:preview' => 'پیش‌نمایش خصوصی مقاله',
            'posts:categories:read' => 'خواندن دسته‌بندی وبلاگ', 'posts:revisions:read' => 'خواندن تاریخچه مقاله'];
    }

    public static function toolLabels(): array
    {
        return ['get_site_context' => 'اطلاعات وب‌سایت', 'list_pages' => 'فهرست صفحه‌ها', 'get_page' => 'خواندن صفحه',
            'list_block_types' => 'فهرست بلوک‌ها', 'get_block_schema' => 'ساختار بلوک', 'get_block_capabilities' => 'قابلیت‌های بلوک',
            'list_block_templates' => 'طرح‌های نمایشی بلوک', 'list_templates' => 'فهرست قالب‌ها', 'list_recipes' => 'دستورهای چیدمان',
            'search_media' => 'جست‌وجوی رسانه', 'get_media' => 'اطلاعات رسانه', 'list_action_targets' => 'مقصدهای اکشن',
            'list_internal_link_targets' => 'مقصدهای لینک داخلی',
            'create_page' => 'ساخت پیش‌نویس', 'update_page' => 'ویرایش اتمیک پیش‌نویس', 'add_block' => 'افزودن بلوک',
            'update_block' => 'ویرایش بلوک', 'remove_block' => 'حذف بلوک', 'reorder_blocks' => 'ترتیب بلوک‌ها',
            'validate_page' => 'اعتبارسنجی صفحه', 'preview_page' => 'پیش‌نمایش واقعی', 'list_page_references' => 'مرجع‌های تخصصی صفحه',
            'get_template' => 'خواندن قالب فعال و بلوک‌ها', 'update_template' => 'ویرایش بلوک‌های پیش‌نویس قالب', 'validate_template' => 'اعتبارسنجی قالب', 'preview_template' => 'پیش‌نمایش قالب',
            'list_posts' => 'فهرست و جستجوی مقاله‌ها', 'get_post' => 'محتوای کامل مقاله', 'list_post_categories' => 'دسته‌بندی‌های موجود وبلاگ',
            'create_post_draft' => 'ساخت پیش‌نویس مقاله', 'update_post_draft' => 'ویرایش پیش‌نویس مقاله', 'validate_post' => 'اعتبارسنجی مقاله',
            'preview_post' => 'پیش‌نمایش مقاله', 'check_post_duplicates' => 'بررسی مقاله تکراری', 'list_post_revisions' => 'فهرست تاریخچه مقاله',
            'get_post_revision' => 'خواندن نسخه مقاله', 'restore_post_revision' => 'بازگردانی نسخه در پیش‌نویس'];
    }

    public static function stateLabels(): array
    {
        return ['connected' => 'متصل', 'pending' => 'در انتظار اتصال واقعی', 'disconnected' => 'قطع اتصال',
            'expired' => 'منقضی‌شده', 'disabled' => 'غیرفعال', 'reauthorize' => 'نیازمند تازه‌سازی اتصال'];
    }

    public function storageReady(): bool
    {
        return Schema::hasTable('king_ai_connections') && Schema::hasTable('king_oauth_artifacts')
            && Schema::hasTable('king_oauth_clients') && Schema::hasColumn('king_mcp_tokens', 'oauth_connection_id');
    }

    protected function getViewData(): array
    {
        $user = app(OAuthPolicy::class)->administrator(auth()->user());
        $service = app(OAuthConnectionService::class);
        $ready = $this->storageReady();
        $providers = [];
        foreach (app(AiProviderRegistry::class)->all() as $provider) {
            $connection = $ready ? $service->latest($user, $provider->id()) : null;
            $providers[] = ['provider' => $provider, 'connection' => $connection,
                'refresh' => $connection && ! $connection->revoked_at ? KingOAuthArtifact::where('connection_id', $connection->id)
                    ->where('kind', 'refresh')->whereNull('used_at')->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->latest('id')->first() : null,
                'state' => $ready ? $service->state($connection) : 'disabled'];
        }

        return ['providers' => $providers, 'available' => $ready && app(OAuthPolicy::class)->ready(),
            'credentials' => $ready ? KingMcpToken::where('installation_id', config('king-mcp.installation_id'))
                ->where('user_id', $user->id)->whereNull('revoked_at')->where('expires_at', '>', now())->latest('id')->get() : collect()];
    }

    private function permissions(): array
    {
        return [CheckboxList::make('scopes')->label('داده‌های مجاز')->options(fn () => array_intersect_key(self::scopeLabels(),
            array_flip(app(OAuthPolicy::class)->scopes())))->required()->minItems(1)->live()->columns(['default' => 1, 'md' => 2])
            ->afterStateUpdated(fn ($state, Set $set) => $set('tools', app(OAuthPolicy::class)->tools($state ?? []))),
            CheckboxList::make('tools')->label('ابزارهای مجاز')->options(fn (Get $get) => array_intersect_key(self::toolLabels(),
                array_flip(app(OAuthPolicy::class)->tools($get('scopes') ?? []))))->required()->minItems(1)->columns(['default' => 1, 'md' => 2]),
            Placeholder::make('record_policy')->label('محدودیت رکوردها')->content('سقف دسترسی رکوردها را مسئول استقرار تعیین می‌کند و در تمام درخواست‌ها اعمال می‌شود.')];
    }

    public function connectAction(): Action
    {
        return Action::make('connect')->label('اتصال')->icon('heroicon-o-link')->modalHeading('اتصال OpenAI Codex')->modalWidth('3xl')
            ->fillForm(function (array $arguments): array {
                $user = app(OAuthPolicy::class)->administrator(auth()->user());
                $latest = app(OAuthConnectionService::class)->latest($user, $arguments['provider'] ?? 'openai_codex');
                $defaultScopes = array_diff(app(OAuthPolicy::class)->scopes(), ['pages:create', 'pages:write', 'pages:validate', 'pages:preview', 'references:read',
                    'posts:read', 'posts:drafts:read', 'posts:create', 'posts:write', 'posts:validate', 'posts:preview', 'posts:categories:read', 'posts:revisions:read']);
                $scopes = array_values(array_intersect($latest?->scopes ?? $defaultScopes, app(OAuthPolicy::class)->scopes()));

                return ['scopes' => $scopes, 'tools' => array_values(array_intersect($latest?->allowed_tools ?? app(OAuthPolicy::class)->tools($scopes), app(OAuthPolicy::class)->tools($scopes)))];
            })
            ->steps([
                Step::make('معرفی')->id('intro')->icon('heroicon-o-information-circle')->schema([
                    Placeholder::make('intro')->hiddenLabel()->content('Codex می‌تواند اطلاعات مجاز این وب‌سایت را بخواند. اتصال با ورود به حساب مدیر کینگ و تأیید شما انجام می‌شود. توکن دستی لازم نیست؛ روش آغاز احراز هویت به نسخه Codex بستگی دارد و در مرحله راهنما توضیح داده می‌شود.'),
                    Placeholder::make('privacy')->hiddenLabel()->content('داده‌های انتخاب‌شده در اختیار کلاینت مجاز قرار می‌گیرند. اگر مجوز Write را صریح انتخاب کنید، تغییرات فقط روی Draft انجام می‌شوند. انتشار خودکار در این اتصال وجود ندارد.')]),
                Step::make('انتخاب مجوزها')->id('permissions')->icon('heroicon-o-shield-check')->schema($this->permissions())
                    ->afterValidation(function (Get $get): void {
                        $arguments = $this->getMountedAction()?->getArguments() ?? [];
                        app(OAuthConnectionService::class)->prepare(auth()->user(), $arguments['provider'] ?? 'openai_codex', $get('scopes') ?? [], $get('tools') ?? []);
                    }),
                Step::make('اتصال در Codex')->id('instructions')->icon('heroicon-o-command-line')->schema([
                    ViewField::make('instructions')->view('filament.pages.ai-integration-instructions')->dehydrated(false)]),
                Step::make('تأیید اتصال واقعی')->id('verification')->icon('heroicon-o-check-badge')->schema([
                    ViewField::make('verification')->view('filament.pages.ai-integration-verification')->dehydrated(false)]),
            ])
            ->modalSubmitActionLabel('بررسی و پایان')
            ->action(function (array $arguments): void {
                $user = app(OAuthPolicy::class)->administrator(auth()->user());
                $service = app(OAuthConnectionService::class);
                if ($service->state($service->latest($user, $arguments['provider'] ?? 'openai_codex')) !== 'connected') {
                    throw ValidationException::withMessages(['verification' => 'هنوز درخواست موفق MCP از کلاینت دریافت نشده است. در Codex احراز هویت کنید و فهرست ابزارها را باز کنید؛ سپس دوباره بررسی کنید.']);
                }
                Notification::make()->title('اتصال واقعی MCP تأیید شد')->success()->send();
            });
    }

    public function manageAccessAction(): Action
    {
        return Action::make('manageAccess')->label('مدیریت دسترسی')->icon('heroicon-o-adjustments-horizontal')
            ->modalHeading('مدیریت دسترسی Codex')->modalDescription('ذخیره مجوزها، اعتبارنامه‌های قبلی این اتصال را باطل می‌کند. سپس از دکمه اتصال، دوباره در Codex احراز هویت کنید.')
            ->fillForm(function (array $arguments): array {
                $user = app(OAuthPolicy::class)->administrator(auth()->user());
                $connection = app(OAuthConnectionService::class)->latest($user, $arguments['provider'] ?? 'openai_codex');

                return ['scopes' => $connection?->scopes ?? [], 'tools' => $connection?->allowed_tools ?? []];
            })->form($this->permissions())->modalSubmitActionLabel('ذخیره مجوزها و ابطال دسترسی قبلی')
            ->action(function (array $data, array $arguments): void {
                app(OAuthConnectionService::class)->prepare(auth()->user(), $arguments['provider'] ?? 'openai_codex', $data['scopes'], $data['tools']);
                Notification::make()->title('مجوزها ذخیره شدند؛ اتصال مجدد لازم است')->success()->send();
            });
    }

    public function disconnectAction(): Action
    {
        return Action::make('disconnect')->label('قطع اتصال')->color('danger')->requiresConfirmation()
            ->modalDescription('تمام کدها، توکن‌های دسترسی و امکان تازه‌سازی این اتصال باطل می‌شوند.')
            ->action(function (array $arguments): void {
                app(OAuthConnectionService::class)->disconnect(auth()->user(), $arguments['provider'] ?? 'openai_codex');
                Notification::make()->title('اتصال قطع شد')->success()->send();
            });
    }

    public function revokeCredentialAction(): Action
    {
        return Action::make('revokeCredential')->label('ابطال اعتبارنامه')->color('danger')->requiresConfirmation()
            ->action(function (array $arguments): void {
                app(OAuthConnectionService::class)->revokeCredential(auth()->user(), (int) ($arguments['credential'] ?? 0));
                Notification::make()->title('اعتبارنامه باطل شد')->success()->send();
            });
    }
}
