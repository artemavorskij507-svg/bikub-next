<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\CustomerDiscountCard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Discount-card vault security. The feature is a PERSONAL vault only: a customer
 * stores their OWN store cards (Rema/Coop/KIWI). BiKuBe must NEVER apply a
 * third-party store discount to its own orders, expose cards publicly, or let
 * one customer read another's cards.
 */
final class DiscountCardSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function postCard(User $u, array $fields = [], ?UploadedFile $image = null): \Illuminate\Testing\TestResponse
    {
        $data = array_merge(['store_name' => 'Rema 1000', 'card_number' => '12345'], $fields);
        if ($image) {
            $data['image'] = $image;
        }
        return $this->actingAs($u, 'web')->post('/account/api/discount-cards', $data);
    }

    public function test_owner_can_create_manual_card(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $res = $this->postCard($u);
        $res->assertCreated();
        $this->assertSame(1, CustomerDiscountCard::ownedBy($u->id)->count());
        $card = CustomerDiscountCard::ownedBy($u->id)->first();
        $this->assertSame('Rema 1000', $card->store_name);
    }

    public function test_manual_card_requires_store_name(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $this->actingAs($u, 'web')->post('/account/api/discount-cards', ['card_number' => 'x'])
            ->assertStatus(422)->assertJsonValidationErrors('store_name');
    }

    public function test_image_upload_validation_rejects_non_images(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $this->actingAs($u, 'web')
            ->post('/account/api/discount-cards', ['store_name' => 'X', 'image' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_image_stored_on_private_local_disk(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $res = $this->postCard($u, [], UploadedFile::fake()->image('card.jpg', 60, 40));
        $res->assertCreated();
        $json = $res->json('data');
        $this->assertTrue($json['hasImage']);
        // private disk, never a public URL
        $this->assertStringStartsWith('/account/api/discount-cards/', (string) $json['imageUrl']);
    }

    public function test_owner_can_view_own_image_other_customer_gets_404(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['is_test_fixture' => true]);
        $intruder = User::factory()->create(['is_test_fixture' => true]);

        $card = CustomerDiscountCard::create(['user_id' => $owner->id, 'store_name' => 'KIWI']);
        $card->addMedia(UploadedFile::fake()->image('card.jpg', 60, 40))->toMediaCollection('discount_card', 'local');

        $this->actingAs($owner, 'web')->get('/account/api/discount-cards/'.$card->id.'/image')->assertOk();
        $this->actingAs($intruder, 'web')->get('/account/api/discount-cards/'.$card->id.'/image')->assertNotFound();
    }

    public function test_guest_denied(): void
    {
        $this->get('/account/api/discount-cards')->assertUnauthorized();
    }

    public function test_owner_can_delete_and_media_removed(): void
    {
        Storage::fake('local');
        $u = User::factory()->create(['is_test_fixture' => true]);
        $card = CustomerDiscountCard::create(['user_id' => $u->id, 'store_name' => 'Rema']);
        $card->addMedia(UploadedFile::fake()->image('card.jpg', 60, 40))->toMediaCollection('discount_card', 'local');
        $mediaId = $card->getFirstMedia('discount_card')->id;

        $this->actingAs($u, 'web')->delete('/account/api/discount-cards/'.$card->id)->assertOk();

        $this->assertSame(0, CustomerDiscountCard::ownedBy($u->id)->count());
        $this->assertNull(\Spatie\MediaLibrary\MediaCollections\Models\Media::find($mediaId));
    }

    public function test_cannot_list_another_customers_cards(): void
    {
        $a = User::factory()->create(['is_test_fixture' => true]);
        $b = User::factory()->create(['is_test_fixture' => true]);
        CustomerDiscountCard::create(['user_id' => $a->id, 'store_name' => 'A']);
        CustomerDiscountCard::create(['user_id' => $b->id, 'store_name' => 'B']);

        $res = $this->actingAs($a, 'web')->get('/account/api/discount-cards');
        $cards = $res->json('data.cards');
        $this->assertCount(1, $cards);
        $this->assertSame('A', $cards[0]['storeName']);
    }

    public function test_no_arbitrary_user_id_and_no_public_url(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $res = $this->postCard($u, ['user_id' => 99999]);
        $res->assertCreated();
        $card = CustomerDiscountCard::ownedBy($u->id)->first();
        $this->assertSame($u->id, $card->user_id);
        $this->assertNotSame(99999, $card->user_id);
        // no image -> private url must be null (never a public storage link)
        $this->assertNull($card->imageUrl);
    }
}
