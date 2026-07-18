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

    public function test_authenticated_customer_uploads_supported_image_types(): void
    {
        foreach (['jpg', 'png', 'webp'] as $extension) {
            Storage::fake('local');
            $customer = User::factory()->create();
            $response = $this->actingAs($customer)->postJson('/account/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('portrait.'.$extension, 320, 320)]);
            $response->assertOk()->assertJsonPath('data.hasAvatar', true)->assertJsonPath('data.avatarUrl', '/account/api/profile/avatar');
            $this->assertSame(1, $customer->fresh()->getMedia('customer_avatar')->count());
        }
    }

    public function test_replacement_leaves_one_private_media_row_and_removes_old_file(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $this->actingAs($customer)->postJson('/account/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('first.png', 320, 320)])->assertOk();
        $first = $customer->fresh()->getFirstMedia('customer_avatar');
        $this->assertNotNull($first);
        $firstPath = $first->getPathRelativeToRoot();
        Storage::disk('local')->assertExists($firstPath);

        $this->actingAs($customer)->postJson('/account/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('second.jpg', 320, 320)])->assertOk();
        $media = $customer->fresh()->getMedia('customer_avatar');
        $this->assertCount(1, $media);
        $this->assertNotSame($first->id, $media->first()->id);
        Storage::disk('local')->assertMissing($firstPath);
        $this->assertSame(1, $customer->fresh()->media()->where('collection_name', 'customer_avatar')->count());
    }

    public function test_avatar_validation_rejects_invalid_type_size_and_dimensions(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        foreach ([
            UploadedFile::fake()->create('unsafe.pdf', 20, 'application/pdf'),
            UploadedFile::fake()->image('large.png')->size(2049),
            UploadedFile::fake()->image('small.png', 63, 64),
            UploadedFile::fake()->image('wide.png', 4097, 320),
        ] as $avatar) {
            $this->actingAs($customer)->postJson('/account/api/profile/avatar', ['avatar' => $avatar])->assertUnprocessable()->assertJsonValidationErrors('avatar');
        }
    }

    public function test_guests_are_denied_and_current_user_avatar_is_private_with_safe_headers(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $this->postJson('/account/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('portrait.jpg', 320, 320)])->assertUnauthorized();
        $this->get('/account/api/profile/avatar')->assertUnauthorized();
        $this->actingAs($customer)->postJson('/account/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('portrait.jpg', 320, 320)])->assertOk();
        $this->actingAs($other)->get('/account/api/profile/avatar')->assertNotFound();
        $response = $this->actingAs($customer)->get('/account/api/profile/avatar');
        $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Disposition', 'inline; filename="avatar.jpg"');
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->headers->get('Content-Length'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertFalse($response->getContent());
        $this->assertStringNotContainsString(storage_path(), json_encode($response->headers->all(), JSON_THROW_ON_ERROR));
    }
}
