@php
    use App\Filament\Resources\WorkerDocuments\Pages\ListWorkerDocuments as B;
    use App\Filament\Resources\WorkerApplications\WorkerApplicationResource as AppRes;
    [$hex, $bg] = B::statusHex($record?->status);
    $stKey = 'bikube.worker_docs.st_'.$record?->status;
    $statusLabel = __($stKey) === $stKey ? str((string) $record?->status)->replace('_', ' ')->title()->toString() : __($stKey);
    $reviewedBy = $record?->reviewed_by_user_id ? \App\Models\User::find($record->reviewed_by_user_id)?->name : null;
    $showNote = filled($record?->verification_note) && $record?->verification_note !== $record?->rejection_reason;
@endphp
<style>
.fi-sc-text:has(.wdd-card){display:block;width:100%}
.wdd-card{width:100%;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:1.1rem 1.25rem;color:#e2e8f0;font-size:.875rem;line-height:1.45}
.wdd-title{font-size:.68rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8;margin-bottom:.8rem}
.wdd-name{font-size:1.15rem;font-weight:700;color:#f1f5f9}
.wdd-head{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem;margin-bottom:.55rem}
.wdd-chip{display:inline-flex;align-items:center;padding:.16rem .65rem;border-radius:999px;font-size:.72rem;font-weight:700;border:1px solid;white-space:nowrap}
.wdd-chip-gray{color:#94a3b8;border-color:rgba(148,163,184,.35);background:rgba(148,163,184,.08)}
.wdd-applink{display:inline-block;color:#7dd3fc;text-decoration:none;font-size:.8rem;margin-bottom:.9rem;overflow-wrap:anywhere}
.wdd-applink:hover{text-decoration:underline}
.wdd-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.7rem 1.2rem}
.wdd-k{font-size:.64rem;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:.12rem;font-weight:700}
.wdd-v{color:#e2e8f0;overflow-wrap:anywhere}
.wdd-box{border-radius:10px;padding:.7rem .9rem;font-size:.78rem;margin-top:.9rem;border:1px solid}
.wdd-box-danger{border-color:rgba(248,113,113,.3);background:rgba(248,113,113,.06);color:#fca5a5}
.wdd-box-success{border-color:rgba(52,211,153,.3);background:rgba(52,211,153,.06);color:#6ee7b7}
.wdd-box-title{font-weight:800;font-size:.68rem;text-transform:uppercase;letter-spacing:.06em}
.wdd-scope{margin-top:.9rem;padding-top:.75rem;border-top:1px dashed rgba(255,255,255,.1);color:#64748b;font-size:.72rem}
.wdd-note{color:#94a3b8;font-size:.78rem;margin-bottom:.9rem}
.wdd-preview{position:relative;display:flex;align-items:center;justify-content:center;min-height:11rem;border:1px dashed rgba(148,163,184,.3);border-radius:.9rem;background:rgba(6,11,22,.6);overflow:hidden}
.wdd-preview img{max-width:100%;max-height:26rem;object-fit:contain;border-radius:.5rem}
.wdd-preview iframe{width:100%;height:26rem;border:0;background:#fff;border-radius:.5rem;color-scheme:light}
.wdd-preview-empty{display:flex;flex-direction:column;align-items:center;gap:.5rem;padding:1.6rem 1rem;color:#94a3b8;font-size:.78rem;text-align:center;max-width:26rem}
.wdd-preview-empty svg{width:2.2rem;height:2.2rem;opacity:.5}
.wdd-filemeta{color:#64748b;font-size:.72rem;font-style:italic;margin-top:.45rem;overflow-wrap:anywhere}
.wdd-dl{display:inline-flex;align-items:center;gap:.4rem;margin-top:.6rem;border:1px solid rgba(148,163,184,.3);border-radius:.6rem;padding:.42rem .8rem;background:rgba(15,23,42,.6);color:#e2e8f0;font-size:.74rem;font-weight:700;text-decoration:none;transition:border-color .15s}
.wdd-dl:hover{border-color:rgba(148,163,184,.55)}
.wdd-rows{display:flex;flex-direction:column}
.wdd-row{display:flex;justify-content:space-between;gap:.9rem;padding:.55rem 0;border-bottom:1px solid rgba(255,255,255,.05);align-items:center}
.wdd-row:last-child{border-bottom:0;padding-bottom:0}
.wdd-row:first-of-type{padding-top:0}
</style>
<div class="wdd-card">
    <div class="wdd-head">
        <span class="wdd-name">{{ B::docTypeLabel($record?->document_type) }}</span>
        <span class="wdd-chip" style="color:{{ $hex }};background:{{ $bg }};border-color:{{ $hex }}55">{{ $statusLabel }}</span>
        <span class="wdd-chip wdd-chip-gray">{{ $record?->required ? __('bikube.worker_board.doc_required') : __('bikube.worker_board.doc_optional') }}</span>
        @if ($record?->manually_verified)
            <span class="wdd-chip" style="color:#34d399;background:rgba(52,211,153,.14);border-color:rgba(52,211,153,.35)">{{ __('bikube.worker_docs.f_verified') }}</span>
        @endif
    </div>
    @if ($record?->application)
        <a class="wdd-applink" href="{{ AppRes::getUrl('edit', ['record' => $record->application]) }}">{{ $record->application->name }} · {{ $record->application->email }} → {{ __('bikube.worker_docs.open_application') }}</a>
    @else
        <div class="wdd-note">{{ __('bikube.worker_docs.no_applicant') }}</div>
    @endif
    <div class="wdd-grid">
        <div>
            <div class="wdd-k">{{ __('bikube.worker_edit.reviewed_by') }}</div>
            <div class="wdd-v">{{ $reviewedBy ?? '—' }}</div>
        </div>
        <div>
            <div class="wdd-k">{{ __('bikube.worker_docs.f_reviewed') }}</div>
            <div class="wdd-v">{{ $record?->reviewed_at?->translatedFormat('j M Y H:i') ?? __('bikube.worker_edit.not_reviewed') }}</div>
        </div>
        <div>
            <div class="wdd-k">{{ __('bikube.worker_docs.f_expires') }}</div>
            <div class="wdd-v">{{ $record?->expires_at?->translatedFormat('j M Y') ?? '—' }}</div>
        </div>
        <div>
            <div class="wdd-k">{{ __('bikube.worker_docs.f_updated') }}</div>
            <div class="wdd-v">{{ $record?->updated_at?->translatedFormat('j M Y H:i') ?? '—' }}</div>
        </div>
    </div>
    @if (filled($record?->rejection_reason))
        <div class="wdd-box wdd-box-danger">
            <span class="wdd-box-title">{{ __('bikube.worker_docs.f_rejection') }}</span>
            <div style="margin-top:.25rem">{{ $record->rejection_reason }}</div>
        </div>
    @endif
    @if ($showNote)
        <div class="wdd-box wdd-box-success">
            <span class="wdd-box-title">{{ __('bikube.worker_docs.f_note') }}</span>
            <div style="margin-top:.25rem">{{ $record->verification_note }}</div>
        </div>
    @endif
    <div class="wdd-scope">{{ __('bikube.worker_docs.scope_note') }}</div>
</div>
