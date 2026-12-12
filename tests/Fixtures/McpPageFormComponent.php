<?php

namespace Tests\Fixtures;

use App\Filament\Resources\PageResource;
use Filament\Forms;
use Livewire\Component;

final class McpPageFormComponent extends Component implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;

    public ?array $data = [];

    public function form(Forms\Form $form): Forms\Form
    {
        return PageResource::form($form)->statePath('data');
    }
}
