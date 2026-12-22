<?php

namespace App\Http\Controllers;

use App\CMS\Editorial\EditorialContent;
use App\CMS\Editorial\EditorialLayouts;
use App\CMS\Editorial\EditorialPreviewFixture;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class EditorialArticlesController extends Controller
{
    public function fixture(Request $request, Page $page, EditorialPreviewFixture $fixture): JsonResponse
    {
        abort_unless($request->user()?->is_admin && $page->template === EditorialLayouts::PAGE, 403);
        $input = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1', 'max:1000'], 'category' => ['nullable', 'integer', 'min:1'], 'ids' => ['nullable', 'array', 'max:100'], 'ids.*' => ['integer', 'min:1']]);
        $cards = collect($fixture->cards());
        if (isset($input['ids'])) {
            $cards = $cards->whereIn('id', $input['ids']);
        }
        if ($input['category'] ?? null) {
            $cards = $cards->where('category_id', (int) $input['category']);
        }
        if ($input['q'] ?? null) {
            $cards = $cards->filter(fn ($card) => str_contains($card['title'], $input['q']));
        }
        $offset = ((int) ($input['page'] ?? 1) - 1) * 5;
        $size = isset($input['ids']) ? 100 : 5;
        $articles = $cards->slice($offset, $size)->values();

        return response()->json(['html' => view('editorial.stream', compact('articles'))->render(), 'ids' => $articles->pluck('id'), 'has_more' => $cards->count() > $offset + $size])->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function __invoke(Request $request, Page $page, EditorialContent $content): JsonResponse
    {
        $adminPreview = $request->routeIs('editorial.preview.real-articles') && $request->user()?->is_admin;
        abort_unless($page->template === EditorialLayouts::PAGE && ($adminPreview || Page::query()->published()->whereKey($page->id)->exists()), 404);
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:120'], 'category' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'ids' => ['nullable', 'array', 'max:100'], 'ids.*' => ['integer', 'min:1'],
        ]);
        $query = $content->query();
        if (isset($input['ids'])) {
            $query->whereIn('id', $input['ids']);
        }
        if ($category = $input['category'] ?? null) {
            $query->whereIn('category_id', Category::descendantIds($category));
        }
        if (filled($input['q'] ?? null)) {
            $q = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $input['q']);
            $query->where(fn ($query) => $query->where('title', 'like', '%'.$q.'%')->orWhere('excerpt', 'like', '%'.$q.'%'));
        }
        $results = $query->simplePaginate(isset($input['ids']) ? 100 : 5);
        $articles = $results->getCollection()->map(fn (Post $post) => $content->card($post));

        return response()->json([
            'html' => view('editorial.stream', compact('articles'))->render(),
            'ids' => $articles->pluck('id'), 'has_more' => $results->hasMorePages(),
        ])->header('Cache-Control', 'no-store');
    }
}
