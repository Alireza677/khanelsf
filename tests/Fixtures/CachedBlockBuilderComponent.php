<?php

namespace Tests\Fixtures;

use App\CMS\Actions\Filament\ActionPicker;
use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\Concerns\InteractsWithBlockInspectors;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class CachedBlockBuilderComponent extends Component implements Forms\Contracts\HasForms
{
    use Forms\Concerns\InteractsWithForms;
    use InteractsWithBlockInspectors {
        InteractsWithBlockInspectors::makeForm insteadof Forms\Concerns\InteractsWithForms;
    }

    public ?array $data = [];

    public int $schemaBuilds = 0;

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            BlockBuilder::make('blocks')
                ->blocks(function (): array {
                    $this->schemaBuilds++;

                    return [Forms\Components\Builder\Block::make('card')->schema([
                        Forms\Components\TextInput::make('title')->required(),
                        Forms\Components\Toggle::make('show_secret'),
                        Forms\Components\TextInput::make('secret')
                            ->hidden(fn (Get $get): bool => ! $get('show_secret'))
                            ->dehydratedWhenHidden(),
                        Forms\Components\Toggle::make('requires_action'),
                        ActionPicker::make('action')->required(fn (Get $get): bool => (bool) $get('requires_action')),
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('marker')->label('Original action'),
                        ]),
                        Forms\Components\ViewField::make('image_url')->view('filament.forms.components.media-library-url-picker')->viewData(['images' => []]),
                        Forms\Components\ViewField::make('icon')->view('filament.forms.components.iconsax-icon-picker'),
                    ]), Forms\Components\Builder\Block::make('alternate')->schema([
                        Forms\Components\TextInput::make('other')->required(),
                    ])];
                })
                ->cacheBlockDefinitionsUsing(fn (Get $get): array => [
                    $get('target'), array_column($get('blocks') ?? [], 'type'), config('cms.hero_v2_editor_runtime'),
                ]),
        ]);
    }

    public function save(): void
    {
        $this->form->getState();
    }

    public function render(): View
    {
        return view('testing.builder-lifecycle');
    }
}
