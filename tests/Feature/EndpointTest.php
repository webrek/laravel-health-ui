<?php

namespace Webrek\HealthUi\Tests\Feature;

use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Webrek\HealthUi\Contracts\Check;
use Webrek\HealthUi\HealthChecker;
use Webrek\HealthUi\Result;
use Webrek\HealthUi\Tests\TestCase;

class EndpointTest extends TestCase
{
    public function test_json_endpoint_is_200_when_healthy(): void
    {
        config(['health-ui.checks' => ['database' => ['enabled' => true]]]);

        $this->getJson('/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok', 'healthy' => true]);
    }

    public function test_json_endpoint_is_503_when_unhealthy(): void
    {
        config(['health-ui.checks' => [
            'disk_space' => ['enabled' => true, 'path' => sys_get_temp_dir(), 'warning_threshold' => 0, 'failure_threshold' => 0],
        ]]);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertJson(['status' => 'failed', 'healthy' => false]);
    }

    public function test_status_page_renders_html(): void
    {
        config(['health-ui.checks' => ['database' => ['enabled' => true]]]);

        $this->get('/health')
            ->assertOk()
            ->assertSee('Operational')
            ->assertDontSee('database');
    }

    public function test_public_json_and_html_do_not_reveal_exception_details(): void
    {
        $this->app->instance(HealthChecker::class, new HealthChecker([new class implements Check
        {
            public function name(): string
            {
                return 'internal-check';
            }

            public function run(): Result
            {
                throw new RuntimeException('private-fixture-path');
            }
        }]));

        $this->getJson('/health')->assertStatus(503)
            ->assertExactJson(['status' => 'failed', 'healthy' => false]);
        $this->get('/health')->assertStatus(503)
            ->assertDontSee('private-fixture-path')->assertDontSee('internal-check')
            ->assertViewHas('report', fn ($report): bool => $report->results === []);
    }

    public function test_details_fail_closed_without_a_gate_or_for_an_unauthorized_user(): void
    {
        $this->getJson('/health?details=1')->assertForbidden();
        Gate::define('viewHealthDetails', fn ($user): bool => false);
        $this->actingAs(new GenericUser(['id' => 42]));
        $this->getJson('/health?details=1')->assertForbidden();
    }

    public function test_authorized_operator_can_explicitly_request_the_existing_detailed_format(): void
    {
        config(['health-ui.checks' => ['database' => ['enabled' => true]]]);
        Gate::define('viewHealthDetails', fn ($user): bool => $user->getAuthIdentifier() === 42);
        $this->actingAs(new GenericUser(['id' => 42]));

        $this->getJson('/health?details=1')->assertOk()
            ->assertJsonStructure(['status', 'healthy', 'checks' => [['name', 'status', 'message', 'meta', 'duration_ms']]]);
        $this->get('/health?details=1')->assertOk()->assertSee('database');
        // Authorization never makes the ordinary public URL reveal details.
        $this->getJson('/health')->assertExactJson(['status' => 'ok', 'healthy' => true]);
    }
}
