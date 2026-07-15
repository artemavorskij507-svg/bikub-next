<?php

namespace App\Http\Controllers;

use App\Models\OrderCompletionProof;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminOrderProofMediaController extends Controller
{
    public function download(OrderCompletionProof $proof, Media $media): StreamedResponse
    {
        $media = $this->authorizedMedia($proof, $media);

        return response()->streamDownload(fn () => fpassthru($media->stream()), $media->file_name, ['Content-Type' => $media->mime_type ?? 'application/octet-stream']);
    }

    public function preview(OrderCompletionProof $proof, Media $media): StreamedResponse
    {
        $media = $this->authorizedMedia($proof, $media);

        return response()->stream(fn () => fpassthru($media->stream()), 200, [
            'Content-Type' => $media->mime_type ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($media->file_name).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'",
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function authorizedMedia(OrderCompletionProof $proof, Media $media): Media
    {
        abort_unless(auth()->user()?->can('admin.orders.view'), 403);
        abort_unless($media->model_type === OrderCompletionProof::class && (int) $media->model_id === $proof->id, 404);
        abort_unless($media->collection_name === 'completion_proof_evidence', 404);

        activity()->causedBy(auth()->user())->performedOn($proof)->withProperties([
            'order_id' => $proof->order_id, 'proof_type' => $proof->proof_type,
            'media_id' => $media->id, 'filename' => $media->file_name, 'timestamp' => now()->toIso8601String(),
        ])->event('order_completion_proof.media_accessed')->log('Completion proof evidence file accessed');

        return $media;
    }
}
