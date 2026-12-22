<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\UsesMediaLibraryImages;
use App\Filament\Resources\Concerns\UsesPersianResourceLabels;
use App\Filament\Resources\PostResource\Pages;
use App\Filament\Support\SeoIndexComponents;
use App\Models\Post;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    use UsesMediaLibraryImages;
    use UsesPersianResourceLabels;

    protected static ?string $model = Post::class;

    protected static ?string $navigationGroup = 'Blog';

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Post editor')
                ->label(__('Post editor'))
                ->tabs([
                    Forms\Components\Tabs\Tab::make('Content')
                        ->label(__('Content'))
                        ->schema([
                            Forms\Components\TextInput::make('title')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => blank($get('slug'))
                                    ? $set('slug', static::slugFromTranslatedTitle($state))
                                    : null),
                            Forms\Components\TextInput::make('slug')
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true),
                            Forms\Components\Select::make('category_id')
                                ->label(__('Category'))
                                ->relationship('category', 'title')
                                ->searchable()
                                ->preload(),
                            Forms\Components\Textarea::make('excerpt')
                                ->rows(3)
                                ->helperText(__('Short summary used on blog cards and as an SEO fallback.'))
                                ->columnSpanFull(),
                            Forms\Components\Toggle::make('is_sponsored')->label('محتوای حمایت‌شده / گزارش تجاری')->default(false),
                            Forms\Components\View::make('filament.forms.components.media-library-content-inserter')
                                ->viewData(fn (): array => [
                                    'contentStatePath' => 'data.content',
                                    'images' => static::mediaLibraryImageItems(),
                                ])
                                ->columnSpanFull(),
                            Forms\Components\Group::make()->schema(fn (?Post $record): array => [
                                // Trix cannot round-trip tables and H4-H6. Preserve advanced HTML.
                                $record && (preg_match('/<(?:table|h[3-6])\b/i', (string) $record->content)
                                    || \Illuminate\Support\Facades\Schema::hasTable('king_mcp_post_drafts') && \Illuminate\Support\Facades\DB::table('king_mcp_post_drafts')->where('post_id', $record->id)->exists())
                                    ? Forms\Components\Textarea::make('content')->label('محتوای مقاله (HTML)')->rows(24)
                                        ->helperText('برای حفظ جدول و تیترهای مقاله، HTML را ویرایش و نتیجه را با پیش‌نمایش بررسی کنید.')->columnSpanFull()
                                    : Forms\Components\RichEditor::make('content')
                                        ->extraAttributes(['class' => 'post-content-scroll-editor'])
                                        ->toolbarButtons([
                                    'blockquote',
                                    'bold',
                                    'bulletList',
                                    'codeBlock',
                                    'h2',
                                    'h3',
                                    'italic',
                                    'link',
                                    'orderedList',
                                    'redo',
                                    'strike',
                                    'underline',
                                    'undo',
                                        ])->columnSpanFull(),
                            ])->columnSpanFull(),
                        ])
                        ->columns(2),
                    Forms\Components\Tabs\Tab::make('Featured Image')
                        ->label(__('Featured Image'))
                        ->schema([
                            Forms\Components\ViewField::make('featured_media_id')
                                ->label(__('Featured Image'))
                                ->view('filament.forms.components.media-library-picker')
                                ->viewData(fn (): array => [
                                    'images' => static::mediaLibraryImageItems(),
                                ])
                                ->dehydrated(false)
                                ->afterStateHydrated(function (Set $set, ?Post $record): void {
                                    $set(
                                        'featured_media_id',
                                        static::mediaLibraryFeaturedState($record),
                                    );
                                })
                                ->helperText(__('Choose an existing image from Media Library. Upload new images from Media > Upload Media first.'))
                                ->columnSpanFull(),
                        ]),
                    Forms\Components\Tabs\Tab::make('SEO')
                        ->label(__('SEO'))
                        ->schema([
                            Forms\Components\TextInput::make('seo_title')
                                ->label(__('SEO title'))
                                ->maxLength(70)
                                ->helperText(__('Recommended: up to 70 characters. Falls back to the post title when empty.')),
                            Forms\Components\Textarea::make('seo_description')
                                ->maxLength(160)
                                ->helperText(__('Recommended: up to 160 characters. Falls back to excerpt, content, or site defaults.'))
                                ->rows(3)
                                ->columnSpanFull(),
                            Forms\Components\ViewField::make('seo_image')
                                ->label(__('Social image URL'))
                                ->view('filament.forms.components.media-library-url-picker')
                                ->viewData(fn (): array => [
                                    'images' => static::mediaLibraryImageItems(),
                                ])
                                ->helperText(__('Falls back to the featured image when empty.'))
                                ->columnSpanFull(),
                            SeoIndexComponents::toggle()
                                ->label(__('Allow search engines to index this post'))
                                ->default(true),
                            Forms\Components\Toggle::make('robots_follow')
                                ->label(__('Allow search engines to follow links'))
                                ->default(true),
                            Forms\Components\TextInput::make('seo_keywords')
                                ->label(__('SEO keywords'))
                                ->maxLength(255)
                                ->helperText(__('Optional legacy meta keywords field.')),
                        ])
                        ->columns(2),
                    Forms\Components\Tabs\Tab::make('Publishing')
                        ->label(__('Publishing'))
                        ->schema([
                            Forms\Components\Select::make('status')
                                ->required()
                                ->options([
                                    'draft' => __('Draft'),
                                    'published' => __('Published'),
                                    'archived' => __('Archived'),
                                ])
                                ->default('draft'),
                            Forms\Components\DateTimePicker::make('published_at')->jalali()
                                ->seconds(false)
                                ->helperText(__('Leave empty to publish immediately when status is Published. Public view actions are shown only for published records.')),
                        ])
                        ->columns(2),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('featured_image')
                    ->collection('featured_image')
                    ->conversion('thumb')
                    ->label(__('Image')),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.title')
                    ->label(__('Category'))
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                SeoIndexComponents::column(),
                Tables\Columns\TextColumn::make('published_at')
                    ->jalaliDateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->jalaliDateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SeoIndexComponents::filter(),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => __('Draft'),
                        'published' => __('Published'),
                        'archived' => __('Archived'),
                    ]),
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'title'),
            ])
            ->actions([
                Tables\Actions\Action::make('preview')
                    ->label(__('Preview'))
                    ->icon('heroicon-o-eye')
                    ->url(fn (Post $record): string => route('admin.preview.posts.show', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('viewPublic')
                    ->label(__('View'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Post $record): string => static::publicUrl($record))
                    ->openUrlInNewTab()
                    ->visible(fn (Post $record): bool => static::isPubliclyVisible($record)),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }

    public static function publicUrl(Post $post): string
    {
        return route('blog.show', $post->slug);
    }

    public static function isPubliclyVisible(Post $post): bool
    {
        return $post->status === 'published'
            && (blank($post->published_at) || $post->published_at->lte(now()));
    }

    protected static function slugFromTranslatedTitle(?string $title): string
    {
        $title = trim((string) $title);

        if ($title === '') {
            return '';
        }

        $words = array_slice(
            preg_split('/\s+/u', $title, flags: PREG_SPLIT_NO_EMPTY) ?: [],
            0,
            3,
        );

        $translatedWords = array_filter(
            array_map(fn (string $word): string => static::translateSlugWord($word), $words),
        );

        $slugSource = $translatedWords === []
            ? implode(' ', $words)
            : implode(' ', $translatedWords);

        return Str::slug($slugSource);
    }

    protected static function translateSlugWord(string $word): string
    {
        $normalizedWord = static::normalizePersianSlugWord($word);

        $translations = [
            'آموزش' => 'training',
            'اخبار' => 'news',
            'استراتژی' => 'strategy',
            'اصول' => 'principles',
            'افزایش' => 'increase',
            'بازاریابی' => 'marketing',
            'بررسی' => 'review',
            'برنامه' => 'program',
            'بهینه' => 'optimized',
            'بهینه‌سازی' => 'optimization',
            'تجارت' => 'business',
            'تجربه' => 'experience',
            'تحلیل' => 'analysis',
            'توسعه' => 'development',
            'دیجیتال' => 'digital',
            'راهنمای' => 'guide',
            'راهکار' => 'solution',
            'روش' => 'method',
            'روش‌های' => 'methods',
            'رشد' => 'growth',
            'سئو' => 'seo',
            'سایت' => 'website',
            'ساخت' => 'build',
            'طراحی' => 'design',
            'فروش' => 'sales',
            'فروشگاه' => 'store',
            'فروشگاهی' => 'store',
            'کسب' => 'business',
            'کسب‌وکار' => 'business',
            'کسب‌وکارها' => 'businesses',
            'کسب‌وکارهای' => 'businesses',
            'مدیریت' => 'management',
            'محتوا' => 'content',
            'محصول' => 'product',
            'مشتری' => 'customer',
            'مشتریان' => 'customers',
            'مقاله' => 'article',
            'نکات' => 'tips',
            'وب' => 'web',
            'وب‌سایت' => 'website',
        ];

        return $translations[$normalizedWord] ?? Str::slug($word);
    }

    protected static function normalizePersianSlugWord(string $word): string
    {
        $word = str_replace(
            ['ي', 'ك', 'ة', 'ۀ', "\u{200C}"],
            ['ی', 'ک', 'ه', 'ه', '‌'],
            trim($word),
        );

        return preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $word) ?? '';
    }
}
