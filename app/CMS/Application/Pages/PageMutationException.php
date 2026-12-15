<?php

namespace App\CMS\Application\Pages;

final class PageMutationException extends \RuntimeException
{
    public function __construct(public readonly string $errorCode, public readonly array $details = [])
    {
        parent::__construct($errorCode);
    }
}
