<?php

namespace Tests\Fixtures;

/** Local examples from Concept 02 sections 05/06. Never used by production code. */
final class EditorialPatternsExample
{
    public static function data(string $type, string $surface = 'white'): array
    {
        $data = json_decode(file_get_contents(__DIR__.'/editorial-patterns-examples.json'), true, flags: JSON_THROW_ON_ERROR)[$type];
        $data['settings']['section_layout'] = ['spacing' => 'standard', 'surface' => $surface, 'pattern' => $surface === 'dark' ? 'fading_blueprint' : 'none', 'width' => 'standard'];

        return $data;
    }
}
