<x-filament-panels::page>
<main class="finance-cockpit">
    <header class="fc-head fc-hero">
        <div><span>REVENUE OPERATIONS</span><h1>Finance Control</h1><p>Operational money truth for UAT: authorizations, blockers, invoice state and payout readiness. No capture, payout or invoice issue can be started from this screen.</p></div>
        <nav><a href="{{ route('filament.admin.pages.orders-hub') }}">Orders Hub</a><a href="{{ $pricingRulesUrl }}">Pricing Rules</a><a href="{{ route('filament.admin.pages.support-center') }}">Support Center</a><a href="{{ route('filament.admin.pages.operations-settings') }}">Operations Settings</a></nav>
    </header>

    <section class="fc-kpis">
        @foreach([
            ['Quoted orders',$metrics['quoted'],'ok'],['Missing quote',$metrics['missing_quote'],'warn'],
            ['Provider',$metrics['provider_enabled']?'Enabled':'Disabled',$metrics['provider_enabled']?'ok':'warn'],['Payment ready',$metrics['ready'],'ok'],
            ['Needs review',$metrics['blocked'],'warn'],['Payment issues',$metrics['payment_issues'],'warn'],
            ['Customer linked',$metrics['with_owner'],'ok'],['Completed today',$metrics['completed_today'],'plain']
        ] as [$label,$value,$tone])
            <article class="fc-card fc-card--{{ $tone }}"><span>{{ $label }}</span><strong>{{ $value }}</strong></article>
        @endforeach
    </section>
    <section class="fc-kpis">@foreach([['Billing documents',$contractMetrics['documents'],'plain'],['Draft invoices',$contractMetrics['draft_documents'],'warn'],['Payment records',$contractMetrics['payment_records'],'plain'],['Config debt',$contractMetrics['provider_blocked'],'warn'],['Webhook events',$contractMetrics['webhooks'],'plain']] as [$label,$value,$tone])<article class="fc-card fc-card--{{ $tone }}"><span>{{ $label }}</span><strong>{{ $value }}</strong></article>@endforeach</section>

    <section class="fc-grid">
        <aside class="fc-panel fc-queue">
            <div class="fc-panel-head"><div><span>FINANCE QUEUE</span><h2>Orders</h2></div><strong>{{ $queue->count() }}</strong></div>
            <div class="fc-tabs">
                @foreach(['readiness'=>'Readiness','missing_quote'=>'Missing quote','provider_blocked'=>'Config debt','payment_issues'=>'Payment issues','missing_owner'=>'Missing owner','manual_review'=>'Manual review','completed'=>'Completed'] as $key=>$label)
                    <button wire:click="setQueueFilter('{{ $key }}')" class="{{ $this->queueFilter===$key?'active':'' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="fc-list">
                @forelse($queue as $order)
                    @php
                        $q = $order->latestPriceQuote();
                        $rowPayment = app(\App\Services\Finance\PaymentReadinessService::class)->getOrderPaymentReadModel($order);
                        $rowCurrency = $rowPayment['currency'] ?? ($q?->currency ?? 'NOK');
                        $rowRealAmount = $rowPayment['amount_reserved'] !== null
                            ? number_format((float) $rowPayment['amount_reserved'], 2).' '.$rowCurrency
                            : ($q ? number_format((float)$q->total,2).' '.$q->currency : 'Amount unavailable');
                        $rowLegacyAmount = $q ? number_format((float)$q->total,2).' '.$q->currency : null;
                        $rowLegacyDiffers = $q && $rowPayment['amount_reserved'] !== null && abs((float) $q->total - (float) $rowPayment['amount_reserved']) >= 0.01;
                    @endphp
                    <button wire:click="selectOrder({{ $order->id }})" class="{{ $selectedOrder?->id===$order->id?'selected':'' }}">
                        <strong>{{ $order->order_number }}</strong><span>{{ $order->customer?->name ?? 'Customer ownership not linked' }}</span>
                        <small>{{ $rowPayment['queue_payment_label'] }} · {{ $rowRealAmount }}</small>
                        @if($rowLegacyDiffers)<small class="fc-legacy-amount-warning">Legacy quote: {{ $rowLegacyAmount }} — not capture amount</small>@endif
                    </button>
                @empty <p class="fc-empty">No orders in this finance queue.</p> @endforelse
            </div>
        </aside>

        <section class="fc-panel fc-main">
            @if($selectedOrder)
                <div class="fc-panel-head"><div><span>SELECTED ORDER</span><h2>{{ $selectedOrder->order_number }}</h2></div><b>{{ str($selectedOrder->payment_status->value)->replace('_',' ')->title() }}</b></div>
                <div class="fc-actions"><a href="{{ $orderUrl }}">Open order</a><a href="{{ route('filament.admin.pages.orders-hub') }}">Open Orders Hub</a>
                    @if($supportUrl)<a href="{{ $supportUrl }}">Open payment ticket</a>@else<button wire:click="createPaymentSupportTicket({{ $selectedOrder->id }})">Create payment support ticket</button>@endif
                </div>
                @if($paymentReadModel)
                <div class="fc-section fc-payment-truth is-{{ $paymentReadModel['payment_truth_tone'] ?? 'review' }}"><span>REAL PAYMENT STATE</span>
                    <h3>{{ $paymentReadModel['safe_payment_copy'] }}</h3>
                    <dl>
                        <div><dt>Order payment_status</dt><dd>{{ str($paymentReadModel['order_payment_status'])->replace('_',' ')->title() }}</dd></div>
                        <div><dt>PaymentRecord status</dt><dd>{{ str($paymentReadModel['payment_record_status'] ?? 'missing')->replace('_',' ')->title() }}</dd></div>
                        <div><dt>Provider</dt><dd>{{ $paymentReadModel['provider'] ?? 'missing' }}</dd></div>
                        <div><dt>Provider reference</dt><dd>{{ $paymentReadModel['provider_reference_present'] ? 'Present · '.$paymentReadModel['provider_reference_label'] : 'Missing' }}</dd></div>
                        <div><dt>{{ $paymentReadModel['provider_metadata_is_stale'] ? 'Provider metadata' : 'Stripe PI status' }}</dt><dd>{{ $paymentReadModel['stripe_status'] ?? 'unavailable' }}</dd></div>
                        <div><dt>Capture method</dt><dd>{{ $paymentReadModel['capture_method'] ?? 'unavailable' }}</dd></div>
                        <div><dt>Amount reserved</dt><dd>{{ $paymentReadModel['amount_reserved'] === null ? 'Unavailable' : number_format($paymentReadModel['amount_reserved'], 2).' '.$paymentReadModel['currency'] }}</dd></div>
                        <div><dt>Amount captured</dt><dd>{{ number_format($paymentReadModel['amount_captured'], 2).' '.$paymentReadModel['currency'] }}</dd></div>
                        <div><dt>Amount capturable</dt><dd>{{ $paymentReadModel['provider_metadata_is_stale'] ? 'Not actionable — failed/cancelled UAT' : ($paymentReadModel['amount_capturable'] === null ? 'Unavailable' : number_format($paymentReadModel['amount_capturable'], 2).' '.$paymentReadModel['currency']) }}</dd></div>
                        <div><dt>Dispatch assignment</dt><dd>{{ str($paymentReadModel['dispatch_assignment_status'])->replace('_',' ')->title() }}</dd></div>
                        <div><dt>Proof/completion</dt><dd>{{ $paymentReadModel['proof_count'] > 0 ? $paymentReadModel['proof_count'].' proof record(s)' : 'Missing' }}</dd></div>
                        <div><dt>Settlement ledger</dt><dd>{{ $paymentReadModel['settlement_count'] > 0 ? $paymentReadModel['settlement_count'].' record(s)' : 'Missing' }}</dd></div>
                    </dl>
                    @if($paymentReadModel['provider_metadata_is_stale'])<article class="fc-blocker fc-blocker--note"><strong>Historical UAT provider metadata</strong><p>Stripe metadata is retained for audit only. BiKuBe payment truth is failed/cancelled, so this order is not capturable, dispatchable, invoiceable or worker-actionable.</p></article>@endif
                    <div class="fc-actions fc-safe-actions"><button disabled title="{{ implode(' ', $paymentReadModel['capture_blockers']) }}">Capture blocked</button><button disabled title="Refund action is not enabled in F1A.">Refund unavailable</button><button disabled title="{{ implode(' ', $paymentReadModel['payout_blockers']) }}">Payout blocked</button></div>
                    <div class="fc-blocker-grid">
                        <article class="fc-review-card"><strong>Capture blockers</strong><ul>@foreach($paymentReadModel['capture_blockers'] as $reason)<li>{{ $reason }}</li>@endforeach</ul></article>
                        <article class="fc-review-card"><strong>Payout blockers</strong><ul>@foreach($paymentReadModel['payout_blockers'] as $reason)<li>{{ $reason }}</li>@endforeach</ul></article>
                    </div>
                </div>
                @endif
                <div class="fc-section fc-legacy-actions"><span>DISABLED FINANCE ACTIONS</span><p class="fc-section-note">These actions are not safe from this screen during F1B review. Observe only unless owner explicitly approves an accounting action.</p><div class="fc-actions">
                    <button disabled title="Legacy quote calculation is disabled during F1B visual review.">Legacy quote action unavailable</button>
                    <button disabled title="Invoice creation is disabled during F1B visual review.">Create draft invoice unavailable</button>
                    <button disabled title="Invoice issuing is disabled during F1B visual review.">Issue invoice unavailable</button>
                </div>
                @if($quote)<label class="fc-reason">Recalculation reason<input wire:model="quoteReason" placeholder="Required before recalculation"></label>@endif
                @if(!$quotePreview['ready'])<div class="fc-blocker fc-blocker--note"><strong>Legacy quote/config debt</strong><p>{{ $paymentReadModel['provider_reference_present'] ? 'No legacy price quote exists; reserved amount is taken from the Stripe PaymentRecord/cart total.' : $quotePreview['blockers'][0]['reason'] }}</p></div>@endif
                @if($latestInvoice)<p>Latest invoice: <strong>{{ $latestInvoice->document_number }}</strong> · {{ str($latestInvoice->status)->title() }} · {{ number_format((float)$latestInvoice->total_amount,2) }} {{ $latestInvoice->currency }}</p>@endif
                </div>
                <div class="fc-section"><span>SAFE / UNSAFE ACTIONS</span><div class="fc-disabled fc-disabled--secondary"><button disabled>{{ $paymentReadModel['provider_reference_present'] ? 'Create payment intent unavailable — payment already reserved' : 'Create payment intent unavailable' }}</button><button disabled>Capture blocked until completion/proof</button><button disabled>Refund unavailable until captured/refundable state exists</button><p>{{ $paymentReadModel['provider_reference_present'] ? 'Legacy payment actions are intentionally disabled for this reserved Stripe order. Use REAL PAYMENT STATE above as the current order truth.' : ($readiness['disabled_reason'] ?? 'Payment action unavailable.') }}</p></div></div>
                <div class="fc-section fc-legacy-quote"><span>LEGACY QUOTE BREAKDOWN — NOT CAPTURE AMOUNT</span>
                    @if($quote)
                        @if($paymentReadModel['amount_reserved'] !== null && abs((float) $quote->total - (float) $paymentReadModel['amount_reserved']) >= 0.01)
                            <p class="fc-legacy-amount-warning">Legacy quote: {{ number_format((float)$quote->total,2) }} {{ $quote->currency }} — not capture amount. Use REAL PAYMENT STATE amount reserved/capturable above.</p>
                        @endif
                        <dl><div><dt>Quote</dt><dd>{{ $quote->quote_number }}</dd></div><div><dt>Subtotal</dt><dd>{{ number_format((float)$quote->subtotal,2) }} {{ $quote->currency }}</dd></div><div><dt>Fees</dt><dd>{{ number_format((float)$quote->fees_total,2) }} {{ $quote->currency }}</dd></div><div><dt>Total</dt><dd>{{ number_format((float)$quote->total,2) }} {{ $quote->currency }}</dd></div><div><dt>Status</dt><dd>{{ str($quote->status)->replace('_',' ')->title() }}</dd></div></dl>
                    @else <p class="fc-empty">No legacy quote exists. For reserved grocery orders, use REAL PAYMENT STATE and Stripe PaymentRecord/cart total above.</p> @endif
                </div>
                <details class="fc-section fc-legacy-debt"><summary><span>LEGACY / CONFIG DEBT — SECONDARY</span><em>Open details</em></summary>
                    @if($paymentReadModel['legacy_provider_note'])<article class="fc-blocker fc-blocker--note"><strong>Legacy provider config incomplete</strong><p>{{ $paymentReadModel['legacy_provider_note'] }}</p></article>@endif
                    @forelse($readiness['blockers'] as $blocker)<article class="fc-blocker fc-blocker--note"><strong>{{ $blocker['label'] }}</strong><p>{{ $blocker['reason'] }}</p></article>@empty<p class="fc-empty">No legacy payment readiness blockers.</p>@endforelse
                </details>
                @if($paymentTicket)<div class="fc-section"><span>INTERNAL PAYMENT NOTE</span><textarea wire:model="supportNote" placeholder="Add an internal note to the payment support ticket"></textarea><button wire:click="addPaymentSupportNote({{ $selectedOrder->id }})">Add internal note</button></div>@endif
            @else <p class="fc-empty">No order selected.</p> @endif
        </section>

        <aside class="fc-rail">
            <section class="fc-panel fc-rail-card"><span>CONFIG DEBT</span><h3>Legacy provider readiness</h3><p>{{ $provider['reason'] }}</p><small>This does not override the selected order payment truth above. If a Stripe PaymentRecord exists, use CURRENT PAYMENT TRUTH as source of truth.</small><a href="{{ route('filament.admin.pages.operations-settings') }}">Open payment settings</a></section>
            @if($selectedOrder)
            <section class="fc-panel"><span>CUSTOMER OWNERSHIP</span><h3>{{ $selectedOrder->customer?->name ?? 'Not linked' }}</h3><p>{{ $selectedOrder->customer?->email ?? 'Customer payment visibility remains blocked.' }}</p></section>
            <section class="fc-panel"><span>SUPPORT / PAYMENT</span><h3>{{ $paymentTicket?->ticket_number ?? 'No open payment ticket' }}</h3><p>{{ $paymentTicket?->status ?? 'Create a real internal payment issue ticket when review is required.' }}</p></section>
            <section class="fc-panel"><span>ORDER STATUS</span><h3>{{ str($selectedOrder->status->value)->replace('_',' ')->title() }}</h3><p>Updated {{ $selectedOrder->updated_at?->diffForHumans() }}</p></section>
            @endif
        </aside>
    </section>
    @if($selectedOrder)<section class="fc-panel" aria-labelledby="payout-readiness-heading"><div class="fc-panel-head"><div><span>COMPLETION & PAYOUT READINESS</span><h2 id="payout-readiness-heading">{{ count($completion['payout_blockers']) ? 'Payout blocked' : 'Ready for further review' }}</h2></div><b>{{ str($completion['status'])->replace('_',' ')->title() }}</b></div><div class="fc-section"><dl><div><dt>Invoice</dt><dd>{{ $latestInvoice?->status ? str($latestInvoice->status)->title() : 'Missing' }}</dd></div><div><dt>Payment captured</dt><dd>{{ $selectedOrder->paymentRecords->where('status','captured')->isNotEmpty() ? 'Yes' : 'No' }}</dd></div><div><dt>Completion proof</dt><dd>{{ str($completion['status'])->replace('_',' ')->title() }}</dd></div><div><dt>Worker assignment</dt><dd>{{ $selectedOrder->dispatchAssignments->whereIn('status',['assigned','accepted'])->isNotEmpty() ? 'Present' : 'Missing' }}</dd></div></dl><article class="fc-review-card"><strong>Payout blockers</strong><ul>@foreach($completion['payout_blockers'] as $reason)<li>{{ $reason }}</li>@endforeach</ul></article></div></section>@endif
@if($selectedOrder)<section class="fc-panel"><div class="fc-panel-head"><div><span>WORKER SETTLEMENT LEDGER</span><h2>{{ $settlement['entry']?->entry_number ?? 'Not calculated' }}</h2></div><b>{{ $settlement['entry']?->status ?? 'blocked' }}</b></div><p>Rule: {{ $settlement['rule']?->name ?? 'No active approved rule' }}</p><p>Payout provider: {{ $payoutReadiness['provider']['configured'] ? 'Configured' : 'Disabled' }}</p><div class="fc-actions"><button disabled title="Settlement creation is disabled during F1B visual review.">Calculate settlement unavailable</button><a href="{{$settlementRulesUrl}}">Settlement rules</a><button disabled title="{{$payoutReadiness['next_action']}}">Prepare payout unavailable</button><button disabled title="Payout provider is not configured.">Mark paid unavailable</button></div>@if($settlement['entry'])<p>Gross: {{number_format((float)$settlement['entry']->gross_amount,2)}} {{$settlement['entry']->currency}}</p><p>Worker amount: {{$settlement['entry']->worker_amount===null?'Blocked until an approved settlement rule is configured.':number_format((float)$settlement['entry']->worker_amount,2).' '.$settlement['entry']->currency}}</p><p>Platform fee: {{$settlement['entry']->platform_fee_amount===null?'Not calculated':number_format((float)$settlement['entry']->platform_fee_amount,2).' '.$settlement['entry']->currency}}</p>@endif <article class="fc-review-card"><strong>Settlement blockers</strong><ul>@foreach($payoutReadiness['blockers'] as $reason)<li>{{$reason}}</li>@endforeach</ul></article></section>@endif
</main>
<style>
.fi-page-header{display:none!important}
.finance-cockpit{--bg:#05070b;--panel:#0f1011;--line:rgba(255,255,255,.08);--text:#f7f8f8;--muted:#8a8f98;--lime:#54e7b2;--amber:#f4b84e;--cyan:#7170ff;--red:#ff6f7f;box-sizing:border-box;width:100%;max-width:100%;overflow-x:hidden;color:var(--text);display:grid;gap:16px;font-size:14px;padding-bottom:28px;font-family:Inter,system-ui,-apple-system,Segoe UI,sans-serif;background:radial-gradient(circle at 18% 0,rgba(113,112,255,.14),transparent 28%),radial-gradient(circle at 82% 8%,rgba(84,231,178,.10),transparent 24%)}.finance-cockpit *{font-feature-settings:'cv01','ss03'}
.finance-cockpit *{box-sizing:border-box;min-width:0}.fc-head,.fc-panel,.fc-card{background:linear-gradient(145deg,rgba(18,20,30,.88),rgba(7,9,15,.88));border:1px solid var(--line);border-radius:18px;box-shadow:0 24px 70px rgba(0,0,0,.32),inset 0 1px 0 rgba(255,255,255,.04)}
.fc-head{padding:28px 30px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:20px;align-items:center}.fc-hero{position:relative;overflow:hidden}.fc-hero:before{content:'';position:absolute;inset:-40% 45% auto -12%;height:220px;background:radial-gradient(circle,rgba(113,112,255,.24),transparent 62%);pointer-events:none}.fc-head span,.fc-panel span,.fc-section>span,summary span{color:var(--amber);font-size:11px;font-weight:950;letter-spacing:.06em;text-transform:uppercase}.fc-head h1{font-size:clamp(34px,4vw,52px);line-height:.95;letter-spacing:-.055em;margin:8px 0;color:#f7f8f8}.fc-head p,.fc-panel p,.fc-section-note{color:var(--muted);margin:0;line-height:1.45}.fc-head>div,.fc-head nav{position:relative;z-index:1}.fc-head nav{display:flex;flex-wrap:wrap;gap:10px;justify-content:flex-end;max-width:620px}.fc-head a,.fc-actions a,.fc-actions button,.fc-section button,.fc-panel a{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 13px;border:1px solid rgba(101,216,255,.28);border-radius:10px;color:#dff7ff;background:rgba(13,43,62,.82);font-weight:850;text-decoration:none;white-space:nowrap}.fc-actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center}.fc-actions button:disabled,.fc-section button:disabled{opacity:.58;cursor:not-allowed;background:rgba(113,128,150,.12);border-color:rgba(148,163,184,.22);color:#b7c5d5}
.fc-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.fc-card{padding:18px 18px;min-height:108px;display:flex;flex-direction:column;justify-content:center}.fc-card span{display:block;color:var(--muted);font-size:12px;line-height:1.35}.fc-card strong{display:block;font-size:clamp(26px,2.5vw,38px);letter-spacing:-.045em;margin-top:10px;color:#f7f8f8}.fc-card--danger strong{color:var(--red)}.fc-card--warn strong{color:var(--amber)}.fc-card--ok strong{color:var(--lime)}
.fc-grid{display:grid;grid-template-columns:minmax(300px,380px) minmax(0,1fr);gap:16px;align-items:start}.fc-rail{grid-column:1/-1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;align-content:start}.fc-panel{padding:14px}.fc-panel-head{display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid var(--line);padding-bottom:13px}.fc-panel h2,.fc-panel h3{margin:5px 0;color:#f3faff}.fc-panel-head b{color:#f3faff}
.fc-tabs{display:flex;gap:6px;overflow-x:auto;padding:12px 0;scrollbar-width:thin}.fc-tabs button{white-space:nowrap;background:rgba(8,27,43,.8);border:1px solid var(--line);padding:8px 10px;color:#a6b8ca;border-radius:999px}.fc-tabs .active{border-color:var(--amber);color:#ffe4a9;background:rgba(244,184,78,.10)}.fc-list{display:grid;gap:8px;max-height:620px;overflow:auto;padding-right:2px}.fc-list button{display:grid;text-align:left;gap:6px;background:rgba(6,20,33,.9);border:1px solid var(--line);padding:13px;color:#dfefff;border-radius:12px}.fc-list .selected{border-color:var(--amber);background:linear-gradient(135deg,rgba(244,184,78,.10),rgba(84,231,178,.06));box-shadow:inset 3px 0 0 var(--amber)}.fc-list span,.fc-list small{color:#96adc4}.fc-legacy-amount-warning{display:block;margin-top:4px;color:#ffd98a!important;font-weight:850;line-height:1.35}
.fc-main{display:grid;gap:14px;align-content:start}.fc-section{border-top:1px solid var(--line);padding-top:16px}.fc-payment-truth{border:1px solid rgba(84,231,178,.26);border-radius:20px;padding:22px;background:linear-gradient(135deg,rgba(84,231,178,.11),rgba(113,112,255,.075));box-shadow:0 24px 70px rgba(0,0,0,.26),inset 0 1px 0 rgba(255,255,255,.04)}.fc-payment-truth.is-reserved{border-color:rgba(84,231,178,.34);background:linear-gradient(135deg,rgba(84,231,178,.13),rgba(101,216,255,.055))}.fc-payment-truth.is-pending{border-color:rgba(244,184,78,.34);background:linear-gradient(135deg,rgba(244,184,78,.13),rgba(101,216,255,.035))}.fc-payment-truth.is-review{border-color:rgba(244,184,78,.28);background:linear-gradient(135deg,rgba(244,184,78,.10),rgba(101,216,255,.035))}.fc-payment-truth h3{font-size:22px;margin:8px 0 14px;color:#f5fbff}.fc-section dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.fc-section dl div{padding:13px;background:rgba(6,20,33,.78);border:1px solid var(--line);border-radius:10px}dt{color:var(--muted);font-size:12px}dd{margin:5px 0 0;font-size:17px;color:#eff8ff;overflow-wrap:anywhere}.fc-safe-actions{margin:14px 0}.fc-blocker-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:12px}.fc-review-card{border:1px solid rgba(244,184,78,.25);border-left:3px solid var(--amber);border-radius:12px;background:rgba(244,184,78,.055);padding:13px;margin-top:10px}.fc-review-card strong{display:block;color:#ffe0a0;margin-bottom:8px}.fc-review-card ul{margin:0;padding-left:18px;color:#bfd0df;line-height:1.55}.fc-blocker{border:1px solid rgba(244,184,78,.22);border-left:3px solid var(--amber);border-radius:12px;padding:12px 14px;background:rgba(244,184,78,.055);margin-top:10px}.fc-blocker strong{color:#ffe0a0}.fc-blocker p{margin:4px 0;color:#bfd0df}.fc-blocker--note{border-color:rgba(101,216,255,.20);border-left-color:var(--cyan);background:rgba(101,216,255,.055)}
.fc-disabled{padding:14px;border:1px solid rgba(148,163,184,.20);background:rgba(11,23,36,.82);border-radius:14px}.fc-disabled--secondary{border-color:rgba(101,216,255,.18);background:rgba(7,18,31,.78)}.fc-disabled button{opacity:.62;margin-right:6px;margin-bottom:6px}.fc-disabled p{margin:8px 0 0;color:#ffd98a}.fc-legacy-actions,.fc-legacy-quote,.fc-legacy-debt{opacity:.82}.fc-legacy-debt summary{cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;border:1px solid rgba(148,163,184,.18);border-radius:12px;padding:12px;background:rgba(255,255,255,.025)}.fc-legacy-debt summary em{font-style:normal;color:#91a8bf;font-size:12px}.fc-section textarea{width:100%;min-height:90px;background:#061421;border:1px solid var(--line);color:#fff;padding:10px;margin:8px 0;border-radius:10px}.fc-rail-card small{display:block;color:#91a8bf;line-height:1.45;margin:8px 0 12px}.fc-empty{padding:16px;color:#91a8bf}.fc-reason{display:grid;gap:6px;color:#91a8bf;margin-top:10px}.fc-reason input{background:#061421;border:1px solid var(--line);border-radius:10px;color:#fff;padding:10px}
@media(min-width:1780px){.fc-grid{grid-template-columns:minmax(300px,380px) minmax(0,1fr) minmax(260px,320px)}.fc-rail{grid-column:auto;grid-template-columns:1fr}}
@media(max-width:1180px){.fc-head{grid-template-columns:1fr}.fc-head nav{justify-content:flex-start;max-width:none}.fc-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.fc-grid{grid-template-columns:1fr}.fc-rail{grid-template-columns:1fr 1fr}.fc-list{max-height:360px}}
@media(max-width:760px){.finance-cockpit{gap:12px}.fc-head{padding:18px}.fc-head nav{display:grid;grid-template-columns:1fr 1fr}.fc-head a{white-space:normal;text-align:center}.fc-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.fc-card{min-height:82px}.fc-rail{grid-template-columns:1fr}.fc-section dl,.fc-blocker-grid{grid-template-columns:1fr}.fc-actions{display:grid;grid-template-columns:1fr}.fc-actions a,.fc-actions button{width:100%}}
</style>
</x-filament-panels::page>
