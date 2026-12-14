<?php

namespace App\AI\Providers;

interface AiProvider
{
    public function id(): string;

    public function label(): string;

    public function icon(): string;

    public function documentationUrl(): string;
}
