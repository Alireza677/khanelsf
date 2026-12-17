<?php

use App\CMS\Blocks\BlockEditorSaveManager;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Form;
use App\Models\Media;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

require_once __DIR__.'/profile-bootstrap.php';

final class SavePerformanceAuditTest extends TestCase
{
    public function test_focused_save_profile(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        if (getenv('AUDIT_CACHE_MODE') === 'before') {
            $this->assertNotSame('0', getenv('AUDIT_INSTRUMENT'), 'The in-memory before override requires instrumentation.');
        }
        if (getenv('AUDIT_PHASE') === 'phase2' && getenv('AUDIT_STAGE') === 'phase1') {
            $this->assertNotSame('0', getenv('AUDIT_INSTRUMENT'));
            View::addNamespace('audit-baseline', __DIR__.'/phase2/baseline');
            foreach (['block-builder-editor','media-library-url-picker','iconsax-icon-picker','media-library-content-inserter'] as $viewName) {
                View::composer('filament.forms.components.'.$viewName, function ($view) use ($viewName) {
                    $view->setPath(__DIR__.'/phase2/baseline/'.$viewName.'.blade.php');
                });
            }
        }
        // No production connection or disk is used. Schema and all writes die with this process.
        $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
        config(['logging.default' => 'null', 'filesystems.disks.audit' => ['driver' => 'local', 'root' => __DIR__.'/media', 'url' => 'http://localhost/audit', 'throw' => true]]);
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->admin()->create());
        Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin'));
        $fixture = json_decode(file_get_contents(dirname(__DIR__).'/services-template-6-draft-12/template-6-source.json'), true, flags: JSON_THROW_ON_ERROR);
        $document = $fixture['data']['template'] ?? $fixture['data']['document'] ?? null;
        if ($document === null) {
            $find = function ($data) use (&$find) {
                if (is_array($data) && isset($data['blocks'], $data['slug'])) {
                    return $data;
                } foreach (is_array($data) ? $data : [] as $v) {
                    if (is_array($v) && ($r = $find($v))) {
                        return $r;
                    }
                }

return null;
            };
            $document = $find($fixture);
        }
        $this->assertIsArray($document);
        if (getenv('AUDIT_PHASE') === 'phase2' && in_array(getenv('AUDIT_STAGE'), ['phase1','2a'], true)) $this->assertNotSame('0', getenv('AUDIT_INSTRUMENT'));
        $count = (int) (getenv('AUDIT_BLOCKS') ?: 6);
        $mode = getenv('AUDIT_MODE') ?: 'unchanged';
        $editor = getenv('AUDIT_EDITOR') ?: 'template';
        $blocks = [];
        for ($i = 0; $i < $count; $i++) {
            $block = $document['blocks'][$i % count($document['blocks'])];
            $block['data']['block_id'] = (string) Str::ulid();
            $blocks[] = $block;
        }
        $document['blocks'] = app(BlockEditorSaveManager::class)->prepare($blocks, true);
        $document['slug'] = 'audit-fixture';
        // Recreate referenced entities from the snapshot, so real validation can succeed locally.
        $seedReferences = function (array $node) use (&$seedReferences): void {
            if (isset($node['type'], $node['reference_id'])) {
                $id = (int) $node['reference_id'];
                if ($node['type'] === 'page' && ! Page::find($id)) {
                    (new Page)->forceFill(['id' => $id, 'title' => 'Audit referenced page', 'slug' => 'audit-reference-'.$id, 'status' => 'published', 'template' => 'default', 'blocks' => []])->save();
                }
                if ($node['type'] === 'form' && ! Form::find($id)) {
                    (new Form)->forceFill(['id' => $id, 'name' => 'Audit referenced form', 'slug' => 'audit-form-'.$id, 'status' => 'published', 'schema' => [], 'settings' => []])->save();
                }
            }
            foreach ($node as $value) {
                if (is_array($value)) {
                    $seedReferences($value);
                }
            }
        };
        $seedReferences($document['blocks']);
        if ($mode === 'reference') {
            $target = Page::create(['title' => 'Audit target', 'slug' => 'audit-target', 'status' => 'published', 'template' => 'default', 'blocks' => []]);
            foreach ($document['blocks'] as &$block) {
                if ($block['type'] === 'feature_grid') {
                    foreach ($block['data']['content']['items'] as &$item) {
                        $item['button_label'] = 'Audit link';
                        $item['action'] = ['schema_version' => 1, 'type' => 'page', 'reference_id' => $target->id, 'open_in_new_tab' => false];
                    }
                }
            }
            unset($block,$item);
        }
        $mediaCount = (int) (getenv('AUDIT_LIBRARY') ?: 0);
        for ($i = 0; $i < max($mediaCount, $mode === 'media' ? 1 : 0); $i++) {
            $media = Media::create(['model_type' => User::class, 'model_id' => auth()->id(), 'uuid' => (string) Str::uuid(), 'collection_name' => 'media_library', 'name' => 'Audit image', 'file_name' => 'audit.png', 'mime_type' => 'image/png', 'disk' => 'audit', 'conversions_disk' => 'audit', 'size' => 1, 'manipulations' => [], 'custom_properties' => [], 'generated_conversions' => [], 'responsive_images' => [], 'order_column' => $i]);
            Storage::disk('audit')->put($media->getPathRelativeToRoot(), 'audit-only');
            $firstMedia ??= $media;
        }
        $class = $editor === 'page' ? EditPage::class : EditTemplate::class;
        $record = $editor === 'page'
            ? Page::create(['title' => $document['title'], 'slug' => 'audit-page', 'blocks' => $document['blocks'], 'template' => 'default', 'status' => 'published'])
            : Template::create($document);
        DB::listen(function ($q) {
            if (SaveAuditProfile::$active) {
                SaveAuditProfile::$queries[] = ['sql' => $q->sql, 'binding_hash' => hash('sha256', json_encode($q->bindings)), 'ms' => $q->time, 'stack' => array_column(SaveAuditProfile::$stack, 0)];
            }
        });
        Event::listen('eloquent.*', function ($name, $data): void {
            if (SaveAuditProfile::$active) {
                SaveAuditProfile::$events[$name] = (SaveAuditProfile::$events[$name] ?? 0) + 1;
            }
        });
        Event::listen(JobProcessing::class, function (): void {
            if (SaveAuditProfile::$active) {
                SaveAuditProfile::$events['queue.JobProcessing'] = (SaveAuditProfile::$events['queue.JobProcessing'] ?? 0) + 1;
            }
        });
        $component = Livewire\Livewire::test($class, ['record' => $record->id]);
        // Establish a successful canonical baseline and revision before measuring a second save.
        $component->call('save')->assertHasNoFormErrors();
        $record->refresh();
        $initialRevisionCount = $record->revisions()->count();
        $updates = [];
        $state = $component->get('data');
        if ($mode === 'text') {
            $key = array_key_first($state['blocks']);
            $updates['data.blocks.'.$key.'.data.content.title'] = 'Audit text change';
        } elseif ($mode === 'media') {
            $key = array_key_first($state['blocks']);
            $updates['data.blocks.'.$key.'.data.content.media.url'] = $firstMedia->getUrl();
        }
        // Exercise real HTTP Livewire update: checksum, hydration, normal validation, persistence, render, response.
        $reflection = new ReflectionObject($component);
        $property = $reflection->getProperty('lastState');
        $property->setAccessible(true);
        $lastState = $property->getValue($component);
        $snapshot = $lastState->getSnapshot();
        $request = ['components' => [['snapshot' => json_encode($snapshot), 'updates' => $updates, 'calls' => [['path' => '', 'method' => 'save', 'params' => []]]]]];
        // FPM normally starts a fresh request scope. Undo warmup-only resolver/static cache state.
        app()->forgetScopedInstances();
        foreach (get_declared_classes() as $loadedClass) {
            if (! str_starts_with($loadedClass, 'App\\')) {
                continue;
            }
            $type = new ReflectionClass($loadedClass);
            foreach (['mediaLibraryImageItemsCache', 'mediaLibraryVideoItemsCache'] as $cacheName) {
                if ($type->hasProperty($cacheName)) {
                    $type->getProperty($cacheName)->setValue(null, null);
                }
            }
        }
        SaveAuditProfile::reset();
        $started = hrtime(true);
        $response = $this->postJson('/livewire/update', $request, ['X-Livewire' => '']);
        $total = (hrtime(true) - $started) / 1e6;
        SaveAuditProfile::memoryStage('after_request');
        SaveAuditProfile::$active = false;
        $this->assertSame(200, $response->status(), substr($response->getContent(), 0, 800));
        $payload = $response->json();
        $returned = json_decode($payload['components'][0]['snapshot'], true);
        $errors = $returned['memo']['errors'] ?? [];
        $metrics = SaveAuditProfile::$metrics;
        uasort($metrics, fn ($a, $b) => $b['inclusive_ms'] <=> $a['inclusive_ms']);
        $result = ['editor' => $editor, 'blocks' => $count, 'mode' => $mode, 'library_count' => $mediaCount, 'instrumented' => getenv('AUDIT_INSTRUMENT') !== '0', 'total_http_ms' => $total, 'query_count' => count(SaveAuditProfile::$queries), 'query_ms' => array_sum(array_column(SaveAuditProfile::$queries, 'ms')), 'request_json_bytes' => strlen(json_encode($request)), 'response_json_bytes' => strlen($response->getContent()), 'html_bytes' => strlen($payload['components'][0]['effects']['html'] ?? ''), 'snapshot_bytes' => strlen($payload['components'][0]['snapshot']), 'peak_memory_bytes' => memory_get_peak_usage(true), 'metrics' => $metrics, 'queries' => SaveAuditProfile::$queries, 'error_bag' => $errors, 'revision_count' => $record->revisions()->count(), 'new_revisions' => $record->revisions()->count() - $initialRevisionCount, 'fixture_sha256' => hash_file('sha256', dirname(__DIR__).'/services-template-6-draft-12/template-6-source.json')];
        if (getenv('AUDIT_MEMORY') === '1') $result['memory_diagnostic'] = SaveAuditProfile::$memoryStages;
        $result['events'] = SaveAuditProfile::$events;
        $result['actual_library_count'] = Media::where('collection_name', 'media_library')->count();
        $result['request_caches_reset'] = true;
        $documentForHash = $record->fresh()->only($record->getFillable());
        $withoutIds = function (array $value) use (&$withoutIds): array {
            unset($value['block_id']);
            foreach ($value as $key => $child) {
                if (is_array($child)) {
                    $value[$key] = $withoutIds($child);
                }
            }

            return $value;
        };
        $result['persisted_content_sha256'] = hash('sha256', json_encode($withoutIds($documentForHash), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $result['cache_mode'] = getenv('AUDIT_CACHE_MODE') ?: 'after';
        $run = getenv('AUDIT_RUN') ?: '';
        $this->assertMatchesRegularExpression('/^[a-z0-9-]*$/D', $run);
        $phase = getenv('AUDIT_PHASE') ?: 'phase1';
        $this->assertContains($phase, ['phase1', 'phase2']);
        $directory = $run === '' ? __DIR__ : __DIR__.'/'.$phase.'/'.$run;
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $filename = $directory.'/result-'.$editor.'-'.$count.'-'.$mode.'-'.$mediaCount.'-'.($result['instrumented'] ? 'profile' : 'plain').'.json';
        file_put_contents($filename, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        fwrite(STDOUT, json_encode(array_diff_key($result, array_flip(['metrics', 'queries', 'error_bag']))).PHP_EOL);
        $this->assertEmpty($errors);
        Http::assertNothingSent();
        if ($mode === 'text') {
            $this->assertSame('Audit text change', data_get($record->fresh()->blocks, '0.data.content.title'));
        }
        if ($mode === 'media') {
            $this->assertSame((int) $firstMedia->id, data_get($record->fresh()->blocks,'0.data.content.media.source_id'));
        }
    }
}
