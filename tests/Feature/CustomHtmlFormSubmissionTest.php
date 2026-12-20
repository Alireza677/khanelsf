<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Lead;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomHtmlFormSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $settings = []): Form
    {
        return Form::create([
            'name' => 'QA collaboration', 'slug' => 'qa-collaboration', 'status' => 'published',
            'type' => 'normal', 'lead_generation_enabled' => true, 'schema_version' => 2,
            'schema' => ['fields' => array_map(static fn ($name, $type, $required): array => [
                'key' => $name, 'type' => $type, 'label' => $name, 'required' => $required,
            ], ['name', 'contact', 'email', 'phone', 'message'], ['text', 'text', 'email', 'tel', 'textarea'], [true, true, false, false, true])],
            'settings' => ['success_message' => 'درخواست ثبت شد.', ...$settings],
        ]);
    }

    private function payload(): array
    {
        return ['name' => 'QA fixture', 'contact' => 'qa@example.test', 'email' => 'qa@example.test', 'phone' => '', 'message' => 'QA project brief', 'website' => ''];
    }

    public function test_json_submission_uses_the_existing_submission_and_lead_pipeline(): void
    {
        $form = $this->form();
        $this->postJson(route('forms.submit', $form->slug), $this->payload())
            ->assertOk()->assertJson(['ok' => true, 'message' => 'درخواست ثبت شد.']);
        $this->assertSame(1, FormSubmission::count());
        $this->assertSame('QA project brief', FormSubmission::sole()->payload['message']);
        $this->assertSame('qa@example.test', Lead::sole()->email);
        // Existing regular forms continue to redirect.
        $this->from('/source')->post(route('forms.submit', $form->slug), $this->payload())->assertRedirect('/source');
    }

    public function test_validation_honeypot_and_confirmation_fail_without_creating_submissions(): void
    {
        $form = $this->form(['submit_confirmation_enabled' => true, 'submit_confirmation_text' => 'QA consent']);
        $url = route('forms.submit', $form->slug);
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'contact', 'message', '_submit_confirmation']);
        $this->postJson($url, [...$this->payload(), 'website' => 'bot.example', '_submit_confirmation' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('website');
        $this->postJson($url, [...$this->payload(), 'email' => 'invalid', '_submit_confirmation' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame(0, FormSubmission::count());
        $this->postJson($url, [...$this->payload(), '_submit_confirmation' => '1'])->assertOk();
        $this->assertTrue(FormSubmission::sole()->payload['_submit_confirmation_audit']['confirmed']);
    }

    public function test_existing_submission_rate_limit_also_protects_json_requests(): void
    {
        $form = $this->form();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('forms.submit', $form->slug), [])->assertUnprocessable();
        }
        $this->postJson(route('forms.submit', $form->slug), $this->payload())->assertStatus(429);
        $this->assertSame(0, FormSubmission::count());
    }

    public function test_csrf_is_required_and_an_unpublished_form_is_not_a_json_backdoor(): void
    {
        $this->app->bind(ValidateCsrfToken::class, StandaloneStrictCsrf::class);
        $form = $this->form();
        $this->postJson(route('forms.submit', $form->slug), $this->payload())->assertStatus(419);
        $this->withSession(['_token' => 'qa-csrf-token'])->postJson(route('forms.submit', $form->slug), [
            ...$this->payload(), '_token' => 'qa-csrf-token',
        ])->assertOk();
        $form->update(['status' => 'draft']);
        $this->withSession(['_token' => 'qa-csrf-token'])->postJson(route('forms.submit', $form->slug), [
            ...$this->payload(), '_token' => 'qa-csrf-token',
        ])->assertNotFound();
    }
}

class StandaloneStrictCsrf extends ValidateCsrfToken
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}
