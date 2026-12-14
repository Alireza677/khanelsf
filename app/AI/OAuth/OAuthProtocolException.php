<?php

namespace App\AI\OAuth;

use RuntimeException;

final class OAuthProtocolException extends RuntimeException
{
    public function __construct(public readonly string $error = 'invalid_request', public readonly int $status = 400)
    {
        // Never embed request data, tokens, database bindings or redirect URIs.
        parent::__construct('OAuth request rejected.');
    }
}
