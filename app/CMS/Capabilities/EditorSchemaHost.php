<?php

namespace App\CMS\Capabilities;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Livewire\Component;

/** An unmounted form owner. Discovery never fills, validates or saves this form. */
final class EditorSchemaHost extends Component implements HasForms
{
    use InteractsWithForms;

    public array $data = [];
}
