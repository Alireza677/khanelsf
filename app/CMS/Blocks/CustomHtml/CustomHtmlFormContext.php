<?php

namespace App\CMS\Blocks\CustomHtml;

use App\Models\Form;
use App\Services\FormSchema;
use App\Support\FormSubmitConfirmation;

/** Request-specific form metadata, never stored inside administrator-supplied code. */
final class CustomHtmlFormContext
{
    public function prepare(array $data, array $context): array
    {
        $form = empty($data['form_id']) ? null : Form::query()->published()->find($data['form_id']);
        if ($form?->isCalculator()) {
            $form = null;
        }

        return [
            'version' => 1,
            'preview' => ! empty($context['preview']) || ! empty($context['isPreview']),
            'page_id' => $context['page_id'] ?? null,
            'page_url' => $context['page_url'] ?? request()->getRequestUri(),
            'block_id' => $data['block_id'] ?? null,
            'form' => $form ? [
                'submit_url' => route('forms.submit', $form->slug),
                'csrf_token' => csrf_token(),
                'fields' => array_values(array_map(
                    static fn (array $field): string => $field['name'],
                    app(FormSchema::class)->fields($form),
                )),
                'confirmation' => FormSubmitConfirmation::enabled($form) ? FormSubmitConfirmation::text($form) : null,
            ] : null,
        ];
    }
}
