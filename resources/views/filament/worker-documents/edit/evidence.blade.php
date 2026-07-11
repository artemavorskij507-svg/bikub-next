@php
    $media = $record?->getFirstMedia('worker_documents');
    $canFiles = auth()->user()?->can('admin.people.documents.download') ?? false;
    $isImage = $media && str_starts_with((string) $media->mime_type, 'image/');
    $isPdf = $media && $media->mime_type === 'application/pdf';
@endphp
<div class="wdd-card" style="margin-top:1rem;height:100%">
    <div class="wdd-title">{{ __('bikube.worker_docs.sec_preview') }}</div>
    <div class="wdd-preview">
        @if ($media && $canFiles && $isImage)
            <img src="{{ route('admin.worker-documents.preview', $record) }}" alt="{{ $media->file_name }}" loading="lazy" />
        @elseif ($media && $canFiles && $isPdf)
            <iframe src="{{ route('admin.worker-documents.preview', $record) }}#toolbar=0" title="{{ $media->file_name }}"></iframe>
        @elseif ($media && ! $canFiles)
            <div class="wdd-preview-empty">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                {{ __('bikube.worker_docs.no_file_permission') }}
            </div>
        @elseif ($media)
            <div class="wdd-preview-empty">{{ $media->file_name }} · {{ $media->mime_type }}</div>
        @else
            <div class="wdd-preview-empty">
                <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                {{ __('bikube.worker_docs.no_file_yet') }}
            </div>
        @endif
    </div>
    @if ($media)
        <div class="wdd-filemeta">{{ $media->file_name }} · {{ number_format($media->size / 1024, 0) }} KB · {{ $media->mime_type }} · {{ __('bikube.worker_docs.preview_logged') }}</div>
        @if ($canFiles)
            <a class="wdd-dl" href="{{ route('admin.worker-documents.download', $record) }}" target="_blank" rel="noopener">⬇ {{ __('bikube.worker_docs.act_download') }}</a>
        @endif
    @endif
</div>
