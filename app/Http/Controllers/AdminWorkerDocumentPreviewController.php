<?php

namespace App\Http\Controllers;

use App\Models\WorkerDocument;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminWorkerDocumentPreviewController extends Controller
{
    public function __invoke(WorkerDocument $workerDocument): StreamedResponse
    {
        abort_unless(auth()->user()?->can('admin.people.documents.download'), 403);
        $media = $workerDocument->getFirstMedia('worker_documents');
        abort_unless($media, 404);

        activity()->causedBy(auth()->user())->performedOn($workerDocument)->withProperties([
            'document_type' => $workerDocument->document_type, 'worker_document_id' => $workerDocument->id,
            'worker_application_id' => $workerDocument->worker_application_id, 'worker_profile_id' => $workerDocument->worker_profile_id,
            'media_id' => $media->id, 'filename' => $media->file_name, 'timestamp' => now()->toIso8601String(),
        ])->event('worker_document.previewed')->log('Private worker document previewed inline');

        return response()->stream(fn () => fpassthru($media->stream()), 200, [
            'Content-Type' => $media->mime_type ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="'.addslashes($media->file_name).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
