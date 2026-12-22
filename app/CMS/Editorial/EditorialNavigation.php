<?php

namespace App\CMS\Editorial;

final class EditorialNavigation
{
    public static function safe(string $url): bool
    {
        return (bool) preg_match('~^(?:/(?!/)|\#|https?://|mailto:|tel:)~i', $url);
    }
}
