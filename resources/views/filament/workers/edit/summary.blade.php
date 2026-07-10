@php
    use App\Filament\Resources\WorkerApplications\WorkerApplicationResource as R;
    $status = $record?->status;
    $reviewedBy = $record?->reviewed_by_user_id ? \App\Models\User::find($record->reviewed_by_user_id)?->name : null;
@endphp
<style>
.wedit-card{background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.08);border-radius:14px;padding:1.1rem 1.25rem;margin-bottom:1rem;color:#e2e8f0;font-size:.875rem;line-height:1.45}
.wedit-title{font-size:.72rem;letter-spacing:.09em;text-transform:uppercase;color:#94a3b8;font-weight:600;margin-bottom:.8rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem}
.wedit-name{font-size:1.15rem;font-weight:700;color:#f1f5f9}
.wedit-head{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem;margin-bottom:.9rem}
.wedit-badge{display:inline-flex;align-items:center;padding:.14rem .6rem;border-radius:999px;font-size:.72rem;font-weight:600;border:1px solid;white-space:nowrap}
.wedit-info{color:#38bdf8;border-color:rgba(56,189,248,.35);background:rgba(56,189,248,.08)}
.wedit-warning{color:#fbbf24;border-color:rgba(251,191,36,.35);background:rgba(251,191,36,.08)}
.wedit-success{color:#34d399;border-color:rgba(52,211,153,.35);background:rgba(52,211,153,.08)}
.wedit-danger{color:#f87171;border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.wedit-gray{color:#94a3b8;border-color:rgba(148,163,184,.35);background:rgba(148,163,184,.08)}
.wedit-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.7rem 1.2rem}
.wedit-k{font-size:.66rem;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:.12rem}
.wedit-v{color:#e2e8f0;overflow-wrap:anywhere}
.wedit-row{display:flex;justify-content:space-between;gap:.9rem;padding:.55rem 0;border-bottom:1px solid rgba(255,255,255,.05);align-items:flex-start}
.wedit-row:last-child{border-bottom:0;padding-bottom:0}
.wedit-row:first-of-type{padding-top:0}
.wedit-meta{color:#64748b;font-size:.72rem;margin-top:.18rem}
.wedit-note{color:#94a3b8;font-size:.8rem;overflow-wrap:anywhere}
.wedit-box{border-radius:10px;padding:.7rem .9rem;font-size:.78rem;margin-top:.9rem;border:1px solid}
.wedit-box-danger{border-color:rgba(248,113,113,.3);background:rgba(248,113,113,.06);color:#fca5a5}
.wedit-box-success{border-color:rgba(52,211,153,.3);background:rgba(52,211,153,.06);color:#6ee7b7}
.wedit-box ul{margin:.35rem 0 0;padding-left:1.1rem;display:flex;flex-direction:column;gap:.2rem}
.wedit-box-title{font-weight:700;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em}
.wedit-scope{margin-top:.9rem;padding-top:.75rem;border-top:1px dashed rgba(255,255,255,.1);color:#64748b;font-size:.72rem}
.wedit-chip{display:inline-flex;align-items:center;padding:.1rem .5rem;border-radius:6px;font-size:.72rem;background:rgba(148,163,184,.12);color:#cbd5e1;margin:.12rem .25rem .12rem 0}
</style>
<div class="wedit-card" style="margin-bottom:0">
    <div class="wedit-head">
        <span class="wedit-name">{{ $record?->name }}</span>
        <span class="wedit-badge wedit-{{ R::statusColor($status) }}">{{ R::statusLabel($status) }}</span>
        <span class="wedit-badge wedit-{{ R::nextSafeActionColorForRecord($record) }}">{{ __('bikube.worker_edit.next_action') }}: {{ R::nextSafeActionForRecord($record) }}</span>
    </div>
    <div class="wedit-grid">
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.applied_at') }}</div>
            <div class="wedit-v">{{ $record?->created_at?->format('d.m.Y H:i') ?? '—' }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.reviewed_at') }}</div>
            <div class="wedit-v">{{ $record?->reviewed_at?->format('d.m.Y H:i') ?? __('bikube.worker_edit.not_reviewed') }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_edit.reviewed_by') }}</div>
            <div class="wedit-v">{{ $reviewedBy ?? '—' }}</div>
        </div>
        <div>
            <div class="wedit-k">{{ __('bikube.worker_admin.docs_compliance') }}</div>
            <div class="wedit-v" style="font-size:.78rem;color:#94a3b8">{{ R::applicantSubmissionSummary($record) }}</div>
        </div>
    </div>
    @if(filled($record?->decision_reason))
        <div class="wedit-box {{ $status === 'rejected' ? 'wedit-box-danger' : 'wedit-box-success' }}">
            <span class="wedit-box-title">{{ __('bikube.worker_edit.decision_note') }}</span>
            <div style="margin-top:.25rem">{{ $record->decision_reason }}</div>
        </div>
    @endif
    <div class="wedit-scope">{{ __('bikube.worker_edit.scope_note') }}</div>
</div>
