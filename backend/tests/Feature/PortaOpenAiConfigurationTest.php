<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Porta\OpenAiAccessVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortaOpenAiConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_openai_configuration_loads_the_backend_environment_key_without_returning_it(): void
    {
        $this->assertTrue(is_string(config('porta.openai.api_key')) && trim(config('porta.openai.api_key')) !== '');
        $this->assertSame('gpt-image-2.6-sunburst', config('porta.openai.model'));
        $this->assertSame('https://api.openai.com/v1', config('porta.openai.base_url'));
    }

    public function test_missing_key_returns_safe_configuration_error_without_sending_a_request(): void
    {
        Http::preventStrayRequests();
        config(['porta.openai.api_key' => null]);

        $result = app(OpenAiAccessVerifier::class)->verify();

        $this->assertFalse($result['configured']);
        $this->assertFalse($result['verified']);
        $this->assertSame('missing_configuration', $result['status']);
        Http::assertNothingSent();
    }

    public function test_configured_key_stays_server_side_and_successful_model_verification_is_sanitized(): void
    {
        $secret = 'test-secret-that-must-not-leak';
        config([
            'porta.openai.api_key' => $secret,
            'porta.openai.model' => 'gpt-image-2.6-sunburst',
        ]);
        Http::fake([
            'https://api.openai.com/v1/models/gpt-image-2.6-sunburst' => Http::response([
                'id' => 'gpt-image-2.6-sunburst', 'object' => 'model', 'owned_by' => 'openai',
            ]),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->postJson(route('admin.porta.openai.verify'));

        $response->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('verified', true)
            ->assertJsonPath('model', 'gpt-image-2.6-sunburst')
            ->assertJsonMissingPath('api_key')
            ->assertDontSee($secret);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.openai.com/v1/models/gpt-image-2.6-sunburst'
            && $request->hasHeader('Authorization', 'Bearer '.$secret)
            && $request->method() === 'GET');
    }

    public function test_failed_verification_does_not_return_provider_error_body_or_key(): void
    {
        $secret = 'another-test-secret-that-must-not-leak';
        config([
            'porta.openai.api_key' => $secret,
            'porta.openai.model' => 'gpt-image-2.6-sunburst',
        ]);
        Http::fake([
            'https://api.openai.com/v1/models/*' => Http::response([
                'error' => ['message' => 'provider detail '.$secret],
            ], 401),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->postJson(route('admin.porta.openai.verify'));

        $response->assertServiceUnavailable()
            ->assertJsonPath('verified', false)
            ->assertJsonPath('status', 'authentication_failed')
            ->assertDontSee('provider detail')
            ->assertDontSee($secret)
            ->assertJsonMissingPath('error');
    }

    public function test_customer_cannot_run_openai_access_verification(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        Http::preventStrayRequests();

        $this->actingAs($customer)->postJson(route('admin.porta.openai.verify'))->assertForbidden();
        Http::assertNothingSent();
    }
}
