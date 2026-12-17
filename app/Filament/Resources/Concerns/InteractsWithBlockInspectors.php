<?php

namespace App\Filament\Resources\Concerns;

use App\Filament\Forms\BlockEditorForm;
use Filament\Forms\Form;

/** Presentation state, deliberately outside the persisted form document. */
trait InteractsWithBlockInspectors
{
    public array $blockInspectorSelections = [];

    protected function makeForm(): Form
    {
        return BlockEditorForm::make($this);
    }
}
