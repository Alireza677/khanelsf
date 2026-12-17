<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Templates\TemplatePublicationValidator;
use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\TemplateResource;
use App\Filament\Resources\TemplateResource\Pages\CreateTemplate;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CustomHtmlTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_template_can_add_edit_reload_and_render_custom_code_without_changing_neighbors(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $template = Template::create([
            'title' => 'Trusted code', 'slug' => 'trusted-code', 'type' => 'service_index',
            'status' => 'published', 'is_default' => true, 'conditions' => ['type' => 'all'],
            'blocks' => [
                ['type' => 'custom_html', 'data' => ['code' => '<div>Existing flat code</div>']],
                ['type' => 'template_archive_header', 'data' => ['title' => 'Existing header']],
            ],
        ]);
        $editor = Livewire::test(EditTemplate::class, ['record' => $template->id]);
        $builder = collect($editor->instance()->form->getFlatComponents())
            ->first(fn ($component): bool => $component instanceof BlockBuilder);
        $picker = array_map(fn ($block): string => $block->getName(), $builder->getBlockPickerBlocks());
        $this->assertSame(1, count(array_keys($picker, 'custom_html', true)));
        $this->assertSame('custom_html', end($picker));

        $editor->call('save')->assertHasNoFormErrors();
        $baseline = $template->fresh()->blocks;
        $this->assertSame('<div>Existing flat code</div>', $baseline[0]['data']['code']);
        $this->assertSame(1, $baseline[0]['data']['schema_version']);
        $this->assertSame('default', $baseline[0]['data']['template']);
        $revisions = $template->revisions()->count();

        $code = "<style>.trusted-code{color:red}</style>\n<div class=\"trusted-code\">Added code</div>\n<script>window.trustedCode = true;</script>";
        $editor->callFormComponentAction('blocks', 'add', arguments: ['block' => 'custom_html']);
        $key = array_key_last($editor->get('data.blocks'));
        $editor->set("data.blocks.{$key}.data.code", $code)->call('save')->assertHasNoFormErrors();
        $saved = $template->fresh()->blocks;
        $this->assertSame($baseline, array_slice($saved, 0, 2));
        $this->assertSame($code, $saved[2]['data']['code']);
        $this->assertSame($revisions + 1, $template->revisions()->count());
        $this->assertSame([], app(TemplatePublicationValidator::class)->validate($template->fresh()->toArray()));
        $this->assertStringContainsString($code, view('partials.page-blocks', ['blocks' => $saved])->render());

        $reloaded = Livewire::test(EditTemplate::class, ['record' => $template->id]);
        $key = array_key_last($reloaded->get('data.blocks'));
        $this->assertSame($code, $reloaded->get("data.blocks.{$key}.data.code"));
        $edited = str_replace('Added code', 'Edited code', $code);
        $reloaded->set("data.blocks.{$key}.data.code", $edited)->call('save')->assertHasNoFormErrors();
        $this->assertSame($edited, $template->fresh()->blocks[2]['data']['code']);
        $this->assertSame($saved[2]['data']['block_id'], $template->fresh()->blocks[2]['data']['block_id']);
        $this->assertSame($revisions + 2, $template->revisions()->count());
        $this->assertSame($template->fresh()->blocks, $template->revisions()->latest('revision_number')->first()->snapshot['blocks']);
        $reloaded->call('save')->assertHasNoFormErrors();
        $this->assertSame($revisions + 2, $template->revisions()->count());
    }

    public function test_new_published_template_validates_required_code_and_can_be_created(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $editor = Livewire::test(CreateTemplate::class)->fillForm([
            'title' => 'New trusted code', 'slug' => 'new-trusted-code',
            'type' => 'blog_index', 'status' => 'published', 'conditions' => ['type' => 'all'],
        ])->callFormComponentAction('blocks', 'add', arguments: ['block' => 'custom_html']);
        $key = array_key_last($editor->get('data.blocks'));
        $editor->call('create')->assertHasFormErrors(["blocks.{$key}.data.code" => 'required']);
        $code = '<style>.new-code{display:block}</style><div class="new-code">Created</div><script>window.createdCode=true;</script>';
        $editor->set("data.blocks.{$key}.data.code", $code)->call('create')->assertHasNoFormErrors();
        $template = Template::where('slug', 'new-trusted-code')->sole();
        $this->assertSame($code, $template->blocks[0]['data']['code']);
        $this->assertSame([], app(TemplatePublicationValidator::class)->validate($template->toArray()));
        $this->get(route('blog.index'))->assertOk()->assertSee($code, false);
    }

    public function test_registration_does_not_bypass_publication_metadata_validation(): void
    {
        $registry = app(BlockRegistry::class);
        $this->assertTrue($registry->has('custom_html'));
        $this->assertSame('partials.blocks.custom_html', $registry->renderView('custom_html', ['code' => '<p>Legacy</p>']));
        $data = ['block_id' => (string) Str::ulid(), 'schema_version' => 1, 'template' => 'default', 'code' => '<p>Trusted</p>'];
        $validate = fn (array $blocks): array => app(TemplatePublicationValidator::class)->validate(['type' => 'service_index', 'blocks' => $blocks]);
        $this->assertSame([], $validate([['type' => 'custom_html', 'data' => $data]]));
        foreach ([['schema_version' => 99], ['template' => '../unregistered'], ['block_id' => '']] as $invalid) {
            $this->assertNotEmpty($validate([['type' => 'custom_html', 'data' => array_replace($data, $invalid)]]));
        }
        $this->assertNotEmpty($validate(array_fill(0, 2, ['type' => 'custom_html', 'data' => $data])));
        $this->assertSame(['Template block at position [0] is not registered.'], $validate([['type' => 'unknown_code', 'data' => $data]]));
    }

    public function test_template_editor_remains_restricted_to_active_admins(): void
    {
        $url = TemplateResource::getUrl('create');
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create(['status' => 'inactive']))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
    }
}
