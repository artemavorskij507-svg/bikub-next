<?php

namespace App\Http\Controllers;

use App\Models\BillingDocument;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminBillingDocumentMediaController extends Controller
{
    public function download(BillingDocument $billingDocument): StreamedResponse
    {
        $media = $this->authorizedMedia($billingDocument);

        return response()->streamDownload(fn () => fpassthru($media->stream()), $media->file_name, ['Content-Type' => $media->mime_type ?? 'application/octet-stream']);
    }

    public function preview(BillingDocument $billingDocument): StreamedResponse
    {
        $media = $this->authorizedMedia($billingDocument);

        return response()->stream(fn () => fpassthru($media->stream()), 200, [
            'Content-Type' => $media->mime_type ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($media->file_name).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function authorizedMedia(BillingDocument $billingDocument): Media
    {
        abort_unless(auth()->user()?->can('admin.orders.view'), 403);
        $media = $billingDocument->getFirstMedia('billing_documents');
        abort_unless($media, 404);

        activity()->causedBy(auth()->user())->performedOn($billingDocument)->withProperties([
            'order_id' => $billingDocument->order_id, 'document_number' => $billingDocument->document_number,
            'media_id' => $media->id, 'filename' => $media->file_name, 'timestamp' => now()->toIso8601String(),
        ])->event('billing_document.media_accessed')->log('Billing document file accessed');

        return $media;
    }
}
