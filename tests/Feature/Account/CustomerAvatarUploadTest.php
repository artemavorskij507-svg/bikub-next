<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerAvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_replace_only_their_private_avatar(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAs($customer)->postJson('/account/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('portrait.jpg', 320, 320),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.hasAvatar', true)
            ->assertJsonPath('data.avatarUrl', '/account/api/profile/avatar');

        $this->assertTrue($customer->fresh()->hasMedia('customer_avatar'));
        $this->assertFalse($other->fresh()->hasMedia('customer_avatar'));

        // A caller can only address their own avatar route; absence must not disclose another customer's media.
        $this->actingAs($other)->get('/account/api/profile/avatar')->assertNotFound();
        $this->actingAs($customer)->get('/account/api/profile/avatar')->assertOk();
    }

    public function test_avatar_rejects_non_images_and_oversized_uploads(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();

        $this->actingAs($customer)->postJson('/account/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->create('unsafe.pdf', 20, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('avatar');

        $this->actingAs($customer)->postJson('/account/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('large.png')->size(2049),
        ])->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }
}
