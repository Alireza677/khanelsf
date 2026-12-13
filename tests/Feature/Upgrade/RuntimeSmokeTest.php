<?php
namespace Tests\Feature\Upgrade;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\TemplateResource;
use App\Filament\Resources\OrderResource;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
use Livewire\Livewire;

final class RuntimeSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_panel_page_builder_and_template_editor_load(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/admin')->assertOk();
        $this->get(PageResource::getUrl('create'))->assertOk()->assertSee('wire:snapshot', false);
        $this->get(TemplateResource::getUrl('create'))->assertOk()->assertSee('wire:snapshot', false);
    }

    public function test_real_order_resource_date_filter_keeps_gregorian_query_contract(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $page = Livewire::test(ListOrders::class)
            ->filterTable('created_at', ['created_from' => '2024-03-20', 'created_until' => '2024-03-21']);
        $query = $page->instance()->getFilteredTableQuery();
        $this->assertContains('2024-03-20', $query->getBindings());
        $this->assertContains('2024-03-21', $query->getBindings());
        $this->assertStringContainsString('created_at', $query->toSql());
    }

    public function test_laravel13_csrf_middleware_enforced_outside_unit_test_bypass(): void
    {
        $this->app->bind(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, EnforceAssessmentCsrf::class);
        $this->withSession(['_token' => 'synthetic-expected'])
            ->postJson(route('client.register.store'), [])
            ->assertStatus(419)->assertJsonPath('code', 'session_expired');
        $this->assertGuest('client');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('orders', 0);
    }
}

final class EnforceAssessmentCsrf extends \Illuminate\Foundation\Http\Middleware\PreventRequestForgery
{
    protected function runningUnitTests() { return false; }
}
