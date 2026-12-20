<?php

namespace Tests\Feature;

use App\CMS\Application\Pages\PagePersistence;
use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Models\Form;
use App\Models\Page;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StandalonePageTest extends TestCase
{
    use RefreshDatabase;

    private function blocks(): array
    {
        return [['type' => 'custom_html', 'data' => [
            'code' => file_get_contents(resource_path('custom-html/alireza-ameri-portfolio.html')),
        ]]];
    }

    public function test_standalone_removes_only_public_chrome_and_retains_shared_head_and_infrastructure(): void
    {
        $page = Page::factory()->published()->create([
            'slug' => 'standalone', 'title' => 'Standalone title', 'template' => 'standalone',
            'seo_title' => 'Standalone SEO', 'seo_description' => 'Standalone description', 'blocks' => $this->blocks(),
        ]);
        $response = $this->get('/standalone')->assertOk()->assertViewIs('page')
            ->assertSee('<title>Standalone SEO', false)
            ->assertSee('name="description" content="Standalone description"', false)
            ->assertSee('rel="canonical"', false)->assertSee('application/ld+json', false)
            ->assertSee('data-site-font', false)->assertSee('class="king-standalone"', false)
            ->assertSee($page->blocks[0]['data']['code'], false)
            ->assertDontSee('data-site-header', false)
            ->assertDontSee('<footer class="site-footer', false)
            ->assertDontSee('class="content-block custom-html-block"', false)
            ->assertDontSee('<h1>Standalone title</h1>', false);
        preg_match('/<main>(.*?)<\/main>/s', $response->getContent(), $main);
        $this->assertStringNotContainsString('class="container"', $main[1]);
        // Existing shared infrastructure remains outside the standalone content.
        $response->assertSee('__formActionModalInitialized', false);
    }

    public function test_default_and_landing_keep_their_header_footer_container_and_block_wrapper(): void
    {
        foreach (['default', 'landing'] as $template) {
            Page::factory()->published()->create([
                'slug' => $template, 'template' => $template, 'blocks' => $this->blocks(),
            ]);
            $this->get('/'.$template)->assertOk()->assertSee('data-site-header', false)
                ->assertSee('<footer class="site-footer', false)
                ->assertSee('class="container"', false)
                ->assertSee('class="content-block custom-html-block"', false)
                ->assertDontSee('class="king-standalone"', false);
        }
    }

    public function test_preview_and_public_use_the_same_content_renderer_with_preview_form_protection(): void
    {
        $form = Form::create([
            'name' => 'QA form', 'slug' => 'qa-form', 'status' => 'published', 'type' => 'normal',
            'schema' => ['fields' => []], 'settings' => [],
        ]);
        $blocks = $this->blocks();
        $blocks[0]['data']['form_id'] = $form->id;
        $page = Page::factory()->published()->create(['template' => 'standalone', 'blocks' => $blocks]);
        $this->actingAs(User::factory()->admin()->create());
        $preview = $this->get(route('admin.preview.pages.show', $page))->assertOk()->assertViewIs('page')
            ->assertSee($blocks[0]['data']['code'], false)
            ->assertSee('"preview":true', false)->assertSee('data-king-custom-html-context', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $public = $this->get('/'.$page->slug)->assertOk()->assertViewIs('page')
            ->assertSee('"preview":false', false)->assertSee('csrf_token', false);
        foreach ([$preview, $public] as $response) {
            $response->assertSee('class="king-standalone"', false)->assertDontSee('data-site-header', false);
        }
    }

    public function test_standalone_legacy_content_and_legacy_home_route_do_not_add_an_automatic_title(): void
    {
        Page::factory()->published()->create([
            'slug' => 'home', 'title' => 'Automatic fixture title', 'template' => 'standalone',
            'content' => '<p>Owned content</p>', 'blocks' => [],
        ]);
        foreach (['/', '/home'] as $url) {
            $this->get($url)->assertOk()->assertViewIs('page')->assertSee('<p>Owned content</p>', false)
                ->assertDontSee('<h1>Automatic fixture title</h1>', false)->assertDontSee('data-site-header', false);
        }
    }

    public function test_full_html_round_trips_through_create_edit_and_reopen_without_sanitizing(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $code = $this->blocks()[0]['data']['code'];
        $this->assertGreaterThan(147000, strlen($code));
        $this->assertStringContainsString('متن خلاصه پروژه با موفقیت در حافظه کلیپ‌بورد کپی شد.', $code);
        $this->assertStringNotContainsString('???', $code);
        Livewire::test(CreatePage::class)->fillForm([
            'title' => 'Round trip', 'slug' => 'round-trip', 'template' => 'standalone',
            'status' => 'draft', 'blocks' => $this->blocks(),
        ])->call('create')->assertHasNoFormErrors();
        $page = Page::where('slug', 'round-trip')->sole();
        $this->assertSame($code, $page->blocks[0]['data']['code']);
        Livewire::test(EditPage::class, ['record' => $page->id])
            ->set('data.title', 'Round trip reopened')->call('save')->assertHasNoFormErrors();
        $reopened = Livewire::test(EditPage::class, ['record' => $page->id]);
        $this->assertSame($code, array_values($reopened->get('data.blocks'))[0]['data']['code']);
        $this->assertSame('standalone', $page->fresh()->template);
        $this->assertSame('draft', $page->fresh()->status);
        $this->assertSame($code, $page->fresh()->revisions()->latest('revision_number')->first()->snapshot['blocks'][0]['data']['code']);
    }

    public function test_raw_code_saves_and_publication_require_an_active_authorized_admin_on_the_server(): void
    {
        $page = Page::factory()->create(['status' => 'draft', 'blocks' => $this->blocks()]);
        $admin = User::factory()->admin()->create();
        $actors = [null, User::factory()->create(), User::factory()->admin()->create(['status' => 'inactive'])];
        foreach ($actors as $actor) {
            try {
                app(PagePersistence::class)->update($page, ['status' => 'published'], $actor?->id);
                $this->fail('Code publication was allowed without an authorized active admin.');
            } catch (AuthorizationException) {
                $this->assertSame('draft', $page->fresh()->status);
            }
        }
        config()->set('cms.custom_html_admin_ids', []);
        try {
            app(PagePersistence::class)->update($page, ['title' => 'Forbidden code save'], $admin->id);
            $this->fail('Explicit code-admin restriction was bypassed.');
        } catch (AuthorizationException) {
            $this->assertNotSame('Forbidden code save', $page->fresh()->title);
        }
        config()->set('cms.custom_html_admin_ids', [$admin->id]);
        app(PagePersistence::class)->update($page, ['title' => 'Authorized code save'], $admin->id);
        $this->assertSame('Authorized code save', $page->fresh()->title);
    }

    public function test_livewire_cannot_save_or_publish_code_when_the_admin_is_outside_the_code_allowlist(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $page = Page::factory()->create(['status' => 'draft', 'blocks' => $this->blocks()]);
        config()->set('cms.custom_html_admin_ids', []);
        Livewire::test(EditPage::class, ['record' => $page->id])
            ->set('data.status', 'published')->call('save')->assertForbidden();
        $this->assertSame('draft', $page->fresh()->status);
    }
}
