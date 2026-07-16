<?php

namespace Tests\Feature\Orders;

use App\Models\BillingDocument;
use App\Models\User;
use App\Services\Finance\BillingDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BillingDocumentAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function document(): BillingDocument
    {
        return BillingDocument::create([
            'document_number' => 'INV-'.uniqid(), 'document_type' => 'invoice', 'status' => 'draft',
            'currency' => 'NOK', 'subtotal_amount' => 100, 'tax_amount' => 0, 'total_amount' => 100,
        ]);
    }

    public function test_attach_document_stores_the_first_file(): void
    {
        $document = $this->document();
        $actor = User::factory()->create();

        $media = app(BillingDocumentService::class)->attachDocument($document, UploadedFile::fake()->create('invoice.pdf', 10, 'application/pdf'), $actor);

        $this->assertSame('invoice.pdf', $media->file_name);
        $this->assertCount(1, $document->fresh()->getMedia('billing_documents'));
    }

    /**
     * Regression test for a real finding from independent code review: the
     * 'billing_documents' collection is singleFile(), so calling
     * attachDocument() again would silently delete the original file with no
     * trace it ever existed. This must fail closed instead.
     */
    public function test_attach_document_refuses_to_silently_overwrite_an_existing_file(): void
    {
        $document = $this->document();
        $actor = User::factory()->create();
        app(BillingDocumentService::class)->attachDocument($document, UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'), $actor);

        $this->expectException(ValidationException::class);
        app(BillingDocumentService::class)->attachDocument($document->fresh(), UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'), $actor);
    }

    public function test_replace_document_requires_a_reason_and_logs_the_outgoing_filename(): void
    {
        $document = $this->document();
        $actor = User::factory()->create();
        app(BillingDocumentService::class)->attachDocument($document, UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'), $actor);

        $this->expectException(ValidationException::class);
        app(BillingDocumentService::class)->replaceDocument($document->fresh(), UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'), $actor, '');
    }

    public function test_replace_document_with_a_reason_replaces_the_file_and_records_the_event(): void
    {
        $document = $this->document();
        $actor = User::factory()->create();
        app(BillingDocumentService::class)->attachDocument($document, UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'), $actor);

        $media = app(BillingDocumentService::class)->replaceDocument($document->fresh(), UploadedFile::fake()->create('second.pdf', 10, 'application/pdf'), $actor, 'Wrong file uploaded initially');

        $this->assertSame('second.pdf', $media->file_name);
        $this->assertCount(1, $document->fresh()->getMedia('billing_documents'), 'singleFile() collection should still only have one current file');

        $event = $document->fresh()->events()->where('event_type', 'file_replaced')->first();
        $this->assertNotNull($event);
        $this->assertSame('first.pdf', $event->from_value);
        $this->assertSame('second.pdf', $event->to_value);
        $this->assertSame('Wrong file uploaded initially', $event->description);
    }
}
