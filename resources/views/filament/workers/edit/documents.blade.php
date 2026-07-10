@php
    use App\Filament\Resources\WorkerApplications\WorkerApplicationResource as R;
    use Illuminate\Support\Str;
    $docs = $record?->documents()->orderBy('document_type')->get() ?? collect();
    $badge = fn (string $status): array => match ($status) {
        'approved' => ['success', __('bikube.worker_edit.ds_approved')],
        'submitted' => ['info', __('bikube.worker_edit.ds_submitted')],
        'rejected' => ['danger', __('bikube.worker_edit.ds_rejected')],
        'expired' => ['danger', __('bikube.worker_edit.ds_expired')],
        'pending' => ['warning', __('bikube.worker_edit.ds_pending')],
        default => ['gray', Str::ucfirst(str_replace('_', ' ', $status))],
    };
@endphp
<div class="wedit-card">
    <div class="wedit-title">
        <span>{{ __('bikube.worker_edit.sec_documents') }}</span>
        @if($docs->isNotEmpty())
            <span class="wedit-badge wedit-gray">{{ __('bikube.worker_edit.docs_requested', ['count' => $docs->count()]) }}</span>
        @endif
    </div>
    @forelse($docs as $doc)
        @php [$color, $label] = $badge((string) $doc->status); @endphp
        <div class="wedit-row">
            <div>
                <div class="wedit-v">{{ Str::ucfirst(R::docTypeLabel((string) $doc->document_type)) }}</div>
                @if($doc->status === 'rejected' && filled($doc->rejection_reason))
                    <div class="wedit-meta">{{ Str::limit($doc->rejection_reason, 120) }}</div>
                @elseif(filled($doc->verification_note))
                    <div class="wedit-meta">{{ Str::limit($doc->verification_note, 120) }}</div>
                @endif
            </div>
            <span class="wedit-badge wedit-{{ $color }}">{{ $label }}</span>
        </div>
    @empty
        <div class="wedit-note">{{ __('bikube.worker_admin.no_checklist_yet') }}</div>
    @endforelse
</div>
