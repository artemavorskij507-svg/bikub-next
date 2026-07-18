<?php

namespace Tests\Feature\Broadcast;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRouteProbeTest extends TestCase
{
    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => 'probe_' . uniqid() . '@bikube.cloud',
            'password' => Hash::make('TempPass123!'),
            'communication_preferences' => ['email' => true, 'sms' => false, 'push' => false, 'marketing' => false],
        ]);
    }

    public function test_guest_gets_403(): void
    {
        $response = $this->postJson('/broadcasting/auth', [
            'channel_name' => 'private-user.999999',
            'socket_id' => '12345.678',
        ]);
        fwrite(STDERR, "\n[GUEST] status=" . $response->getStatusCode() . "\n");
        $this->assertContains($response->getStatusCode(), [401, 403]);
    }

    public function test_authenticated_own_channel_is_200(): void
    {
        $user = $this->makeUser();
        $response = $this->actingAs($user)->postJson('/broadcasting/auth', [
            'channel_name' => 'private-user.' . $user->id,
            'socket_id' => '12345.678',
        ]);
        fwrite(STDERR, "\n[AUTH own] status=" . $response->getStatusCode() . " body=" . mb_substr($response->getContent(), 0, 200) . "\n");
        $user->delete();
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_authenticated_other_channel_is_403(): void
    {
        $owner = $this->makeUser();
        $intruder = $this->makeUser();
        $response = $this->actingAs($intruder)->postJson('/broadcasting/auth', [
            'channel_name' => 'private-user.' . $owner->id,
            'socket_id' => '12345.678',
        ]);
        fwrite(STDERR, "\n[AUTH other] status=" . $response->getStatusCode() . " body=" . mb_substr($response->getContent(), 0, 200) . "\n");
        $owner->delete();
        $intruder->delete();
        $this->assertSame(403, $response->getStatusCode());
    }
}
