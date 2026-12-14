<?php

namespace App\AI\Providers;

final class AiProviderRegistry
{
    /** New providers opt in here; authorization remains shared and deployment-owned. */
    public function all(): array
    {
        return [new OpenAiCodex];
    }

    public function get(string $id): AiProvider
    {
        foreach ($this->all() as $provider) {
            if ($provider->id() === $id) {
                return $provider;
            }
        }
        abort(404);
    }
}
