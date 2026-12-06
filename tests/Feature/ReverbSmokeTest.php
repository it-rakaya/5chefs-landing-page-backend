<?php

namespace Tests\Feature;

use App\Events\ReverbSmokeTest as SmokeEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReverbSmokeTest extends TestCase
{
    use RefreshDatabase;

    private const SUBSCRIPTION = ['socket_id' => '123.456', 'channel_name' => 'private-reverb.smoke'];

    private function configureSmoke(string $environment, bool $enabled): void
    {
        $this->app->detectEnvironment(fn () => $environment);
        config([
            'reverb.smoke_enabled' => $enabled,
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
        ]);
        require base_path('routes/channels.php');
    }

    public function test_guest_cannot_authorize_a_subscription(): void
    {
        $this->configureSmoke('local', true);

        $this->postJson('/broadcasting/auth', self::SUBSCRIPTION)->assertUnauthorized();
    }

    public function test_authenticated_user_without_permission_cannot_subscribe(): void
    {
        $this->configureSmoke('local', true);
        $this->actingAs(User::factory()->create());

        $this->postJson('/broadcasting/auth', self::SUBSCRIPTION)->assertForbidden();
    }

    public static function environments(): array
    {
        return [
            ['local', true, true], ['staging', true, true],
            ['local', false, false], ['staging', false, false], ['production', true, false],
        ];
    }

    #[DataProvider('environments')]
    public function test_staff_subscription_and_event_follow_the_environment_flag(string $environment, bool $flag, bool $allowed): void
    {
        $this->seed();
        $this->configureSmoke($environment, $flag);
        $this->actingAs(User::factory()->create()->assignRole('kitchen_staff'));

        $response = $this->postJson('/broadcasting/auth', self::SUBSCRIPTION);

        $this->assertSame($allowed, (new SmokeEvent('sample'))->broadcastWhen());
        if ($allowed) {
            $response->assertOk()->assertJsonStructure(['auth']);
        } else {
            $response->assertForbidden();
        }
    }
}
