<?php

namespace App\CMS\Blocks\CustomHtml;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

final class CustomHtmlAuthorization
{
    /** Protect saves and publication, including unchanged code on an existing document. */
    public function authorize(array $blocks, ?User $actor, array $originalBlocks = []): void
    {
        $containsCode = collect([...$blocks, ...$originalBlocks])
            ->contains(static fn ($block): bool => is_array($block) && ($block['type'] ?? null) === 'custom_html');

        if (! $containsCode) {
            return;
        }

        $allowedIds = config('cms.custom_html_admin_ids');
        if (! $actor?->isAdmin() || ! $actor->isActive()
            || ($allowedIds !== null && ! in_array((string) $actor->getKey(), array_map('strval', $allowedIds), true))) {
            throw new AuthorizationException('ذخیره یا انتشار کد سفارشی فقط برای مدیران فعال و مجاز امکان‌پذیر است.');
        }
    }
}
