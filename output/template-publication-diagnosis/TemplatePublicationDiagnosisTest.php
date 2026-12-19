<?php

use App\CMS\Application\Pages\PagePersistence;
use App\CMS\Templates\TemplatePublicationValidator;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Form;
use App\Models\Media;
use App\Models\Page;
use App\Models\Revision;
use App\Models\Template;
use App\Models\User;
use App\Services\TemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TemplatePublicationDiagnosisTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_eleven_block_editor_publication_and_failure_rollback(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        Page::factory()->create(['id' => 2, 'slug' => 'about', 'status' => 'published']);
        Form::forceCreate(['id' => 7, 'name' => 'Local consultation', 'slug' => 'consultation', 'status' => 'published', 'display_mode' => 'modal']);
        $document = json_decode(file_get_contents(base_path('output/services-archive-three-sections/draft-template-14.json')), true)['data']['template'];
        $blocks = $document['blocks'];
        $sourceBytes = strlen(json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        foreach ([42, 45, 73, 74, 75] as $id) {
            $media = Media::forceCreate(['id' => $id, 'model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Local media '.$id, 'file_name' => 'test.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 8, 'manipulations' => [], 'custom_properties' => [], 'generated_conversions' => [], 'responsive_images' => []]);
            Storage::disk('public')->put($media->getPathRelativeToRoot(), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6v9sAAAAASUVORK5CYII='));
            if ($id === 73) {
                $blocks[0]['data']['content']['media']['url'] = $media->getUrl();
            }
        }
        $old = Template::create(['title' => 'Previous published archive', 'slug' => 'previous-archive', 'type' => 'service_index', 'status' => 'published', 'is_default' => true, 'priority' => 10, 'conditions' => ['type' => 'all'], 'blocks' => array_slice($blocks, 0, 8)]);
        $candidate = Template::create(['title' => $document['title'], 'slug' => 'publication-diagnosis', 'type' => 'service_index', 'status' => 'draft', 'is_default' => false, 'priority' => 0, 'conditions' => ['type' => 'all'], 'blocks' => $blocks]);
        $oldFingerprint = app(PagePersistence::class)->templateFingerprint($old);
        $report = ['source' => 'Saved MCP readback of draft 14, revision 320; not the inaccessible current Production revision.', 'blocks' => count($blocks), 'source_document_bytes' => $sourceBytes, 'memory_limit' => ini_get('memory_limit'), 'max_execution_time' => ini_get('max_execution_time'), 'post_max_size' => ini_get('post_max_size'), 'pre_validation' => app(TemplatePublicationValidator::class)->validate($candidate->toArray())];
        $this->write($report + ['stage' => 'before_mount']);
        $start = microtime(true);
        $editor = Livewire::test(EditTemplate::class, ['record' => $candidate->id]);
        $report['mount_seconds'] = microtime(true) - $start;
        $report['snapshot_bytes'] = strlen(json_encode($editor->snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->write($report + ['stage' => 'before_publish']);
        $start = microtime(true);
        $editor->set(['data.status' => 'published', 'data.is_default' => true, 'data.priority' => 20]);
        $report['update_state_seconds'] = microtime(true) - $start;
        $start = microtime(true);
        $editor->call('save');
        $report['save_seconds'] = microtime(true) - $start;
        $response = (new ReflectionProperty($editor, 'lastState'))->getValue($editor)->getResponse();
        $report['response'] = ['status' => $response->status(), 'content_type' => $response->headers->get('content-type'), 'bytes' => strlen($response->getContent()), 'valid_json' => json_decode($response->getContent(), true) !== null];
        $report['form_errors'] = $editor->instance()->getErrorBag()->toArray();
        $report['peak_memory_bytes'] = memory_get_peak_usage(true);
        $this->write($report + ['stage' => 'after_publish']);
        $editor->assertHasNoFormErrors();
        $this->assertSame('published', $candidate->fresh()->status);
        $this->assertTrue($candidate->fresh()->is_default);
        $this->assertSame($oldFingerprint, app(PagePersistence::class)->templateFingerprint($old->fresh()));
        $this->assertSame($candidate->id, app(TemplateService::class)->findTemplateFor('service_index')->id);
        $this->assertSame('published', $candidate->revisions()->latest('revision_number')->first()->snapshot['status']);
        $report['success'] = ['candidate_published' => true, 'previous_unchanged' => true, 'selected' => $candidate->id, 'revisions' => $candidate->revisions()->get(['revision_number', 'event'])->toArray()];

        // Force a failure after UPDATE, while the Revision insert is being attempted.
        app(PagePersistence::class)->updateTemplate($candidate, ['status' => 'draft', 'is_default' => false, 'priority' => 0], $user->id);
        $beforeFailure = app(PagePersistence::class)->templateFingerprint($candidate->fresh());
        $revisionCount = $candidate->revisions()->count();
        $throw = true;
        Revision::creating(function (Revision $revision) use (&$throw, $candidate): void {
            if ($throw && $revision->revisionable_type === $candidate->getMorphClass() && $revision->revisionable_id === $candidate->id) {
                throw new RuntimeException('Deliberate local revision insertion failure');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $editor->call('save');
            $this->fail('The injected failure did not run.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Deliberate local revision insertion failure', $exception->getMessage());
        } finally {
            $throw = false;
        }
        $this->assertSame($beforeFailure, app(PagePersistence::class)->templateFingerprint($candidate->fresh()));
        $this->assertSame($revisionCount, $candidate->revisions()->count());
        $this->assertSame($oldFingerprint, app(PagePersistence::class)->templateFingerprint($old->fresh()));
        $this->assertSame($old->id, app(TemplateService::class)->findTemplateFor('service_index')->id);
        $report['forced_revision_failure'] = ['candidate_rolled_back' => true, 'revision_count_unchanged' => true, 'previous_unchanged' => true, 'previous_still_selected' => true];

        // A normal validation failure is an error bag in HTTP 200, not the Livewire error modal.
        $this->withExceptionHandling();
        $editor = Livewire::test(EditTemplate::class, ['record' => $candidate->id]);
        $editor->set(['data.title' => '', 'data.status' => 'published', 'data.is_default' => true])->call('save')->assertHasFormErrors(['title' => 'required']);
        $response = (new ReflectionProperty($editor, 'lastState'))->getValue($editor)->getResponse();
        $this->assertSame(200, $response->status());
        $this->assertSame($old->id, app(TemplateService::class)->findTemplateFor('service_index')->id);
        $report['validation_failure'] = ['status' => $response->status(), 'valid_json' => json_decode($response->getContent(), true) !== null, 'errors' => $editor->instance()->getErrorBag()->toArray(), 'previous_still_selected' => true];
        $this->write($report + ['stage' => 'completed']);
    }

    private function write(array $report): void
    {
        file_put_contents(__DIR__.'/local-editor-evidence.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
