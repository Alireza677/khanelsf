<?php

namespace App\AI\Providers;

final class OpenAiCodex implements AiProvider
{
    public function id(): string
    {
        return 'openai_codex';
    }

    public function label(): string
    {
        return 'OpenAI Codex';
    }

    public function icon(): string
    {
        return 'heroicon-o-command-line';
    }

    public function documentationUrl(): string
    {
        return 'https://learn.chatgpt.com/docs/extend/mcp';
    }
}
