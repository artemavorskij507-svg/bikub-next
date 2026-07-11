@php
    use App\Filament\Resources\WorkerDocuments\Pages\ListWorkerDocuments as B;
    use App\Filament\Resources\SupportTickets\SupportTicketResource;
    $tickets = $record?->supportTickets ?? collect();
@endphp
<div class="wdd-card" style="margin-top:1rem;height:100%">
    <div class="wdd-title">{{ __('bikube.worker_docs.sec_compliance') }}</div>
    <div class="wdd-rows">
        <div class="wdd-row">
            <span class="wdd-k" style="margin:0">{{ __('bikube.worker_docs.f_compliance') }}</span>
            <span class="wdd-v" style="text-align:right">{{ B::complianceLabel($record?->compliance_status) }}</span>
        </div>
        <div class="wdd-row">
            <span class="wdd-k" style="margin:0">{{ __('bikube.worker_docs.f_risk') }}</span>
            <span class="wdd-v" style="text-align:right">{{ B::riskLabel($record?->risk_level) }}</span>
        </div>
        <div class="wdd-row">
            <span class="wdd-k" style="margin:0">{{ __('bikube.worker_docs.f_expires') }}</span>
            <span class="wdd-v" style="text-align:right">{{ $record?->expires_at?->translatedFormat('j M Y') ?? '—' }}</span>
        </div>
        <div class="wdd-row">
            <span class="wdd-k" style="margin:0">{{ __('bikube.worker_docs.csv_evidence') }}</span>
            <span class="wdd-v" style="text-align:right">{{ $record?->hasMedia('worker_documents') ? __('bikube.worker_docs.has_file') : __('bikube.worker_docs.no_file_short') }}</span>
        </div>
        <div class="wdd-row">
            <span class="wdd-k" style="margin:0">{{ __('bikube.worker_docs.tickets') }}</span>
            <span class="wdd-v" style="text-align:right">
                @forelse ($tickets as $tk)
                    <a href="{{ SupportTicketResource::getUrl('view', ['record' => $tk]) }}" style="color:#7dd3fc;text-decoration:none">{{ $tk->ticket_number }}</a>@if(!$loop->last), @endif
                @empty
                    —
                @endforelse
            </span>
        </div>
    </div>
</div>
