<section class="cj-card"><p class="worker-hero-eyebrow">Completion proof</p>
@if(!empty($outstandingProofTypes ?? []))
<div class="muted" style="margin-bottom:.5rem"><strong>Still needed:</strong> {{ implode(', ', array_map(fn ($t) => str($t)->replace('_',' ')->title(), $outstandingProofTypes)) }}</div>
@endif
@if($completionProof)
<div class="kv"><span>Status</span><strong>{{ str($completionProof->status)->replace('_',' ')->title() }}</strong></div><p class="muted">{{ $completionProof->worker_note }}</p>
@elseif($proofEligibility['allowed'] ?? false)
<form method="post" action="{{ route('worker.orders.completion-proof.submit', $order) }}" data-offline-queueable data-offline-label="Completion proof">@csrf<label>Completion note<textarea name="worker_note" required maxlength="5000" rows="4" placeholder="Describe the real completed work and handover.">{{ old('worker_note') }}</textarea></label><button class="worker-btn is-primary" type="submit">Submit completion proof</button></form>
@else<p class="muted">{{ $proofEligibility['reason'] ?? 'Completion proof is not available yet.' }}</p>@endif

@if(!empty($photoProofTypes ?? []))
<div class="cj-photo-evidence" style="margin-top:.75rem;border-top:1px solid rgba(255,255,255,.1);padding-top:.75rem">
    <p class="muted" style="margin-bottom:.4rem">Add photo evidence (pickup, receipt, substitution, delivery, damage, or dispute) — separate from the completion note above, admin-reviewed, can be submitted any time during the job.</p>
    <form method="post" action="{{ route('worker.orders.completion-proof.submit', $order) }}" enctype="multipart/form-data" data-offline-queueable data-offline-label="Photo evidence upload">
        @csrf
        <label class="sr-only" for="photo-proof-type">Evidence type</label>
        <select id="photo-proof-type" name="proof_type" required>
            @foreach($photoProofTypes as $type)
                <option value="{{ $type }}">{{ str($type)->replace('_',' ')->title() }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="photo-proof-file">Photo</label>
        <input id="photo-proof-file" type="file" name="file" accept="image/*,application/pdf" required>
        <label class="sr-only" for="photo-proof-note">Note (optional)</label>
        <textarea id="photo-proof-note" name="worker_note" maxlength="5000" rows="2" placeholder="Optional note about this photo"></textarea>
        <button class="worker-btn" type="submit">Upload evidence photo</button>
    </form>
</div>
@endif
</section>
